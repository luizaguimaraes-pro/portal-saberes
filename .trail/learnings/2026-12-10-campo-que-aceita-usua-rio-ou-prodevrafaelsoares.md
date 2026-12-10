---
title: "Campo que aceita usuário ou e-mail só confere formato de e-mail quando há arroba, no navegador e no servidor"
author: Prodevrafaelsoares
date: 2026-12-10
branch: docs/learning-login
cost: { minutes: 1, tokens: 1621 }
id: l-753a28f3
scope: repo
status: active
src: agent
touches:
  - wp-plugin/portal-saberes-core/src/Domain/Identificador.php
  - wp-plugin/portal-saberes-core/assets/js/formulario.js
---

## Decided
- A regra do identificador de login manda ao navegador o padrão de e-mail com a marca emailSeArroba, because o validador do navegador aplica o campo email sempre; com a marca ele só confere quando o texto tem "@", igual ao servidor.

## Tried and ruled out
- Mandar só o padrão de e-mail: fails with o navegador recusando qualquer usuário sem "@" antes de enviar. O servidor aceitava, por isso o erro só aparecia no navegador.

## Watch out
- Testar login só por curl não pega esse erro, because a validação que recusava roda no navegador.

In the code:
- wp-plugin/portal-saberes-core/src/Domain/Identificador.php (regra)
- wp-plugin/portal-saberes-core/assets/js/formulario.js (validar)
