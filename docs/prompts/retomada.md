# Prompt de retomada: Portal Saberes (Vozes do Tempo)

Cole este texto no início de uma conversa nova.

---

Projeto: Portal Saberes / Vozes do Tempo, em `/home/soaresdev/Desktop/portal-saberes`. É uma rede WordPress Multisite por subdiretório com um site por povo: Xokleng, Kaingang e Guarani. O código fica no plugin `wp-plugin/portal-saberes-core` (regras, painel, HTTP, mídia) e no tema `wp-theme/portal-saberes` (apresentação). A arquitetura está descrita no `README.md` e em `docs/ARQUITETURA.md`.

## Como trabalhar
- **Código:** padrão de dev PHP sênior, com SOLID, arquitetura limpa e MVC. Tudo desacoplado, dinâmico e editável pelo painel do WordPress, sem texto editorial fixo no código.
- **Público:** quem gerencia o portal tem **pouca familiaridade digital e com WordPress**. As telas usam palavras do dia a dia, sem parênteses nem siglas, e mantêm título, frase, filtros e busca sempre no mesmo lugar.
- **Verificação:** conferir cada parte antes de entregar:
  - capturas no Chromium headless em 390px e 1440px;
  - teste de ponta a ponta;
  - console sem erros;
  - testes do projeto passando.
- **Respostas:** curtas, em português, no estilo da skill caveman.
- **Skills:** usar as skills quando forem citadas ou quando o pedido couber nelas:
  - `copywriting` para todo texto que o usuário final lê;
  - `frontend-impeccable` e `web-design-guidelines` para interface;
  - `emil-kowalski-motion` para animação;
  - `brainstorming` para pedidos abertos;
  - `ai-seo` para páginas públicas;
  - `conselho` para decisões caras;
  - `caveman` para economia de tokens.
- **Git e exclusões:** fazer commit só quando eu pedir, sempre num branch, nunca direto no `main`. Apagar qualquer coisa só com a minha permissão.

## Ambiente
- **Site:** http://192.168.100.6/, com as rotas `/xokleng/`, `/kaingang/` e `/guarani/`. O `.env` não vai para o git e guarda os segredos.
- **Docker:** usar `DOCKER_CONFIG=/tmp/claude-1000/s/884768728536/scratchpad/dockercfg` (se a pasta tiver sumido, criar outra com um `config.json` vazio).
- **WP-CLI:** `docker compose run --rm -T setup wp ...`.
- **Testes:**
  - `php wp-plugin/portal-saberes-core/tests/dominio.php`;
  - `antes `wp eval-file tests/fixtures-acesso.php` (depois rodar de novo com `remover`); PS_URL=http://192.168.100.6 PS_SENHA_TESTE=<do .env> PS_WP="docker compose run --rm -T setup wp" bash wp-plugin/portal-saberes-core/tests/acesso-http.sh`;
  - `PS_URL=http://192.168.100.6 bash wp-plugin/portal-saberes-core/tests/blindagem-http.sh` (também com as contas de teste criadas: sem saberes, a checagem dos selos falha);
  - `docker compose exec -T wordpress php /var/www/html/wp-content/plugins/portal-saberes-core/tests/segredos.php` (precisa da libsodium, que o PHP do host não tem);
  - `php …/tests/arquivos.php`, `formularios.php`, `apresentacao.php`;
  - antivírus: precisa das contas de teste (`tests/contas-teste.php`), que devem ser apagadas depois;
  - `PS_URL=http://192.168.100.6 PS_SAIDA=<pasta> node wp-plugin/portal-saberes-core/tests/navegador.mjs` (capturas em 390px e 1440px e erros do console).
- **Mídia:** fica num armazenamento S3/MinIO, com pastas por povo e por nível de acesso.

## Decisões já tomadas
- **Visual do painel (conselho, opção B):** o tema completo vale só nas telas do portal. O resto do wp-admin recebe no máximo cores, fonte e logo. Nenhum CSS mira classes de plugins de terceiros. O colaborador vê só o que precisa, por perfil e menu.
- **Cabeçalho padrão:** `Admin/Cabecalho.php` e `assets/admin/cabecalho.js`. A ordem do menu fica em `Admin/MenuDoPortal.php`.
- **Fontes:** servidas pelo próprio site (`assets/fonts` e `assets/css/fontes.css`) e pré-carregadas com `Portal::fontes()`. Sem Google Fonts.
- **Telas de confirmação:** usam um recibo de uso único (`ControladorConta::urlConfirmacao` e `confirmacaoPedida`).
- **Página inicial:** CSS e JS em `assets/capa.css`, `capa-base.js` e `capa-pintura.js`; os dados do servidor vão num bloco JSON (`HomeViewModel::dadosDaCena`); a versão dos arquivos sai de `Recurso::url`.
- **Cache:** fontes e CSS ou JS com versão no endereço ficam 1 ano no navegador; imagens, 7 dias (`docker/htaccess-multisite`). Esse arquivo é montado no contêiner: editar sem trocar o arquivo (nada de `sed -i`) ou reiniciar o `wordpress`.
- **Configuração em dois níveis:** cada site ajusta o seu em Configurações → Povo deste site (`Admin/TenantSettings`, regras em `Domain/ConfiguracaoPovo`). O administrador da rede ajusta tudo em Rede → Portal Saberes (`Admin/ConfiguracaoRedePagina`, regras em `Domain/ConfiguracaoRede`), com as abas Povos, Tipos de link, Acesso e segurança (inclui sessão e senha), Envio de arquivos, Pedidos e privacidade e E-mail. `config/portal.php` é o padrão; o que a rede grava fica na opção `ps_rede` (`Infrastructure/RedeRepository`) e cada aba pode voltar ao padrão.
- **Sessão e senha:** `Domain/PoliticaSessao` (tempo de sessão, "Manter conectado", senha mínima nunca abaixo de 10, validade do link de nova senha), aplicada por `Infrastructure/SessaoSegura`.
- **Pedidos e privacidade:** `Domain/PoliticaPedidos` (limite por hora e prazo de guarda). `Infrastructure/LimpezaPedidos` roda uma vez por dia, agendada só no site principal, e apaga apenas pedidos atendidos ou recusados mais antigos que o prazo.
- **E-mail:** `Infrastructure/ServidorEmail` usa o servidor da aba E-mail. Usuário exige conexão protegida, servidor e senha. O botão de teste tem intervalo de 30 segundos e o erro detalhado vai só para o log.
- **Senhas pela tela:** senha do e-mail e chave e segredo do armazenamento (aba Armazenamento) vão cifradas com XChaCha20-Poly1305 (`Infrastructure/Segredos/Cifra`) para a opção da rede `ps_segredos` (`CofreSegredos`). A chave fica só no `.env` (`PS_CHAVE_CRIPTO`); sem ela a tela só mostra a situação. A tela vale primeiro, o `.env` é a alternativa. Os valores nunca voltam para a tela nem para a devolução de erro. Regra de troca em `Domain/AlteracaoSegredo`: vazio mantém, "Não informar" apaga. Chave e segredo do armazenamento são testados no serviço antes de gravar.
- **Regenerar segredos:** `bash scripts/regenerar-segredos.sh` troca as 8 chaves de sessão do WordPress e `PS_CHAVE_CRIPTO`, guarda cópia `.env.copia-*` (ignorada pelo git), recria o wordpress e roda `wp portal segredos recifrar` com `PS_CHAVE_CRIPTO_ANTIGA`. Recusa nova troca se a anterior não terminou. Não mexe em senha de banco nem do armazenamento. `PS_ARQUIVO_ENV` aponta outro arquivo.
- **Site de cada povo:** saberes por página, e-mail de contato da curadoria (aparece no rodapé, protegido contra robôs, em `parts/rodape-contato.php`) e avisos por e-mail ligáveis, com até 5 e-mails extras.
- **Ambiente do site:** o serviço `wordpress` do `docker-compose.yml` recebe só as variáveis que o código lê (sem `env_file`). Senhas root do banco e do MinIO, senha inicial do admin e senha de teste não chegam ao site. Variável nova lida pelo código precisa entrar nessa lista. O `setup` continua com o `.env` inteiro.
- **Saúde do portal:** `Infrastructure/SaudePortal` em Ferramentas → Saúde do site: chave de cifra, senhas ilegíveis, e-mail, limpeza agendada, senhas de serviço fracas (`Domain/SenhaFraca`) ou administrativas chegando ao site.
- **Registro de alterações:** Rede → Portal Saberes → Registro de alterações. As telas avisam `RegistroAlteracoes::avisar(area, acao, campos)`; a tabela `ps_registro` (esquema v3) guarda quem, quando, onde e os nomes dos campos (senha só como "trocada/apagada"), por 365 dias, limpa junto da limpeza diária. Salvar sem mudança não registra.
- **CSP:** `Domain/PoliticaConteudo` + `Seguranca/PoliticaDeConteudo`, só nas páginas públicas. Modo na aba Acesso: "Só relatar" (padrão) ou "Bloquear". Scripts só do site, nonce por requisição para os scripts embutidos do WordPress, YouTube sem rastreio, mídia do armazenamento. Relatórios em `/wp-json/portal-saberes/v1/csp` (8 KB, 20 por hora por conexão) vão para o log. Testado em "Bloquear" sem quebrar nada. Sem script embutido no tema (`assets/js-ativo.js`). Gravatar desligado (`Seguranca/SemGravatar`).
- **Textos do tema:** páginas do acervo e página não encontrada editáveis no Personalizar (`ConteudoPadrao::CHAVES_ACERVO` e `CHAVES_404`, variação por povo em `POR_POVO`). Ficaram fixos de propósito: links de pular para o conteúdo, mensagens da conta, dica do álbum e aviso de povo não configurado.
- **Fuso horário:** UTC-3 (`America/Sao_Paulo`) em todos os sites. O `docker/setup.sh` aplica `PS_FUSO` (padrão horário de Brasília) e sites novos herdam o fuso do site principal (`Infrastructure/FusoDaRede`). O banco grava em UTC; a tela converte.
- **Envio:** limites em `Domain/Arquivo/PoliticaEnvio`, sempre abaixo do teto do código; imagem fica sempre ligada.
- **Formulários do painel:** campo padrão `Apresentacao/CampoPainel` (rótulo, "Não informar", dica com exemplo, erro), seletor próprio (`seletor.js`), validação igual no navegador e no servidor (`Regra`). Placeholder sempre "Informe…" e o exemplo vai na dica.
- **Avisos:** o de sucesso aparece uma vez e some sozinho (`Admin/AvisosDoPainel`, `assets/admin/aviso.js`); o parâmetro sai do endereço ao abrir a tela.
- **Acesso:** os padrões provisórios ficam em `Domain/AccessPolicy` até a coordenação decidir.
- **Telas próprias do painel em MVC:** o controlador (`Admin/EditorConteudo`, `Admin/AreasDoAcervo`) só confere permissão e prepara os dados; o HTML fica em `views/admin/editor/`, `views/admin/areas/`, com partes comuns em `views/admin/_trilha.php` e `views/admin/_excluir.php`, desenhadas por `Apresentacao/Visao::mostrar`. A barra do editor de texto é `Apresentacao/BarraEditorTexto`. Para conferir uma refatoração de tela: comparar o HTML de antes e depois, ignorando só o espaço entre tags.
- **Saúde do site:** também confere se o antivírus responde (`SaudePortal::testarAntivirus`, espera de 5 segundos). Sem antivírus, nenhum envio é aceito.
- **Tabelas no celular:** o WordPress põe a 2ª coluna ao lado da caixa de marcar; quando a coluna principal não é a 2ª (áreas, com a capa antes), ajustar no CSS da tela. Tabelas sem botão de abrir a linha (registro) mostram as outras colunas sempre, com o nome da coluna antes.

## Pendências
- **CSP:** depois de alguns dias sem anotações `[portal-saberes] csp:` no log, passar a aba Acesso para "Bloquear".
- **Senha do banco:** a Saúde do site aponta menos de 16 caracteres no ambiente local.
- **Cópias do .env:** `scripts/regenerar-segredos.sh` deixou `.env.copia-*` na raiz (ignoradas pelo git); apagar quando não forem mais úteis.
1. Fazer a parte técnica da opção B:
   - perfil "colaborador" com o mínimo de permissões e um menu enxuto;
   - telas do portal sem avisos de plugins nem a barra do WordPress para quem não é administrador;
   - auditoria do `painel.css`;
   - teste com plugins comuns (e-mail, backup, segurança) numa cópia do site.
2. Trocar a imagem do MinIO: a oficial não é mais publicada e um clone novo não consegue baixá-la. Avisar também da variável `PS_MINIO_KMS_CHAVE`, que está vazia.
3. Fazer a página própria de um saber (`/acervo/<item>/`).
4. Informar um servidor de e-mail real na aba E-mail da rede (a tela já existe) e testar a recuperação de senha de ponta a ponta.
5. Trocar as senhas fracas do admin e do banco, que estão acessíveis pela rede.
6. Separar a tela de formulários (`Admin/FormulariosPagina`) em controlador e visão, como o editor e as áreas.
