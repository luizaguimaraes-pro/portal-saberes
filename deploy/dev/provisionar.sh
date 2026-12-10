#!/usr/bin/env bash
# Prepara o servidor para o Vozes do Tempo (ambiente DEV). Roda UMA vez, por quem tem sudo:
#   sudo bash deploy/dev/provisionar.sh <arquivo .pub da chave de deploy>
# Idempotente: rodar de novo não muda o que já está certo.
#   - grupo vozesdotempo e usuário deploy-vozesdotempo (sem senha: só entra por chave; grupo docker)
#   - pasta /opt/vozesdotempo (do grupo; quem é do grupo pode ler e operar)
#   - Apache: dev.vozesdotempo.com.br e midia.dev.vozesdotempo.com.br, com HTTPS do Let's Encrypt
set -euo pipefail

GRUPO=vozesdotempo
USUARIO=deploy-vozesdotempo
PASTA=/opt/vozesdotempo
SITE=dev.vozesdotempo.com.br
MIDIA=midia.dev.vozesdotempo.com.br
MEMBROS=(soares)   # pessoas da equipe que entram no grupo do projeto

[[ $EUID -eq 0 ]] || { echo "Rode com sudo." >&2; exit 1; }
CHAVE=${1:-}
[[ -f "$CHAVE" ]] && grep -qE '^ssh-(ed25519|rsa) ' "$CHAVE" || { echo "Informe o arquivo .pub da chave de deploy." >&2; exit 1; }
AQUI=$(cd "$(dirname "$0")" && pwd)

echo "== Grupo e usuário"
getent group "$GRUPO" >/dev/null || groupadd "$GRUPO"
id "$USUARIO" &>/dev/null || useradd --create-home --shell /bin/bash --gid "$GRUPO" "$USUARIO"
usermod --append --groups docker "$USUARIO"
passwd --lock "$USUARIO" >/dev/null           # sem senha: só chave SSH
for m in "${MEMBROS[@]}"; do usermod --append --groups "$GRUPO" "$m"; done

echo "== Chave de deploy"
install -d -m 700 -o "$USUARIO" -g "$GRUPO" "/home/$USUARIO/.ssh"
install -m 600 -o "$USUARIO" -g "$GRUPO" "$CHAVE" "/home/$USUARIO/.ssh/authorized_keys"

echo "== Pasta do projeto"
install -d -m 2770 -o "$USUARIO" -g "$GRUPO" "$PASTA" "$PASTA/app"

echo "== Apache"
a2enmod -q proxy proxy_http headers rewrite ssl >/dev/null
install -m 644 "$AQUI/apache-$SITE.conf" "/etc/apache2/sites-available/$SITE.conf"
a2ensite -q "$SITE" >/dev/null
apache2ctl configtest
systemctl reload apache2

echo "== HTTPS"
dominios=()
for d in "$SITE" "$MIDIA"; do
  if getent ahostsv4 "$d" | grep -q "$(curl -4 -s https://ifconfig.me || true)"; then dominios+=(-d "$d")
  else echo "   $d ainda não aponta para este servidor: fica sem HTTPS por enquanto (rode de novo depois)."; fi
done
if (( ${#dominios[@]} )); then
  certbot --apache --non-interactive --redirect --keep-until-expiring --cert-name "$SITE" "${dominios[@]}"
fi

echo "Pronto. Usuário $USUARIO, grupo $GRUPO, pasta $PASTA."
