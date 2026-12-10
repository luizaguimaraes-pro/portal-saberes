---
title: Deploy do DEV só refaz o que mudou e reinicia os trabalhadores; nada de limpar imagens no servidor compartilhado
author: Prodevrafaelsoares
date: 2026-12-10
branch: docs/learning-deploy
cost: { minutes: 1, tokens: 2274 }
id: l-5e718f05
scope: repo
status: active
src: agent
touches:
  - deploy/dev/aplicar.sh
  - ".github/workflows/ci.yml"
  - ".github/workflows/deploy-dev.yml"
---

## Decided
- O deploy só refaz o que mudou (imagem de mídia e setup, por hash dos arquivos deles) e não repete o CI, porque a main só recebe PR validado. Leva ~1 min em vez de ~10.
- fila e midia são reiniciados a cada deploy: guardam o PHP carregado e não veem o código novo sozinhos.

## Tried and ruled out
- docker image prune no fim do deploy: levava minutos no servidor compartilhado e apagava imagens soltas de outros projetos.

## Watch out
- dorny/paths-filter em PR precisa de pull-requests: read no job.
- Trocar o nome do projeto no código não muda o texto já gravado no banco: rodar wp search-replace --network no ambiente.

In the code:
- deploy/dev/aplicar.sh, .github/workflows/ci.yml, .github/workflows/deploy-dev.yml
