---
title: "Só a administração da rede escolhe o povo de um site, e cada povo tem um site só"
author: Prodevrafaelsoares
date: 2026-12-10
branch: feat/rede-acesso-midia
cost: { minutes: 67, tokens: 765180 }
id: l-f6b8107d
scope: repo
status: active
src: agent
touches:
  - wp-plugin/portal-saberes-core/src/Infrastructure/TenantRepository.php
  - wp-plugin/portal-saberes-core/views/admin/rede-configuracao.php
  - wp-plugin/portal-saberes-core/src/Infrastructure/PovoPorSite.php
  - wp-plugin/portal-saberes-core/src/Apresentacao/Entradas.php
  - wp-plugin/portal-saberes-core/assets/js/entradas.js
  - wp-plugin/portal-saberes-core/src/Domain/Arquivo/DocumentoOffice.php
  - wp-plugin/portal-saberes-core/tests/documentos-integracao.php
  - wp-plugin/portal-saberes-core/src/Infrastructure/PessoasRepository.php
  - wp-plugin/portal-saberes-core/src/Admin/PessoasPagina.php
  - wp-plugin/portal-saberes-core/views/admin/pessoas.php
---

## Decided
- Em rede, o administrador de um site (que tem manage_options) não troca mais o povo do próprio site. Antes, o admin do site Kaingang podia transformá-lo em Xokleng: o site assumia a identidade de outro povo e ganhava as áreas e perguntas dele (SiteSetup roda ao mudar ps_povo). Agora só quem tem manage_network_options escolhe; para os outros o campo aparece desabilitado e o servidor ignora o valor enviado.
- Cada povo tem um site só. O povo que já tem site aparece como "já tem site" na lista e o servidor recusa com o endereço do outro site.
- A aba Povos da rede mostra qual site usa o povo e o que ele trocou (nome, resumo, links), porque o valor do site vence o padrão da rede e antes isso não aparecia em lugar nenhum.
- Telas de configuração (povo e rede) seguem a regra de erro só no campo: sem aviso geral "Confira/Revise os campos".
To stop the page flashing on load, CampoPainel now prints `disabled` (and the `recusado` class) on its own when the field counts as refused. formulario.js only keeps that state in sync.
- The last upload chunk only queues the exam (202 "examinando"); the browser polls GET /portal/v1/envios/<codigo>. Attaching to a saber is also queued: the curator email only goes out when the last file of the material has been saved.
- Dedicated worker (Docker service "fila", bin/fila.php) with a heartbeat; WP-Cron takes over only if there's no heartbeat for 90 s. Queue in the database (ps_fila), not an external broker: nothing new to run, and the claim is atomic with UPDATE … LIMIT 1 plus a unique owner.
- Re-queuing an existing key (same file reserved for another saber) re-arms the job with the new data instead of being ignored.

## Watch out
- A recusa de "povo já tem site" vale só quando o povo muda. Se dois sites já dividissem um povo, travar o povo atual impediria salvar o resto da tela.

In the code: Admin/TenantSettings.php (escolhePovo, gravar), Infrastructure/TenantRepository.php (ocupados, sitesPorPovo), Domain/ConfiguracaoPovo::validar($povos, $ocupados), views/admin/rede-configuracao.php (quadro "Site deste povo"), tests/dominio.php.
- The "recusado" closure passed to CampoPainel must return true only for fields with naoInformar. On "Povo deste site", it used to return true for every empty field. The Povo select of a new site came out disabled and the network could not choose the povo.
- The .doc check reads the names in the OLE directory (via the FAT), never the raw bytes: the document text is UTF-16LE too, and the word "Macros" in the text looked like a macro.
- DOCX: the DDE code can come split across several w:instrText. Join the pieces from fldChar begin to separate/end before checking.
- A povo that left the network's list stays on the site: saving the rest of the screen cannot erase it (TenantRepository::salvar keeps the current one).

In the code: src/Apresentacao/CampoPainel.php (attrs, extras), src/Admin/TenantSettings.php (renderizar), src/Domain/Arquivo/DocumentoOffice.php (nomesOle, temCampoPerigoso), tests/povo-integracao.php.
- The wordpress:apache image stops with SIGWINCH, which PHP ignores: the worker needs stop_signal SIGTERM, or every stop waits 30 s and kills it mid-job.
- WORDPRESS_*_KEY/SALT set but empty become empty constants (getenv_docker): the site then uses the salts stored in the database. They have to be in the shared env block, otherwise the WP-CLI signs cookies with other keys and the HTTP tests fail with "hash ruim".
- When MySQL updates a row with the same values it counts 0 affected rows: don't use that to decide whether something "exists".
- Run integration tests with eval-file <path in the container>, never through stdin: __DIR__ breaks and the fixtures read as empty.
- The fila service must be stopped while tests/fila-integracao.php runs.

In the code: src/Infrastructure/FilaRepository.php, src/Fila/Trabalhador.php, src/Fila/FilaDoPortal.php, src/Envio/AnexosNaFila.php, bin/fila.php, docker-compose.yml (fila, quarentena-init, x-wp-env), tests/fila-integracao.php, tests/fila-concorrencia.sh

## Tried and ruled out
- Plain INSERT IGNORE when re-queuing: a file released by the all-or-nothing rollback could never be attached again (the stale job kept the old post).
