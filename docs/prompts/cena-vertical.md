# Prompt: cena vertical em aquarela (tablet em pé e celular)

> Skills: `brainstorming` → `frontend-impeccable` → `emil-kowalski-motion` → `web-design-guidelines` · `caveman` na comunicação.

## Contexto
- A capa Xokleng (`front-page.php`) tem uma cena horizontal: `#cena-svg`, com viewBox 1600×900 em modo `slice`, câmera com zoom e 8 pontos clicáveis (`.ponto-cena`) que abrem painéis (`abrirPainel`).
- No celular, o `slice` corta a pintura: sobra a araucária no meio, os pontos ficam fora da tela ou minúsculos, os chips em pílula cobrem o desenho e o painel abre dentro de um palco de 100svh.
- Não há como gerar uma pintura nova. A cena vertical é **composta com a própria aquarela** (`cenario-aquarela-3840.webp`), em recortes.

## Conceito
O modelo do projeto, de cima para baixo, como uma araucária:
1. **Céu:** nuvens e o sol. Ponto "Nossas lutas".
2. **Copa:** os saberes públicos, ou seja, os medalhões (anciãos, público, comida).
3. **Chão:** morro com o canto, flores, o cachorro (memórias), o porquinho e as ervas.
4. **Raiz:** área reservada da comunidade. Raízes em nanquim desenhadas ao rolar, e a chamada "Entrar".

## Regras
- **Separação total:** desktop e paisagem continuam com `#cena-svg`. A cena vertical (`#cena-vertical`, viewBox 720×2100) aparece só em `(max-width: 767px)` ou `(max-width: 1024px) and (orientation: portrait)`. É uma só media query, repetida em CSS e JS.
- **Recortes e vinhetas:**
  - recortes com `<svg viewBox>` aninhado (sem redimensionar o arquivo);
  - vinhetas com bordas de aquarela: máscara com `feTurbulence` + `feDisplacementMap`;
  - filtros com ids próprios (`v-…`), porque uma referência dentro de SVG com `display: none` não renderiza.
- **Pontos:**
  - os mesmos `data-ponto`, abrindo os mesmos painéis pelo mesmo `abrirPainel`, sem duplicar a lógica;
  - rótulo visível em cada ponto (no toque não existe hover), com o título vindo de `$ps_paineis` (editável no painel);
  - alvo de pelo menos 44px na tela.
- **Painel no vertical:** camada fixa em tela cheia (não dentro do palco). Não rolar até o topo ao abrir.
- **Topo:** título e subtítulo sobre o céu. Os chips em pílula somem no vertical (os rótulos da cena e o menu já cobrem os atalhos).

## Animações (Emil Kowalski: curtas, com propósito, interrompíveis)
- **Céu:** nuvens com deriva lenta, halo do sol pulsando, anel tracejado girando, pássaros batendo asas.
- **Copa:** grimpas de araucária caindo devagar.
- **Pontos:** anel pulsante; o rótulo entra com fade + 6px quando chega à tela (IntersectionObserver), escalonado.
- **Chão:** cachorro com ciclo de 4 quadros andando de um lado para o outro; porquinho com 2 quadros.
- **Raiz:** traço desenhado ao entrar na tela (`stroke-dashoffset`).
- **Paralaxe leve:** céu e sol a cerca de 0,12 da rolagem, com rAF só enquanto a cena está visível.
- **`prefers-reduced-motion`:** tudo parado, rótulos visíveis.
- **Desempenho:** as animações da cena horizontal param quando ela está oculta.

## Aceite
- [ ] Capturas em 390, 768 (em pé) e 1024 paisagem; o desktop em 1440 continua idêntico
- [ ] Os 8 pontos abrem o painel certo no vertical; `Esc` e "Voltar" fecham; sem rolagem para o topo
- [ ] Nenhum erro no console; Tab percorre os pontos com foco visível
- [ ] Movimento reduzido: sem animação
