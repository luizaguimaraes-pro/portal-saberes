---
title: "Deploy do DEV vai por rsync atrás do Apache do servidor, e a regra de camadas aceita tradução e leitura de arquivo no domínio"
author: Prodevrafaelsoares
date: 2026-12-10
branch: ci/deploy-dev
cost: { minutes: 9, tokens: 98033 }
id: l-6cccfc5a
scope: repo
status: active
src: agent
touches:
  - ".github/workflows/ci.yml"
  - ".github/workflows/deploy-dev.yml"
  - deploy/dev/apache-dev.vozesdotempo.com.br.conf
  - deploy/dev/aplicar.sh
  - deploy/dev/criar-env.sh
  - deploy/dev/provisionar.sh
  - deploy/dev/rsync-ignorar
  - scripts/ci/checar-camadas.sh
  - wp-plugin/portal-saberes-core/tests/acesso-http.sh
  - wp-plugin/portal-saberes-core/tests/antivirus-http.sh
---

## Decided
- O servidor compartilhado (84.247.172.245) já tem Apache nas portas 80/443 servindo outros projetos; o Vozes do Tempo entra como mais um vhost com proxy para portas em 127.0.0.1 (8095 site, 9095 mídia, 9096 console). Segue o padrão da máquina: um grupo e um usuário deploy-<projeto> por projeto.
- A mídia (MinIO) tem host próprio (midia.dev...) em vez de um caminho no host do site: o link assinado do S3 só vale no host em que foi assinado.
- Deploy por rsync do runner, sem credencial do GitHub no servidor; o .env do servidor nunca vai no rsync nem é apagado por ele, e é gerado lá mesmo com segredos aleatórios.
- PS_AMBIENTE=staging no DEV: o projeto só aceita local | staging | production.
- Regra de camadas do domínio: proíbe estado/ganchos do WordPress, outras camadas, gravação, rede, processo e banco; aceita __()/esc_*() e leitura do arquivo inspecionado, que o domínio já usa por decisão.

## Tried and ruled out
- Proibir qualquer função do WordPress e qualquer E/S no domínio: quebrava em dezenas de pontos legítimos (mensagens traduzidas, inspetores de arquivo).
- Regra Infrastructure não depende de Admin/Http: já há 3 usos hoje; ficou de fora para não nascer vermelha.

## Watch out
- O sudo do servidor exige senha: provisionar (usuário, grupo, Apache, certbot) é passo humano.
- No CI, gitleaks em container precisa de safe.directory; o teste tests/arquivos.php precisa de gd (por isso roda na imagem wordpress:php8.3-apache).

In the code:
- deploy/dev/ (provisionar.sh, criar-env.sh, aplicar.sh, rsync-ignorar, vhost do Apache)
- .github/workflows/ci.yml, .github/workflows/deploy-dev.yml
- scripts/ci/checar-camadas.sh
- Neste servidor os vhosts precisam ser declarados com o IP (<VirtualHost 84.247.172.245:80 *:80>): o Apache escolhe primeiro os sites com IP e o 000-default responde 421 a domínio desconhecido. Com só *:80 o site nunca é escolhido e o certbot falha com 421.

- deploy/dev/apache-dev.vozesdotempo.com.br.conf
