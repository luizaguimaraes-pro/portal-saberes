#!/usr/bin/env sh
# Gera os modelos de tradução (.pot) do plugin e do tema, a partir dos textos envolvidos em __(), _e(), _n()...
#   wp-plugin/portal-saberes-core/languages/portal-saberes-core.pot  (domínio portal-saberes-core)
#   wp-theme/portal-saberes/languages/portal-saberes.pot             (domínio portal-saberes)
# Quem traduz abre o .pot no Poedit e salva <domínio>-<idioma>.po/.mo na mesma pasta (ex.: portal-saberes-core-gn.mo).
# Uso (com o docker compose no ar): sh scripts/i18n.sh
set -eu
cd "$(dirname "$0")/.."
# O container não escreve na pasta do projeto: gera em /tmp lá dentro e copia pela saída padrão
gerar() { # $1 pasta no container, $2 domínio, $3 arquivo no projeto
  docker compose run --rm -T --entrypoint sh setup -c \
    "wp i18n make-pot $1 /tmp/m.pot --domain=$2 --exclude=tests,assets/fonts,languages --skip-js --quiet --headers='{\"Report-Msgid-Bugs-To\":\"\"}' 1>&2 && cat /tmp/m.pot" > "$3.tmp" 2>/dev/null
  mv "$3.tmp" "$3"
  echo "$3: $(grep -c '^msgid ' "$3") textos"
}
gerar wp-content/plugins/portal-saberes-core portal-saberes-core wp-plugin/portal-saberes-core/languages/portal-saberes-core.pot
gerar wp-content/themes/portal-saberes portal-saberes wp-theme/portal-saberes/languages/portal-saberes.pot
