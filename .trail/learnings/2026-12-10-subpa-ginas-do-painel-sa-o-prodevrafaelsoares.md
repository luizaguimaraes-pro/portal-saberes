---
title: "Subpáginas do painel são reconhecidas pelo final do id da tela, porque o começo muda com o nome do menu"
author: Prodevrafaelsoares
date: 2026-12-10
branch: fix/estilo-registro
cost: { minutes: 1, tokens: 20129 }
id: l-569ee2e2
scope: repo
status: active
src: agent
touches:
  - wp-plugin/portal-saberes-core/src/Apresentacao/TelasDoAcervo.php
  - wp-plugin/portal-saberes-core/tests/apresentacao.php
---

## Decided
- Telas que ganham o visual do portal: subpáginas entram pelo final do id (ex.: "_page_ps-registro-network"), porque o WordPress monta o começo do id a partir do título do menu-pai.

## Tried and ruled out
- Guardar o id inteiro: quebrou quando o menu passou de "Portal Saberes" para "Vozes do Tempo", e a página de registro ficou sem estilo, sem nenhum erro.

## Watch out
- Página do painel sem estilo: confira primeiro se o id da tela está nas listas de telas do acervo, porque sem ele o painel.css não é carregado.

In the code: wp-plugin/portal-saberes-core/src/Apresentacao/TelasDoAcervo.php (PAGINAS, SUBPAGINAS), tests/apresentacao.php.
