#!/usr/bin/env sh
# Gera os pacotes instaláveis em dist/ (não versionados):
#   dist/portal-saberes-core.zip  → Rede → Plugins → Adicionar → Enviar (ativar na rede)
#   dist/portal-saberes.zip       → Rede → Temas → Adicionar → Enviar (ativar na rede e em cada site)
# Uso: sh scripts/empacotar.sh
set -eu
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$RAIZ/dist"
mkdir -p "$DIST"
rm -f "$DIST/portal-saberes-core.zip" "$DIST/portal-saberes.zip"

# Plugin sem testes; tema sem arquivos de sistema
( cd "$RAIZ/wp-plugin" && zip -qr "$DIST/portal-saberes-core.zip" portal-saberes-core -x '*/tests/*' '*.DS_Store' )
( cd "$RAIZ/wp-theme"  && zip -qr "$DIST/portal-saberes.zip" portal-saberes -x '*.DS_Store' )

ls -lh "$DIST"
