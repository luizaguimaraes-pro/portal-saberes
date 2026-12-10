#!/usr/bin/env bash
# Cria o .env do ambiente DEV no servidor, com senhas e chaves aleatórias geradas ali mesmo.
# Roda uma vez, como deploy-vozesdotempo, dentro de /opt/vozesdotempo/app. Não sobrescreve um .env existente.
# Os segredos nunca saem do servidor nem aparecem na tela.
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -e .env ]] && { echo ".env já existe: nada a fazer."; exit 0; }

aleatorio() { openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c "${1:-32}"; }
umask 077
cp .env.example .env

definir() { # <chave> <valor>: troca a linha da chave (ou acrescenta), sem interpretar o valor
  local tmp; tmp=$(mktemp)
  awk -v k="$1" -v v="$2" 'BEGIN{FS=OFS="="} $1==k{print k"="v; f=1; next} {print} END{if(!f) print k"="v}' .env > "$tmp"
  mv "$tmp" .env
}

definir COMPOSE_PROJECT_NAME vozesdotempo
definir PS_AMBIENTE staging
definir PS_DEBUG 0
definir PS_DOMINIO dev.vozesdotempo.com.br
definir PS_PROTOCOLO https
definir PS_PORTA 127.0.0.1:8095
definir PS_MINIO_PORTA_API 127.0.0.1:9095
definir PS_MINIO_PORTA_CONSOLE 9096
definir PS_S3_BUCKET vozesdotempo-dev
definir PS_S3_ENDPOINT_PUBLICO https://midia.dev.vozesdotempo.com.br
definir PS_ADMIN_USUARIO admin-vozesdotempo
definir PS_DB_SENHA "$(aleatorio 40)"
definir PS_DB_SENHA_ROOT "$(aleatorio 40)"
definir PS_ADMIN_SENHA "$(aleatorio 24)"
definir PS_SENHA_TESTE "$(aleatorio 24)"
definir PS_MINIO_SENHA_ROOT "$(aleatorio 40)"
definir PS_MINIO_KMS_CHAVE "ps-kms-1:$(openssl rand -base64 32)"
definir PS_S3_CHAVE "wp-$(aleatorio 16)"
definir PS_S3_SEGREDO "$(aleatorio 40)"

# Chaves de sessão do WordPress e a chave que cifra as senhas guardadas pela tela
PS_ARQUIVO_ENV="$PWD/.env" bash scripts/regenerar-segredos.sh --sim --sem-reiniciar >/dev/null

chmod 600 .env
echo ".env criado. A senha do administrador está em PS_ADMIN_SENHA (leia no servidor; não compartilhe)."
