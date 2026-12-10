#!/usr/bin/env bash
# Sobe a versão que acabou de chegar em /opt/vozesdotempo/app e confere se o site responde.
# Chamado pelo deploy (GitHub Actions), como deploy-vozesdotempo. Também serve para subir à mão.
# Só refaz o que mudou: a imagem de mídia e o setup rodam quando os arquivos deles mudam.
set -euo pipefail
cd "$(dirname "$0")/../.."
[[ -f .env ]] || bash deploy/dev/criar-env.sh

# Roda "$@" só se o conteúdo de <arquivos> mudou desde a última vez que deu certo
se_mudou() { # <nome> <arquivos...> -- <comando...>
  local nome=$1; shift; local arquivos=()
  while [[ $1 != -- ]]; do arquivos+=("$1"); shift; done; shift
  local marca=".deploy-$nome" hash; hash=$(cat "${arquivos[@]}" | sha256sum | cut -c1-64)
  if [[ -f $marca && $(cat "$marca") == "$hash" ]]; then echo "$nome: sem mudança"; return; fi
  "$@" && echo "$hash" > "$marca"
}

se_mudou midia docker/midia/* -- docker compose build midia
docker compose up -d --remove-orphans --scale setup=0
se_mudou setup .env docker/setup.sh docker-compose.yml -- docker compose run --rm setup

# O código do site é lido do disco a cada requisição; os trabalhadores ficam com o PHP carregado: reinicia
docker compose restart fila midia

echo "== Saúde"
url="https://dev.vozesdotempo.com.br/entrar/"
for _ in $(seq 1 30); do
  codigo=$(curl -s -o /dev/null -w '%{http_code}' --resolve "dev.vozesdotempo.com.br:443:127.0.0.1" "$url" || true)
  [[ $codigo == 200 ]] && { echo "site ok"; exit 0; }
  sleep 2
done
echo "::error::o site não respondeu (HTTP ${codigo:-sem resposta})"; docker compose ps; exit 1
