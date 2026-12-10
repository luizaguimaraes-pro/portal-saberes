#!/bin/bash
# Prepara o armazenamento de mídia (MinIO/S3). Idempotente: roda a cada "docker compose up".
#
# Estrutura do bucket (fonte da regra: wp-plugin/.../Domain/ChaveObjeto.php):
#   publico/   leitura anônima (só este prefixo). Mídia de conteúdo público.
#   restrito/  sem leitura anônima. Servido por link assinado e temporário, só para quem pode ver.
#   sistema/   privado. Exportações e cópias de segurança (uso futuro).
# Dentro de publico/ e restrito/:  rede/... (portal comum)  e  povos/<povo>/{midia,acervo}/...
set -eu

mc alias set local http://minio:9000 "$PS_MINIO_USUARIO_ROOT" "$PS_MINIO_SENHA_ROOT" >/dev/null
B="local/$PS_S3_BUCKET"

mc mb --ignore-existing "$B"
# Versionamento: apagar ou sobrescrever por engano não perde o arquivo (versões antigas somem em 30 dias)
mc version enable "$B" >/dev/null
# (a imagem do MinIO não tem grep/sed: só bash puro daqui em diante)
REGRAS="$(mc ilm rule ls "$B" --json 2>/dev/null || true)"
case "$REGRAS" in
  *NoncurrentVersionExpiration*|*NoncurrentDays*) ;;
  *) mc ilm rule add --noncurrent-expire-days 30 "$B" >/dev/null ;;
esac

# Leitura pública SOMENTE em publico/ (restrito/ e sistema/ seguem privados)
mc anonymous set none "$B" >/dev/null
mc anonymous set download "$B/publico" >/dev/null

# Usuário de serviço do WordPress: só este bucket, só ler/gravar/apagar objetos (nunca o root)
POLITICA="$(cat /politica.json)"
printf '%s\n' "${POLITICA//__BUCKET__/$PS_S3_BUCKET}" > /tmp/politica.json
mc admin policy create local portal-midia /tmp/politica.json >/dev/null
mc admin user add local "$PS_S3_CHAVE" "$PS_S3_SEGREDO" >/dev/null
mc admin policy attach local portal-midia --user "$PS_S3_CHAVE" >/dev/null 2>&1 || true

echo "Armazenamento pronto: bucket $PS_S3_BUCKET (público só em publico/)"
