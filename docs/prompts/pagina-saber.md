# Prompt: página interna de saber (`/saberes/<área>/`, `/quem-somos/`, `/noticias/`)

> Skills: `brainstorming` → `frontend-impeccable` → `emil-kowalski-motion` → `copywriting` → `ai-seo` → `web-design-guidelines` (auditoria final) · `caveman` na comunicação.
> Arquitetura: SOLID, Clean Architecture e MVC. O plugin `portal-saberes-core` é o domínio e a fachada `PortalSaberes\Portal` é o único contrato; o tema só apresenta.

## Papel
Engenheiro PHP sênior e designer de interface. Leve a página interna ao mesmo nível editorial da capa do povo e do portal comum, sem quebrar nenhuma rota.

## Contexto (estado atual)
- `template-saber.php` entrega um `<body>` vazio. `assets/pagina-saber.js` monta **toda** a página no cliente a partir de `assets/portal-dados.js`.
- `portal-dados.js` é estático e só do Xokleng, com os formulários fixos no código. O site Kaingang e o Guarani exibiriam conteúdo Xokleng.
- O visual tem "cara de IA": barra lateral vermelha, pílulas, cards arredondados, uma fonte só. Além disso, a barra lateral é cortada em 900px de altura.
- Sem HTML no servidor: nada é indexado, nada funciona sem JS, sem meta description e sem JSON-LD.

## Objetivo
1. **Dados fora do JS:** o conteúdo-base do acervo vira dado do plugin, por povo (`wp-plugin/portal-saberes-core/data/acervo/<povo>.json`), com o caminho filtrável. Um povo sem arquivo continua funcionando.
2. **Fonte de verdade editável primeiro:**
   - título da área: termo `area_saber`; resumo: acervo-base e, sem ele, a descrição do termo;
   - menu de seções: termos e subtermos;
   - links: `Povo::links` (envio, solicitação, portal anterior);
   - itens publicados: CPT `saber`.
3. **Renderização no servidor (MVC):**
   - `SaberViewModel` (tema) monta tudo a partir da fachada;
   - `template-saber.php` + `parts/saber/*.php` só fazem `foreach` e `esc_*`;
   - abas viram links `?sub=` renderizados no servidor, sem depender de JS.
4. **JS como melhoria progressiva:** gaveta do menu no celular, folhear álbum e lightbox. Ligado ao HTML existente, sem `innerHTML` com dados.

## Direção visual (igual à capa e ao portal comum)
- **Tipografia e cores:** Newsreader (títulos) + Manrope (texto); papel `#FAF8F3`, tinta `#181613`, urucum `#B83E22`. Fios de 1px no lugar de caixas, cantos de 2 a 4px, numeração 01, 02…
- **Cabeçalho:** fio inferior, com a marca do povo, "← Voltar à capa" e o botão Menu (só no celular).
- **Índice lateral fixo** "Seções": lista numerada separada por fios, item atual com barra urucum e `aria-current`, subtópicos recuados. No celular vira gaveta com foco preso e `Esc`.
- **Cabeçalho da página:** trilha (Capa / Saberes / Área), etiqueta com traço, H1 serifado grande, resumo com até 60ch e marcadores em texto separados por "·" (sem pílulas).
- **Blocos:** rótulo pequeno + H2 serifado. Fotos emolduradas com legenda embaixo (nada de texto sobre a foto). Listas como linhas editoriais com fio. Vídeo 16:9 com título embaixo.
- **Mapa:** `figure` com fio e `figcaption`; aldeias numeradas em duas colunas com fios.
- **Colaboração:** faixa escura como a do portal comum, com botão primário urucum e secundário em contorno. Botão sem link não aparece.
- **Estado vazio** (povo sem acervo) escrito com cuidado: explica e convida a enviar material.

## Identidade indígena (sem perder o acabamento editorial)
- Faixa de grafismo genérica (zigue-zague com losangos) em `assets/grafismo.svg`, aplicada como máscara de uma cor: urucum no claro, ocre no escuro. O arquivo pode ser trocado por um grafismo aprovado pela comunidade.
- Grão de papel discreto; faixa escura em jenipapo `#1E2B2A`.
- Capa da área emoldurada no cabeçalho, com legenda embaixo.

## Movimento (Emil Kowalski)
- Entrada em sequência (opacidade + 10px, 60ms por item, até cerca de 8 itens).
- Hover do índice com sublinhado que cresce; seta anda 3px; `:active` com `scale(.97)` em botões.
- Gaveta: 240ms abrindo e 180ms fechando, `cubic-bezier(.23,1,.32,1)`.
- Lightbox: fade + `scale(.98→1)`.
- Hover só em `(hover:hover)`; `prefers-reduced-motion` remove deslocamentos.

## Texto (copywriting)
- Botões com verbo: "Enviar material ao acervo", "Pedir arquivo em alta resolução".
- Estado vazio: "Este acervo ainda está sendo organizado pela comunidade {povo}…".
- Nenhum fato novo sobre povos sem marcar para validação.

## SEO e IA
- Um `<title>` só ("Área · Marca do povo"), description vinda do resumo, canonical com `?sub` quando houver, OG.
- JSON-LD `@graph`: `CollectionPage` + `BreadcrumbList`; no mapa, `ItemList` de `Place` (aldeias); com vídeos, `VideoObject`.
- `<html lang="pt-BR">`; termos na língua indígena com `lang`.

## Aceite (verificar cada item)
- [ ] Todas as rotas `/saberes/*`, `/quem-somos/` e `/noticias/` dos 3 povos respondem 200, sem erro no console e sem aviso de PHP
- [ ] Sem JS: conteúdo, menu e abas legíveis e navegáveis
- [ ] Kaingang mostra o estado vazio e o seu próprio menu, sem conteúdo Xokleng
- [ ] Capturas em 1440 e 390px; Tab segue a ordem visual; foco visível; alvos de 44px
- [ ] Gaveta no celular (abre, `Esc` fecha, foco volta ao botão); álbum folheia; lightbox com teclado
- [ ] JSON-LD válido (`JSON.parse`) e coerente com o que está visível
- [ ] `portal-dados.js` removido; nenhum link de formulário fixo no tema
- [ ] `docs/ARQUITETURA.md` atualizado
