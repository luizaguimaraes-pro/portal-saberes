# Arquitetura — Portal de Saberes

Documento de consulta da equipe. Reúne os requisitos levantados, o que o sistema já faz, o que falta e as decisões ainda em aberto.

> Última atualização: 08/12/2026

---

## 1. Requisitos do projeto

### 1.1 Povos contemplados
- Laklãnõ/Xokleng
- Kaingang
- Guarani

Cada povo tem uma **equipe local** que define e valida os conteúdos do seu espaço.

### 1.2 Tipos de conteúdo
- Vídeos, de preferência links já publicados no YouTube
- Imagens e fotografias
- Textos e documentos (PDF, DOC)
- Outros formatos que as equipes identificarem depois

Os conteúdos são organizados **por povo** e **por perfil de acesso**.

### 1.3 Controle de acesso
Níveis previstos:
- Conteúdo de um povo específico
- Conteúdo para determinados grupos ou usuários
- Conteúdo para professores indígenas
- Conteúdo de acesso amplo

Cada usuário tem permissões que definem o que pode ver e usar. **A estrutura de perfis, grupos e permissões ainda será definida.**

### 1.4 Facilidade de uso
O público inclui pessoas pouco familiarizadas com ferramentas digitais. A interface precisa ser simples para:
entrar no sistema, fazer login, localizar conteúdos, inserir e publicar vídeos, imagens e documentos, organizar materiais e realizar atividades no ambiente pedagógico.

Capacitação prevista (formato a avaliar): vídeos tutoriais, manuais simplificados, treinamentos com as equipes e possíveis visitas presenciais.

### 1.5 Línguas indígenas
A interface pode ser oferecida na língua de cada povo. Em estudo:
- quais línguas;
- como traduzir interface e conteúdos;
- se o usuário escolhe o idioma ou se ele vem do povo/perfil;
- quem traduz e valida.

---

## 2. Estado atual do sistema

Tema WordPress em `wp-theme/portal-saberes/`, organizado em camadas (Clean Architecture leve, MVC):

```
src/
  Domain/           Regras puras, sem WordPress
    YouTubeId.php     extrai o ID de vídeo de URL ou ID
    AreasSaber.php    as 10 áreas e seus subtópicos
    MidiaSaber.php    chaves de meta de mídia
  Infrastructure/   Integração com o WordPress
    ContentTypes.php  CPT saber, CPT memoria_raiz, taxonomia area_saber, status arquivo_morto
    ThemeActivation.php  papéis e termos criados ao ativar o tema
    SaberRepository.php  consulta de saberes publicados (Model)
  Http/Router.php   rotas /saberes/<área>/, /quem-somos/, /noticias/; Raiz exige login
  Admin/MediaMetaBox.php  campos YouTube, PDF e formato no painel (Controller)
  Registrable.php   interface comum dos módulos
  Theme.php         ponto de montagem: liga os módulos
views/              templates de saída
```

Para adicionar um recurso: crie uma classe que implementa `Registrable` e inclua em `Theme.php`.

### Onde cada conteúdo da página inicial é editado

| Conteúdo | Painel do WordPress | Código |
|---|---|---|
| Títulos e textos da capa, rodapé | Aparência → Personalizar → Página inicial | `Admin/HomeCustomizer` |
| Menus do topo e do rodapé | Aparência → Menus | `HomeRepository::menu` |
| Cards das 10 áreas (nome, descrição, rótulo, capa) | Saberes → Áreas de Saberes | `Admin/AreaSaberFields`, `HomeRepository::areas` |
| Perguntas frequentes | Perguntas (FAQ) | CPT `pergunta` |
| Painéis que abrem ao clicar na pintura | Painéis da pintura (6 fixos, um por ponto) | CPT `painel_cena`, `Admin/PainelMetaBox`, `PainelRepository` |

A posição da câmera de cada painel fica no código (`CAMERA` em `front-page.php`), porque depende da arte. Os valores padrão de tudo estão em `src/Domain/` e são iguais ao conteúdo original.

**Ambiente local:** `docker compose up -d`, depois acesse http://localhost:8080 (painel: `admin` / `admin`).

### Comparação com os requisitos

| Requisito | Situação atual | Lacuna |
|---|---|---|
| Três povos | Tema feito só para Xokleng (textos e capa fixos) | Não existe o conceito de "povo" |
| Vídeo do YouTube | ✅ Campo no painel | — |
| PDF | ✅ Campo de link | DOC só por link manual; sem envio direto no formulário |
| Imagens | Imagem destacada e editor padrão | Sem galeria dedicada |
| Acesso por perfil | Só público × logado (Raiz) | Faltam povo, grupo e professor |
| Curadoria | Papéis `colaborador_aldeia` e `curador_comunidade` | Não são separados por povo |
| Interface simples | Painel padrão do WordPress | Complexo demais para o público-alvo |
| Ambiente pedagógico | Não existe | Escopo a definir |
| Línguas indígenas | Só português | Tudo a definir |

---

## 2.1 Infraestrutura e configuração (implementado)

**Rede:** WordPress Multisite por subdiretório em `vozesdotempo.com.br`. O site principal é o portal comum; `/xokleng/`, `/kaingang/` e `/guarani/` são os sites de cada povo (tenant = opção `ps_povo` do site).

**Camadas:**
- Plugin `portal-saberes-core` (domínio): `Domain/` (objetos puros), `Infrastructure/` (repositórios, CPTs, seed, Config), `Admin/` (controllers + `views/admin`), `Http/`. A fachada `PortalSaberes\Portal` é o único contrato com o tema.
- Tema `portal-saberes` (apresentação): `HomeViewModel`, `HomeCustomizer` e textos padrão em `ConteudoPadrao`.

**Onde fica cada configuração (nada em texto bruto no código):**

| O quê | Onde | Quem edita |
|---|---|---|
| Domínio, protocolo, porta, banco, admin, povos da rede, debug | `.env` (modelo em `.env.example`, fora do git) | Infra |
| Constantes do Multisite | `docker-compose.yml` → `WORDPRESS_CONFIG_EXTRA` (lê o `.env`) | Infra |
| Povos conhecidos (nome, língua, pintura) e links padrão | `wp-plugin/portal-saberes-core/config/portal.php`, extensível pelo filtro `portal_saberes/config` | Dev |
| Tipos de link (rótulo e descrição) | `config/portal.php` → `tipos_link` | Dev |
| Povo do site, nome exibido, links próprios | Painel → Configurações → Povo deste site (opções `ps_povo`, `ps_povo_nome`, `ps_links`) | Admin do site |
| Textos da página inicial | Aparência → Personalizar → Página inicial | Admin do site |
| Menus | Aparência → Menus. Sem menu, o rodapé usa os links do povo | Admin do site |

| Acervo-base herdado do portal anterior (álbuns, vídeos, listas, mapa, notícias) | `wp-plugin/portal-saberes-core/data/acervo/<povo>.json` (caminho filtrável por `portal_saberes/acervo_arquivo`) | Dev / curadoria |
| Grafismo decorativo das páginas internas | `wp-theme/portal-saberes/assets/grafismo.svg` (genérico; trocar por um grafismo aprovado pela comunidade) | Design + comunidade |

**Páginas internas** (`/saberes/<área>/`, `/quem-somos/`, `/noticias/`):
- O HTML é gerado no servidor: `SaberViewModel` (tema) chama a fachada, e `template-saber.php` + `parts/saber/*.php` só exibem. O JS só cuida da gaveta do menu no celular, de folhear os álbuns e do lightbox.
- Título e menu vêm dos termos `area_saber`; o resumo vem do acervo-base e, sem ele, da descrição do termo; os itens publicados vêm do CPT `saber`.
- Um povo sem acervo-base mostra o estado vazio.

Um link do site tem prioridade sobre o padrão da configuração. Um link vazio não aparece: some do rodapé, o botão da Área da comunidade não é exibido e a pergunta frequente que depende dele não é criada.

**Capa com pintura (Xokleng):** há duas cenas separadas no `front-page.php`.
- `#cena-svg` (horizontal, câmera com zoom) para desktop e tablet deitado.
- `#cena-vertical` (céu → copa → chão → raiz, composta com recortes da mesma aquarela) para celular e tablet em pé, pela media query `(max-width: 767px), (max-width: 1024px) and (orientation: portrait)`.

Os pontos das duas cenas usam o mesmo `data-ponto` e o mesmo `abrirPainel`. Os rótulos vêm dos títulos dos Painéis da pintura. Prompt em `docs/prompts/cena-vertical.md`.

**Acesso pela rede local:** `PS_DOMINIO` = IP da máquina (hoje 192.168.100.6). O `setup.sh` migra o domínio no banco quando ele muda.

**Subir localmente:** `cp .env.example .env`, depois `docker compose up -d` e `docker compose run --rm setup`. O setup é idempotente.

## 2.2 Controle de acesso e entrada (implementado em 2026-12-08)

| Peça | Onde | O que faz |
|---|---|---|
| `NivelAcesso` | plugin `Domain/` | `publico`, `povo`, `professores`. Valor desconhecido nunca abre mais que o padrão |
| `AccessPolicy` | plugin `Domain/` | Regra única de quem vê o quê (puro PHP, testado em `tests/dominio.php`) |
| `CredenciaisLogin` | plugin `Domain/` | Regras e mensagens da validação; o JS recebe as mesmas por `data-regras` |
| `AccessGuard` | plugin `Http/` | Aplica a regra em listagens, busca, feeds, REST (lista e item), oEmbed e página do conteúdo |
| `LoginController` | plugin `Http/` | `/entrar/`: nonce, campo-armadilha, limite de tentativas, `wp_signon`, redirecionamento só para o próprio domínio |
| `SairController` | plugin `Http/` | `/sair/`: link com nonce sai direto; sem nonce (link velho) pede confirmação; depois "Você saiu" |
| `RecuperarSenhaController` | plugin `Http/` | `/recuperar-senha/`: mesma resposta exista ou não a conta; limite próprio; e-mail em português |
| `NovaSenhaController` | plugin `Http/` | `/nova-senha/`: chave do e-mail vai para cookie HttpOnly e sai da URL; regras em `Domain/NovaSenha` |
| `WpLoginRedirect` | plugin `Http/` | GET no `wp-login.php` (entrar, sair, senha) vai para a tela equivalente; POST clássico segue como saída de emergência |
| `AcessoMetaBox` | plugin `Admin/` | Campo "Quem pode ver" + coluna na listagem; valor fora da lista é recusado |
| `template-conta.php` + `parts/conta/` | tema | Todas as telas de conta; validação no navegador em `assets/conta.js` com as regras do servidor; textos em Personalizar → Página de entrada |

Padrões adotados (decisões 1–3 da seção 4 ainda abertas, fáceis de trocar em `AccessPolicy`):
- o povo do usuário = os sites da rede em que ele é membro;
- professor (papel `professor_indigena`) vê só o conteúdo do próprio povo;
- a curadoria (quem edita conteúdo de outros) vê tudo do seu site;
- grupos ficam para uma fase 2 (novo `case` em `NivelAcesso` + regra na política).

Padrão por tipo em `config/portal.php → acesso`: `saber` público, `memoria_raiz` só o povo. Limite de tentativas no `.env`.
Testes: `php tests/dominio.php` (domínio) e `tests/acesso-http.sh` (HTTP, depois de `tests/fixtures-acesso.php`).

## 2.3 Armazenamento de mídia (implementado em 2026-12-08)

Toda mídia de conteúdo fica num bucket S3: MinIO no ambiente local; em produção, qualquer serviço compatível (AWS S3, Cloudflare R2...).
Só a arte do tema (pintura, sprites, grafismo) continua dentro do tema.

```
<bucket>/
  publico/                    leitura anônima (a única pasta aberta)
    rede/midia/<ano>/<mes>/…            portal comum
    povos/<povo>/midia/<ano>/<mes>/…    Biblioteca de Mídia do site do povo
    povos/<povo>/acervo/<área>/…        acervo-base importado (capas, imagens do site antigo)
  restrito/                   mesma estrutura; link assinado e temporário, só para quem pode ver
  sistema/                    privado (exportações e cópias de segurança: uso futuro)
```

| Peça | Onde | O que faz |
|---|---|---|
| `ChaveObjeto` | plugin `Domain/` | Fonte única da estrutura; valida cada segmento e recusa `..`. Nova área = um ponto de mudança |
| `Visibilidade` | plugin `Domain/` | Pública ou restrita, conforme o nível de acesso do conteúdo dono |
| `Armazenamento` | plugin `Domain/` | Porta (interface). Implementação: `Infrastructure/Armazenamento/S3Armazenamento` |
| `AssinaturaS3` | plugin `Infrastructure/` | AWS Signature V4 sem SDK; testada com os vetores oficiais da AWS |
| `OffloadMidia` | plugin `Midia/` | Envia original e tamanhos; reescreve URLs e srcset; reclassifica ao mudar o nível; apaga junto |
| `AcervoMidia` | plugin `Midia/` | Importa o acervo-base para a Biblioteca de Mídia (editável no painel) |
| `wp portal midia` | plugin `Midia/` | `status`, `sincronizar`, `importar` (com `--rede`) |
| `minio-init` | `docker/` | Bucket, versionamento (30 dias), leitura pública só em `publico/`, usuário de serviço com política mínima |

Segurança:
- o WordPress usa um usuário próprio, restrito ao bucket;
- o root do MinIO fica só no `minio-init`;
- o console do MinIO responde só em `127.0.0.1`;
- os links restritos expiram (`PS_S3_LINK_MINUTOS`).

A cópia local continua como cópia de trabalho do WordPress (editor de imagem, novos tamanhos). Se um envio falhar, o arquivo segue servido do disco até rodar `sincronizar`.
Sementes do acervo: `wp-plugin/portal-saberes-core/data/midia/`.
Teste: `tests/midia-integracao.php`.

## 3. Arquitetura proposta

### 3.1 Povo como dimensão central
- Taxonomia `povo` (xokleng, kaingang, guarani) aplicada a todos os conteúdos.
- Meta de usuário `povo` (um ou mais).
- Rotas por povo, por exemplo `/xokleng/saberes/arte/`.
- Textos e capa de cada povo vêm de configuração, não ficam no código.

### 3.2 Controle de acesso
Uma regra única no domínio decide quem vê o quê, testável sem WordPress:

```
AccessPolicy::podeVer(Usuario, Conteudo): bool
```

Cada conteúdo recebe um **nível de acesso**:

| Nível | Quem vê |
|---|---|
| `publico` | Qualquer pessoa |
| `povo` | Usuários logados do mesmo povo |
| `professores` | Professores indígenas (do povo ou de todos, a definir) |
| `grupo` | Membros de grupos específicos |

A regra é aplicada em todos os pontos de saída: listagens (`pre_get_posts`), página do conteúdo (`template_redirect`), busca e REST API. Nenhum template filtra por conta própria.

Papéis por povo: `colaborador`, `curador` e `professor`, combinados com a meta `povo`. Assim, um curador Kaingang só publica conteúdo Kaingang.

### 3.3 Interface simplificada
- Formulário próprio de envio no site ("Enviar saber"), com poucos campos: título, povo (preenchido pelo perfil), área, arquivo ou link, nível de acesso.
- Envio direto de foto, PDF e DOC, sem passar pela biblioteca de mídia.
- Painel do WordPress reduzido para colaboradores (menus desnecessários ocultos).
- Botões grandes, ícones com texto e passos curtos, para quem tem pouca familiaridade digital.

### 3.4 Línguas
- Textos da interface em arquivos de tradução (`.po`/`.mo`), um por língua.
- Conteúdos traduzidos com um plugin multilíngue gratuito (por exemplo Polylang), ou com campos de tradução próprios.
- Idioma padrão vem do povo do usuário, com opção de troca manual.
- O fluxo de tradução e validação fica com as equipes de cada povo.

### 3.5 Ambiente pedagógico
Precisa de definição de escopo. Opções:
1. Só material didático: um nível de acesso `professores` mais uma área "Pedagógico". Não exige nada novo.
2. Atividades com entrega e acompanhamento: plugin de cursos (por exemplo Tutor LMS, que tem versão gratuita).

Recomendação: começar pela opção 1 e só avançar se as equipes pedirem atividades interativas.

---

## 4. Decisões em aberto

| # | Decisão | Responsável |
|---|---|---|
| 1 | Estrutura final de perfis, grupos e permissões | Coordenação e equipes locais |
| 2 | Professor vê conteúdo só do próprio povo ou de todos? | Coordenação |
| 3 | Um usuário pode pertencer a mais de um povo? | Coordenação |
| 4 | Lista definitiva de formatos de conteúdo | Equipes locais |
| 5 | O que é o "ambiente pedagógico" (material ou atividades) | Coordenação e professores |
| 6 | Línguas, responsáveis pela tradução e regra de escolha de idioma | Equipes locais |
| 7 | Formato da capacitação e das visitas presenciais | Coordenação |
| 8 | Identidade visual: uma capa comum ou uma por povo? | Coordenação e equipes locais |

---

## 5. Ordem sugerida de implementação

1. Taxonomia `povo` e remoção dos textos fixos da capa.
2. Níveis de acesso e `AccessPolicy` (depende da decisão 1, mas pode começar com os quatro níveis acima).
3. Formulário simplificado de envio.
4. Painel reduzido para colaboradores.
5. Estrutura de tradução da interface.
6. Ambiente pedagógico, conforme a decisão 5.
