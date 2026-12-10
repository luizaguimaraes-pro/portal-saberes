---
title: "Visor de mídias: tela cheia vai no palco ou no reprodutor, e os links das mídias vencem em 15 minutos"
author: Prodevrafaelsoares
date: 2026-12-10
branch: feat/rede-acesso-midia
cost: { minutes: 58, tokens: 813428 }
id: l-7f89b4ef
scope: repo
status: active
src: agent
touches:
  - docker-compose.yml
  - docker/php-envio.ini
  - docs/ROTEIRO-USABILIDADE.md
  - scripts/i18n.sh
  - wp-plugin/portal-saberes-core/assets/admin/anexos-fila.js
  - wp-plugin/portal-saberes-core/assets/admin/editor.css
  - wp-plugin/portal-saberes-core/assets/admin/painel.css
  - wp-plugin/portal-saberes-core/assets/css/componentes.css
  - wp-plugin/portal-saberes-core/assets/js/como-fazer.js
  - wp-plugin/portal-saberes-core/assets/js/entradas.js
---

## Decided
- O visor de mídias é um componente só do portal, usado no editor e nos cards do site. Ele cria a própria janela (`<dialog>`) e o vídeo usa um reprodutor próprio com as cores do tema, não os controles do navegador.
- A tela cheia é pedida no palco (imagem/PDF) ou no próprio reprodutor (vídeo), nunca no `<dialog>`.
- Os links das mídias são assinados pelo armazenamento e vencem em 15 min. O visor renova antes dos 12 min e, se uma mídia falhar, renova e tenta de novo uma vez.
- Imagem e vídeo passam por uma tarefa "midia" da fila, que só o trabalhador isolado (serviço Docker "midia": sem internet, raiz só leitura, sem capacidades) pega. Ali ficam ffmpeg, exiftool e ImageMagick, que leem arquivo de terceiros.
- O original para download é limpo SEM recodificar: imagem pelo exiftool (mantém orientação e perfil de cor), vídeo por reempacotamento com cópia dos fluxos (sem metadados, sem trilhas de dados nem de horário, índice no começo). A qualidade é idêntica à enviada.
- O que aparece na tela é sempre uma versão recodificada: imagem WebP 2560 px e miniatura 480 px; vídeo H.264 1080p (HDR vira SDR) e capa JPEG. O usuário escolheu MP4 1080p em vez de HLS e original sem metadados (protege a localização das aldeias).
- A inspeção não regrava mais a imagem (antes era GD com qualidade 90, que derrubava a qualidade do original). Fora do trabalhador de mídia o WordPress não gera tamanhos nem "-scaled".
- Envio novo fica visível só para quem edita até as versões ficarem prontas. O acervo antigo enfileirado continua aparecendo como estava (não some do site durante o processamento em lote).
- Sem perda: o original anterior fica como "<nome>.ps-anterior" até o armazenamento confirmar o envio; a tarefa é idempotente e o esquema das versões (VersoesMidia::ESQUEMA) força refazer quando o processamento muda.
- O progresso do lote ("X de Y etapas") é contado no servidor, a partir da tarefa ativa mais antiga da fila; a página só desenha o que recebe. Assim recarregar a página não zera nada.
- O alerta aparece em todas as telas do painel para quem pode enviar arquivos, com CSS próprio que carrega as cores e fontes do tema (fora do acervo o painel.css não é carregado).
- O alerta entra logo depois das abas "Opções da tela"/"Ajuda" do WordPress, com clear: both; antes delas, as abas ficam penduradas na borda do card.
- Com "reduzir animações" ligado, o indicador de carregamento continua girando devagar (3s); só saem animações de enfeite. Ele mostra que há trabalho acontecendo.

## Tried and ruled out
- `requestFullscreen()` no `<dialog>` aberto com `showModal()`: o navegador recusa, e como a promessa era engolida o botão parecia não fazer nada.
- Esconder toda mídia não processada: com o acervo inteiro na fila, o site público ficaria sem mídias por quase uma hora.
- Recodificar o original para limpar metadados: perde qualidade; o pedido é o original em altíssima qualidade.
- Guardar o progresso na memória do JS: recarregar zerava tudo.
- animation: none em prefers-reduced-motion: o indicador ficava parado e parecia travado (no Linux, desligar animações do GNOME liga essa preferência no Chrome).

## Watch out
- Mídia que a pessoa não pode ver some da lista (o filtro de URL devolve false). Um card de conteúdo com acesso "povo" não mostra mídias para visitante anônimo: isso é o esperado, não um defeito.
- Esc com tela cheia ativa deve só sair da tela cheia; o evento `cancel` do dialog é barrado nesse caso.

In the code: wp-plugin/portal-saberes-core/assets/js/visor.js, assets/css/visor.css, src/Midia/MidiasDoConteudo.php (ação ajax ps_midia_links), wp-theme/portal-saberes/parts/saber/midias.php.
- A tabela da fila valida a chave por regex (ps_fila_chave). Um tipo novo precisa de migração nessa regra; o INSERT IGNORE do enfileirar transforma a recusa do banco em aviso, então a falha aparece só como "false".
- Mudou o processamento? Suba VersoesMidia::ESQUEMA e rode o comando de lote com --rede.

In the code: wp-plugin/portal-saberes-core/src/Midia/ProcessadorMidia.php, MidiaNaFila.php, VersoesDoAnexo.php; src/Domain/Midia/; src/Infrastructure/Midia/ (PreparoImagem, PreparoVideo, ExecucaoSegura); src/Infrastructure/Esquema.php (VERSAO 9); docker/midia/; serviço "midia" no docker-compose.yml; lote: docker compose run --rm --entrypoint wp setup portal midia processar --rede --url=$PS_DOMINIO.
- Consulta a cada 4s com recuo até 10s quando nada muda, 120s em repouso e nenhuma com a aba oculta; envio concluído acorda o alerta pelo evento ps:arquivos-enviados.

In the code:
- wp-plugin/portal-saberes-core/src/Infrastructure/FilaRepository.php (lote)
- wp-plugin/portal-saberes-core/src/Admin/ProcessamentoEmAndamento.php
- wp-plugin/portal-saberes-core/assets/admin/processamento.js, processamento.css
- wp-plugin/portal-saberes-core/assets/js/envio.js
