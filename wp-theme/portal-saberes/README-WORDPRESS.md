# Tema WordPress — Portal de Saberes Laklãnõ Xokleng

Este pacote (`portal-saberes-wordpress-theme.zip`) é um tema WordPress completo e pronto para instalação, baseado no documento **do desenho ao mapa do site** (Copa pública, Tronco como curadoria, Raiz privada e páginas internas em duas colunas da Ref. 3).

## Como instalar no WordPress

1. No painel do WordPress, acesse **Aparência → Temas → Adicionar novo → Enviar tema**.
2. Selecione o arquivo `portal-saberes-wordpress-theme.zip` e clique em **Instalar agora**.
3. Clique em **Ativar**.
4. Vá em **Configurações → Links permanentes** e clique em **Salvar alterações** uma vez (para ativar as rotas `/saberes/<topico>/`, `/quem-somos/` e `/noticias/`).

## O que o tema cria automaticamente ao ser ativado

- **Página inicial (Árvore 3D da Araucária)** (`front-page.php`): já entra automaticamente como capa do site.
- **Páginas internas em duas colunas** (`template-saber.php`): todas as 10 áreas da copa (`/saberes/arqueologia/`, `/saberes/arte/`, `/saberes/audiovisual/`, `/saberes/biblioteca/`, `/saberes/comida/`, `/saberes/cura/`, `/saberes/fotografias/`, `/saberes/linguas/`, `/saberes/mapa/`, `/saberes/sons/`), além de `/quem-somos/` e `/noticias/`.
- **Saberes (Copa)**: Custom Post Type `saber` + Taxonomia `area_saber` já populada com os 10 tópicos e subtópicos (*Artesanato, Desenhos, Danças, Livros, Trabalhos acadêmicos, Trabalhos escolares*), com campos de **YouTube**, **PDF** e **Formato** sem precisar de plugins pagos.
- **Tronco (Curadoria)**: papéis `Colaborador da Aldeia` (cria rascunhos e envia para revisão) e `Curador da Comunidade` (revisa e publica).
- **Raiz (Privado)** e **Arquivo morto**: Custom Post Type `memoria_raiz` acessível apenas para usuários logados, e status `Arquivo morto` visível apenas no painel de administradores.

## Como adicionar novos conteúdos (ex.: PDFs da Biblioteca)

1. No painel, vá em **Saberes (Copa) → Adicionar novo saber**.
2. Preencha título, texto, imagem destacada e marque a área em **Áreas de Saberes** (ex.: *Biblioteca → Livros*).
3. No bloco **Mídia do Saber**, cole o link do PDF (enviado em **Mídia → Adicionar nova**) ou o link do YouTube.
4. Envie para revisão ou publique — o item aparecerá automaticamente no topo da respectiva seção.


## Versão 2 (landing em aquarela)

- `front-page.php` agora é a nova landing em aquarela (arquivo único, sem plugins). A página anterior (araucária) ficou guardada em `front-page-v1.php`: para voltar a ela, renomeie os arquivos.
- O botão **Entrar** aponta para o login do WordPress (`wp_login_url()`); os cartões e rodapé apontam para `/saberes/<tópico>/`, `/quem-somos/` e `/noticias/`.
- Responsivo: celular, tablet e desktop (testado em 390, 768 e 1440 px de largura). Navegadores: Chrome, Edge, Safari 15+ e Firefox atuais; há alternativas para navegadores sem container queries ou sem backdrop-filter, e a página fica visível sem JavaScript.
- Imagens do cenário em `assets/cenario-aquarela-*.webp`.
