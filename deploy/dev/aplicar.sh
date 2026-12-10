#!/usr/bin/env bash
# Sobe a versão que acabou de chegar em /opt/vozesdotempo/app e confere se o site responde.
# Chamado pelo deploy (GitHub Actions), como deploy-vozesdotempo. Também serve para subir à mão.
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f .env ]] || bash deploy/dev/criar-env.sh

docker compose build --pull midia
docker compose up -d --remove-orphans --scale setup=0

# O setup é idempotente (instala, ativa plugin e tema, cria os sites dos povos); roda uma vez e sai
docker compose run --rm setup

echo "== Saúde"
# Página inicial e a tela de entrar do portal (o /wp-login.php redireciona para /entrar/)
url="https://dev.vozesdotempo.com.br/entrar/"
for _ in $(seq 1 30); do
  codigo=$(curl -s -o /dev/null -w '%{http_code}' --resolve "dev.vozesdotempo.com.br:443:127.0.0.1" "$url" || true)
  [[ $codigo == 200 ]] && { echo "site ok ($codigo)"; break; }
  sleep 5
done
[[ ${codigo:-} == 200 ]] || { echo "::error::o site não respondeu (HTTP ${codigo:-sem resposta})"; docker compose ps; exit 1; }

docker compose ps --format 'table {{.Service}}\t{{.State}}\t{{.Health}}'
docker image prune -f >/dev/null
