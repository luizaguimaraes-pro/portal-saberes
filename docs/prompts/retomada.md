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
- **Docker:** usar `DOCKER_CONFIG=/tmp/claude-1000/s/077324558359/scratchpad/dockercfg` (se a pasta tiver sumido, criar outra com um `config.json` vazio).
- **WP-CLI:** `docker compose run --rm -T setup wp ...`.
- **Testes:**
  - `php wp-plugin/portal-saberes-core/tests/dominio.php`;
  - `PS_URL=http://192.168.100.6 PS_SENHA_TESTE=<do .env> PS_WP="docker compose run --rm -T setup wp" bash wp-plugin/portal-saberes-core/tests/acesso-http.sh`;
  - `PS_URL=http://192.168.100.6 bash wp-plugin/portal-saberes-core/tests/blindagem-http.sh`.
- **Mídia:** fica num armazenamento S3/MinIO, com pastas por povo e por nível de acesso.

## Decisões já tomadas
- **Visual do painel (conselho, opção B):** o tema completo vale só nas telas do portal. O resto do wp-admin recebe no máximo cores, fonte e logo. Nenhum CSS mira classes de plugins de terceiros. O colaborador vê só o que precisa, por perfil e menu.
- **Cabeçalho padrão:** `Admin/Cabecalho.php` e `assets/admin/cabecalho.js`. A ordem do menu fica em `Admin/MenuDoPortal.php`.
- **Fontes:** servidas pelo próprio site (`assets/fonts` e `assets/css/fontes.css`) e pré-carregadas com `Portal::fontes()`. Sem Google Fonts.
- **Telas de confirmação:** usam um recibo de uso único (`ControladorConta::urlConfirmacao` e `confirmacaoPedida`).
- **Acesso:** os padrões provisórios ficam em `Domain/AccessPolicy` até a coordenação decidir.

## Pendências
1. Fazer a parte técnica da opção B:
   - perfil "colaborador" com o mínimo de permissões e um menu enxuto;
   - telas do portal sem avisos de plugins nem a barra do WordPress para quem não é administrador;
   - auditoria do `painel.css`;
   - teste com plugins comuns (e-mail, backup, segurança) numa cópia do site.
2. Recriar o script de regressão no navegador dentro do repositório, em `tests/`, porque o da pasta temporária sumiu.
3. Revisar os textos das telas de configuração do painel com a skill copywriting, sem termos entre parênteses.
4. Conferir o espaçamento das caixas de seleção em todas as tabelas, no celular e no desktop.
5. Trocar a imagem do MinIO: a oficial não é mais publicada e um clone novo não consegue baixá-la. Avisar também da variável `PS_MINIO_KMS_CHAVE`, que está vazia.
6. Fazer a página própria de um saber (`/acervo/<item>/`).
7. Configurar o envio de e-mail (SMTP) para a recuperação de senha.
8. Trocar as senhas fracas do admin e do banco, que estão acessíveis pela rede.
9. Remover os usuários e saberes de teste (`tests/fixtures-acesso.php remover`) e os arquivos do tema que nada usa (cerca de 2 MB).
10. Fazer commit do trabalho de 2026-12-09, que ainda não está no git, no branch `feat/rede-acesso-midia`.
