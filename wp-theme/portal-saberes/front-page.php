<?php
if (!defined("ABSPATH")) exit;
$ps_theme = trailingslashit(get_template_directory_uri());
$ps_home = trailingslashit(home_url("/"));
if (!ps_tema_plugin_ativo()) {
  wp_die('Ative o plugin Portal Saberes — Core para exibir o portal.', 'Portal em manutenção', ['response' => 503]);
}
$ps = new PortalSaberesTema\HomeViewModel();
if (!$ps->povo()) {            // site principal da rede = portal comum com os povos
  get_template_part('parts/portal-comum', null, ['vm' => $ps]);
  return;
}
$ps_areas = $ps->areas();
$ps_paineis = $ps->paineis();
$ps_povo = $ps->povo();
$ps_titulo_pagina = $ps->texto('marca') . ' · ' . $ps->texto('hero_titulo');
$ps_descricao = 'Portal de saberes do povo ' . $ps_povo['nome'] . ': ' . implode(', ', array_map(static fn($a) => mb_strtolower($a['titulo']), $ps_areas)) . '.';
$ps_t = static fn(string $k): string => esc_html($ps->texto($k));
$ps_sessao = $ps->sessao();
$ps_link = static function (array $i): string {
  return 'href="' . esc_url($i['url']) . '"' . ($i['atual'] ? ' aria-current="page"' : '')
    . ($i['externo'] ? ' target="_blank" rel="noopener noreferrer"' : '');
};
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title><?php echo esc_html($ps_titulo_pagina); ?></title>
  <meta name="description"
    content="<?php echo esc_attr($ps_descricao); ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:title" content="<?php echo esc_attr($ps_titulo_pagina); ?>">
  <meta property="og:description"
    content="<?php echo esc_attr($ps_descricao); ?>">
  <meta property="og:image" content="<?php echo esc_url(get_theme_file_uri('assets/og-saberes.jpg')); ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" type="image/svg+xml"
    href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232F4A2C' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 22V7M12 15c-3 0-6-1.5-7-6M12 15c3 0 6-1.5 7-6M12 11c-2 0-3.5-1-4-4M12 11c2 0 3.5-1 4-4M3 9h4M17 9h4M6 7h4M14 7h4M10 5h4'/%3E%3C/svg%3E">

<?php if ($ps->temPintura()) : ?>
  <link rel="preload" as="image" href="<?php echo esc_url($ps_theme . 'assets/'); ?>cenario-aquarela-3840.webp" fetchpriority="high">
  <link rel="preload" as="image" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-1.webp">
  <link rel="preload" as="image" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-porco-1.webp">
<?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;1,6..72,500&display=swap">

  <?php if ($ps_sessao['logado']) : ?>
  <link rel="stylesheet" href="<?php echo esc_url($ps_theme . 'assets/menu-conta.css?v=' . filemtime(get_theme_file_path('assets/menu-conta.css'))); ?>">
  <script src="<?php echo esc_url($ps_theme . 'assets/menu-conta.js?v=' . filemtime(get_theme_file_path('assets/menu-conta.js'))); ?>" defer></script>
  <?php endif; ?>
  <style>
    :root {
      --papel: #FAF8F3;
      --papel-quente: #F4EFE6;
      --branco: #FFFFFF;
      --tinta: #181613;
      --grafite: #4A443C;
      --lapis: #26231E;
      --mata: #2F4A2C;
      --terra: #7A5232;
      --urucum: #B83E22;
      --urucum2: #D45234;
      --palha: #E9C46A;
      --sans: "Manrope", system-ui, -apple-system, sans-serif;
      --algodao: #FAF7F0;
      --forte: cubic-bezier(0.23, 1, 0.32, 1);
      --mola: cubic-bezier(0.32, 0.72, 0, 1);
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      -webkit-tap-highlight-color: transparent;
    }

    *:focus,
    *:focus-visible,
    svg:focus,
    svg *:focus,
    svg *:focus-visible {
      outline: none !important;
    }

    html {
      background: var(--papel);
      overflow-x: hidden;
      scroll-behavior: smooth;
    }

    body {
      background: var(--papel);
      color: var(--tinta);
      font-family: var(--sans);
      font-size: 16px;
      line-height: 24px;
      font-weight: 400;
      -webkit-font-smoothing: antialiased;
      overflow-x: clip;
    }

    a {
      color: inherit;
      text-decoration: none;
    }

    .texto-corrido a {
      text-decoration: underline;
      text-underline-offset: 4px;
    }

    h1,
    h2,
    h3 {
      font-weight: 700;
      text-wrap: balance;
    }

    p {
      text-wrap: pretty;
    }

    button {
      font: inherit;
      color: inherit;
      background: none;
      border: 0;
      cursor: pointer;
    }

    img,
    svg {
      display: block;
    }

    ul,
    ol {
      list-style: none;
    }

    .sr-only {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      border: 0;
    }

    .icone {
      width: 18px;
      height: 18px;
      flex: none;
    }

    .pular {
      position: fixed;
      left: 16px;
      top: 16px;
      z-index: 200;
      background: var(--tinta);
      color: var(--papel);
      font-size: 14px;
      font-weight: 600;
      padding: 10px 16px;
      border-radius: 8px;
      transform: translateY(-96px);
      transition: transform 500ms var(--mola);
    }

    .pular:focus {
      transform: none;
    }

    .etiqueta {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 24px;
      padding: 0 10px;
      background: var(--urucum);
      color: var(--branco);
      border-radius: 6px;
      font-size: 12px;
      line-height: 16px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }

    /* ---------- Barra superior discreta + botão Entrar (fiel ao vídeo) ---------- */
    .topo-acoes {
      position: fixed;
      top: 24px;
      right: 32px;
      z-index: 60;
      display: flex;
      align-items: center;
      gap: 16px;
      transition: opacity 240ms var(--forte), transform 240ms var(--forte);
    }

    body.em-zoom-ativo .topo-acoes {
      opacity: 0;
      pointer-events: none;
      transform: translateY(-8px);
    }

    .menu-topo {
      display: flex;
      align-items: center;
      gap: 20px;
      padding: 8px 18px;
      border-radius: 999px;
      background: rgba(250, 248, 243, 0.72);
      -webkit-backdrop-filter: blur(10px);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(24, 22, 19, 0.08);
      transition: background-color 400ms var(--mola), box-shadow 400ms var(--mola);
    }

    .topo-acoes.rolado .menu-topo {
      background: rgba(250, 248, 243, 0.94);
      box-shadow: 0 8px 24px rgba(24, 22, 19, 0.08);
    }

    .menu-topo a {
      font-size: 14px;
      line-height: 20px;
      font-weight: 600;
      color: var(--tinta);
      transition: color 240ms var(--mola);
    }

    .menu-topo a:hover {
      color: var(--urucum);
    }

    .btn-entrar {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      height: 42px;
      padding: 0 24px;
      border-radius: 999px;
      background: #FAF7EE;
      border: 1.6px solid var(--tinta);
      font-size: 14px;
      font-weight: 700;
      color: var(--tinta);
      box-shadow: 0 4px 14px rgba(24, 22, 19, 0.06);
      transition: transform 280ms var(--mola), background-color 280ms var(--mola);
    }

    .btn-entrar:hover {
      background: #F2EAD9;
      transform: translateY(-1px);
    }

    .btn-entrar:active {
      transform: scale(0.98);
    }

    .botao-menu {
      display: none;
      position: relative;
      width: 42px;
      height: 42px;
      border-radius: 999px;
      background: #FAF7EE;
      border: 1.6px solid var(--tinta);
      align-items: center;
      justify-content: center;
    }

    .botao-menu span {
      position: absolute;
      width: 18px;
      height: 2px;
      background: var(--tinta);
      border-radius: 2px;
      transition: transform 400ms var(--mola);
    }

    .botao-menu span:first-child {
      transform: translateY(-4px);
    }

    .botao-menu span:last-child {
      transform: translateY(4px);
    }

    .botao-menu[aria-expanded="true"] span:first-child {
      transform: rotate(45deg);
    }

    .botao-menu[aria-expanded="true"] span:last-child {
      transform: rotate(-45deg);
    }

    .painel-menu {
      position: fixed;
      inset: 0;
      z-index: 55;
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 32px;
      background: rgba(250, 248, 243, 0.94);
      -webkit-backdrop-filter: blur(24px);
      backdrop-filter: blur(24px);
      opacity: 0;
      pointer-events: none;
      transition: opacity 400ms var(--mola);
    }

    .painel-menu.aberto {
      opacity: 1;
      pointer-events: auto;
    }

    .painel-menu ul {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .painel-menu a,
    .painel-menu button {
      font-size: 24px;
      line-height: 32px;
      font-weight: 700;
      text-align: left;
      padding: 6px 0;
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }

    /* ---------- Palco em Aquarela Animada (Hero 100svh) ---------- */
    #historia {
      position: relative;
      width: 100%;
      height: 100vh;
      height: 100svh;
      min-height: 620px;
      overflow: hidden;
      background: #E8F3F8;
    }

    .palco-aquarela {
      position: relative;
      width: 100%;
      height: 100%;
      overflow: hidden;
    }

    /* Textura sutil de papel prensado a frio para manter nitidez tátil até em 4K / zoom */
    .grao-papel {
      position: absolute;
      inset: 0;
      z-index: 4;
      pointer-events: none;
      opacity: 0.045;
      mix-blend-mode: multiply;
      background-size: 220px 220px;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='220' height='220'%3E%3Cfilter id='p'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.75' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23p)'/%3E%3C/svg%3E");
    }

    #cena-svg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      z-index: 2;
      user-select: none;
    }

    #mundo-camera {
      transition: filter 700ms var(--mola);
    }

    .sprite-quadro {
      opacity: 0;
      pointer-events: none;
    }

    .sprite-quadro.ativo {
      opacity: 1;
    }

    .palco-aquarela.em-zoom #mundo-camera {
      filter: saturate(0.92);
    }

    /* Animações vivas da pintura */
    .sol-halo-vivo {
      transform-box: fill-box;
      transform-origin: center;
      animation: pulsoSol 7s ease-in-out infinite;
    }

    .sol-anel-tracejado {
      transform-box: fill-box;
      transform-origin: center;
      animation: giraLento 38s linear infinite;
    }

    .copa-viva {
      transform-origin: 785px 620px;
      animation: brisaCopa 8.5s ease-in-out infinite;
    }

    .flores-vivas {
      transform-origin: 200px 835px;
      animation: brisaFlores 5.5s ease-in-out infinite;
    }

    .nuvem-viva {
      animation: derivaNuvem 36s ease-in-out infinite alternate;
    }

    .nuvem-viva--2 {
      animation-duration: 46s;
      animation-direction: alternate-reverse;
    }

    .porco-corpo-vivo {
      transform-box: fill-box;
      transform-origin: center bottom;
      animation: respiraPorco 3.2s ease-in-out infinite;
    }

    .porco-orelha {
      transform-box: fill-box;
      transform-origin: bottom center;
      animation: mexeOrelha 4.6s ease-in-out infinite;
    }

    .porco-rabo {
      transform-box: fill-box;
      transform-origin: left center;
      animation: abanaRabo 2.4s ease-in-out infinite;
    }

    .nota-musical {
      animation: sobeNota 3.8s ease-out infinite;
    }

    .nota-musical--2 {
      animation-delay: 1.9s;
    }

    .borboleta-viva {
      animation: vooBorboleta 11s ease-in-out infinite;
    }

    @keyframes pulsoSol {

      0%,
      100% {
        transform: scale(1);
        opacity: 0.34;
      }

      50% {
        transform: scale(1.09);
        opacity: 0.56;
      }
    }

    @keyframes giraLento {
      from {
        transform: rotate(0deg);
      }

      to {
        transform: rotate(360deg);
      }
    }

    @keyframes brisaCopa {

      0%,
      100% {
        transform: rotate(-0.45deg) translateX(-1px);
      }

      50% {
        transform: rotate(0.55deg) translateX(2px);
      }
    }

    @keyframes brisaFlores {

      0%,
      100% {
        transform: rotate(-1.8deg);
      }

      50% {
        transform: rotate(2.2deg);
      }
    }

    @keyframes derivaNuvem {
      from {
        transform: translateX(-28px);
      }

      to {
        transform: translateX(34px);
      }
    }

    @keyframes respiraPorco {

      0%,
      100% {
        transform: scaleY(1) translateY(0);
      }

      50% {
        transform: scaleY(1.035) translateY(-1.2px);
      }
    }

    @keyframes mexeOrelha {

      0%,
      82%,
      100% {
        transform: rotate(0deg);
      }

      88% {
        transform: rotate(-12deg);
      }

      94% {
        transform: rotate(6deg);
      }
    }

    @keyframes abanaRabo {

      0%,
      100% {
        transform: rotate(-8deg);
      }

      50% {
        transform: rotate(12deg);
      }
    }

    @keyframes sobeNota {
      0% {
        transform: translate(0, 4px) scale(0.7);
        opacity: 0;
      }

      25% {
        opacity: 0.78;
      }

      85% {
        opacity: 0.45;
      }

      100% {
        transform: translate(16px, -34px) scale(1.05);
        opacity: 0;
      }
    }

    @keyframes vooBorboleta {

      0%,
      100% {
        transform: translate(0, 0) rotate(-6deg);
      }

      33% {
        transform: translate(26px, -18px) rotate(8deg);
      }

      66% {
        transform: translate(-12px, -28px) rotate(-4deg);
      }
    }

    /* Pontos interativos (hotspots) com destaque em nanquim e seta curva como no vídeo */
    .ponto-cena {
      cursor: pointer;
    }

    .ponto-cena .anel-destaque {
      opacity: 0;
      stroke-dasharray: 420;
      stroke-dashoffset: 420;
      transition: opacity 260ms var(--mola), stroke-dashoffset 520ms var(--mola);
    }

    .ponto-cena .chamada-seta {
      opacity: 0;
      transform: translateY(4px);
      transition: opacity 280ms var(--mola), transform 280ms var(--mola);
      pointer-events: none;
    }

    .ponto-cena:hover .anel-destaque,
    .ponto-cena.destacado .anel-destaque,
    .ponto-cena.ativo .anel-destaque {
      opacity: 1;
      stroke-dashoffset: 0;
    }

    .ponto-cena.ativo .anel-destaque {
      fill: rgba(246, 226, 74, 0.58);
      stroke-width: 3.8;
    }

    .ponto-cena:hover .chamada-seta,
    .ponto-cena.destacado .chamada-seta {
      opacity: 1;
      transform: translateY(0);
    }

    .palco-aquarela.em-zoom .ponto-cena .chamada-seta {
      opacity: 0 !important;
    }

    /* Cabeçalho editorial e menu lateral esquerdo (100% sans-serif fiel ao vídeo) */
    .hero-cabecalho {
      position: absolute;
      top: 28px;
      left: 36px;
      z-index: 12;
      max-width: 760px;
      pointer-events: none;
      transition: opacity 320ms var(--forte), transform 320ms var(--forte);
    }

    .palco-aquarela.em-zoom .hero-cabecalho {
      opacity: 0;
      transform: translateY(-12px);
      pointer-events: none;
    }

    .hero-cabecalho h1 {
      font-family: var(--sans);
      font-size: 36px;
      line-height: 42px;
      font-weight: 700;
      letter-spacing: -0.02em;
      color: #12110F;
    }

    .hero-subtitulo {
      margin-top: 4px;
      font-size: 20px;
      line-height: 26px;
      font-weight: 600;
      color: var(--urucum);
    }

    .menu-cenario {
      margin-top: 22px;
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 10px;
      pointer-events: auto;
    }

    .menu-cenario button,
    .menu-cenario a {
      font-size: 14px;
      line-height: 20px;
      font-weight: 700;
      color: #161412;
      padding: 3px 10px 3px 0;
      border-radius: 6px;
      transition: color 220ms var(--mola), transform 220ms var(--mola);
    }

    .menu-cenario button:hover,
    .menu-cenario a:hover {
      color: var(--urucum);
      transform: translateX(5px);
    }

    .menu-cenario .atalho-todas {
      margin-top: 6px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(250, 248, 243, 0.85);
      border: 1px solid rgba(24, 22, 19, 0.18);
      font-size: 13px;
      font-weight: 600;
    }

    /* Dica discreta na base do cenário */
    .dica-cenario {
      position: absolute;
      right: 28px;
      bottom: 20px;
      z-index: 12;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(250, 248, 243, 0.82);
      -webkit-backdrop-filter: blur(8px);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(24, 22, 19, 0.12);
      font-size: 12px;
      font-weight: 600;
      color: var(--grafite);
      transition: opacity 350ms var(--mola);
    }

    .palco-aquarela.em-zoom .dica-cenario {
      opacity: 0;
      pointer-events: none;
    }

    /* ---------- Camada de Zoom Aberta (fiel aos quadros 00:15 e 00:26 do vídeo!) ---------- */
    .camada-zoom {
      position: absolute;
      inset: 0;
      z-index: 20;
      padding: 44px 56px;
      background: rgba(246, 244, 238, 0.34);
      opacity: 0;
      pointer-events: none;
      transition: opacity 260ms var(--forte);
      overflow-y: auto;
    }

    .palco-aquarela.painel-visivel .camada-zoom {
      opacity: 1;
      pointer-events: auto;
    }

    .zoom-interno {
      max-width: 1180px;
      min-height: calc(100% - 16px);
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      opacity: 0;
      transition: opacity 220ms var(--forte);
    }

    .palco-aquarela.painel-visivel .zoom-interno {
      opacity: 1;
      transform: scale(1) translateY(0);
    }

    .editorial-esq > *,
    .editorial-dir > *,
    .painel-memorias > * {
      opacity: 0;
      transform: scale(0.97) translateY(6px);
      transition: opacity 240ms var(--forte), transform 240ms var(--forte);
      transition-delay: calc(var(--i, 0) * 35ms);
    }

    .palco-aquarela.painel-visivel .editorial-esq > *,
    .palco-aquarela.painel-visivel .editorial-dir > *,
    .palco-aquarela.painel-visivel .painel-memorias > * {
      opacity: 1;
      transform: none;
    }

    .editorial-esq > :nth-child(1), .editorial-dir > :nth-child(1), .painel-memorias > :nth-child(1) { --i: 0; }
    .editorial-esq > :nth-child(2), .editorial-dir > :nth-child(2), .painel-memorias > :nth-child(2) { --i: 1; }
    .editorial-dir > :nth-child(3), .painel-memorias > :nth-child(3) { --i: 2; }
    .editorial-dir > :nth-child(4), .painel-memorias > :nth-child(4) { --i: 3; }

    .btn-voltar {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: 28px;
      padding: 4px 10px 4px 0;
      font-family: var(--sans);
      font-size: 22px;
      line-height: 28px;
      font-weight: 700;
      color: #161412;
      transition: opacity 180ms var(--forte), transform 180ms var(--forte);
    }

    .btn-voltar:hover {
      opacity: 0.72;
      transform: translateX(-3px);
    }

    /* Layout 1: Memórias / Saberes (VÍDEOS · TEXTOS · FOTOS + Busca, posicionado na metade superior livre) */
    .painel-memorias {
      width: 100%;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
    }

    .memorias-cabeca {
      align-self: flex-start;
    }

    .memorias-cabeca h2 {
      font-family: var(--sans);
      font-size: 28px;
      line-height: 34px;
      font-weight: 800;
      color: #12110F;
    }

    .memorias-cabeca .btn-voltar {
      margin-top: 4px;
      font-size: 22px;
      font-weight: 800;
    }

    .memorias-centro {
      margin: clamp(32px, 10vh, 108px) 0 0;
    }

    .memorias-opcoes {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 64px;
      flex-wrap: wrap;
      margin: 0 0 28px;
    }

    .opcao-midia {
      display: inline-flex;
      align-items: center;
      gap: 18px;
      padding: 8px 12px;
      border-radius: 12px;
      background: transparent;
      border: 0;
      transition: transform 200ms var(--forte), opacity 200ms var(--forte);
    }

    .opcao-midia:hover {
      transform: translateY(-3px);
      opacity: 0.82;
    }

    .opcao-midia svg {
      width: 66px;
      height: 78px;
      flex: none;
    }

    .opcao-midia span {
      font-family: var(--sans);
      font-size: 36px;
      line-height: 40px;
      font-weight: 800;
      letter-spacing: 0.01em;
      color: #141311;
    }

    .barra-busca {
      max-width: 600px;
      margin: 0 auto;
      position: relative;
    }

    .barra-busca input {
      width: 100%;
      height: 58px;
      padding: 0 56px 0 22px;
      border-radius: 14px;
      border: 2.5px solid #181613;
      background: rgba(255, 255, 255, 0.94);
      font: inherit;
      font-size: 18px;
      font-weight: 500;
      color: #181613;
    }

    .barra-busca input::placeholder {
      color: #545049;
    }

    .barra-busca .icone-lupa {
      position: absolute;
      right: 18px;
      top: 50%;
      transform: translateY(-50%);
      width: 28px;
      height: 28px;
      pointer-events: none;
      color: #181613;
    }

    .resultados-memorias {
      max-width: 720px;
      min-height: 36px;
      margin: 14px auto 0;
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 8px;
    }

    .pilula-resultado {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.92);
      border: 1.5px solid #181613;
      font-size: 13px;
      font-weight: 700;
    }

    /* Layout 2: Biografia dos anciões & Seções (idêntico ao frame 00:26!) */
    .painel-editorial {
      display: grid;
      grid-template-columns: 260px 1fr;
      gap: 56px;
      align-items: start;
      padding-top: 12px;
    }

    .editorial-esq h2 {
      font-family: var(--sans);
      font-size: 32px;
      line-height: 38px;
      font-weight: 700;
      letter-spacing: -0.015em;
      color: #161412;
    }

    .editorial-dir {
      max-width: 780px;
      padding-top: 4px;
    }

    .editorial-dir h3 {
      font-family: var(--sans);
      font-size: 18px;
      line-height: 26px;
      font-weight: 700;
      color: #161412;
      margin-bottom: 12px;
    }

    .editorial-texto {
      font-family: var(--sans);
      font-size: 18px;
      line-height: 30px;
      font-weight: 400;
      color: #221F1C;
      max-width: 700px;
    }

    .editorial-chamada {
      margin-top: 26px;
      font-family: var(--sans);
      font-size: 18px;
      line-height: 26px;
      font-weight: 400;
      color: #1E1B18;
    }

    .carrossel-pessoas {
      margin-top: 18px;
      display: flex;
      align-items: center;
      gap: 18px;
    }

    /* Setas < e > grandes e limpas, sem círculo em volta (fiel ao frame 00:26!) */
    .seta-carrossel {
      width: 40px;
      height: 56px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: transparent;
      border: 0;
      color: #221F1C;
      flex: none;
      transition: transform 320ms cubic-bezier(0.16, 1, 0.3, 1), opacity 320ms ease;
    }

    .seta-carrossel:hover {
      opacity: 0.72;
      transform: scale(1.06);
    }

    #carr-ant:hover {
      transform: translateX(-2px) scale(1.06);
    }

    #carr-prox:hover {
      transform: translateX(2px) scale(1.06);
    }

    .seta-carrossel:active {
      transform: scale(0.92);
      transition-duration: 120ms;
    }

    .carrossel-palco {
      position: relative;
      flex: 1;
      overflow: hidden;
      padding: 10px 6px;
      margin: -10px -6px;
    }

    .grade-pessoas {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 24px;
      width: 100%;
      will-change: transform;
    }

    .card-pessoa {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      gap: 14px;
      transition: transform 420ms cubic-bezier(0.16, 1, 0.3, 1);
    }

    .card-pessoa:hover {
      transform: translateY(-4px);
    }

    .card-pessoa-quadro {
      width: 100%;
      aspect-ratio: 1 / 1;
      max-width: 196px;
      border-radius: 16px;
      background: rgba(255, 255, 255, 0.88);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 14px;
      overflow: hidden;
    }

    .card-pessoa-quadro img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 10px;
    }

    .card-pessoa-quadro svg {
      width: 100%;
      height: 100%;
      overflow: visible;
    }

    .card-pessoa strong {
      font-family: var(--sans);
      font-size: 18px;
      line-height: 24px;
      font-weight: 700;
      color: #181613;
    }

    .card-pessoa small {
      font-size: 13px;
      line-height: 18px;
      color: var(--grafite);
    }

    .acoes-painel {
      margin-top: 24px;
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
    }

    .btn-acao-primaria {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 22px;
      border-radius: 999px;
      background: var(--urucum);
      color: #FFFFFF;
      font-size: 14px;
      font-weight: 700;
      transition: background-color 240ms var(--mola), transform 240ms var(--mola);
    }

    .btn-acao-primaria:hover {
      background: var(--urucum2);
      transform: translateY(-1px);
    }

    .btn-acao-secundaria {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 11px 20px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.9);
      border: 1.5px solid var(--tinta);
      font-size: 14px;
      font-weight: 700;
      transition: background-color 240ms var(--mola);
    }

    .btn-acao-secundaria:hover {
      background: #F2EAD9;
    }

    /* ---------- Painel das 10 Seções + Revelação + FAQ + Rodapé ---------- */
    #secoes {
      position: relative;
      z-index: 5;
      background: var(--branco);
      border-radius: 28px 28px 0 0;
      padding: 72px 32px 96px;
      box-shadow: 0 -24px 56px rgba(24, 22, 19, 0.08);
    }

    .secoes-interno {
      max-width: 1240px;
      margin: 0 auto;
    }

    .secoes-cabeca {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 32px;
      margin-bottom: 40px;
    }

    .secoes-cabeca h2 {
      margin-top: 10px;
      font-size: 40px;
      line-height: 46px;
      letter-spacing: -0.02em;
    }

    .secoes-cabeca p {
      max-width: 440px;
      font-size: 16px;
      line-height: 24px;
      color: var(--grafite);
    }

    .cartoes {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
      gap: 20px;
    }

    .cartao {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 320px;
      padding: 20px;
      border-radius: 20px;
      overflow: hidden;
      color: var(--branco);
      background: #24201B;
      transition: transform 420ms var(--mola), box-shadow 420ms var(--mola);
    }

    .cartao:hover {
      transform: translateY(-4px);
      box-shadow: 0 20px 40px rgba(24, 22, 19, 0.18);
    }

    .cartao-fundo {
      position: absolute;
      inset: 0;
      background-image: var(--cartao-foto);
      background-size: cover;
      background-position: center;
      transition: transform 700ms var(--mola);
    }

    .cartao:hover .cartao-fundo {
      transform: scale(1.05);
    }

    .cartao-pelicula {
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(20, 17, 13, 0.25) 0%, rgba(20, 17, 13, 0.84) 100%);
    }

    .cartao--claro {
      color: var(--tinta);
      background: #EFE9DA;
      border: 1px solid rgba(24, 22, 19, 0.12);
    }

    .cartao--claro .cartao-pelicula {
      background: linear-gradient(180deg, rgba(250, 246, 236, 0.14) 0%, rgba(250, 246, 236, 0.92) 100%);
    }

    .cartao-topo,
    .cartao-base {
      position: relative;
      z-index: 2;
    }

    .cartao-topo {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }

    .cartao-rotulo {
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      background: rgba(20, 17, 13, 0.48);
      border: 1px solid rgba(255, 255, 255, 0.22);
    }

    .cartao--claro .cartao-rotulo {
      background: rgba(255, 255, 255, 0.85);
      border-color: rgba(24, 22, 19, 0.18);
    }

    .cartao-seta {
      width: 34px;
      height: 34px;
      border-radius: 999px;
      background: var(--urucum);
      color: var(--branco);
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .cartao-seta svg {
      width: 16px;
      height: 16px;
    }

    .cartao-base h3 {
      font-size: 24px;
      line-height: 30px;
    }

    .cartao-base p {
      margin-top: 6px;
      font-size: 14px;
      line-height: 20px;
      opacity: 0.92;
    }

    .cartao-subtopicos {
      margin-top: 10px;
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }

    .cartao-subtopicos span {
      padding: 2px 8px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 600;
      background: rgba(255, 255, 255, 0.18);
    }

    .cartao--claro .cartao-subtopicos span {
      background: rgba(24, 22, 19, 0.08);
    }

    .revelacao {
      margin: 80px 0 64px;
      padding: 48px 32px;
      border-radius: 24px;
      background: var(--papel-quente);
      text-align: center;
    }

    .revelacao h2 {
      font-size: 36px;
      line-height: 44px;
    }

    .revelacao-lak {
      margin-top: 10px;
      font-size: 16px;
      color: var(--grafite);
    }

    .faq {
      max-width: 820px;
      margin: 0 auto;
    }

    .faq h2 {
      font-size: 28px;
      line-height: 34px;
      margin-bottom: 20px;
    }

    .faq details {
      border-bottom: 1px solid rgba(24, 22, 19, 0.14);
      padding: 18px 0;
    }

    .faq summary {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      cursor: pointer;
      font-size: 17px;
      font-weight: 600;
      list-style: none;
    }

    .faq summary::-webkit-details-marker {
      display: none;
    }

    .faq summary span:last-child::before {
      content: "+";
      font-size: 22px;
      font-weight: 500;
    }

    .faq details[open] summary span:last-child::before {
      content: "−";
    }

    .faq details p {
      margin-top: 10px;
      color: var(--grafite);
    }

    .rodape {
      background: #1B1814;
      color: #EDE6D8;
      padding: 64px 32px;
    }

    .rodape-interno {
      max-width: 1240px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1.5fr 1fr 1fr;
      gap: 48px;
    }

    .rodape .marca {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      font-size: 18px;
      font-weight: 700;
    }

    .rodape .marca svg {
      width: 24px;
      height: 24px;
    }

    .rodape p {
      margin-top: 14px;
      max-width: 380px;
      font-size: 14px;
      line-height: 22px;
      color: rgba(237, 230, 216, 0.72);
    }

    .rodape h2 {
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      color: rgba(237, 230, 216, 0.55);
      margin-bottom: 14px;
    }

    .rodape ul {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .rodape li a {
      font-size: 14px;
      color: rgba(237, 230, 216, 0.88);
      transition: color 220ms var(--mola);
    }

    .rodape li a:hover {
      color: var(--palha);
    }

    /* ---------- Responsividade Tablet / iPad e Celular ---------- */
    @media (max-width: 1024px) {
      .menu-topo {
        display: none;
      }

      .botao-menu {
        display: inline-flex;
      }

      .hero-cabecalho {
        top: 24px;
        left: 24px;
        max-width: 520px;
      }

      .hero-cabecalho h1 {
        font-size: 28px;
        line-height: 34px;
      }

      .hero-subtitulo {
        font-size: 17px;
      }

      .painel-editorial {
        grid-template-columns: 1fr;
        gap: 24px;
      }

      .secoes-cabeca {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
      }

      .rodape-interno {
        grid-template-columns: 1fr 1fr;
      }
    }

    @media (max-width: 680px) {
      .topo-acoes {
        top: 16px;
        right: 16px;
        gap: 10px;
      }

      .btn-entrar {
        height: 38px;
        padding: 0 16px;
        font-size: 13px;
      }

      .botao-menu {
        width: 38px;
        height: 38px;
      }

      .hero-cabecalho {
        top: 68px;
        left: 16px;
        right: 16px;
      }

      .hero-cabecalho h1 {
        font-size: 22px;
        line-height: 28px;
      }

      .hero-subtitulo {
        font-size: 15px;
      }

      .menu-cenario {
        margin-top: 12px;
        flex-direction: row;
        flex-wrap: wrap;
        gap: 6px;
      }

      .menu-cenario button,
      .menu-cenario a {
        padding: 5px 10px;
        background: rgba(250, 248, 243, 0.88);
        border: 1px solid rgba(24, 22, 19, 0.14);
        border-radius: 999px;
        font-size: 12px;
      }

      .camada-zoom {
        padding: 24px 18px 28px;
      }

      .memorias-cabeca h2 {
        font-size: 24px;
        line-height: 30px;
      }

      .memorias-cabeca .btn-voltar {
        font-size: 18px;
      }

      .memorias-centro {
        margin: 24px 0 0;
      }

      .memorias-opcoes {
        gap: 12px;
        margin: 0 0 22px;
        flex-direction: column;
        align-items: center;
      }

      .opcao-midia {
        width: 100%;
        max-width: 280px;
        padding: 10px 18px;
        background: rgba(255, 255, 255, 0.84);
        border-radius: 14px;
      }

      .opcao-midia svg {
        width: 40px;
        height: 48px;
      }

      .opcao-midia span {
        font-size: 22px;
        line-height: 28px;
      }

      .barra-busca input {
        height: 50px;
        font-size: 16px;
        padding: 0 48px 0 18px;
      }

      .grade-pessoas {
        grid-template-columns: 1fr;
      }

      .card-pessoa-quadro {
        max-width: 140px;
      }

      .dica-cenario {
        left: 16px;
        right: 16px;
        bottom: 14px;
        justify-content: center;
      }

      #secoes {
        padding: 48px 20px 64px;
      }

      .secoes-cabeca h2 {
        font-size: 30px;
        line-height: 36px;
      }

      .rodape-interno {
        grid-template-columns: 1fr;
        gap: 32px;
      }
    }

    @media (prefers-reduced-motion: reduce) {

      *,
      *::before,
      *::after {
        animation-duration: 0.01ms !important;
        transition-duration: 120ms !important;
      }
    }
    /* =====================================================================
       DIREÇÃO VISUAL — "acervo / caderno de campo"
       Fios de tinta, fotos como pranchas, serifa editorial nos títulos,
       cantos quase retos, movimento curto (150–200ms, ease-out, sem bounce).
       ===================================================================== */
    :root {
      --serifa: "Newsreader", "Iowan Old Style", Georgia, serif;
      --fio: 1px solid rgba(24, 22, 19, 0.16);
      --fio-forte: 1px solid var(--tinta);
      --raio: 4px;
      --sai: cubic-bezier(0.23, 1, 0.32, 1);
      --toque: 44px;
    }

    :where(a, button, summary, input, [tabindex]):focus-visible {
      outline: 2px solid var(--urucum);
      outline-offset: 3px;
      border-radius: 2px;
    }

    /* ---------- Tipografia: serifa só onde é título ---------- */
    .hero-cabecalho h1,
    #secoes h2,
    .cartao h3,
    .rodape .marca span {
      font-family: var(--serifa);
      font-weight: 500;
      letter-spacing: -0.015em;
    }

    .hero-cabecalho h1 {
      font-size: clamp(26px, 3vw, 42px);
      line-height: 1.08;
    }

    .hero-subtitulo {
      font-weight: 600;
      font-size: clamp(14px, 1.3vw, 18px);
      letter-spacing: 0.01em;
    }

    /* ---------- Header: rótulo de papel, sem vidro nem pílula ---------- */
    .menu-topo {
      gap: 0;
      padding: 0 6px;
      min-height: var(--toque);
      border-radius: var(--raio);
      background: var(--papel);
      border: var(--fio);
      -webkit-backdrop-filter: none;
      backdrop-filter: none;
    }

    .topo-acoes.rolado .menu-topo {
      background: var(--papel);
      box-shadow: 0 1px 0 rgba(24, 22, 19, 0.06);
    }

    .menu-topo a {
      display: inline-flex;
      align-items: center;
      min-height: var(--toque);
      padding: 0 12px;
      font-weight: 600;
      text-decoration: underline;
      text-decoration-color: transparent;
      text-decoration-thickness: 1.5px;
      text-underline-offset: 6px;
      transition: text-decoration-color 150ms var(--sai), color 150ms var(--sai);
    }

    .menu-topo a[aria-current="page"] {
      text-decoration-color: currentColor;
    }

    /* ---------- Botões: retângulo de tinta, um só sistema ---------- */
    .btn-entrar,
    .botao-menu,
    .menu-cenario .atalho-todas {
      min-height: var(--toque);
      height: auto;
      border-radius: var(--raio);
      box-shadow: none;
      transition: background-color 150ms var(--sai), color 150ms var(--sai), transform 120ms var(--sai);
    }

    .btn-entrar {
      gap: 8px;
      padding: 0 18px;
      background: var(--tinta);
      border: var(--fio-forte);
      color: var(--papel);
    }

    .btn-entrar svg {
      width: 15px;
      height: 15px;
      flex: none;
    }

    .botao-menu {
      width: var(--toque);
      height: var(--toque);
      background: var(--papel);
      border: var(--fio-forte);
    }

    .menu-cenario .atalho-todas {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      margin-top: 14px;
      padding: 0 16px;
      background: var(--papel);
      border: var(--fio-forte);
      font-size: 14px;
      font-weight: 600;
    }

    .atalho-todas svg {
      width: 14px;
      height: 14px;
      transform: rotate(90deg);
      transition: transform 160ms var(--sai);
    }

    .btn-entrar:active,
    .botao-menu:active,
    .menu-cenario .atalho-todas:active {
      transform: scale(0.97);
    }

    .menu-cenario button,
    .menu-cenario a:not(.atalho-todas) {
      display: inline-flex;
      align-items: center;
      min-height: 32px;
      text-decoration: underline;
      text-decoration-color: transparent;
      text-underline-offset: 5px;
      transition: color 150ms var(--sai), text-decoration-color 150ms var(--sai);
    }

    /* Hover só onde existe mouse: no toque ele "gruda" */
    @media (hover: hover) {
      .menu-topo a:hover { text-decoration-color: currentColor; }
      .btn-entrar:hover { background: var(--urucum); border-color: var(--urucum); }
      .botao-menu:hover,
      .menu-cenario .atalho-todas:hover { background: #EFE8DA; }
      .menu-cenario .atalho-todas:hover { transform: none; color: var(--tinta); }
      .atalho-todas:hover svg { transform: rotate(90deg) translateX(2px); }
      .menu-cenario button:hover,
      .menu-cenario a:not(.atalho-todas):hover { transform: none; color: var(--tinta); text-decoration-color: var(--urucum); }
    }

    /* Menu móvel: tela cheia e opaco; a página por trás não aparece nem rola */
    .painel-menu {
      background: var(--papel);
      -webkit-backdrop-filter: none;
      backdrop-filter: none;
      justify-content: safe center;
      overflow-y: auto;
      overscroll-behavior: contain;
      padding-top: max(96px, env(safe-area-inset-top));
      padding-bottom: max(32px, env(safe-area-inset-bottom));
    }
    html.menu-movel-aberto,
    html.menu-movel-aberto body {
      overflow: hidden;
      overscroll-behavior: none;
    }
    html.menu-movel-aberto body {
      position: fixed;
      left: 0;
      right: 0;
      width: 100%;
    }
    html.menu-movel-aberto .topo-acoes {
      opacity: 1;
      transform: none;
      pointer-events: auto;
    }

    .painel-menu ul { gap: 0; }

    .painel-menu li { border-bottom: var(--fio); }

    .painel-menu a,
    .painel-menu button {
      width: 100%;
      min-height: 56px;
      font-family: var(--serifa);
      font-weight: 500;
      font-size: 24px;
    }

    .painel-menu [aria-current="page"] { color: var(--urucum); }

    /* ---------- Seções ---------- */
    #secoes {
      padding-block: clamp(64px, 9vw, 112px);
      box-shadow: none;
      border-radius: 0;
    }

    .secoes-cabeca {
      align-items: end;
      padding-bottom: 28px;
      margin-bottom: 0;
      border-bottom: var(--fio-forte);
    }

    .secoes-cabeca .etiqueta {
      height: auto;
      padding: 0;
      background: none;
      border-radius: 0;
      color: var(--urucum);
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: none;
      gap: 10px;
    }

    .secoes-cabeca .etiqueta::before {
      content: "";
      width: 28px;
      height: 1px;
      background: currentColor;
    }

    .secoes-cabeca h2 {
      margin-top: 14px;
      font-size: clamp(34px, 4.4vw, 60px);
      line-height: 1.02;
      text-wrap: balance;
    }

    .secoes-cabeca p {
      max-width: 38ch;
      text-wrap: pretty;
    }

    /* ---------- Cards: prancha de acervo ---------- */
    .cartoes {
      list-style: none;
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 0;
      counter-reset: none;
    }

    .cartoes > li {
      display: flex;
      border-bottom: var(--fio);
    }

    .cartoes > li + li { border-left: var(--fio); }
    .cartoes > li:nth-child(5n + 1) { border-left: 0; }

    .cartao {
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      gap: 0;
      min-height: 0;
      padding: 20px 18px 24px;
      border-radius: 0;
      overflow: visible;
      background: transparent;
      color: var(--tinta);
      box-shadow: none;
      transition: background-color 200ms var(--sai);
    }

    .cartao:hover { transform: none; box-shadow: none; }

    .cartao-quadro {
      position: relative;
      display: block;
      aspect-ratio: 4 / 5;
      overflow: hidden;
      border-radius: 2px;
      background: var(--papel-quente);
    }

    .cartao-quadro::after {
      content: "";
      position: absolute;
      inset: 0;
      box-shadow: inset 0 0 0 1px rgba(24, 22, 19, 0.1);
      pointer-events: none;
    }

    .cartao-quadro img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      filter: saturate(0.88) contrast(1.02);
      transition: transform 400ms var(--sai), filter 400ms var(--sai);
    }

    .cartao-meta {
      display: flex;
      align-items: baseline;
      gap: 10px;
      margin-top: 16px;
      font-size: 12px;
      line-height: 16px;
      color: var(--grafite);
    }

    .cartao-num {
      font-variant-numeric: tabular-nums;
      font-weight: 700;
      color: var(--urucum);
    }

    .cartao-rotulo {
      padding: 0;
      border: 0;
      border-radius: 0;
      background: none;
      font-size: 12px;
      font-weight: 500;
      letter-spacing: 0;
      text-transform: none;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .cartao h3 {
      margin-top: 6px;
      font-size: clamp(22px, 1.9vw, 28px);
      line-height: 1.1;
    }

    .cartao-texto {
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
      margin-top: 8px;
      font-size: 14px;
      line-height: 21px;
      color: var(--grafite);
    }

    .cartao-ver {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: auto;
      padding-top: 16px;
      font-size: 13px;
      font-weight: 700;
      color: var(--tinta);
    }

    .cartao-ver svg {
      width: 14px;
      height: 14px;
      color: var(--urucum);
      transition: transform 160ms var(--sai);
    }

    .cartao:focus-visible { outline-offset: -2px; }

    @media (hover: hover) {
      .cartao:hover { background: rgba(244, 239, 230, 0.7); }
      .cartao:hover .cartao-quadro img { transform: scale(1.03); filter: none; }
      .cartao:hover h3 { text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 4px; }
      .cartao:hover .cartao-ver svg { transform: translateX(3px); }
    }

    /* ---------- Faixa de destaque: tipografia, não caixa ---------- */
    .revelacao {
      margin: clamp(64px, 9vw, 112px) 0;
      padding: 0;
      border: 0;
      border-radius: 0;
      background: none;
      text-align: left;
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
      gap: 24px 48px;
      align-items: end;
    }

    .revelacao h2 {
      font-size: clamp(30px, 3.6vw, 48px);
      line-height: 1.05;
      text-wrap: balance;
    }

    .revelacao-lak {
      margin: 0;
      padding-left: 20px;
      border-left: 2px solid var(--urucum);
      font-size: 16px;
      line-height: 1.55;
      color: var(--grafite);
    }

    .revelacao-lak span[lang] {
      display: block;
      margin-bottom: 4px;
      font-family: var(--serifa);
      font-style: italic;
      font-size: clamp(22px, 2vw, 28px);
      line-height: 1.2;
      color: var(--tinta);
    }

    /* ---------- FAQ: duas colunas, fios, sinal desenhado ---------- */
    .faq {
      max-width: none;
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
      gap: 24px 48px;
      padding-top: 28px;
      border-top: var(--fio-forte);
    }

    .faq h2 {
      margin: 0;
      font-size: clamp(26px, 2.6vw, 36px);
      line-height: 1.1;
    }

    .faq details {
      padding: 0;
      border-bottom: var(--fio);
    }

    .faq details:first-child { border-top: var(--fio); }

    .faq summary {
      min-height: 60px;
      padding: 16px 0;
      font-size: 17px;
      font-weight: 600;
      transition: color 150ms var(--sai);
    }

    .faq-icone {
      position: relative;
      flex: none;
      width: 14px;
      height: 14px;
      border: 0;
    }

    .faq summary span.faq-icone::before,
    .faq details[open] summary span.faq-icone::before,
    .faq-icone::after {
      content: "";
      position: absolute;
      left: 0;
      top: 50%;
      width: 14px;
      height: 1.5px;
      margin-top: -0.75px;
      background: currentColor;
      font-size: 0;
    }

    .faq-icone::after {
      transform: rotate(90deg);
      transition: transform 200ms var(--sai);
    }

    .faq details[open] .faq-icone::after { transform: rotate(0deg); }

    .faq-resposta {
      max-width: 62ch;
      padding: 0 0 22px;
      color: var(--grafite);
      line-height: 1.6;
    }

    @media (hover: hover) {
      .faq summary:hover { color: var(--urucum); }
    }

    /* Dica do cenário: etiqueta de papel, coerente com o header */
    .dica-cenario {
      border-radius: var(--raio);
      background: var(--papel);
      border: var(--fio);
      -webkit-backdrop-filter: none;
      backdrop-filter: none;
      box-shadow: none;
    }

    /* ---------- Rodapé ---------- */
    .rodape li a {
      display: inline-flex;
      align-items: center;
      min-height: 32px;
    }

    .rodape :focus-visible { outline-color: var(--palha); }

    /* ---------- Responsivo ---------- */
    @media (max-width: 1100px) {
      .cartoes { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .cartoes > li:nth-child(5n + 1) { border-left: var(--fio); }
      .cartoes > li:nth-child(odd) { border-left: 0; }
      .cartao-quadro { aspect-ratio: 3 / 2; }
    }

    @media (max-width: 1024px) {
      .secoes-cabeca { align-items: flex-start; }
    }

    @media (max-width: 760px) {
      .revelacao,
      .faq { grid-template-columns: 1fr; }
    }

    /* Celular: vira lista — foto à esquerda, legenda à direita */
    @media (max-width: 560px) {
      .cartoes { grid-template-columns: 1fr; }
      .cartoes > li { border-left: 0 !important; }

      .cartao {
        display: grid;
        grid-template-columns: 96px minmax(0, 1fr);
        grid-template-areas: "q m" "q t" "q x" "q v";
        grid-template-rows: auto auto 1fr auto;
        column-gap: 16px;
        padding: 18px 0;
      }

      .cartao-quadro { grid-area: q; aspect-ratio: 4 / 5; align-self: start; }
      .cartao-meta { grid-area: m; margin-top: 0; }
      .cartao h3 { grid-area: t; font-size: 22px; }
      .cartao-texto { grid-area: x; -webkit-line-clamp: 2; }
      .cartao-ver { grid-area: v; padding-top: 8px; }

      .btn-entrar { padding: 0 14px; }
    }

    @media (pointer: coarse) {
      .menu-cenario button,
      .menu-cenario a,
      .rodape li a { min-height: var(--toque); }
    }

    @media (prefers-reduced-motion: reduce) {
      .cartao-quadro img,
      .cartao-ver svg,
      .atalho-todas svg { transition: none; transform: none !important; }
    }
    /* =====================================================================
       PAINÉIS DA PINTURA — folha de papel sobre a aquarela
       ===================================================================== */
    .camada-zoom {
      padding: clamp(16px, 3vw, 40px) clamp(12px, 4vw, 56px);
      background: rgba(250, 248, 243, 0.16);
    }

    .painel-editorial,
    .painel-memorias {
      background: rgba(250, 248, 243, 0.97);
      border: var(--fio);
      border-radius: var(--raio);
      padding: clamp(22px, 3vw, 44px);
      box-shadow: 0 30px 60px -30px rgba(24, 22, 19, 0.35);
    }

    .painel-editorial {
      grid-template-columns: minmax(180px, 240px) minmax(0, 1fr);
      gap: clamp(24px, 4vw, 56px);
    }

    .editorial-esq h2,
    .memorias-cabeca h2 {
      font-family: var(--serifa);
      font-weight: 500;
      font-size: clamp(30px, 3vw, 44px);
      line-height: 1.04;
      letter-spacing: -0.015em;
    }

    .btn-voltar,
    .memorias-cabeca .btn-voltar {
      gap: 8px;
      margin-top: 24px;
      min-height: var(--toque);
      padding: 0 14px 0 12px;
      border: var(--fio-forte);
      border-radius: var(--raio);
      background: transparent;
      font-family: var(--sans);
      font-size: 14px;
      font-weight: 700;
      line-height: 1;
      transition: background-color 150ms var(--sai), transform 120ms var(--sai);
    }

    .btn-voltar svg {
      width: 14px;
      height: 14px;
      transform: rotate(180deg);
    }

    .btn-voltar:hover { opacity: 1; transform: none; }
    .btn-voltar:active { transform: scale(0.97); }

    .editorial-dir { max-width: none; padding-top: 6px; }

    .editorial-dir h3 {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 14px;
      font-size: 14px;
      line-height: 20px;
      font-weight: 700;
      letter-spacing: 0.02em;
      color: var(--urucum);
    }

    .editorial-dir h3::before {
      content: "";
      width: 28px;
      height: 1px;
      flex: none;
      background: currentColor;
    }

    .editorial-texto {
      max-width: 62ch;
      font-size: 17px;
      line-height: 1.65;
      color: #2B2723;
    }

    .editorial-chamada {
      margin-top: 24px;
      padding-bottom: 14px;
      border-bottom: var(--fio);
      font-size: 14px;
      line-height: 20px;
      font-weight: 600;
      color: var(--grafite);
    }

    /* Carrossel: setas como botões, cards como pranchas */
    .carrossel-pessoas { margin-top: 20px; gap: 12px; align-items: center; }

    .seta-carrossel {
      width: var(--toque);
      height: var(--toque);
      border: var(--fio-forte);
      border-radius: var(--raio);
      background: transparent;
      transition: background-color 150ms var(--sai), transform 120ms var(--sai);
    }

    .seta-carrossel svg { width: 18px; height: 18px; }
    .seta-carrossel:hover,
    #carr-ant:hover,
    #carr-prox:hover { opacity: 1; transform: none; }
    .seta-carrossel:active { transform: scale(0.95); }

    .grade-pessoas { gap: 16px; }

    /* Carrossel: durante a troca a grade ganha 4 colunas fixas; sem min-width: 0, o palco e a
       coluna do painel cresciam junto e o painel saía da tela. O palco recorta, a coluna não cresce. */
    .painel-editorial > *, .carrossel-pessoas, .carrossel-palco { min-width: 0; }
    .carrossel-palco { contain: paint; }

    .card-pessoa {
      align-items: stretch;
      text-align: left;
      gap: 0;
      padding: 10px 10px 14px;
      border-radius: 2px;
      transition: background-color 180ms var(--sai);
    }

    .card-pessoa:hover { transform: none; }

    .card-pessoa-quadro {
      position: relative;
      max-width: none;
      aspect-ratio: 1 / 1;
      padding: 0;
      border-radius: 2px;
      background: var(--papel-quente);
      transition: transform 160ms var(--sai);
    }

    .card-pessoa-quadro::after {
      content: "";
      position: absolute;
      inset: 0;
      box-shadow: inset 0 0 0 1px rgba(24, 22, 19, 0.1);
      pointer-events: none;
    }

    .card-pessoa-quadro img {
      border-radius: 0;
      transition: transform 400ms var(--sai);
    }

    .card-pessoa-legenda {
      display: flex;
      align-items: baseline;
      gap: 8px;
      margin-top: 12px;
    }

    .card-pessoa-num {
      font-size: 12px;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
      color: var(--urucum);
    }

    .card-pessoa strong {
      font-family: var(--serifa);
      font-size: clamp(17px, 1.5vw, 21px);
      line-height: 1.15;
      font-weight: 500;
      text-decoration: underline;
      text-decoration-color: transparent;
      text-decoration-thickness: 1px;
      text-underline-offset: 4px;
      transition: text-decoration-color 150ms var(--sai);
    }

    .card-pessoa-ver {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      margin-top: 8px;
      font-size: 13px;
      font-weight: 700;
    }

    .card-pessoa-ver svg {
      width: 13px;
      height: 13px;
      color: var(--urucum);
      transition: transform 160ms var(--sai);
    }

    /* Seleção: o mesmo retorno para mouse e teclado */
    .card-pessoa:focus-visible { outline-offset: 0; }
    .card-pessoa:focus-visible,
    .card-pessoa:hover { background: #EFE8DA; }
    .card-pessoa:focus-visible strong,
    .card-pessoa:hover strong { text-decoration-color: currentColor; }
    .card-pessoa:focus-visible .card-pessoa-ver svg,
    .card-pessoa:hover .card-pessoa-ver svg { transform: translateX(3px); }
    .card-pessoa:hover .card-pessoa-quadro img { transform: scale(1.03); }
    .card-pessoa:active .card-pessoa-quadro { transform: scale(0.98); }

    @media (hover: none) {
      .card-pessoa:hover { background: transparent; }
      .card-pessoa:hover .card-pessoa-quadro img { transform: none; }
    }

    .carrossel-pos {
      margin-top: 12px;
      text-align: right;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.06em;
      font-variant-numeric: tabular-nums;
      color: var(--grafite);
    }

    /* Ações da Área da comunidade */
    .btn-acao-primaria,
    .btn-acao-secundaria {
      min-height: var(--toque);
      padding: 0 18px;
      border-radius: var(--raio);
      transition: background-color 150ms var(--sai), transform 120ms var(--sai);
    }

    .btn-acao-primaria:hover { transform: none; background: #A93A20; }
    .btn-acao-secundaria { background: transparent; border: var(--fio-forte); }
    .btn-acao-secundaria:hover { background: #EFE8DA; }
    .btn-acao-primaria:active,
    .btn-acao-secundaria:active { transform: scale(0.97); }

    /* Memórias: busca e resultados no mesmo sistema */
    .opcao-midia { border-radius: var(--raio); transition: background-color 150ms var(--sai); }
    .opcao-midia:hover { transform: none; opacity: 1; background: #EFE8DA; }
    .opcao-midia span { font-weight: 700; letter-spacing: 0.02em; }
    .barra-busca input { height: 52px; border-radius: var(--raio); border: var(--fio-forte); background: var(--branco); }
    .barra-busca input:focus-visible { outline: 2px solid var(--urucum); outline-offset: 2px; }
    .pilula-resultado { border-radius: var(--raio); border: var(--fio-forte); background: transparent; min-height: 36px; }
    a.pilula-resultado:hover { background: #EFE8DA; }

    @media (max-width: 680px) {
      .painel-editorial { grid-template-columns: minmax(0, 1fr); }
      .grade-pessoas { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
      .card-pessoa { padding: 6px 6px 10px; }
      .card-pessoa-quadro { max-width: none; }
      .card-pessoa strong { font-size: 15px; }
      .card-pessoa-ver { display: none; }
      /* Setas abaixo dos cards: as pranchas ganham a largura toda */
      .carrossel-pessoas { flex-wrap: wrap; gap: 12px 8px; }
      .carrossel-palco { flex: 1 0 100%; order: -1; }
      #carr-ant { margin-left: auto; }
      .card-pessoa-legenda { flex-direction: column; gap: 2px; margin-top: 8px; }
      .card-pessoa strong { overflow-wrap: break-word; hyphens: auto; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; line-height: 1.2; min-height: calc(1.2em * 3); }
      .carrossel-pos { margin-top: -32px; text-align: left; pointer-events: none; }
    }
    @media (max-width: 480px) { /* mesma regra do JS: CARROSSEL_ESTREITO */
      .grade-pessoas { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    }

    @media (prefers-reduced-motion: reduce) {
      .card-pessoa-quadro,
      .card-pessoa-quadro img,
      .card-pessoa-ver svg { transition: none; transform: none !important; }
    }
    /* =====================================================================
       SELEÇÃO NA PINTURA — traço de nanquim desenhado à mão + rótulo legível
       ===================================================================== */
    .ponto-cena:focus-visible { outline: none; }

    .ponto-cena .anel-destaque { stroke-width: 2.4px; }

    .anel-eco {
      opacity: 0;
      stroke-width: 1.3px;
      stroke-dasharray: 420;
      stroke-dashoffset: 420;
      pointer-events: none;
      transition: opacity 200ms var(--sai), stroke-dashoffset 640ms var(--sai) 90ms;
    }

    .chamada-seta text {
      font-family: var(--serifa);
      font-weight: 600;
      letter-spacing: -0.005em;
      paint-order: stroke;
      stroke: #FAF8F3;
      stroke-width: 6px;
      stroke-linejoin: round;
    }

    .ponto-cena .chamada-seta path {
      stroke-dasharray: 130;
      stroke-dashoffset: 130;
      transition: stroke-dashoffset 420ms var(--sai) 60ms;
    }

    .ponto-cena .chamada-seta {
      transform: translateY(6px);
      transition: opacity 220ms var(--sai) 80ms, transform 280ms var(--sai) 80ms;
    }

    .ponto-cena:is(:hover, :focus-visible, .destacado, .apresentando) .anel-destaque {
      opacity: 1;
      stroke-dashoffset: 0;
    }

    .ponto-cena:is(:hover, :focus-visible, .destacado, .apresentando) .anel-eco {
      opacity: 0.55;
      stroke-dashoffset: 0;
    }

    .ponto-cena:is(:hover, :focus-visible, .destacado, .apresentando) .chamada-seta {
      opacity: 1;
      transform: none;
    }

    .ponto-cena:is(:hover, :focus-visible, .destacado, .apresentando) .chamada-seta path {
      stroke-dashoffset: 0;
    }

    /* O desenho responde ao ponteiro (scale independente da animação de respiração) */
    .porco-corpo-vivo { transition: scale 260ms var(--sai); }
    .ponto-cena:is(:hover, :focus-visible) .porco-corpo-vivo { scale: 1.06; }

    /* =====================================================================
       EFEITOS GERAIS
       ===================================================================== */
    ::selection { background: rgba(196, 69, 40, 0.18); color: inherit; }

    /* Textura de papel discreta nas seções (liga o branco à aquarela) */
    #secoes {
      background-color: var(--branco);
      background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='180' height='180'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='2' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 .12 0 0 0 0 .09 0 0 0 0 .06 0 0 0 .06 0'/></filter><rect width='100%25' height='100%25' filter='url(%23n)'/></svg>");
    }

    /* Header recolhe ao descer e volta ao subir */
    .topo-acoes.oculto {
      opacity: 0;
      transform: translateY(-140%);
      pointer-events: none;
    }

    .topo-acoes.oculto:focus-within { opacity: 1; transform: none; pointer-events: auto; }


    /* =====================================================================
       CENA VERTICAL — tablet em pé e celular (desktop/paisagem seguem com #cena-svg)
       Mesma media query no JS: MODO_VERTICAL
       ===================================================================== */
    #cena-vertical { display: none; }
    #cena-vertical text { font-family: var(--sans, "Manrope", system-ui, sans-serif); }
    #cena-vertical .v-serifa { font-family: var(--serifa, "Newsreader", Georgia, serif); font-weight: 500; }
    .v-rotulo text { font-size: 25px; font-weight: 700; fill: #181613; paint-order: stroke; stroke: #FAF8F3; stroke-width: 8px; stroke-linejoin: round; }
    .v-num { fill: #B83E22; }
    .v-ponto { cursor: pointer; outline: none; -webkit-tap-highlight-color: transparent; }
    .v-anel, .v-pulso, .v-entrar rect { transform-box: fill-box; transform-origin: center; transition: transform 160ms cubic-bezier(.23, 1, .32, 1); }
    .v-ponto:active .v-anel, .v-entrar:active rect { transform: scale(.94); }
    .v-ponto:focus-visible .v-anel, .v-entrar:focus-visible rect { stroke: #B83E22; stroke-width: 4; }
    .v-entrar:focus-visible rect { outline: none; stroke: #181613; }
    .v-ponto.ativo .v-anel { stroke: #B83E22; }

    @media (max-width: 767px), (max-width: 1024px) and (orientation: portrait) {
      html { scroll-padding-top: 88px; } /* foco por Tab não esconde ponto sob o topo fixo */
      #historia { height: auto; min-height: 0; background: #FAF8F3; }
      .palco-aquarela { height: auto; overflow: visible; }
      #cena-svg, .menu-cenario, .dica-cenario { display: none; }
      #cena-vertical { display: block; position: relative; z-index: 2; width: 100%; height: auto; }
      .hero-cabecalho { top: 76px; left: 20px; right: 20px; max-width: min(620px, calc(100% - 40px)); }
      .hero-cabecalho h1 { font: 500 clamp(30px, 8vw, 44px)/1.04 var(--serifa, Georgia, serif); letter-spacing: -.02em; text-wrap: balance; }
      .hero-subtitulo { margin-top: 8px; font-size: clamp(15px, 3.6vw, 18px); line-height: 1.35; }
      /* Painel em tela cheia, fixo (não dentro do palco) */
      /* Rótulos crescem com o desenho; no tablet, reduz para manter ~16px na tela */
      @media (min-width: 600px) { .v-rotulo text { font-size: 18px; } #cena-vertical .v-raiz-texto text:not(.v-serifa) { font-size: 17px; } }
      .admin-bar .camada-zoom { top: var(--wp-admin--admin-bar--height, 0px); }
      .camada-zoom { position: fixed; inset: 0; z-index: 80; background: rgba(250, 248, 243, .98); overscroll-behavior: contain; padding: 16px 14px calc(24px + env(safe-area-inset-bottom)); }
    }

    @media (prefers-reduced-motion: no-preference) {
      .v-pulso { animation: v-pulso 2.6s cubic-bezier(.23, 1, .32, 1) infinite; animation-delay: calc(var(--i, 0) * 280ms); }
      .v-nuvem { animation: v-deriva 38s ease-in-out infinite alternate; }
      .v-sol-halo { transform-box: fill-box; transform-origin: center; animation: v-halo 6s ease-in-out infinite alternate; }
      .v-sol-anel { transform-box: fill-box; transform-origin: center; animation: v-gira 32s linear infinite; }
      .v-ave { animation: v-voa var(--d) linear infinite; animation-delay: var(--a); }
      .v-ave path { transform-box: fill-box; transform-origin: center; animation: v-asa .42s ease-in-out infinite alternate; }
      .v-grimpa { opacity: 0; animation: v-cai var(--d) linear infinite; animation-delay: var(--a); }
      .v-quadro-2 { animation: v-piscar 4.2s steps(1) infinite; }
      .v-caminho { animation: v-anda 26s linear infinite; }
      .v-animal-dir { animation: v-vira 26s steps(1) infinite; }
      .v-passo-1, .v-passo-2, .v-passo-3, .v-passo-4 { animation: v-passo .66s steps(1) infinite; }
      .v-passo-2 { animation-delay: -.495s; } .v-passo-3 { animation-delay: -.33s; } .v-passo-4 { animation-delay: -.165s; }
      .v-caminho:hover, .v-caminho:focus-within, .v-caminho:hover .v-animal-dir, .v-caminho:focus-within .v-animal-dir { animation-play-state: paused; }
      /* Rótulos e raízes entram quando chegam à tela (classe v-anima posta pelo JS) */
      .v-anima .v-rotulo text { opacity: 0; transform: translateY(6px); transition: opacity 320ms cubic-bezier(.23, 1, .32, 1), transform 320ms cubic-bezier(.23, 1, .32, 1); transition-delay: calc(var(--i, 0) * 60ms); }
      .v-anima .visivel .v-rotulo text { opacity: 1; transform: none; }
      .v-anima .v-raizes path { stroke-dasharray: 1; stroke-dashoffset: 1; transition: stroke-dashoffset 1.6s cubic-bezier(.77, 0, .175, 1); }
      .v-anima .v-raizes path:nth-child(n+2) { transition-delay: .25s; } .v-anima .v-raizes path:nth-child(n+4) { transition-delay: .5s; }
      .v-anima .v-raizes.visivel path { stroke-dashoffset: 0; }
    }
    @keyframes v-pulso { from { transform: scale(1); opacity: .85; } to { transform: scale(1.7); opacity: 0; } }
    @keyframes v-deriva { from { transform: translateX(-24px); } to { transform: translateX(36px); } }
    @keyframes v-halo { from { transform: scale(.94); opacity: .8; } to { transform: scale(1.06); opacity: 1; } }
    @keyframes v-gira { to { transform: rotate(360deg); } }
    @keyframes v-voa { from { transform: translate(-40px, var(--y)); } to { transform: translate(770px, calc(var(--y) - 40px)); } }
    @keyframes v-asa { to { transform: scaleY(.35); } }
    @keyframes v-cai {
      0% { transform: translate(var(--x), 720px) rotate(0deg); opacity: 0; }
      8% { opacity: .85; } 85% { opacity: .7; }
      100% { transform: translate(calc(var(--x) + 70px), 1440px) rotate(240deg); opacity: 0; }
    }
    @keyframes v-piscar { 0%, 69% { opacity: 0; } 70%, 100% { opacity: 1; } }
    @keyframes v-anda {
      0% { transform: translate(130px, 1806px); } 44% { transform: translate(600px, 1806px); }
      50% { transform: translate(600px, 1806px); } 94% { transform: translate(130px, 1806px); } 100% { transform: translate(130px, 1806px); }
    }
    @keyframes v-vira { 0% { transform: scaleX(1); } 47% { transform: scaleX(-1); } 97% { transform: scaleX(1); } }
    @keyframes v-passo { 0% { opacity: 1; } 25%, 100% { opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .v-caminho { transform: translate(300px, 1806px); } .v-quadro:not(.v-passo-1):not(:first-child) { opacity: 0; } .v-passo-2, .v-passo-3, .v-passo-4 { opacity: 0; } }
    @media (prefers-reduced-motion: no-preference) { .v-passo-2, .v-passo-3, .v-passo-4 { opacity: 0; } }

    /* Capa sem pintura: marca do povo à esquerda; o centro do header não bloqueia cliques */
    .topo-acoes.com-marca { left: 32px; pointer-events: none; }
    /* Barra do WordPress (só para quem edita): o topo fixo desce junto */
    .admin-bar .topo-acoes { margin-top: var(--wp-admin--admin-bar--height, 0px); }
    .btn-conta span { max-width: 14ch; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .topo-acoes.com-marca > * { pointer-events: auto; }
    .topo-acoes.com-marca.oculto > * { pointer-events: none; }
    .marca-topo { display: inline-flex; align-items: center; min-height: 44px; margin-right: auto; font: 500 21px/1.1 var(--serifa); letter-spacing: -.01em; color: var(--tinta); text-decoration: none; }
    @media (max-width: 900px) { .topo-acoes.com-marca { left: 16px; } .marca-topo { font-size: 18px; } }

    /* Revelação ao rolar (só com JS ativo e sem movimento reduzido) */
    .revela-js :is(.secoes-cabeca, .cartoes > li, .revelacao, .faq) {
      transition: opacity 560ms var(--sai) var(--d, 0ms), transform 560ms var(--sai) var(--d, 0ms);
    }

    .revela-js :is(.secoes-cabeca, .cartoes > li, .revelacao, .faq):not(.visivel) {
      opacity: 0;
      transform: translateY(16px);
    }

    @media (prefers-reduced-motion: reduce) {
      .anel-eco,
      .ponto-cena .chamada-seta,
      .ponto-cena .chamada-seta path { transition: none; }
      .ponto-cena:is(:hover, :focus-visible) .porco-corpo-vivo { scale: 1; }
    }
    /* ---------- Capa sem pintura (povos cuja arte ainda será criada) ---------- */
    .capa-simples {
      background: var(--papel);
      border-bottom: var(--fio-forte);
      padding: clamp(120px, 16vw, 200px) clamp(20px, 4vw, 32px) clamp(56px, 8vw, 96px);
    }

    .capa-simples-interno { max-width: 1240px; margin: 0 auto; }

    .etiqueta-capa {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      color: var(--urucum);
      font-size: 13px;
      font-weight: 700;
      letter-spacing: 0.04em;
    }

    .etiqueta-capa::before { content: ""; width: 28px; height: 1px; background: currentColor; }

    .capa-simples h1 {
      max-width: 16ch;
      margin-top: 16px;
      font: 500 clamp(40px, 6.4vw, 88px)/1 var(--serifa);
      letter-spacing: -0.02em;
      text-wrap: balance;
    }

    .capa-subtitulo { max-width: 52ch; margin-top: 18px; font-size: clamp(17px, 1.6vw, 20px); line-height: 1.55; font-weight: 500; color: var(--grafite); text-wrap: pretty; }

    .atalho-capa {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      min-height: var(--toque);
      margin-top: 32px;
      padding: 0 18px;
      border: var(--fio-forte);
      border-radius: var(--raio);
      font-size: 14px;
      font-weight: 700;
      transition: background-color 150ms var(--sai), transform 120ms var(--sai);
    }

    .atalho-capa svg { width: 14px; height: 14px; transform: rotate(90deg); transition: transform 160ms var(--sai); }
    .atalho-capa:active { transform: scale(0.97); }

    @media (hover: hover) {
      .atalho-capa:hover { background: #EFE8DA; }
      .atalho-capa:hover svg { transform: rotate(90deg) translateX(2px); }
    }

    /* Sem pintura o header fica sobre papel: precisa de fundo próprio */
    .capa-simples ~ #secoes { margin-top: 0; }
    /* Área ainda sem foto: inicial em serifa, como letra capitular de catálogo */
    .cartao-sem-foto {
      position: absolute;
      inset: 0;
      display: grid;
      place-items: center;
      font: 500 clamp(56px, 6vw, 96px)/1 var(--serifa);
      color: rgba(24, 22, 19, 0.16);
    }

  </style>
<?php remove_action('wp_head', '_wp_render_title_tag', 1); wp_head(); ?>
</head>

<body>
  <a class="pular" href="#secoes">Pular para as seções</a>

  <svg style="display:none" aria-hidden="true">
    <defs>
      <symbol id="i-cadeado" viewBox="0 0 256 256">
        <path fill="currentColor"
          d="M208,80H176V56a48,48,0,0,0-96,0V80H48A16,16,0,0,0,32,96V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V96A16,16,0,0,0,208,80ZM96,56a32,32,0,0,1,64,0V80H96ZM208,208H48V96H208V208Z" />
      </symbol>
      <symbol id="i-pessoa" viewBox="0 0 256 256">
        <path fill="currentColor"
          d="M230.92,212c-15.23-26.33-38.7-45.21-66.09-54.16a72,72,0,1,0-73.66,0C63.78,166.78,40.31,185.66,25.08,212a8,8,0,1,0,13.85,8c18.84-32.56,52.14-52,89.07-52s70.23,19.44,89.07,52a8,8,0,1,0,13.85-8ZM72,96a56,56,0,1,1,56,56A56.06,56.06,0,0,1,72,96Z" />
      </symbol>
      <symbol id="i-seta" viewBox="0 0 256 256">
        <path fill="currentColor"
          d="M221.66,133.66l-72,72a8,8,0,0,1-11.32-11.32L196.69,136H40a8,8,0,0,1,0-16H196.69L138.34,61.66a8,8,0,0,1,11.32-11.32l72,72A8,8,0,0,1,221.66,133.66Z" />
      </symbol>
      <symbol id="i-araucaria" viewBox="0 0 24 24">
        <path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
          d="M12 22V7M12 15c-3 0-6-1.5-7-6M12 15c3 0 6-1.5 7-6M12 11c-2 0-3.5-1-4-4M12 11c2 0 3.5-1 4-4M3 9h4M17 9h4M6 7h4M14 7h4M10 5h4" />
      </symbol>
    </defs>
  </svg>

  <!-- Ações de topo: links discretos + pílula "Entrar" igual ao vídeo -->
  <header class="topo-acoes<?php echo $ps->temPintura() ? '' : ' com-marca'; ?>" id="topo-acoes">
    <?php if (!$ps->temPintura()) : // sem a pintura, nada na capa diz de quem é o site ?>
    <a class="marca-topo" href="<?php echo esc_url(home_url('/')); ?>" aria-current="page"><?php echo $ps_t('marca'); ?></a>
    <?php endif; ?>
    <nav class="menu-topo" aria-label="Navegação principal">
      <?php foreach ($ps->menu('principal') as $item) : ?>
        <a <?php echo $ps_link($item); ?>><?php echo esc_html($item['titulo']); ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($ps_sessao['logado']) : // menu da conta: quem sou aqui, meus povos, atalhos, sair ?>
    <?php get_template_part('parts/menu-conta', null, ['sessao' => $ps_sessao, 'comunidade' => $ps->temPintura()]); ?>
    <?php elseif ($ps->temPintura()) : ?>
    <button class="btn-entrar" type="button" data-abrir="comunidade">
      <svg aria-hidden="true"><use href="#i-cadeado" /></svg><span><?php echo $ps_t('botao_entrar'); ?></span>
    </button>
    <?php else : ?>
    <a class="btn-entrar" href="<?php echo esc_url($ps_sessao['urlEntrar']); ?>">
      <svg aria-hidden="true"><use href="#i-cadeado" /></svg><span><?php echo $ps_t('botao_entrar'); ?></span>
    </a>
    <?php endif; ?>
    <button class="botao-menu" id="botao-menu" type="button" aria-expanded="false" aria-controls="painel-menu"
      aria-label="Abrir menu"><span></span><span></span></button>
  </header>

  <div class="painel-menu" id="painel-menu" role="dialog" aria-modal="true" aria-label="Menu">
    <ul>
      <li><a href="#secoes" data-fechar-menu>Todos os Saberes</a></li>
      <?php if ($ps->temPintura()) : ?>
      <li><button type="button" data-abrir="anciaos">Biografia dos anciões</button></li>
      <li><button type="button" data-abrir="comida">Alimentação tradicional</button></li>
      <li><button type="button" data-abrir="cantigas">Cantigas</button></li>
      <li><button type="button" data-abrir="ervas">Ervas tradicionais</button></li>
      <li><button type="button" data-abrir="memorias">Memórias e Saberes</button></li>
      <?php endif; ?>
      <?php foreach ($ps->menu('principal') as $item) : if ($item['url'] === '#secoes') continue; ?>
      <li><a <?php echo $ps_link($item); ?> data-fechar-menu><?php echo esc_html($item['titulo']); ?></a></li>
      <?php endforeach; ?>
      <?php if ($ps->temPintura()) : ?>
      <li><button type="button" data-abrir="comunidade"><?php echo $ps_sessao['logado'] ? 'Área da comunidade · ' . esc_html($ps_sessao['primeiroNome']) : $ps_t('botao_entrar') . ' · Área da comunidade'; ?></button></li>
      <?php elseif ($ps_sessao['logado']) : ?>
      <li><a href="<?php echo esc_url($ps_sessao['urlSair']); ?>"><?php echo $ps_t('botao_sair'); ?> · <?php echo esc_html($ps_sessao['nome']); ?></a></li>
      <?php else : ?>
      <li><a href="<?php echo esc_url($ps_sessao['urlEntrar']); ?>"><?php echo $ps_t('botao_entrar'); ?> · Área da comunidade</a></li>
      <?php endif; ?>
    </ul>
  </div>

  <main id="conteudo" tabindex="-1">
    <?php if ($ps->temPintura()) : ?>
    <section id="historia" aria-label="Cenário vivo em aquarela dos saberes <?php echo esc_attr($ps_povo['nome']); ?>">
      <div class="palco-aquarela" id="palco-aquarela">

        <!-- Título e atalhos no canto superior esquerdo (fiel ao vídeo) -->
        <div class="hero-cabecalho">
          <h1><?php echo $ps_t('hero_titulo'); ?></h1>
          <p class="hero-subtitulo"><?php echo $ps_t('hero_subtitulo'); ?></p>
          <nav class="menu-cenario" aria-label="Temas em destaque no cenário">
            <button type="button" data-abrir="anciaos" data-foco="anciaos">Biografia dos anciões</button>
            <button type="button" data-abrir="comida" data-foco="comida">Alimentação tradicional</button>
            <button type="button" data-abrir="cantigas" data-foco="cantigas">Cantigas</button>
            <button type="button" data-abrir="ervas" data-foco="ervas">Ervas tradicionais</button>
            <button type="button" data-abrir="lutas" data-foco="lutas">Trabalho sobre nossas lutas</button>
            <a class="atalho-todas" href="#secoes">Explorar todas as seções <svg aria-hidden="true"><use href="#i-seta" /></svg></a>
          </nav>
        </div>

        <!-- Cena em aquarela 2880×1620 + camadas animadas em nanquim -->
        <svg id="cena-svg" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" role="img"
          aria-label="Aquarela animada com araucária, sol, montanhas, flores, pássaros, cachorro pintado e porquinho.">
          <defs>
            <filter id="mancha-aquarela" x="-25%" y="-25%" width="150%" height="150%">
              <feTurbulence type="fractalNoise" baseFrequency="0.028" numOctaves="3" seed="11" result="n" />
              <feDisplacementMap in="SourceGraphic" in2="n" scale="14" xChannelSelector="R" yChannelSelector="G"
                result="d" />
              <feGaussianBlur in="d" stdDeviation="2.2" />
            </filter>
            <filter id="traco-nanquim" x="-10%" y="-10%" width="120%" height="120%">
              <feTurbulence type="fractalNoise" baseFrequency="0.06" numOctaves="2" seed="5" result="r" />
              <feDisplacementMap in="SourceGraphic" in2="r" scale="1.6" xChannelSelector="R" yChannelSelector="G" />
            </filter>
          </defs>

          <g id="mundo-camera">
            <!-- Pintura base em aquarela 4K UHD (3840×2160 · máxima nitidez em monitores grandes e no zoom) -->
            <image href="<?php echo esc_url($ps_theme . 'assets/'); ?>cenario-aquarela-3840.webp" x="-4" y="-4" width="1608" height="908"
              preserveAspectRatio="none" />

            <!-- Nuvens translúcidas derivando suavemente no céu -->
            <g class="nuvem-viva" opacity="0.42" fill="#FFFFFF" filter="url(#mancha-aquarela)" pointer-events="none">
              <ellipse cx="445" cy="185" rx="115" ry="38" />
              <ellipse cx="525" cy="195" rx="82" ry="30" />
            </g>
            <g class="nuvem-viva nuvem-viva--2" opacity="0.34" fill="#FFFFFF" filter="url(#mancha-aquarela)"
              pointer-events="none">
              <ellipse cx="240" cy="120" rx="90" ry="28" />
            </g>

            <!-- Brilho vivo pulsante do Sol e anel tracejado girando lentamente -->
            <g pointer-events="none">
              <circle class="sol-halo-vivo" cx="1208" cy="290" r="148" fill="#FFE27A" filter="url(#mancha-aquarela)" />
              <circle class="sol-anel-tracejado" cx="1208" cy="290" r="30" fill="none" stroke="#26231E"
                stroke-width="1.4" stroke-dasharray="5 5" opacity="0.65" />
            </g>

            <!-- Pássaros batendo asas pelo céu (animados via JS) -->
            <g id="bando-passaros" fill="none" stroke="#1F1C18" stroke-width="2" stroke-linecap="round"
              stroke-linejoin="round" pointer-events="none"></g>

            <!-- Ramos vivos na copa da Araucária e pólen iluminado -->
            <g class="copa-viva" pointer-events="none">
              <g stroke="#24211C" stroke-width="1.4" fill="none" stroke-linecap="round" opacity="0.48"
                filter="url(#traco-nanquim)">
                <path d="M622 252 Q612 238 604 244 M628 246 Q624 230 632 226" />
                <path d="M895 268 Q908 256 916 262 M902 276 Q916 272 922 280" />
                <path d="M948 380 Q962 372 968 380 M952 388 Q966 388 970 396" />
              </g>
            </g>

            <!-- Borboleta delicada e brisa leve junto às florzinhas da esquerda -->
            <g transform="translate(232 742)" pointer-events="none">
              <g class="borboleta-viva">
                <path d="M0 0 C-9-10 -16-4 -8 4 C-14 10 -6 14 0 5 C6 14 14 10 8 4 C16-4 9-10 0 0 Z" fill="#F7D45E"
                  fill-opacity="0.75" stroke="#26231E" stroke-width="1.3" />
              </g>
            </g>

            <!-- Notas musicais subindo suavemente do passarinho azul na colina (Cantigas) -->
            <g transform="translate(1048 682)" fill="#26231E" font-size="16" pointer-events="none">
              <text class="nota-musical" x="0" y="0">♪</text>
              <text class="nota-musical nota-musical--2" x="14" y="6">♫</text>
            </g>

            <!-- ==================== PONTOS CLICÁVEIS DO CENÁRIO ==================== -->

            <!-- 1. Biografia dos anciões (círculo superior direito da copa) -->
            <g class="ponto-cena" data-ponto="anciaos" tabindex="0" role="button" aria-label="Biografia dos anciões">
              <circle cx="867" cy="325" r="44" fill="transparent" />
              <ellipse class="anel-destaque" cx="867" cy="325" rx="40" ry="38" fill="rgba(248, 232, 110, 0.28)"
                stroke="#181613" stroke-width="3.2" filter="url(#traco-nanquim)" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <path d="M876 284 Q892 224 940 218" fill="none" stroke="#181613" stroke-width="2.6" />
                <path d="M928 211 L942 218 L930 227" fill="none" stroke="#181613" stroke-width="2.6" />
                <text x="950" y="212" font-size="18" font-weight="700" fill="#181613">Biografia</text>
                <text x="950" y="232" font-size="18" font-weight="700" fill="#181613">dos anciões</text>
              </g>
            </g>

            <!-- 2. Conteúdos pedagógicos e culturais abertos a todo público (oval verde à esquerda da copa, fiel ao quadro branco!) -->
            <g class="ponto-cena" data-ponto="publico" tabindex="0" role="button"
              aria-label="Conteúdos pedagógicos e culturais visíveis a todo público">
              <ellipse cx="681" cy="403" rx="54" ry="62" transform="rotate(-26 681 403)" fill="transparent" />
              <ellipse class="anel-destaque" cx="681" cy="403" rx="48" ry="56" transform="rotate(-26 681 403)"
                fill="rgba(143, 198, 126, 0.24)" stroke="#181613" stroke-width="3.2" filter="url(#traco-nanquim)" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <path d="M626 392 Q568 378 532 384" fill="none" stroke="#181613" stroke-width="2.5" />
                <path d="M544 376 L530 384 L543 392" fill="none" stroke="#181613" stroke-width="2.5" />
                <text x="520" y="378" text-anchor="end" font-size="17" font-weight="700" fill="#181613">Conteúdo
                  público</text>
                <text x="520" y="398" text-anchor="end" font-size="15" font-weight="600" fill="#4A443C">Pedagógico e
                  Cultural</text>
              </g>
            </g>

            <!-- 3. Alimentação tradicional (pinhas/frutos no galho inferior direito) -->
            <g class="ponto-cena" data-ponto="comida" tabindex="0" role="button" aria-label="Alimentação tradicional">
              <circle cx="906" cy="469" r="48" fill="transparent" />
              <circle class="anel-destaque" cx="906" cy="469" r="44" fill="rgba(246, 218, 122, 0.26)" stroke="#181613"
                stroke-width="3" filter="url(#traco-nanquim)" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <path d="M952 474 Q998 482 1030 472" fill="none" stroke="#181613" stroke-width="2.5" />
                <path d="M1018 466 L1032 472 L1021 482" fill="none" stroke="#181613" stroke-width="2.5" />
                <text x="1040" y="468" font-size="17" font-weight="700" fill="#181613">Alimentação</text>
                <text x="1040" y="488" font-size="17" font-weight="700" fill="#181613">tradicional</text>
              </g>
            </g>

            <!-- 4. Sol: Trabalho sobre nossas lutas e Oficina de digitalização (fiel à seta do Sol no quadro branco!) -->
            <g class="ponto-cena" data-ponto="lutas" tabindex="0" role="button"
              aria-label="Trabalho sobre nossas lutas">
              <circle cx="1208" cy="290" r="76" fill="transparent" />
              <circle class="anel-destaque" cx="1208" cy="290" r="60" fill="rgba(255, 224, 112, 0.24)" stroke="#181613"
                stroke-width="3" filter="url(#traco-nanquim)" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1274 292 Q1316 292 1344 302" fill="none" stroke="#181613" stroke-width="2.5" />
                <path d="M1332 293 L1346 303 L1331 310" fill="none" stroke="#181613" stroke-width="2.5" />
                <text x="1356" y="296" font-size="17" font-weight="700" fill="#181613">Trabalho sobre</text>
                <text x="1356" y="316" font-size="17" font-weight="700" fill="#181613">nossas lutas</text>
              </g>
            </g>

            <!-- 5. Cantigas (passarinho azul na encosta da colina direita) -->
            <g class="ponto-cena" data-ponto="cantigas" tabindex="0" role="button" aria-label="Cantigas e Sons">
              <circle cx="1038" cy="708" r="46" fill="transparent" />
              <circle class="anel-destaque" cx="1038" cy="708" r="40" fill="rgba(130, 198, 235, 0.25)" stroke="#181613"
                stroke-width="2.8" filter="url(#traco-nanquim)" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1038 662 Q1036 622 1054 598" fill="none" stroke="#181613" stroke-width="2.5" />
                <path d="M1044 602 L1055 596 L1056 610" fill="none" stroke="#181613" stroke-width="2.5" />
                <text x="1062" y="594" font-size="18" font-weight="700" fill="#181613">Cantigas</text>
              </g>
            </g>

            <!-- 6. Ervas tradicionais (círculo tracejado no alto da serra à direita) -->
            <g class="ponto-cena" data-ponto="ervas" tabindex="0" role="button" aria-label="Ervas tradicionais e Cura">
              <circle cx="1478" cy="542" r="44" fill="transparent" />
              <circle class="anel-destaque" cx="1478" cy="542" r="34" fill="rgba(166, 198, 134, 0.28)" stroke="#181613"
                stroke-width="2.8" filter="url(#traco-nanquim)" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1474 502 Q1468 468 1446 450" fill="none" stroke="#181613" stroke-width="2.5" />
                <text x="1438" y="444" text-anchor="end" font-size="17" font-weight="700" fill="#181613">Ervas
                  tradicionais</text>
              </g>
            </g>

            <!-- 7. Porquinho rosa em aquarela real animada na base do tronco (Área da comunidade / Privado) -->
            <g class="ponto-cena" id="porco-cenario" data-ponto="comunidade" tabindex="0" role="button"
              aria-label="Área da comunidade: enviar ou solicitar materiais" transform="translate(868 792)">
              <circle cx="0" cy="0" r="64" fill="transparent" />
              <g class="porco-corpo-vivo">
                <image class="sprite-quadro ativo" id="porco-q1" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-porco-1.webp" x="-72" y="-72"
                  width="144" height="144" />
                <image class="sprite-quadro" id="porco-q2" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-porco-2.webp" x="-72" y="-72" width="144"
                  height="144" />
              </g>
              <circle class="anel-destaque" cx="0" cy="0" r="62" fill="rgba(244, 156, 178, 0.14)" stroke="#181613"
                stroke-width="2.6" />
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <text x="0" y="-74" text-anchor="middle" font-size="16" font-weight="700" fill="#181613">Área da
                  comunidade</text>
              </g>
            </g>

            <!-- 8. Animal amarelo pintado em aquarela real que CAMINHA pelo cenário (Memórias / Saberes) -->
            <g class="ponto-cena" id="animal-andante" data-ponto="memorias" tabindex="0" role="button"
              aria-label="Memórias e Saberes: vídeos, textos, fotos e busca" transform="translate(360 806)">
              <ellipse cx="0" cy="-24" rx="126" ry="74" fill="transparent" />
              <path class="anel-destaque" d="M-122 44 C-112 -58, -22 -96, 60 -74 C112 -60, 124 -2, 112 44"
                fill="rgba(245, 211, 90, 0.14)" stroke="#181613" stroke-width="2.8" />
              <g id="animal-direcao">
                <image class="sprite-quadro ativo" id="animal-q1" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-1.webp" x="-138" y="-118"
                  width="276" height="167" />
                <image class="sprite-quadro" id="animal-q2" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-2.webp" x="-138" y="-118"
                  width="276" height="167" />
                <image class="sprite-quadro" id="animal-q3" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-3.webp" x="-138" y="-118"
                  width="276" height="167" />
                <image class="sprite-quadro" id="animal-q4" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-4.webp" x="-138" y="-118"
                  width="276" height="167" />
              </g>
              <g class="chamada-seta" stroke-linecap="round" stroke-linejoin="round">
                <text x="0" y="-112" text-anchor="middle" font-size="18" font-weight="700"
                  fill="#181613">Memórias/Saberes</text>
              </g>
            </g>
          </g>
        </svg>

        <?php
        // ===== Cena vertical (tablet em pé e celular): composta com recortes da própria aquarela =====
        // Céu → copa (saberes públicos) → chão → raiz (área da comunidade). Coordenadas no viewBox 720×2100.
        $ps_aq = esc_url($ps_theme . 'assets/cenario-aquarela-3840.webp');
        $ps_v_titulo = static fn(string $k, string $padrao): string => (string) ($ps_paineis[$k]['titulo'] ?? $padrao);
        $ps_v_pontos = [ // chave, x, y, lado do rótulo, título padrão
          ['lutas', 560, 410, 'esq', 'Nossas lutas'],
          ['anciaos', 480, 846, 'baixo', 'Biografia dos anciões'],
          ['publico', 271, 933, 'baixo', 'Conteúdos públicos'],
          ['comida', 524, 1008, 'baixo', 'Alimentação tradicional'],
          ['cantigas', 673, 1277, 'esq', 'Cantigas'],
          ['ervas', 616, 1573, 'esq', 'Ervas tradicionais'],
        ];
        ?>
        <svg id="cena-vertical" viewBox="0 0 720 2100" role="group"
          aria-label="Aquarela vertical: do céu à raiz da araucária. Toque nos desenhos para abrir cada saber.">
          <defs>
            <filter id="v-mancha" x="-25%" y="-25%" width="150%" height="150%">
              <feTurbulence type="fractalNoise" baseFrequency="0.028" numOctaves="3" seed="11" result="n" />
              <feDisplacementMap in="SourceGraphic" in2="n" scale="14" xChannelSelector="R" yChannelSelector="G" />
            </filter>
            <filter id="v-traco" x="-10%" y="-10%" width="120%" height="120%">
              <feTurbulence type="fractalNoise" baseFrequency="0.06" numOctaves="2" seed="5" result="r" />
              <feDisplacementMap in="SourceGraphic" in2="r" scale="1.6" xChannelSelector="R" yChannelSelector="G" />
            </filter>
            <!-- Borda de aquarela: elipse borrada e deslocada por ruído (vinhetas) -->
            <filter id="v-borda" x="-20%" y="-20%" width="140%" height="140%">
              <feGaussianBlur stdDeviation="14" result="b" />
              <feTurbulence type="fractalNoise" baseFrequency="0.035" numOctaves="3" seed="3" result="n" />
              <feDisplacementMap in="b" in2="n" scale="46" xChannelSelector="R" yChannelSelector="G" />
            </filter>
            <mask id="v-mascara-sol"><ellipse cx="560" cy="410" rx="158" ry="150" fill="#fff" filter="url(#v-borda)" /></mask>
            <mask id="v-mascara-morro"><ellipse cx="580" cy="1598" rx="150" ry="118" fill="#fff" filter="url(#v-borda)" /></mask>
            <mask id="v-mascara-flores"><ellipse cx="150" cy="1598" rx="160" ry="92" fill="#fff" filter="url(#v-borda)" /></mask>
            <linearGradient id="v-funde" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#fff" stop-opacity="0" /><stop offset=".22" stop-color="#fff" />
              <stop offset=".84" stop-color="#fff" /><stop offset="1" stop-color="#fff" stop-opacity="0" />
            </linearGradient>
            <mask id="v-mascara-centro"><rect x="0" y="480" width="720" height="1013" fill="url(#v-funde)" /></mask>
            <linearGradient id="v-terra" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#C9963A" stop-opacity="0" /><stop offset=".25" stop-color="#C9963A" stop-opacity=".16" />
              <stop offset="1" stop-color="#7A4E2E" stop-opacity=".22" />
            </linearGradient>
          </defs>

          <rect width="720" height="2100" fill="#FAF8F3" />

          <!-- Céu: nuvens da pintura (paralaxe leve) -->
          <g class="v-paralaxe" data-fator="0.12">
            <svg x="0" y="0" width="720" height="780" viewBox="60 0 414 448" preserveAspectRatio="xMidYMid slice">
              <image href="<?php echo $ps_aq; ?>" x="-4" y="-4" width="1608" height="908" preserveAspectRatio="none" />
            </svg>
            <g class="v-nuvem" fill="#fff" opacity=".45" filter="url(#v-mancha)">
              <ellipse cx="170" cy="400" rx="120" ry="34" /><ellipse cx="250" cy="412" rx="80" ry="26" />
            </g>
          </g>

          <!-- Copa, tronco e chão: recorte central da aquarela (araucária com os medalhões) -->
          <g mask="url(#v-mascara-centro)">
            <svg x="0" y="480" width="720" height="1013" viewBox="440 0 640 900" preserveAspectRatio="xMidYMid slice">
              <image href="<?php echo $ps_aq; ?>" x="-4" y="-4" width="1608" height="908" preserveAspectRatio="none" />
            </svg>
          </g>

          <!-- Sol: vinheta da própria pintura -->
          <g class="v-paralaxe" data-fator="0.06">
            <g class="v-sol-halo"><circle cx="560" cy="410" r="150" fill="#FFE27A" opacity=".28" filter="url(#v-mancha)" /></g>
            <g mask="url(#v-mascara-sol)">
              <svg x="390" y="240" width="340" height="340" viewBox="1030 112 356 356">
                <image href="<?php echo $ps_aq; ?>" x="-4" y="-4" width="1608" height="908" preserveAspectRatio="none" />
              </svg>
            </g>
            <circle class="v-sol-anel" cx="560" cy="410" r="34" fill="none" stroke="#26231E" stroke-width="1.6" stroke-dasharray="5 5" opacity=".6" />
          </g>

          <!-- Pássaros -->
          <g class="v-passaros" fill="none" stroke="#1F1C18" stroke-width="2.4" stroke-linecap="round">
            <g class="v-ave" style="--y:150px;--d:26s;--a:0s"><path d="M-16 0 Q-7 -8 0 0 Q7 -8 16 0" /></g>
            <g class="v-ave" style="--y:230px;--d:34s;--a:-12s"><path d="M-12 0 Q-5 -6 0 0 Q5 -6 12 0" /></g>
            <g class="v-ave" style="--y:95px;--d:41s;--a:-25s"><path d="M-10 0 Q-4 -5 0 0 Q4 -5 10 0" /></g>
          </g>

          <!-- Grimpas da araucária caindo devagar -->
          <g class="v-grimpas" fill="none" stroke="#2F4A2C" stroke-width="2" stroke-linecap="round" filter="url(#v-traco)">
            <path class="v-grimpa" style="--x:250px;--d:13s;--a:-2s" d="M0 0 l6 14 M3 7 l-5 3 M4 10 l5 -2" />
            <path class="v-grimpa" style="--x:430px;--d:16s;--a:-9s" d="M0 0 l-5 15 M-2 6 l5 2 M-3 10 l-5 -1" />
            <path class="v-grimpa" style="--x:560px;--d:12s;--a:-5s" d="M0 0 l4 13 M2 6 l-5 2" />
            <path class="v-grimpa" style="--x:330px;--d:18s;--a:-14s" d="M0 0 l-4 14 M-2 7 l5 1" />
          </g>

          <!-- Chão: morro com as ervas e as flores (vinhetas da pintura) -->
          <g mask="url(#v-mascara-morro)">
            <svg x="430" y="1470" width="300" height="256" viewBox="1270 420 352 300" preserveAspectRatio="xMidYMid slice">
              <image href="<?php echo $ps_aq; ?>" x="-4" y="-4" width="1608" height="908" preserveAspectRatio="none" />
            </svg>
          </g>
          <g mask="url(#v-mascara-flores)">
            <svg x="0" y="1500" width="300" height="195" viewBox="60 640 400 260" preserveAspectRatio="xMidYMid slice">
              <image href="<?php echo $ps_aq; ?>" x="-4" y="-4" width="1608" height="908" preserveAspectRatio="none" />
            </svg>
          </g>

          <!-- Raiz: área reservada da comunidade -->
          <rect x="0" y="1560" width="720" height="540" fill="url(#v-terra)" />
          <g filter="url(#v-mancha)" opacity=".5">
            <ellipse cx="200" cy="1700" rx="260" ry="70" fill="#D9C7A0" /><ellipse cx="540" cy="1760" rx="240" ry="64" fill="#CDB587" />
            <ellipse cx="360" cy="2000" rx="420" ry="120" fill="#B8956A" opacity=".55" />
          </g>
          <g class="v-raizes" fill="none" stroke="#3B2A1E" stroke-width="2.4" stroke-linecap="round" filter="url(#v-traco)">
            <path pathLength="1" d="M371 1490 C368 1600 372 1700 360 1790 C350 1870 330 1950 290 2040" />
            <path pathLength="1" d="M366 1640 C320 1690 250 1720 170 1790 C120 1835 80 1880 40 1930" />
            <path pathLength="1" d="M376 1650 C430 1700 520 1730 600 1800 C640 1840 670 1880 700 1940" />
            <path pathLength="1" d="M362 1760 C330 1830 260 1870 200 1960" />
            <path pathLength="1" d="M372 1770 C410 1840 470 1890 520 1990" />
            <path pathLength="1" d="M300 1720 C270 1745 240 1752 205 1748" />
            <path pathLength="1" d="M430 1712 C470 1735 500 1738 540 1733" />
          </g>
          <g class="v-raiz-texto" text-anchor="middle">
            <text class="v-serifa" x="360" y="1936" font-size="46" fill="#181613">Raiz</text>
            <text x="360" y="1972" font-size="21" fill="#4A443C">Memórias reservadas da comunidade</text>
          </g>
          <g class="ponto-cena v-ponto v-entrar" data-ponto="comunidade" tabindex="0" role="button"
            aria-label="<?php echo esc_attr($ps_t('botao_entrar')); ?>: área da comunidade" transform="translate(360 2040)">
            <rect x="-118" y="-34" width="236" height="68" rx="4" fill="#B83E22" />
            <text x="0" y="9" text-anchor="middle" font-size="24" font-weight="700" fill="#fff"><?php echo $ps_t('botao_entrar'); ?> na raiz</text>
          </g>

          <!-- Porquinho na base do tronco (Área da comunidade) -->
          <g class="ponto-cena v-ponto" data-ponto="comunidade" tabindex="0" role="button" aria-label="Área da comunidade" transform="translate(470 1385)">
            <circle r="56" fill="transparent" />
            <g class="v-porco">
              <image class="v-quadro" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-porco-1.webp" x="-66" y="-66" width="132" height="132" />
              <image class="v-quadro v-quadro-2" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-porco-2.webp" x="-66" y="-66" width="132" height="132" />
            </g>
          </g>

          <!-- Cachorro pintado andando pelo chão (Memórias e Saberes); o rótulo anda junto -->
          <g class="v-caminho">
            <g class="ponto-cena v-ponto v-animal" data-ponto="memorias" tabindex="0" role="button" aria-label="<?php echo esc_attr($ps_v_titulo('memorias', 'Memórias e saberes')); ?>" style="--i:6">
              <ellipse cx="0" cy="-30" rx="96" ry="60" fill="transparent" />
              <g class="v-animal-dir">
                <?php for ($q = 1; $q <= 4; $q++) : ?>
                <image class="v-quadro v-passo-<?php echo $q; ?>" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-<?php echo $q; ?>.webp" x="-104" y="-88" width="207" height="125" />
                <?php endfor; ?>
              </g>
              <g class="v-rotulo" transform="translate(0 -100)">
                <text text-anchor="middle"><tspan class="v-num">07</tspan> <?php echo esc_html($ps_v_titulo('memorias', 'Memórias e saberes')); ?></text>
              </g>
            </g>
          </g>

          <!-- Pontos da pintura com rótulo visível (no toque não existe hover) -->
          <?php foreach ($ps_v_pontos as $i => [$k, $x, $y, $lado, $padrao]) :
              $titulo = $ps_v_titulo($k, $padrao);
              [$tx, $ty, $ancora] = match ($lado) { 'esq' => [-54, 8, 'end'], 'dir' => [54, 8, 'start'], default => [0, 72, 'middle'] }; ?>
          <g class="ponto-cena v-ponto" data-ponto="<?php echo esc_attr($k); ?>" tabindex="0" role="button"
            aria-label="<?php echo esc_attr($titulo); ?>" transform="translate(<?php echo (int) $x; ?> <?php echo (int) $y; ?>)" style="--i:<?php echo (int) $i; ?>">
            <circle r="46" fill="transparent" />
            <circle class="v-pulso" r="30" fill="none" stroke="#B83E22" stroke-width="2.4" />
            <circle class="v-anel" r="30" fill="rgba(250,248,243,.18)" stroke="#181613" stroke-width="2.6" />
            <g class="v-rotulo" transform="translate(<?php echo $tx; ?> <?php echo $ty; ?>)">
              <text text-anchor="<?php echo $ancora; ?>"><tspan class="v-num"><?php echo esc_html(str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT)); ?></tspan> <?php echo esc_html($titulo); ?></text>
            </g>
          </g>
          <?php endforeach; ?>
        </svg>

        <div class="grao-papel" aria-hidden="true"></div>

        <p class="dica-cenario">Clique nos desenhos animados do cenário para explorar ou role para ver todas as seções
        </p>

        <!-- Camada de Zoom Interativo (abre sobre a aquarela ampliada, fiel ao vídeo) -->
        <div class="camada-zoom" id="camada-zoom" role="dialog" aria-modal="false" aria-label="Detalhe do saber">
          <div class="zoom-interno" id="zoom-interno"></div>
        </div>
      </div>
    </section>

    <?php else : ?>
    <section class="capa-simples" aria-labelledby="capa-titulo">
      <div class="capa-simples-interno">
        <span class="etiqueta-capa"><?php echo esc_html($ps_povo['nome']); ?></span>
        <h1 id="capa-titulo"><?php echo $ps_t('hero_titulo'); ?></h1>
        <?php // Resumo do povo (Configurações → Povo deste site) informa mais que repetir o nome; sem ele, o subtítulo ?>
        <p class="capa-subtitulo"><?php echo esc_html(($ps_povo['resumo'] ?? '') !== '' ? $ps_povo['resumo'] : $ps->texto('hero_subtitulo')); ?></p>
        <a class="atalho-capa" href="#secoes">Explorar as seções <svg aria-hidden="true"><use href="#i-seta" /></svg></a>
      </div>
    </section>
    <?php endif; ?>

    <section id="secoes" aria-labelledby="secoes-titulo">
      <div class="secoes-interno">
        <div class="secoes-cabeca">
          <div>
            <span class="etiqueta"><?php echo $ps_t('secoes_etiqueta'); ?></span>
            <h2 id="secoes-titulo"><?php echo $ps_t('secoes_titulo'); ?></h2>
          </div>
          <p><?php echo $ps_t('secoes_apoio'); ?></p>
        </div>

        <ol class="cartoes">
          <?php foreach ($ps_areas as $n => $area) : ?>
          <li>
            <a class="cartao" href="<?php echo esc_url($area['caminho']); ?>">
              <span class="cartao-quadro">
                <?php if ($area['foto']) : ?>
                <img src="<?php echo esc_url($area['foto']); ?>" alt="" loading="lazy" decoding="async">
                <?php else : ?>
                <span class="cartao-sem-foto" aria-hidden="true"><?php echo esc_html(mb_substr($area['titulo'], 0, 1)); ?></span>
                <?php endif; ?>
              </span>
              <span class="cartao-meta">
                <span class="cartao-num"><?php echo esc_html(str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT)); ?></span>
                <span class="cartao-rotulo"><?php echo esc_html($area['rotulo']); ?></span>
              </span>
              <h3><?php echo esc_html($area['titulo']); ?></h3>
              <span class="cartao-texto"><?php echo esc_html($area['texto']); ?></span>
              <span class="cartao-ver">Ver acervo <svg aria-hidden="true"><use href="#i-seta" /></svg></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ol>

        <div class="revelacao">
          <h2><?php echo $ps_t('revelacao_titulo'); ?></h2>
          <p class="revelacao-lak"><?php if ($ps->texto('revelacao_lingua') !== '') : ?><span lang="<?php echo esc_attr($ps_povo['lingua']); ?>"><?php echo $ps_t('revelacao_lingua'); ?></span><?php endif; ?><?php echo $ps_t('revelacao_apoio'); ?></p>
        </div>

        <div class="faq">
          <h2><?php echo $ps_t('faq_titulo'); ?></h2>
          <div class="faq-lista">
          <?php foreach ($ps->perguntas() as $faq) : ?>
          <details>
            <summary><span><?php echo esc_html($faq['pergunta']); ?></span><span class="faq-icone" aria-hidden="true"></span></summary>
            <div class="faq-resposta texto-corrido"><?php echo wp_kses_post(wpautop($faq['resposta'])); ?></div>
          </details>
          <?php endforeach; ?>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="rodape">
    <div class="rodape-interno">
      <div>
        <a class="marca" href="#conteudo"><svg aria-hidden="true">
            <use href="#i-araucaria" />
          </svg><span><?php echo $ps_t('marca'); ?></span></a>
        <p><?php echo $ps_t('rodape_texto'); ?></p>
      </div>
      <nav aria-label="Saberes no rodapé">
        <h2>Saberes</h2>
        <ul>
          <?php foreach ($ps_areas as $area) : ?>
          <li><a href="<?php echo esc_url($area['caminho']); ?>"><?php echo esc_html($area['titulo']); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <nav aria-label="Portal">
        <h2>Portal</h2>
        <ul>
          <?php foreach ($ps->menu('rodape') as $item) : ?>
          <li><a <?php echo $ps_link($item); ?>><?php echo esc_html($item['titulo']); ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </footer>

  <!-- Script base: vale para todo povo (menu móvel, header, revelação ao rolar) -->
  <script type="module">
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
    const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)");
    const painelMenu = $("#painel-menu");
    const botaoMenu = $("#botao-menu");

    // O que fica atrás do menu aberto: não rola, não recebe toque nem foco (inert)
    const atrasDoMenu = Array.from(document.body.children)
      .filter((el) => el !== painelMenu && el.id !== "topo-acoes" && !["SCRIPT", "STYLE", "LINK"].includes(el.tagName));
    // Trava a rolagem fixando o body onde está (o Safari antigo ignora overflow:hidden no toque) e devolve ao fechar
    let yAntesDoMenu = 0;
    function travarRolagem(travar) {
      const html = document.documentElement;
      if (travar === html.classList.contains("menu-movel-aberto")) return;
      if (travar) {
        yAntesDoMenu = scrollY;
        document.body.style.top = `-${yAntesDoMenu}px`;
      }
      html.classList.toggle("menu-movel-aberto", travar);
      if (!travar) {
        document.body.style.top = "";
        html.style.scrollBehavior = "auto"; // volta sem animar
        scrollTo(0, yAntesDoMenu);
        html.style.scrollBehavior = "";
      }
    }
    function abreMenuMovel(abrir) {
      if (!painelMenu || !botaoMenu) return;
      painelMenu.classList.toggle("aberto", abrir);
      botaoMenu.setAttribute("aria-expanded", String(abrir));
      botaoMenu.setAttribute("aria-label", abrir ? "Fechar menu" : "Abrir menu");
      travarRolagem(abrir);
      for (const el of atrasDoMenu) el.inert = abrir;
      if (abrir) painelMenu.querySelector("a, button")?.focus({ preventScroll: true });
    }
    // Girou o celular ou alargou a janela até o menu de desktop: não deixa a página travada
    matchMedia("(min-width: 1025px)").addEventListener("change", (m) => { if (m.matches) abreMenuMovel(false); });
    if (botaoMenu && painelMenu) {
      botaoMenu.addEventListener("click", () => abreMenuMovel(botaoMenu.getAttribute("aria-expanded") !== "true"));
      painelMenu.addEventListener("click", (e) => {
        if (e.target === painelMenu || e.target.hasAttribute("data-fechar-menu")) abreMenuMovel(false);
      });
    }

    document.addEventListener("ps:fechar-menu", () => abreMenuMovel(false));
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && painelMenu?.classList.contains("aberto")) abreMenuMovel(false);
    });

    /* Header: marca rolagem e recolhe ao descer (volta ao subir) */
    const topoAcoes = $("#topo-acoes");
    let ultimoY = scrollY;
    const aoRolar = () => {
      const y = scrollY;
      topoAcoes?.classList.toggle("rolado", y > 24);
      if (Math.abs(y - ultimoY) < 6) return;
      const descendo = y > ultimoY && y > innerHeight * 0.6;
      topoAcoes?.classList.toggle("oculto", descendo && !painelMenu?.classList.contains("aberto"));
      ultimoY = y;
    };
    addEventListener("scroll", aoRolar, { passive: true });
    aoRolar();

    /* Revelação suave das seções ao rolar */
    if ("IntersectionObserver" in window && !reduzirMovimento.matches) {
      document.documentElement.classList.add("revela-js");
      const io = new IntersectionObserver((entradas) => {
        for (const e of entradas) if (e.isIntersecting) { e.target.classList.add("visivel"); io.unobserve(e.target); }
      }, { rootMargin: "0px 0px -8% 0px" });
      for (const el of $$(".secoes-cabeca, .cartoes > li, .revelacao, .faq")) {
        if (el.matches(".cartoes > li")) el.style.setProperty("--d", `${([...el.parentNode.children].indexOf(el) % 5) * 60}ms`);
        io.observe(el);
      }
    }
  </script>

<?php if ($ps->temPintura()) : ?>
  <!-- Script da pintura: só para povos com cena em aquarela -->
  <script type="module">
    const ASSETS = "<?php echo esc_url($ps_theme . 'assets/'); ?>";
    const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)");

    const HOME = "<?php echo esc_url($ps_home); ?>";
    const urlAbs = (h) => /^(https?:)?\/\/|^\/|^#/.test(h) ? h : HOME + h;
    const pad2 = (n) => String(n).padStart(2, "0");
    const escHtml = (t) => String(t).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
    const SETA = '<svg aria-hidden="true"><use href="#i-seta" /></svg>';
    /* Mesma fonte dos cards renderizados no servidor (HomeRepository::areas) */
    const SABERES = <?php echo wp_json_encode($ps_areas, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
    /* Tolerante: o editor pode apagar uma área no painel */
    const porSlug = (slug) => SABERES.find((s) => s.slug === slug) || { foto: "", titulo: "", texto: "", rotulo: "" };


    /* ==================== ANIMAÇÃO CONTÍNUA + CÂMERA VIEWBOX 4K SEM PERDA DE NITIDEZ ==================== */
    const palco = $("#palco-aquarela");
    const cenaSvg = $("#cena-svg");
    const animalGrupo = $("#animal-andante");
    const animalDir = $("#animal-direcao");
    const quadrosAnimal = [$("#animal-q1"), $("#animal-q2"), $("#animal-q3"), $("#animal-q4")];
    const porcoGrupo = $("#porco-cenario");
    const quadrosPorco = [$("#porco-q1"), $("#porco-q2")];
    const bandoEl = $("#bando-passaros");

    const estadoAnimal = {
      x: 120,
      dir: 1,
      vel: 0.036,
      quadroIdx: 0,
      acumQuadro: 0,
      pausado: false,
      pausaAte: 0,
    };

    let porcoHover = false;
    porcoGrupo.addEventListener("pointerenter", () => { porcoHover = true; });
    porcoGrupo.addEventListener("pointerleave", () => { porcoHover = false; });

    // Câmera SVG nativa (interpola viewBox para re-renderizar vetores e aquarela 4K com nitidez total no zoom!)
    const cam = {
      x: 0, y: 0, w: 1600, h: 900,
      deX: 0, deY: 0, deW: 1600, deH: 900,
      paraX: 0, paraY: 0, paraW: 1600, paraH: 900,
      t0: 0, dur: 680, animando: false,
    };

    const easeOutForte = (t) => 1 - Math.pow(1 - t, 3.4);

    function definirAlvoCamera(cx, cy, escala, dur = 680) {
      const nw = 1600 / escala;
      const nh = 900 / escala;
      const nx = Math.max(0, Math.min(1600 - nw, cx - nw / 2));
      const ny = Math.max(0, Math.min(900 - nh, cy - nh / 2));
      cam.deX = cam.x; cam.deY = cam.y; cam.deW = cam.w; cam.deH = cam.h;
      cam.paraX = nx; cam.paraY = ny; cam.paraW = nw; cam.paraH = nh;
      cam.t0 = performance.now();
      cam.dur = dur;
      cam.animando = true;
    }

    // Pássaros desenhados à mão voando e batendo asas no céu
    const aves = [
      { x: 180, y: 122, vel: 0.032, escala: 1.0, fase: 0 },
      { x: 680, y: 92, vel: 0.025, escala: 0.82, fase: 2.1 },
      { x: 1120, y: 158, vel: 0.029, escala: 0.9, fase: 4.2 },
    ].map((a) => {
      const p = document.createElementNS("http://www.w3.org/2000/svg", "path");
      bandoEl.appendChild(p);
      return { ...a, el: p };
    });

    animalGrupo.addEventListener("pointerenter", () => { estadoAnimal.pausado = true; });
    animalGrupo.addEventListener("pointerleave", () => { estadoAnimal.pausado = false; });
    animalGrupo.addEventListener("focus", () => { estadoAnimal.pausado = true; });
    animalGrupo.addEventListener("blur", () => { estadoAnimal.pausado = false; });

    let zoomAtivo = null;
    let timerPainel = 0;
    let tAnterior = performance.now();

    function trocarQuadro(lista, idxAtivo) {
      for (let i = 0; i < lista.length; i++) {
        lista[i].classList.toggle("ativo", i === idxAtivo);
      }
    }

    // Cena vertical (tablet em pé e celular): mesma media query do CSS
    const CARROSSEL_ESTREITO = matchMedia("(max-width: 480px)");
    const MODO_VERTICAL = matchMedia("(max-width: 767px), (max-width: 1024px) and (orientation: portrait)");

    function animarCena(agora) {
      // Cena horizontal oculta: não gasta bateria animando o que ninguém vê
      if (MODO_VERTICAL.matches) { tAnterior = agora; setTimeout(() => requestAnimationFrame(animarCena), 400); return; }
      const dt = Math.min(64, agora - tAnterior);
      tAnterior = agora;

      // 1. Interpolação suave de câmera no viewBox (nitidez 4K nativa em qualquer zoom!)
      if (cam.animando) {
        const u = Math.min(1, (agora - cam.t0) / cam.dur);
        const k = easeOutForte(u);
        cam.x = cam.deX + (cam.paraX - cam.deX) * k;
        cam.y = cam.deY + (cam.paraY - cam.deY) * k;
        cam.w = cam.deW + (cam.paraW - cam.deW) * k;
        cam.h = cam.deH + (cam.paraH - cam.deH) * k;
        cenaSvg.setAttribute("viewBox", `${cam.x.toFixed(2)} ${cam.y.toFixed(2)} ${cam.w.toFixed(2)} ${cam.h.toFixed(2)}`);
        if (u >= 1) cam.animando = false;
      }

      // 2. Pássaros voando continuamente (mesmo durante o zoom, igual ao vídeo f_15!)
      for (const ave of aves) {
        ave.x += ave.vel * dt;
        if (ave.x > 1680) {
          ave.x = -80;
          ave.y = 80 + Math.random() * 110;
        }
        const batida = Math.sin(agora * 0.009 + ave.fase);
        const asaY = -8 * batida;
        const yVoo = ave.y + Math.sin(agora * 0.002 + ave.fase) * 5;
        const s = ave.escala;
        ave.el.setAttribute(
          "d",
          `M${(ave.x - 16 * s).toFixed(1)} ${(yVoo + asaY * s).toFixed(1)} Q${(ave.x - 7 * s).toFixed(1)} ${(yVoo - 7 * s).toFixed(1)} ${ave.x.toFixed(1)} ${yVoo.toFixed(1)} Q${(ave.x + 7 * s).toFixed(1)} ${(yVoo - 7 * s).toFixed(1)} ${(ave.x + 16 * s).toFixed(1)} ${(yVoo + asaY * s).toFixed(1)}`
        );
      }

      // 3. Animação viva do porquinho em aquarela (sorri/mexe orelha a cada ~3.5s ou no hover)
      const porcoFeliz = porcoHover || (agora % 4200 > 2900);
      trocarQuadro(quadrosPorco, porcoFeliz ? 1 : 0);

      // 4. Caminhada em 4 quadros reais pintados em aquarela do bicho amarelo
      if (!zoomAtivo) {
        const emPausaNatural = agora < estadoAnimal.pausaAte;
        if (!estadoAnimal.pausado && !emPausaNatural) {
          estadoAnimal.x += estadoAnimal.dir * estadoAnimal.vel * dt;
          estadoAnimal.acumQuadro += dt;
          if (estadoAnimal.acumQuadro >= 165) {
            estadoAnimal.acumQuadro = 0;
            estadoAnimal.quadroIdx = (estadoAnimal.quadroIdx + 1) % 4;
            trocarQuadro(quadrosAnimal, estadoAnimal.quadroIdx);
          }

          if (estadoAnimal.x > 650) {
            estadoAnimal.x = 650;
            estadoAnimal.dir = -1;
            estadoAnimal.pausaAte = agora + 1400;
            trocarQuadro(quadrosAnimal, 0);
          } else if (estadoAnimal.x < 135) {
            estadoAnimal.x = 135;
            estadoAnimal.dir = 1;
            estadoAnimal.pausaAte = agora + 1200;
            trocarQuadro(quadrosAnimal, 0);
          }
        } else {
          trocarQuadro(quadrosAnimal, 0);
        }

        const ySolo = 808 + Math.sin(estadoAnimal.x * 0.014) * 4;
        animalGrupo.setAttribute("transform", `translate(${estadoAnimal.x.toFixed(1)} ${ySolo.toFixed(1)})`);
        animalDir.setAttribute("transform", `scale(${estadoAnimal.dir} 1)`);
      }

      requestAnimationFrame(animarCena);
    }
    requestAnimationFrame(animarCena);

    /* ==================== CENA VERTICAL: rótulos, raízes e paralaxe ==================== */
    (() => {
      const cenaV = document.getElementById("cena-vertical");
      if (!cenaV) return;
      const movimento = !matchMedia("(prefers-reduced-motion: reduce)").matches;
      if (movimento && "IntersectionObserver" in window) {
        cenaV.classList.add("v-anima");
        const io = new IntersectionObserver((itens) => {
          for (const it of itens) if (it.isIntersecting) { it.target.classList.add("visivel"); io.unobserve(it.target); }
        }, { rootMargin: "0px 0px -12% 0px" });
        cenaV.querySelectorAll(".v-ponto, .v-raizes").forEach((el) => io.observe(el));
      }
      if (!movimento) return;
      const camadas = [...cenaV.querySelectorAll(".v-paralaxe")];
      let visivel = false, pendente = false;
      const aplicar = () => {
        pendente = false;
        if (!visivel || !MODO_VERTICAL.matches) return;
        const r = cenaV.getBoundingClientRect();
        const unidades = Math.max(0, -r.top) * (720 / r.width); // px de rolagem → unidades do viewBox
        for (const c of camadas) c.style.transform = `translateY(${(unidades * Number(c.dataset.fator)).toFixed(1)}px)`;
      };
      new IntersectionObserver(([it]) => { visivel = it.isIntersecting; }).observe(cenaV);
      addEventListener("scroll", () => { if (!pendente) { pendente = true; requestAnimationFrame(aplicar); } }, { passive: true });
    })();

    /* ==================== HOVER SINCRONIZADO ENTRE MENU E PINTURA ==================== */
    for (const btn of $$("[data-foco]")) {
      const alvo = $(`.ponto-cena[data-ponto="${btn.dataset.foco}"]`);
      if (!alvo) continue;
      btn.addEventListener("pointerenter", () => alvo.classList.add("destacado"));
      btn.addEventListener("pointerleave", () => alvo.classList.remove("destacado"));
      btn.addEventListener("focus", () => alvo.classList.add("destacado"));
      btn.addEventListener("blur", () => alvo.classList.remove("destacado"));
    }

    /* ==================== RETRATOS COMPLETOS DOS ANCIÕES (FIÉIS AO FRAME 00:26, SEM CABELO CORTADO) ==================== */
    const RETRATO_FEMININO = `<svg viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">
      <!-- Cabelo longo completo repartido ao meio com fios grisalhos -->
      <path d="M80 22 C46 22 33 46 33 78 C33 102 31 120 27 135 C37 137 45 135 52 131 L108 131 C115 135 123 137 133 135 C129 120 127 102 127 78 C127 46 114 22 80 22 Z" fill="#2A2826" stroke="#1E1C1A" stroke-width="2.6" stroke-linejoin="round"/>
      <!-- Fios brancos/grisalhos da sabedoria acompanhando a risca do cabelo -->
      <path d="M77 25 C58 29 44 43 39 66 M74 31 C56 38 46 50 42 68 M83 25 C102 29 116 43 121 66 M86 31 C104 38 114 50 118 68 M37 98 C36 112 34 123 32 132 M123 98 C124 112 126 123 128 132" stroke="#E8E6E1" stroke-width="2" stroke-linecap="round"/>
      <!-- Pescoço, ombros e colar de contas -->
      <path d="M40 142 C46 131 58 127 80 127 C102 127 114 131 120 142" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.6" stroke-linecap="round"/>
      <path d="M67 112 V128 C67 133 93 133 93 128 V112" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.4"/>
      <g fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2">
        <circle cx="62" cy="131" r="2.6"/><circle cx="68" cy="134" r="2.6"/><circle cx="74" cy="136" r="2.6"/>
        <circle cx="80" cy="136.5" r="2.6"/><circle cx="86" cy="136" r="2.6"/><circle cx="92" cy="134" r="2.6"/><circle cx="98" cy="131" r="2.6"/>
      </g>
      <!-- Orelhas e brincos de pena -->
      <path d="M46 74 C40 74 39 88 46 90" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.4"/>
      <path d="M114 74 C120 74 121 88 114 90" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.4"/>
      <path d="M43 92 C39 102 39 114 43 121 C47 114 47 102 43 92 Z" fill="#E8E6E1" stroke="#1E1C1A" stroke-width="2"/>
      <line x1="43" y1="93" x2="43" y2="119" stroke="#1E1C1A" stroke-width="1.5"/>
      <path d="M117 92 C113 102 113 114 117 121 C121 114 121 102 117 92 Z" fill="#E8E6E1" stroke="#1E1C1A" stroke-width="2"/>
      <line x1="117" y1="93" x2="117" y2="119" stroke="#1E1C1A" stroke-width="1.5"/>
      <!-- Rosto -->
      <path d="M46 66 C46 46 62 40 80 40 C98 40 114 46 114 66 V84 C114 104 97 118 80 118 C63 118 46 104 46 84 Z" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.6"/>
      <!-- Franja repartida natural sobre a testa -->
      <path d="M46 66 C53 50 68 42 79 37 C91 42 107 50 114 66 C109 53 94 43 80 39 C66 43 51 53 46 66 Z" fill="#2A2826" stroke="#1E1C1A" stroke-width="2"/>
      <!-- Linhas de expressão na testa, sobrancelhas e olhos -->
      <path d="M66 51 Q80 48 94 51 M69 55 Q80 53 91 55" stroke="#1E1C1A" stroke-width="1.6" stroke-linecap="round"/>
      <path d="M56 64 Q64 60 72 63 M88 63 Q96 60 104 64" stroke="#1E1C1A" stroke-width="2.4" stroke-linecap="round"/>
      <circle cx="64" cy="72" r="3.2" fill="#1E1C1A"/><circle cx="96" cy="72" r="3.2" fill="#1E1C1A"/>
      <path d="M58 77 Q64 80 70 77 M90 77 Q96 80 102 77" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
      <path d="M54 71 L51 69 M54 74 L51 75 M106 71 L109 69 M106 74 L109 75" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
      <!-- Nariz, linhas do sorriso e boca -->
      <path d="M80 68 L77 84 Q80 87 84 84" stroke="#1E1C1A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M67 88 Q63 95 65 101 M93 88 Q97 95 95 101" stroke="#1E1C1A" stroke-width="1.7" stroke-linecap="round"/>
      <path d="M70 97 Q80 102 90 97" stroke="#1E1C1A" stroke-width="2.3" stroke-linecap="round"/>
      <path d="M76 103 Q80 105 84 103" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
      <!-- Pintura facial tradicional monocromática nas bochechas e queixo -->
      <path d="M48 81 L56 86 L48 91 M52 81 L60 86 L52 91" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M112 81 L104 86 L112 91 M108 81 L100 86 L108 91" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M75 110 V117 M80 110 V118 M85 110 V117" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round"/>
    </svg>`;

    const RETRATO_MASCULINO = `<svg viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">
      <!-- Cabelo na altura dos ombros atrás das orelhas + topo completo -->
      <path d="M80 22 C49 22 39 40 39 64 L34 126 C42 128 50 127 56 124 L104 124 C110 127 118 128 126 126 L121 64 C121 40 111 22 80 22 Z" fill="#242220" stroke="#1E1C1A" stroke-width="2.6" stroke-linejoin="round"/>
      <line x1="80" y1="23" x2="80" y2="38" stroke="#E8E6E1" stroke-width="2"/>
      <path d="M41 96 L39 123 M46 100 L45 124 M119 96 L121 123 M114 100 L115 124" stroke="#E8E6E1" stroke-width="1.9" stroke-linecap="round"/>
      <!-- Orelhas com adorno circular -->
      <path d="M44 70 C36 70 36 89 44 91" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.5"/>
      <path d="M116 70 C124 70 124 89 116 91" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.5"/>
      <circle cx="42" cy="91" r="3.2" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2"/>
      <circle cx="118" cy="91" r="3.2" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2"/>
      <!-- Rosto do ancião -->
      <path d="M44 60 C44 45 60 40 80 40 C100 40 116 45 116 60 V86 C116 108 99 123 80 123 C61 123 44 108 44 86 Z" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.6"/>
      <!-- Faixa tradicional na testa -->
      <path d="M42 48 C56 41 104 41 118 48 L119 39 C104 33 56 33 41 39 Z" fill="#ECEAE4" stroke="#1E1C1A" stroke-width="2.5" stroke-linejoin="round"/>
      <!-- Rugas de sabedoria, sobrancelhas e olhos -->
      <path d="M62 53 Q80 49 98 53 M66 57 Q80 54 94 57" stroke="#1E1C1A" stroke-width="1.7" stroke-linecap="round"/>
      <path d="M54 64 Q63 60 72 64 M88 64 Q97 60 106 64" stroke="#1E1C1A" stroke-width="2.6" stroke-linecap="round"/>
      <circle cx="64" cy="72" r="3.2" fill="#1E1C1A"/><circle cx="96" cy="72" r="3.2" fill="#1E1C1A"/>
      <path d="M57 77 Q64 81 71 77 M89 77 Q96 81 103 77" stroke="#1E1C1A" stroke-width="1.6" stroke-linecap="round"/>
      <path d="M53 71 L49 69 M53 74 L49 76 M107 71 L111 69 M107 74 L111 76" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
      <!-- Nariz largo, sulcos do rosto, sorriso e queixo -->
      <path d="M77 68 L74 84 C74 88 86 88 86 84 L83 68" stroke="#1E1C1A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M64 87 C58 94 58 103 62 109 M96 87 C102 94 102 103 98 109" stroke="#1E1C1A" stroke-width="1.9" stroke-linecap="round"/>
      <path d="M67 99 Q80 105 93 99" stroke="#1E1C1A" stroke-width="2.4" stroke-linecap="round"/>
      <path d="M73 106 Q80 109 87 106 M73 115 Q80 119 87 115" stroke="#1E1C1A" stroke-width="1.7" stroke-linecap="round"/>
      <!-- Pintura facial tradicional monocromática nas bochechas -->
      <path d="M46 82 L54 87 L46 92 M50 82 L58 87 L50 92" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
      <path d="M114 82 L106 87 L114 92 M110 82 L102 87 L110 92" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>`;

    /* ==================== CONFIGURAÇÃO DOS PAINEIS FIEL AO VÍDEO ==================== */
    /* Conteúdo editável em "Painéis da pintura" (PainelRepository); aqui fica só a câmera de cada ponto */
    const CAMERA = {
      anciaos: { x: 1090, y: 272, s: 2.38 },
      comida: { x: 960, y: 465, s: 2.3 },
      cantigas: { x: 1080, y: 690, s: 2.35 },
      ervas: { x: 1380, y: 545, s: 2.35 },
      lutas: { x: 1208, y: 290, s: 2.25 },
      publico: { x: 681, y: 403, s: 2.3 },
    };
    // Links do povo (config/portal.php + Configurações → Povo deste site). Sem link = sem botão.
    const SESSAO = <?php echo wp_json_encode([
      'logado' => $ps_sessao['logado'], 'nome' => $ps_sessao['nome'],
      'urlEntrar' => $ps_sessao['urlEntrar'], 'urlSair' => $ps_sessao['urlSair'],
      'rotuloEntrar' => $ps->texto('botao_entrar'), 'rotuloSair' => $ps->texto('botao_sair'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    // Envio e pedido agora são telas do próprio portal (validadas e examinadas), não formulários externos
    const LINKS = <?php echo wp_json_encode(!empty($ps_povo['nome']) ? ['envio' => PortalSaberes\Http\EnviarController::url(), 'solicitacao' => PortalSaberes\Http\PedirController::url()] : (object) [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES); ?>;
    const botaoLink = (tipo, classe, texto) => LINKS[tipo]
      ? `<a class="${classe}" href="${escHtml(LINKS[tipo])}">${escHtml(texto)}</a>`
      : "";
    const CONTEUDO_PAINEIS = <?php echo wp_json_encode($ps_paineis, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const PAINEIS = Object.fromEntries(
      Object.entries(CONTEUDO_PAINEIS)
        .filter(([chave]) => CAMERA[chave])
        .map(([chave, p]) => [chave, { ...p, foco: CAMERA[chave] }])
    );

    const zoomInterno = $("#zoom-interno");

    function marcarPontoAtivo(chave) {
      for (const el of $$(".ponto-cena")) {
        el.classList.toggle("ativo", el.dataset.ponto === chave);
      }
    }

    function focarCamera(x, y, s) {
      clearTimeout(timerPainel);
      palco.classList.remove("painel-visivel");
      definirAlvoCamera(x, y, s, 660);
      timerPainel = setTimeout(() => {
        if (zoomAtivo) palco.classList.add("painel-visivel");
      }, 320);
    }

    function fecharZoom() {
      clearTimeout(timerPainel);
      zoomAtivo = null;
      marcarPontoAtivo(null);
      document.body.classList.remove("em-zoom-ativo");
      palco.classList.remove("painel-visivel");
      palco.classList.remove("em-zoom");
      definirAlvoCamera(800, 450, 1, 600);
    }

    function abrirPainel(chave) {
      if (document.activeElement && document.activeElement !== document.body) {
        document.activeElement.blur?.();
      }
      document.dispatchEvent(new Event("ps:fechar-menu"));
      if (scrollY > 80 && !MODO_VERTICAL.matches) window.scrollTo({ top: 0, behavior: "smooth" });
      zoomAtivo = chave;
      marcarPontoAtivo(chave);
      document.body.classList.add("em-zoom-ativo");
      palco.classList.add("em-zoom");

      // 1. Painel Memórias / Saberes (idêntico ao frame 00:15 do vídeo!)
      if (chave === "memorias") {
        const camX = Math.max(320, Math.min(900, estadoAnimal.x + 230));
        focarCamera(camX, 742, 2.05);
        zoomInterno.innerHTML = `
          <div class="painel-memorias">
            <div class="memorias-cabeca">
              <h2>Memórias/Saberes</h2>
              <button type="button" class="btn-voltar" data-voltar><svg aria-hidden="true"><use href="#i-seta" /></svg>Voltar</button>
            </div>
            <div class="memorias-centro">
              <div class="memorias-opcoes">
                <a class="opcao-midia" href="<?php echo esc_url($ps_home); ?>saberes/audiovisual/">
                  <svg viewBox="0 0 64 76" fill="none" stroke="#181613" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 6 H42 L56 20 V70 H8 Z" fill="#FFFFFF"/>
                    <path d="M42 6 V20 H56"/>
                    <polygon points="23,29 23,48 40,38.5" fill="#F5D35A"/>
                    <line x1="16" y1="58" x2="48" y2="58"/>
                    <circle cx="24" cy="58" r="2.2" fill="#181613"/>
                  </svg>
                  <span>VÍDEOS</span>
                </a>
                <a class="opcao-midia" href="<?php echo esc_url($ps_home); ?>saberes/biblioteca/">
                  <svg viewBox="0 0 64 76" fill="none" stroke="#181613" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 6 H42 L56 20 V70 H8 Z" fill="#FFFFFF"/>
                    <path d="M42 6 V20 H56"/>
                    <line x1="17" y1="30" x2="46" y2="30"/>
                    <line x1="17" y1="39" x2="46" y2="39"/>
                    <line x1="17" y1="48" x2="46" y2="48"/>
                    <line x1="17" y1="57" x2="36" y2="57"/>
                  </svg>
                  <span>TEXTOS</span>
                </a>
                <a class="opcao-midia" href="<?php echo esc_url($ps_home); ?>saberes/fotografias/">
                  <svg viewBox="0 0 64 76" fill="none" stroke="#181613" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 6 H42 L56 20 V70 H8 Z" fill="#FFFFFF"/>
                    <path d="M42 6 V20 H56"/>
                    <circle cx="40" cy="33" r="4.5" fill="#F5D35A"/>
                    <polygon points="15,58 27,42 36,53 43,46 50,58" fill="#B8D49C"/>
                  </svg>
                  <span>FOTOS</span>
                </a>
              </div>
              <div class="barra-busca">
                <label class="sr-only" for="campo-busca-mem">Buscar nas memórias</label>
                <input id="campo-busca-mem" type="search" placeholder="Buscar nas memórias..." autocomplete="off">
                <svg class="icone-lupa" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                  <circle cx="10.5" cy="10.5" r="6.5"/><line x1="15.5" y1="15.5" x2="21" y2="21"/>
                </svg>
              </div>
              <div class="resultados-memorias" id="resultados-memorias"></div>
            </div>
          </div>`;
        const inp = $("#campo-busca-mem", zoomInterno);
        const cont = $("#resultados-memorias", zoomInterno);
        inp.addEventListener("input", (e) => {
          const t = (e.target.value || "").trim().toLowerCase();
          if (!t) { cont.innerHTML = ""; return; }
          const filtrados = SABERES.filter((s) => (s.titulo + " " + s.texto + " " + s.rotulo).toLowerCase().includes(t));
          cont.innerHTML = filtrados.length
            ? filtrados.map((s) => `<a class="pilula-resultado" href="${s.caminho}">${s.titulo} →</a>`).join("")
            : `<span class="pilula-resultado">Nenhum resultado para "${escHtml(e.target.value)}"</span>`;
        });
        return;
      }

      // 2. Painel Área da Comunidade (botão Entrar / Porquinho rosa)
      if (chave === "comunidade") {
        focarCamera(868, 760, 2.3);
        zoomInterno.innerHTML = `
          <div class="painel-editorial">
            <div class="editorial-esq">
              <h2>Área da<br>comunidade</h2>
              <button type="button" class="btn-voltar" data-voltar><svg aria-hidden="true"><use href="#i-seta" /></svg>Voltar</button>
            </div>
            <div class="editorial-dir">
              <h3>Acesso e envio colaborativo de materiais</h3>
              <p class="editorial-texto">Memórias, saberes e registros de família alimentados pela oficina de digitalização. Envie novos materiais da cultura indígena de Santa Catarina ou solicite acesso autorizado pela comunidade a arquivos em alta resolução.</p>
              <p class="editorial-texto">${SESSAO.logado
                ? `Você entrou como <strong>${escHtml(SESSAO.nome)}</strong>.`
                : "Para ver os materiais guardados pela comunidade, entre com a conta dada pela curadoria."}</p>
              <div class="acoes-painel">
                ${SESSAO.logado
                  ? `<a class="btn-acao-secundaria" href="${escHtml(SESSAO.urlSair)}">${escHtml(SESSAO.rotuloSair)}</a>`
                  : `<a class="btn-acao-primaria" href="${escHtml(SESSAO.urlEntrar)}">${escHtml(SESSAO.rotuloEntrar)} →</a>`}
                ${botaoLink("envio", SESSAO.logado ? "btn-acao-primaria" : "btn-acao-secundaria", "Enviar material ao acervo →")}
                ${botaoLink("solicitacao", "btn-acao-secundaria", "Pedir material em alta resolução")}
              </div>
            </div>
          </div>`;
        return;
      }

      // 3. Painel Biografia dos anciões & Seções com Carrossel limpo (idêntico ao frame 00:26!)
      const cfg = PAINEIS[chave];
      if (!cfg) return;
      focarCamera(cfg.foco.x, cfg.foco.y, cfg.foco.s);

      let offset = 0;
      const total = cfg.itens.length;
      zoomInterno.innerHTML = `
        <div class="painel-editorial">
          <div class="editorial-esq">
            <h2>${escHtml(cfg.titulo)}</h2>
            <button type="button" class="btn-voltar" data-voltar><svg aria-hidden="true"><use href="#i-seta" /></svg>Voltar</button>
          </div>
          <div class="editorial-dir">
            <h3>${escHtml(cfg.subtitulo)}</h3>
            <p class="editorial-texto">${escHtml(cfg.texto)}</p>
            <p class="editorial-chamada">${escHtml(cfg.chamada)}</p>
            <div class="carrossel-pessoas">
              <button type="button" class="seta-carrossel" id="carr-ant" aria-label="Anterior">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 19 8 12 15 5"/></svg>
              </button>
              <div class="carrossel-palco" id="palco-carrossel">
                <div class="grade-pessoas" id="grade-carrossel"></div>
              </div>
              <button type="button" class="seta-carrossel" id="carr-prox" aria-label="Próximo">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 19 16 12 9 5"/></svg>
              </button>
            </div>
            <p class="carrossel-pos" aria-live="polite"></p>
          </div>
        </div>`;

      if (!total) {
        zoomInterno.querySelector(".editorial-chamada")?.remove();
        zoomInterno.querySelector(".carrossel-pessoas")?.remove();
      }
      const grade = $("#grade-carrossel", zoomInterno);
      const pos = $(".carrossel-pos", zoomInterno);
      /* Quantos cards cabem por vez: 2 em telas estreitas (nomes legíveis), 3 no resto. Mesma regra do CSS. */
      const porVez = () => (CARROSSEL_ESTREITO.matches ? 2 : 3);
      const setas = zoomInterno.querySelectorAll(".seta-carrossel");
      const cardHtml = (it) => `
        <a class="card-pessoa" href="${escHtml(urlAbs(it.href))}">
          <span class="card-pessoa-quadro">
            ${it.foto ? `<img src="${escHtml(it.foto)}" alt="" loading="lazy" decoding="async">` : (it.retrato === "masculino" ? RETRATO_MASCULINO : RETRATO_FEMININO)}
          </span>
          <span class="card-pessoa-legenda">
            <span class="card-pessoa-num">${pad2(cfg.itens.indexOf(it) + 1)}</span>
            <strong>${escHtml(it.nome)}</strong>
          </span>
          <span class="card-pessoa-ver">Ver ${SETA}</span>
        </a>`;

      let animFila = null;
      const renderRest = () => {
        grade.style.gridTemplateColumns = "";
        grade.style.transform = "";
        const visiveis = [];
        const n = porVez();
        for (let i = 0; i < Math.min(n, total); i++) visiveis.push(cfg.itens[(offset + i) % total]);
        grade.innerHTML = visiveis.map(cardHtml).join("");
        setas.forEach((b) => { b.hidden = total <= n; });
        if (pos) pos.textContent = total > n ? `${pad2(offset + 1)} / ${pad2(total)}` : "";
      };

      const moverFila = (dir) => {
        const prevOffset = offset;
        offset = (offset + dir + total) % total;

        const cols = getComputedStyle(grade).gridTemplateColumns.trim().split(/\s+/).length;
        if (reduzirMovimento.matches || total <= porVez() || cols < 2 || !grade.children.length) {
          renderRest();
          return;
        }

        if (animFila) {
          animFila.cancel();
          animFila = null;
          grade.style.gridTemplateColumns = "";
          grade.style.transform = "";
        }

        const cardW = grade.children[0].getBoundingClientRect().width;
        const gap = parseFloat(getComputedStyle(grade).columnGap || getComputedStyle(grade).gap) || 24;
        const passo = cardW + gap;
        const base = dir > 0 ? prevOffset : offset;
        const fila = [];
        const nFila = porVez() + 1;
        for (let i = 0; i < nFila; i++) fila.push(cfg.itens[(base + i) % total]);

        grade.style.gridTemplateColumns = `repeat(${nFila}, ${cardW}px)`;
        grade.innerHTML = fila.map(cardHtml).join("");

        const de = dir > 0 ? "translate3d(0, 0, 0)" : `translate3d(${-passo}px, 0, 0)`;
        const para = dir > 0 ? `translate3d(${-passo}px, 0, 0)` : "translate3d(0, 0, 0)";
        const anim = grade.animate(
          [{ transform: de }, { transform: para }],
          { duration: 520, easing: "cubic-bezier(0.16, 1, 0.3, 1)", fill: "forwards" }
        );
        animFila = anim;
        anim.finished
          .then(() => {
            if (animFila !== anim) return;
            animFila = null;
            anim.cancel();
            renderRest();
          })
          .catch(() => {});
      };

      renderRest();
      CARROSSEL_ESTREITO.onchange = () => { if (!animFila) renderRest(); };
      $("#carr-ant", zoomInterno).addEventListener("click", (ev) => { ev.currentTarget.blur(); moverFila(-1); });
      $("#carr-prox", zoomInterno).addEventListener("click", (ev) => { ev.currentTarget.blur(); moverFila(1); });
    }

    /* Eventos globais de clique e teclado (sem deixar retângulo de foco em cliques de mouse/toque) */
    document.addEventListener("click", (e) => {
      const btnVoltar = e.target.closest("[data-voltar]");
      if (btnVoltar) { btnVoltar.blur(); fecharZoom(); return; }

      const btnAbrir = e.target.closest("[data-abrir]");
      if (btnAbrir) { btnAbrir.blur(); abrirPainel(btnAbrir.dataset.abrir); return; }

      const ponto = e.target.closest(".ponto-cena");
      if (ponto) { ponto.blur?.(); abrirPainel(ponto.dataset.ponto); return; }

      if (zoomAtivo && e.target.id === "camada-zoom") fecharZoom();
    });

    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        if (zoomAtivo) fecharZoom();
      }
      if (zoomAtivo && (e.key === "ArrowLeft" || e.key === "ArrowRight")) {
        const btn = e.key === "ArrowLeft" ? $("#carr-ant", zoomInterno) : $("#carr-prox", zoomInterno);
        if (btn) { e.preventDefault(); btn.click(); }
      }
      if ((e.key === "Enter" || e.key === " ") && document.activeElement?.classList.contains("ponto-cena")) {
        e.preventDefault();
        abrirPainel(document.activeElement.dataset.ponto);
      }
    });

    /* Seleção na pintura: segundo traço "à mão" ao lado de cada anel */
    for (const anel of $$(".ponto-cena .anel-destaque")) {
      if (!anel.hasAttribute("filter")) anel.setAttribute("filter", "url(#traco-nanquim)");
      const caixa = anel.getBBox();
      const cx = caixa.x + caixa.width / 2, cy = caixa.y + caixa.height / 2;
      const eco = anel.cloneNode(false);
      eco.setAttribute("class", "anel-eco");
      eco.setAttribute("fill", "none");
      eco.setAttribute("transform", `${anel.getAttribute("transform") || ""} rotate(7 ${cx} ${cy}) translate(${cx} ${cy}) scale(1.06) translate(${-cx} ${-cy})`.trim());
      anel.after(eco);
    }

    /* Apresentação: na primeira visita, mostra um a um o que é clicável na pintura
       (essencial no celular, onde não existe hover). Para ao primeiro toque ou tecla. */
    const pontosCena = $$(".ponto-cena");
    if (pontosCena.length && !reduzirMovimento.matches && !sessionStorage.getItem("ps-tour")) {
      let passoTour = 0, timerTour = null;
      const limpar = () => pontosCena.forEach((p) => p.classList.remove("apresentando"));
      const encerrar = () => { clearTimeout(timerTour); limpar(); sessionStorage.setItem("ps-tour", "1"); };
      const avancar = () => {
        limpar();
        if (passoTour >= pontosCena.length || zoomAtivo) return encerrar();
        pontosCena[passoTour++].classList.add("apresentando");
        timerTour = setTimeout(avancar, 1150);
      };
      timerTour = setTimeout(avancar, 2200);
      for (const ev of ["pointerdown", "keydown", "wheel", "touchstart"]) addEventListener(ev, encerrar, { once: true, passive: true });
    }

  </script>
<?php endif; ?>
<?php wp_footer(); ?>
</body>

</html>