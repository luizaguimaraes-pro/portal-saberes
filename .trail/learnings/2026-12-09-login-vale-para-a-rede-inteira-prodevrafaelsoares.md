---
title: Login vale para a rede inteira; a permissão é de cada povo
author: Prodevrafaelsoares
date: 2026-12-09
branch: feat/rede-acesso-midia
cost: { minutes: 135, tokens: 1806732 }
id: l-20ffc0a0
scope: repo
status: active
src: agent
touches:
  - wp-plugin/portal-saberes-core/src/Domain/AccessPolicy.php
  - wp-plugin/portal-saberes-core/src/Infrastructure/TenantRepository.php
  - wp-plugin/portal-saberes-core/src/Http/EstadoConta.php
  - wp-plugin/portal-saberes-core/src/Http/LoginController.php
  - wp-plugin/portal-saberes-core/src/Plugin.php
  - wp-plugin/portal-saberes-core/src/Portal.php
  - wp-theme/portal-saberes/parts/conta/resultado.php
  - wp-plugin/portal-saberes-core/tests/fixtures-acesso.php
  - wp-plugin/portal-saberes-core/tests/contas-teste.php
  - docs/CONTAS-TESTE.md
---

## Decided
Uma sessão só para todas as aldeias (multisite em subdiretório, cookie com caminho `/`). Autenticação é da rede; autorização é por povo (membro do site). Quem entra num povo do qual não faz parte vê na hora a tela "fora do povo", com links para os povos dela, em vez de descobrir o bloqueio só no conteúdo.
O freio de senha fica no filtro `authenticate` do WordPress, com um contador só (espaço "login") para todas as portas: /entrar/, wp-login.php, XML-RPC e REST. Errar por uma porta bloqueia as outras. Quem conta erro e zera ao acertar é o FreioLogin; o LoginController só consulta antes (para a mensagem com Retry-After) e traduz o erro do freio em 429.
O botão com o nome da pessoa no topo da capa abre um menu com: nome e papel neste povo (ou o aviso "você não faz parte deste povo"), os povos da conta com "você está aqui", atalhos do painel só para quem edita (colaboração, curadoria, administração), "Sair" e "Sair de todos os aparelhos". A pessoa escolheu os quatro blocos.
- Envio de material: só quem entrou e é membro do povo (ou curador). Pedido de alta resolução: qualquer pessoa. Tudo vira rascunho para a curadoria.
- O navegador confere extensão, tamanho e os primeiros bytes só para poupar espera; a decisão é do servidor (estrutura completa, varredura de conteúdo, PDF, ClamAV, recodificação de imagem).
- Na tela de envio, os arquivos são o passo 1: um vídeo de 1 GB sobe enquanto a pessoa preenche o resto. O formulário leva só os códigos (arquivos[]).
- Links de envio/pedido deixaram de ser Google Forms: apontam para /enviar/ e /pedir-material/ do povo.
- Os campos do envio e do pedido são uma definição em JSON (etapas → campos), editada em Painel → Formulários. Há um modelo da rede (portal comum) e cada povo pode salvar a própria versão; quem não salvou segue o modelo. Editam administradores e a curadoria do povo.
- Campos essenciais (o código ou o banco dependem deles) têm trava: não saem, não mudam de tipo e não afrouxam os limites dos CHECK da tabela. Texto, dica, posição e as opções de finalidade são livres.
- Campos criados no painel recebem chave `c_*` gerada: nome livre no POST colide com variáveis de rota do WordPress (name, p, page…).
- Cada pedido/envio guarda um retrato das respostas com os rótulos do momento, porque a definição pode mudar depois.
- Conta que abre o painel de um site da rede onde não tem papel é levada ao painel do próprio povo, mas só se pertence a UM site. Com vários, fica o aviso padrão do multisite, que lista "Seus sites": escolher por ela poderia levar ao povo errado.
- Super admin e painel da rede ficam de fora.
- A blindagem é por origem, não por lista de plugins ruins: no site com o tema portal-saberes só ficam estilos e scripts do núcleo, do nosso tema e do nosso plugin; funções de plugins de fora ligadas a wp_head, wp_footer e wp_body_open saem (descobertas pelo arquivo onde foram escritas). O CSS de design do próprio WordPress (global-styles, biblioteca de blocos, emoji, CSS adicional) também sai, porque briga com o tema.
- No painel, só nas telas do acervo: saem os estilos de fora; scripts ficam, porque são função de outros plugins. O esquema de cores do usuário é fixado no padrão.
- Plugin que precisa continuar no site (SEO, estatísticas): filtro portal_saberes/plugins_permitidos ou constante PS_PLUGINS_PERMITIDOS.
- saber, memoria_raiz e pergunta não usam o editor de blocos: post-new/post.php redirecionam para admin.php?page=ps-editor, uma tela nossa, porque a usuária quer um editor autoral e com a identidade do portal.
- As meta boxes registradas (nível de acesso, mídia) são desenhadas dentro do nosso formulário e salvam sozinhas no save_post, para não duplicar a lógica de cada uma.
- No editor, arquivo só entra pelo envio seguro (quarentena + inspeção + ClamAV) via AnexoSeguro, nunca pela biblioteca de mídia direto.
- Os scripts de comportamento (formulario, envio, seletor, editor-texto) passaram do tema para assets/js do plugin, servidos por Portal::componente, porque o painel também precisa deles.
- Rascunho exige só o título, para ninguém perder trabalho pela metade. Publicar ou mandar para a curadoria exige texto e pelo menos uma área (quando o tipo tem áreas). A regra vale no navegador e no servidor.
- Os links de mídia (YouTube, PDF) têm regras no domínio. O quadro de mídia não grava um valor inválido e mantém o anterior, porque ele salva sozinho no save_post e não pode barrar o salvamento.
- Os quadros que se desenham sozinhos recebem do editor, por um filtro, os erros e o que foi digitado, para não depender da classe do editor.
- Textos da tela: diretos e sem descrever o que o servidor faz (nada de antivírus ou quarentena nas dicas), a pedido da usuária.
- A lógica e os componentes de formulário (lista de opções, "Não informar", alerta, campo desabilitado) ficam no plugin, servidos por Portal::componente. O tema configura cores, fontes e raio via add_theme_support('portal-saberes'). Pedido da usuária: plugin desacoplado na lógica e acoplado ao nosso tema só na configuração.
- Campo opcional = preencher ou marcar "Não informar". Marcado, o campo é desabilitado e não vai ao servidor; o servidor também ignora o valor se a caixa vier marcada. Vale para o envio e o pedido (campos do editor de formulários), o resumo e a mídia do editor do acervo. As telas de conta não têm campo opcional hoje.
- Ao editar um conteúdo já salvo, o campo vazio vem com "Não informar" marcado, para não cobrar quem só quer atualizar.
- Listagens do acervo em português pelo próprio plugin, só nessas telas. Edição rápida e edição em massa foram tiradas e bloqueadas no servidor, porque gravam sem a validação do editor.
- O tema não tem página própria para um saber. O endereço do saber passou a ser o cartão na página da área (/saberes/<área>/#<nome-do-saber>), trocado em post_type_link. Assim "Ver no site", cartões e busca apontam para o mesmo lugar, e o endereço antigo /acervo/<slug>/ redireciona (301).
- A prévia de rascunho ou pendente é a mesma página com ?previa=<UUID>. A chave é aleatória e guardada no saber, só vale para quem pode editar, e o endereço não expõe o id. A usuária pediu endereços sem número interno nem prefixo técnico.
- Rascunho pede só título. Os opcionais vazios não cobram "Não informar" no rascunho, mas o que foi escrito continua conferido.
- Checkbox e rádio têm um desenho único nos componentes do plugin, com a cor de destaque do tema. O painel não tem mais regra própria.
- Não há mais o cartão "Confira X campos": a usuária pediu só a marcação no campo e a rolagem até o primeiro erro. O aviso geral (#erro-geral) fica só para o que não é de um campo, como falha ao salvar ou sessão expirada. Os controladores usam falhaNosCampos() em vez de "Confira os campos marcados".
- A marcação de erro é uma só, nos componentes do plugin, para qualquer tipo de campo (texto, select próprio, editor de texto, área de arquivos, escolhas, chips).
- No editor do acervo, anexar arquivo é opcional (minimo 0 na configuração do envio). Os arquivos já anexados continuam valendo.

## Tried and ruled out
Separar a sessão por aldeia (cookie por caminho de site): obriga a entrar de novo em cada povo, quebra o painel da rede e o super admin, e não protege nada a mais, porque quem protege o conteúdo é a permissão por povo.
Contar só no LoginController: medido em 9/12/2026, 7 senhas erradas seguidas no wp-login.php, 7 numa única requisição XML-RPC (system.multicall) e 7 pela REST com senha de aplicativo passavam sem bloqueio, e nem somavam no contador do /entrar/.
Manter o botão levando direto à tela "Sair da sua conta?": a conta de outro povo não tinha como saber que estava fora do povo, nem como ir para o próprio acervo. Na capa com a pintura, o botão abria o painel "Área da comunidade"; esse painel virou um item do menu, para não perder o acesso.
- Mesclar o ajuste do povo com o modelo campo a campo: confuso de explicar e de validar. Ficou cópia inteira, com "voltar ao modelo da rede".
- Só reestilizar o Gutenberg: a usuária recusou (quer algo nosso). Ele também carrega estilos de plugins que a blindagem teria que perseguir.

## Watch out
O portal comum (site principal) não é de nenhum povo e as contas normalmente não são membros dele: o aviso só vale quando o site atual é um povo. Conta de teste cadastrada em outro site por sobra de teste manual faz os testes de acesso darem 200 onde deviam dar 403; o fixture agora limpa isso.

In the code: AccessPolicy::foraDoPovo (regra), LoginController::foraDoPovo (só em site de povo, POST → redirect → GET), TenantRepository::daPessoa (povos da conta), tela EstadoConta::FORA_DO_POVO, textos fora_* no ConteudoPadrao do tema. Testes: tests/dominio.php e tests/acesso-http.sh (seção "Sessão única na rede").
O filtro roda na prioridade 99, depois de o WordPress conferir a senha (20 e 30): numa prioridade mais baixa, wp_authenticate_username_password sobrescreve o WP_Error e o bloqueio some. Não chamar `falhou()` no controller: o `wp_login_failed` já conta, e seria erro em dobro. Os nomes de usuário vazam por /wp-json/wp/v2/users e ?author=N; a lista REST continua para quem tem `edit_posts`, porque o editor de blocos usa a lista de autores.

In the code: src/Seguranca/ (FreioLogin, PortasFechadas, SemEnumeracaoUsuarios, CabecalhosSeguranca), registrados em Plugin::boot com o mesmo LimiteTentativas do LoginController; docker/htaccess-multisite (xmlrpc, readme, tests/ e config/ do plugin, PHP em uploads, arquivos ocultos); DISALLOW_FILE_EDIT no docker-compose. Testes: seção "Segurança da instalação" em tests/acesso-http.sh.
A capa apaga o contorno de foco de tudo com !important; o menu precisa do próprio :focus-visible com !important. A capa também põe caixa alta e espaçamento no body; o menu volta ao normal. "Sair de todos os aparelhos" destrói todas as sessões da conta (WP_Session_Tokens::destroy_all) e mostra a tela saiu-todos.

In the code: parts/menu-conta.php, assets/menu-conta.css e menu-conta.js (tema); Portal::sessao/menuConta, Infrastructure/PapelAtual, TenantRepository::daPessoa (marca o povo atual), SairController::urlTodos (plugin). Testes: seção "Menu da conta" em tests/acesso-http.sh.
- O EICAR embutido num PDF/PNG válido NÃO é detectado pelo ClamAV (a assinatura de teste só vale no início do arquivo). Para testar o antivírus de ponta a ponta, chame ClamAv::examinar com o EICAR puro; pela API ele é barrado antes, pela assinatura binária.
- Rotas novas de tela exigem `wp rewrite flush` em cada site da rede, senão dão 404.

In the code: wp-plugin/portal-saberes-core/src/Domain/Arquivo/, src/Envio/, src/Http/EnvioArquivosRest.php, wp-theme/portal-saberes/assets/envio.js, parts/conta/enviar.php.
- Ler uma definição salva sempre revalida no domínio; inválida é ignorada (cai no modelo/fábrica) e vai para o error_log.
- finalidade deixou de ser ENUM (esquema v2): o banco só confere o formato do valor.

In the code: src/Domain/Formulario/ (Campo, Definicao, Esqueleto*, Trava), src/Infrastructure/DefinicaoRepository.php, src/Admin/FormulariosPagina.php, assets/admin/formularios.js, wp-theme/portal-saberes/parts/conta/formulario.php, tests/formularios.php.
- O gancho é admin_page_access_denied com prioridade 10, antes do aviso padrão do WordPress (_access_denied_splash, prioridade 99).

In the code: wp-plugin/portal-saberes-core/src/Http/PainelDoPovo.php, registrado em src/Plugin.php.
- Conteúdo com blocos perde o CSS da biblioteca de blocos no site: o visual do conteúdo é responsabilidade do tema.
- O CSS do painel usa classe dobrada em vez de !important; as fontes entram por @import dentro do nosso CSS, porque um estilo enfileirado de domínio externo seria barrado pela própria blindagem.

In the code: wp-plugin/portal-saberes-core/src/Apresentacao/, src/Admin/PainelVisual.php, assets/admin/painel.css, tests/blindagem-http.sh, tests/apresentacao.php.
- Conteúdo feito em blocos vira HTML simples ao salvar no editor novo (os comentários de bloco são removidos).
- O texto passa por wp_kses com lista fechada; um link sem http/https/mailto vira texto, porque o kses transformava javascript:x em um href relativo.
- O envio de arquivos no editor só funciona em site de povo (o portal comum não tem quarentena por povo).

In the code: src/Admin/EditorConteudo.php, src/Envio/SalvarConteudo.php (TAGS, limpar), src/Envio/AnexoSeguro.php, src/Domain/Conteudo/EdicaoConteudo.php, assets/js/editor-texto.js, assets/admin/editor.css, tests/blindagem-http.sh (telas novo/editar/excluir).
- O padrao de Regra roda entre barras no PHP ('/'.padrao.'/u') e com new RegExp no navegador, então toda barra no padrão precisa vir escapada (\/).
- No navegador, a checagem de publicação depende do botão clicado (name=acao). Um Enter sem clicar conta como publicar.

In the code: Domain/Conteudo/EdicaoConteudo.php (publica, validar), Domain/MidiaSaber.php (regras, validar, CAMPOS), filtro portal_saberes/devolucao_editor (EditorConteudo::telaEditar, views/admin/midia-meta-box.php), assets/js/editor-texto.js (regrasDePublicacao), tests/formularios.php.
- O nome da caixa é <campo>__nao=1 (Regra::RECUSA). Nas várias escolhas o nome vai sem [].
- painel.css estiliza todo checkbox com body.ps-painel.ps-painel. Os componentes usam :is(html, body.ps-painel.ps-painel) para ter o mesmo peso no site e no painel, e o campo desabilitado usa um peso maior que os campos do editor.
- O menu lateral e a barra do topo do WordPress continuam em inglês até instalar o idioma pt_BR. O plugin traduz só as telas do acervo.

In the code: Domain/Formulario/Regra.php (naoInformar, recusado, comNaoInformar), Apresentacao/NaoInformar.php, Apresentacao/Identidade.php, Admin/ListaDoAcervo.php, assets/css/componentes.css, assets/js/formulario.js (recusa, avisar), assets/js/seletor.js (data-lista, disabled), wp-theme functions.php (add_theme_support).
- O redirecionamento do endereço antigo roda depois da proteção de acesso (template_redirect 20) e não age quando ela respondeu 403. Antes ele passava por cima do "entrar" e do "sem acesso".
- Os filtros da listagem são trocados pelo script no fim da página. O <select> nativo tem a mesma medida do componente compacto para não piscar ao carregar.
- Teste HTTP que salva pelo editor manda todos os campos. Mandar o texto vazio apaga o conteúdo (aconteceu com o 124 e foi restaurado à mão).

In the code: Http/EnderecoDoSaber.php, Infrastructure/SaberRepository.php (ancora, previa), parts/saber/publicados.php, assets/css/componentes.css (checkbox/rádio, ajuda), Apresentacao/Ajuda.php, tests/acesso-http.sh (pg, pid).
- O Chrome sem janela não anima a rolagem suave. Para testar a rolagem, use --force-prefers-reduced-motion.
- tests/antivirus-http.sh conta na cota diária da conta de teste (MAX_DIA). Rodado muitas vezes no mesmo dia, falha com "não iniciou" (429). A saída é recuar o campo criado dos envios dessa conta, não mexer no código.

In the code: assets/js/formulario.js (irParaErro, psIrParaErro), Http/ControladorConta.php (falhaNosCampos), assets/css/componentes.css (erro e placeholder), assets/js/envio.js (cfg.minimo).

## Áreas do acervo com formulário próprio (2026-12-09)

### Decided
- O formulário do WordPress para criar áreas grava por AJAX sem passar pelas nossas regras, então ele fica escondido. No lugar entra o nosso formulário (o mesmo da tela de edição), com validação no servidor (EdicaoArea) e no navegador.
- Editar e excluir uma área acontecem na nossa tela oculta `admin.php?page=ps-area`: term.php redireciona para lá. A edição rápida fica bloqueada (403).
- Nome repetido na mesma área-mãe e endereço já usado viram erro no campo, nunca uma falha genérica.

### Watch out
- A capa pode ser um link ou o nome de um arquivo da carga inicial (capa-arqueologia.jpg). Por isso o campo é `type="text" inputmode="url"`, e não `type="url"`.
- A área inexistente responde 404 em `load-admin_page_ps-area`, antes de qualquer saída. Um wp_die dentro da tela responderia 200.
- tests/acesso-http.sh usa outro host por padrão. Rode com `PS_URL=http://192.168.3.202`.

In the code: src/Admin/AreasDoAcervo.php, src/Domain/Conteudo/EdicaoArea.php, assets/admin/areas.{css,js}

## Capa da área pela esteira segura, sem wp.media (2026-12-09)

### Decided
- A capa da área sobe pelo mesmo componente de envio do acervo (envio.js, com quarentena e ClamAV), configurado com `max: 1`, `campo: 'capa'` e só as extensões de imagem. O servidor confere o código (AnexoSeguro::conferir) e recusa o que não for imagem (ehImagem). Só então anexa e grava a URL no meta da área.
- O wp.media foi abandonado: ele aceita qualquer arquivo da biblioteca e não passa pelo antivírus.
- Com uma capa já salva, manter a imagem conta como campo preenchido (`EdicaoArea::de(..., $temCapa)`).

### Watch out
- Todo `<select>` dentro de `.lista-caixa` precisa do CSS nativo em componentes.css (`.lista-caixa:not(.compacta) > select:not(.lista-nativa)`). Sem ele, a página "pisca" sem estilo no F5 até o seletor.js rodar. Para conferir, tire os `<script>` da página e tire um print.
- Um código de envio só vale uma vez: depois de anexado, sai da quarentena.

In the code: src/Admin/AreasDoAcervo.php (camposCartao, gravar), assets/js/envio.js (cfg.max === 1 troca o arquivo; cfg.campo), assets/admin/areas.js

## Paginação da página da área e link do saber (2026-12-09)

### Decided
- A página da área pagina no servidor em `/saberes/<area>/pagina/<n>/`, com 9 saberes por página (Portal::POR_PAGINA). `/pagina/1/` redireciona com 301 para o endereço da área. Página que não existe, ou escrita como `02` ou `abc`, responde 404.
- O link de um saber (EnderecoDoSaber::url) aponta para a página em que o cartão aparece. A posição sai de SaberRepository::posicaoNaArea, que usa a mesma ordem da lista (data desc, id desc) e o mesmo filtro de acesso.
- No painel, a lista de áreas pagina pelo WordPress, com 10 por página por padrão; se a pessoa escolher outro número em "Opções da tela", vale a escolha dela.
- Criar área virou uma tela própria (`page=ps-area&acao=nova`), com as mesmas duas colunas da edição. Um formulário na coluna estreita da lista ficava espremido.

### Watch out
- Uma regra de rota nova só vale depois de apagar `rewrite_rules` em cada site da rede.

In the code: src/Domain/Paginacao.php, src/Http/Router.php (paginar, urlDaPagina), wp-theme parts/saber/publicados.php
