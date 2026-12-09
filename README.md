# Vozes do Tempo

Rede de acervos digitais dos povos indígenas de Santa Catarina. Cada povo tem o seu site, com curadoria própria:
`/xokleng/`, `/kaingang/` e `/guarani/`. O portal comum fica em `/`.

WordPress Multisite por subdiretório. O domínio fica no plugin e a apresentação no tema.

| Pasta | O que é |
|---|---|
| `wp-plugin/portal-saberes-core/` | Domínio: povos, áreas, acervo, controle de acesso, telas de conta. Fachada única: `PortalSaberes\Portal` |
| `wp-theme/portal-saberes/` | Apresentação: capa (pintura em aquarela), páginas `/saberes/<área>/`, telas `/entrar/`, `/sair/`, senha |
| `docker/` + `docker-compose.yml` | Ambiente local (WordPress + MariaDB + MinIO para mídia + setup idempotente) |
| `docs/` | `ARQUITETURA.md` (decisões e estado) e `prompts/` (prompts de design usados) |
| `scripts/` | Utilitários (`empacotar.sh`) |

## Rodar localmente

```sh
cp .env.example .env          # ajuste domínio e senhas (comentários no arquivo)
docker compose up -d
docker compose run --rm setup # instala a rede, ativa plugin e tema, cria os sites dos povos
```

Abra `http://<PS_DOMINIO>/`. Para trocar de domínio, edite o `.env` e rode o setup de novo: ele migra o banco.

## Testes

```sh
php wp-plugin/portal-saberes-core/tests/dominio.php              # regras puras, sem WordPress

docker compose run --rm -T setup wp eval-file wp-content/plugins/portal-saberes-core/tests/fixtures-acesso.php
PS_URL=http://<PS_DOMINIO> PS_WP="docker compose run --rm -T setup wp" \
  bash wp-plugin/portal-saberes-core/tests/acesso-http.sh         # acesso, entrar, sair, senha (HTTP)
docker compose run --rm -T setup wp eval-file wp-content/plugins/portal-saberes-core/tests/midia-integracao.php \
  --url=http://<PS_DOMINIO>/xokleng/                               # mídia no armazenamento (S3/MinIO)
```

Os dados de teste só servem para ambiente local. Para remover: `... fixtures-acesso.php remover`.

## Mídia

Fotos, vídeos e documentos ficam no armazenamento S3 (MinIO no ambiente local). A estrutura das pastas está em `docs/ARQUITETURA.md` §2.3.
`wp portal midia status --rede` mostra a situação. O console do MinIO responde em `http://127.0.0.1:9001`, só nesta máquina.

## Publicar

```sh
sh scripts/empacotar.sh       # gera dist/portal-saberes-core.zip e dist/portal-saberes.zip
```

Instale pelo painel da rede. Plugin: ativar na rede. Tema: ativar na rede e em cada site.
Antes, confira o checklist de produção no fim do `.env.example`.

## Histórico

O protótipo estático original (HTML puro, antes do WordPress) está no commit `562a9cb`.
