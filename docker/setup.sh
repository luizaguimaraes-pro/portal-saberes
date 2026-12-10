#!/bin/sh
# Prepara a rede Vozes do Tempo. Idempotente: pode rodar quantas vezes quiser.
# Tudo vem do .env (PS_*). Com argumentos, executa o comando wp-cli informado em vez do setup:
#   docker compose run --rm setup 'wp site list'
set -e

if [ "$#" -gt 0 ]; then
  exec sh -c "$*"
fi

until [ -f /var/www/html/wp-config.php ]; do sleep 2; done
URL="${PS_PROTOCOLO}://${PS_DOMINIO}"
FUSO="${PS_FUSO:-America/Sao_Paulo}"   # horário de Brasília (UTC-3); vale para datas no site e no painel

# Troca de domínio (ex.: de vozesdotempo.localhost para o IP da rede local ou o domínio real).
# A rede é localizada pelo domínio gravado no banco, então ele é atualizado antes de carregar o WordPress.
PREFIXO="$(wp config get table_prefix 2>/dev/null || echo wp_)"
ANTIGO="$(wp db query "SELECT domain FROM ${PREFIXO}site WHERE id = 1" --skip-column-names 2>/dev/null || true)"
if [ -n "$ANTIGO" ] && [ "$ANTIGO" != "$PS_DOMINIO" ]; then
  echo "Domínio: $ANTIGO → $PS_DOMINIO"
  wp db query "UPDATE ${PREFIXO}site SET domain = '$PS_DOMINIO' WHERE domain = '$ANTIGO'; UPDATE ${PREFIXO}blogs SET domain = '$PS_DOMINIO' WHERE domain = '$ANTIGO';"
  wp search-replace "$ANTIGO" "$PS_DOMINIO" --all-tables --network --skip-columns=guid --report-changed-only --url="$URL/"
  wp cache flush --url="$URL/" >/dev/null 2>&1 || true
fi

if ! wp core is-installed 2>/dev/null; then
  wp core multisite-install --skip-config --skip-email \
    --url="$URL" --title="$PS_TITULO_REDE" \
    --admin_user="$PS_ADMIN_USUARIO" --admin_password="$PS_ADMIN_SENHA" --admin_email="$PS_ADMIN_EMAIL"
fi

wp theme enable portal-saberes --network
wp plugin is-active portal-saberes-core --network || wp plugin activate portal-saberes-core --network
wp theme activate portal-saberes
[ "$(wp option get timezone_string --url="$URL/" 2>/dev/null)" = "$FUSO" ] || wp option update timezone_string "$FUSO" --url="$URL/"

# Um site por povo (rota /<povo>/). O povo define dados iniciais via plugin.
for POVO in ${PS_POVOS:-xokleng kaingang guarani}; do
  wp site list --field=path | grep -qx "/$POVO/" || wp site create --slug="$POVO" --porcelain
  SITE="$URL/$POVO/"
  wp theme activate portal-saberes --url="$SITE"
  [ "$(wp option get timezone_string --url="$SITE" 2>/dev/null)" = "$FUSO" ] || wp option update timezone_string "$FUSO" --url="$SITE"
  [ "$(wp option get ps_povo --url="$SITE" 2>/dev/null)" = "$POVO" ] || wp option update ps_povo "$POVO" --url="$SITE"
  wp rewrite structure "/%postname%/" --url="$SITE" --quiet
done

# Mídia no armazenamento S3 (se configurado): acervo-base para a Biblioteca de Mídia e reenvio do que ficou no disco
if [ -n "${PS_S3_BUCKET:-}" ]; then
  wp portal midia importar --rede --url="$URL/"
  wp portal midia sincronizar --rede --url="$URL/"
fi

echo "Rede pronta em $URL/"
