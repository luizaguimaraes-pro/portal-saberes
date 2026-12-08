<?php
if (!defined("ABSPATH")) exit;
$ps_theme = trailingslashit(get_template_directory_uri());
$ps_home = trailingslashit(home_url("/"));
?>
<!doctype html>
<html lang="pt-BR">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title>Saberes Laklãnõ Xokleng · Saberes do Passado, Palavras do Presente</title>
  <meta name="description"
    content="Portal de saberes do povo Laklãnõ Xokleng: arqueologia, arte, audiovisual, biblioteca, comida, cura, fotografias, línguas, mapa e sons, em áudio, vídeo, textos e fotos.">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:title" content="Saberes Laklãnõ Xokleng · Saberes do Passado, Palavras do Presente">
  <meta property="og:description"
    content="Portal de saberes do povo Laklãnõ Xokleng: arqueologia, arte, audiovisual, biblioteca, comida, cura, fotografias, línguas, mapa e sons.">
  <meta property="og:image" content="assets/og-saberes.jpg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" type="image/svg+xml"
    href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232F4A2C' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 22V7M12 15c-3 0-6-1.5-7-6M12 15c3 0 6-1.5 7-6M12 11c-2 0-3.5-1-4-4M12 11c2 0 3.5-1 4-4M3 9h4M17 9h4M6 7h4M14 7h4M10 5h4'/%3E%3C/svg%3E">

  <link rel="preload" as="image" href="<?php echo esc_url($ps_theme . 'assets/'); ?>cenario-aquarela-3840.webp" fetchpriority="high">
  <link rel="preload" as="image" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-animal-1.webp">
  <link rel="preload" as="image" href="<?php echo esc_url($ps_theme . 'assets/'); ?>sprite-porco-1.webp">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap">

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
      --urucum: #C44528;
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
  </style>
<?php wp_head(); ?>
</head>

<body>
  <a class="pular" href="#secoes">Pular para as seções</a>

  <svg style="display:none" aria-hidden="true">
    <defs>
      <symbol id="i-cadeado" viewBox="0 0 256 256">
        <path fill="currentColor"
          d="M208,80H176V56a48,48,0,0,0-96,0V80H48A16,16,0,0,0,32,96V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V96A16,16,0,0,0,208,80ZM96,56a32,32,0,0,1,64,0V80H96ZM208,208H48V96H208V208Z" />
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
  <header class="topo-acoes" id="topo-acoes">
    <nav class="menu-topo" aria-label="Navegação principal">
      <a href="#secoes">Saberes</a>
      <a href="<?php echo esc_url($ps_home); ?>saberes/mapa/">Mapa</a>
      <a href="<?php echo esc_url($ps_home); ?>noticias/">Notícias</a>
      <a href="<?php echo esc_url($ps_home); ?>quem-somos/">Quem somos</a>
    </nav>
    <button class="btn-entrar" type="button" data-abrir="comunidade">Entrar</button>
    <button class="botao-menu" id="botao-menu" type="button" aria-expanded="false" aria-controls="painel-menu"
      aria-label="Abrir menu"><span></span><span></span></button>
  </header>

  <div class="painel-menu" id="painel-menu" role="dialog" aria-modal="true" aria-label="Menu">
    <ul>
      <li><a href="#secoes" data-fechar-menu>Todos os Saberes</a></li>
      <li><button type="button" data-abrir="anciaos">Biografia dos anciões</button></li>
      <li><button type="button" data-abrir="comida">Alimentação tradicional</button></li>
      <li><button type="button" data-abrir="cantigas">Cantigas</button></li>
      <li><button type="button" data-abrir="ervas">Ervas tradicionais</button></li>
      <li><button type="button" data-abrir="memorias">Memórias e Saberes</button></li>
      <li><a href="<?php echo esc_url($ps_home); ?>saberes/mapa/">Mapa</a></li>
      <li><a href="<?php echo esc_url($ps_home); ?>noticias/">Notícias</a></li>
      <li><a href="<?php echo esc_url($ps_home); ?>quem-somos/">Quem somos</a></li>
      <li><button type="button" data-abrir="comunidade">Entrar · Área da comunidade</button></li>
    </ul>
  </div>

  <main id="conteudo" tabindex="-1">
    <section id="historia" aria-label="Cenário vivo em aquarela dos Saberes Laklãnõ Xokleng">
      <div class="palco-aquarela" id="palco-aquarela">

        <!-- Título e atalhos no canto superior esquerdo (fiel ao vídeo) -->
        <div class="hero-cabecalho">
          <h1>Saberes do Passado, Palavras do Presente</h1>
          <p class="hero-subtitulo">Saberes Laklãnõ-Xokleng</p>
          <nav class="menu-cenario" aria-label="Temas em destaque no cenário">
            <button type="button" data-abrir="anciaos" data-foco="anciaos">Biografia dos anciões</button>
            <button type="button" data-abrir="comida" data-foco="comida">Alimentação tradicional</button>
            <button type="button" data-abrir="cantigas" data-foco="cantigas">Cantigas</button>
            <button type="button" data-abrir="ervas" data-foco="ervas">Ervas tradicionais</button>
            <button type="button" data-abrir="lutas" data-foco="lutas">Trabalho sobre nossas lutas</button>
            <a class="atalho-todas" href="#secoes">Explorar todas as seções ↓</a>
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

        <div class="grao-papel" aria-hidden="true"></div>

        <p class="dica-cenario">Clique nos desenhos animados do cenário para explorar ou role para ver todas as seções
        </p>

        <!-- Camada de Zoom Interativo (abre sobre a aquarela ampliada, fiel ao vídeo) -->
        <div class="camada-zoom" id="camada-zoom" role="dialog" aria-modal="false" aria-label="Detalhe do saber">
          <div class="zoom-interno" id="zoom-interno"></div>
        </div>
      </div>
    </section>

    <section id="secoes" aria-labelledby="secoes-titulo">
      <div class="secoes-interno">
        <div class="secoes-cabeca">
          <div>
            <span class="etiqueta">Seções da copa</span>
            <h2 id="secoes-titulo">Por onde você quer começar?</h2>
          </div>
          <p>Áreas de conhecimento com áudio, vídeo, textos, mapas e fotografias compartilhados pelo Portal de Saberes.
          </p>
        </div>
        <div class="cartoes" data-template="cartoes">
          <noscript>
            <ul>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/arqueologia/">Arqueologia</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/arte/">Arte</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/audiovisual/">Audiovisual</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/biblioteca/">Biblioteca</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/comida/">Comida</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/cura/">Cura</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/fotografias/">Fotografias</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/linguas/">Línguas</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/mapa/">Mapa</a></li>
              <li><a href="<?php echo esc_url($ps_home); ?>saberes/sons/">Sons</a></li>
            </ul>
          </noscript>
        </div>

        <div class="revelacao">
          <h2>Saberes do passado, palavras do presente.</h2>
          <p class="revelacao-lak"><span lang="xok">Mẽ a ka mũ te u tẽ</span> · Memória viva dos povos Laklãnõ, Guarani
            e Kaingang na Terra Indígena Laklãnõ</p>
        </div>

        <div class="faq">
          <h2>Perguntas sobre o portal</h2>
          <details>
            <summary><span>Quem decide o que é publicado na copa?</span><span aria-hidden="true"></span></summary>
            <p>A própria comunidade Laklãnõ Xokleng, junto à curadoria do acervo. Todo material enviado passa por
              revisão antes de ficar aberto ao público.</p>
          </details>
          <details>
            <summary><span>O que fica guardado na área reservada da comunidade?</span><span aria-hidden="true"></span>
            </summary>
            <p>Registros familiares, histórias reservadas e arquivos em alta resolução cuja circulação depende de
              autorização da comunidade e dos autores.</p>
          </details>
          <details>
            <summary><span>Como pedir materiais em alta resolução ou falar com a autoria?</span><span
                aria-hidden="true"></span></summary>
            <p class="texto-corrido">Para uso educacional, pesquisa ou contato com quem produziu cada material, preencha
              o <a
                href="https://docs.google.com/forms/d/e/1FAIpQLSewEoH32jibc45Q00YF-wXwaeA2lRuDl-H_6W9a26q63jZT2Q/viewform"
                target="_blank" rel="noopener noreferrer">formulário de solicitação</a>.</p>
          </details>
          <details>
            <summary><span>Posso usar os conteúdos do portal em sala de aula?</span><span aria-hidden="true"></span>
            </summary>
            <p>Sim. Os materiais públicos são abertos para estudo e ensino, respeitando sempre os créditos das aldeias,
              autores e narradores indicados em cada seção.</p>
          </details>
          <details>
            <summary><span>Como envio fotos, áudios ou documentos da minha família?</span><span
                aria-hidden="true"></span></summary>
            <p class="texto-corrido">Basta enviar pelo <a
                href="https://docs.google.com/forms/d/e/1FAIpQLSfLuDjUyBYIzC82rAC3DHTnHwgbKJuY-0c3Hr7EeCORfgDaqg/viewform"
                target="_blank" rel="noopener noreferrer">formulário colaborativo do portal</a>. O material passa pela
              curadoria antes da publicação.</p>
          </details>
          <details>
            <summary><span>O portal original continua disponível?</span><span aria-hidden="true"></span></summary>
            <p class="texto-corrido">Sim, todas as seções, notícias e acervos seguem ativos no <a
                href="https://portaldesabereslak.wixsite.com/portaldesaberes" target="_blank"
                rel="noopener noreferrer">Portal de Saberes Laklãnõ</a>.</p>
          </details>
        </div>
      </div>
    </section>
  </main>

  <footer class="rodape">
    <div class="rodape-interno">
      <div>
        <a class="marca" href="#conteudo"><svg aria-hidden="true">
            <use href="#i-araucaria" />
          </svg><span>Saberes Laklãnõ Xokleng</span></a>
        <p>Projeto realizado com a comunidade Laklãnõ Xokleng e recursos do Prêmio Elisabete Anderle de Apoio à Cultura,
          Fundação Catarinense de Cultura e Governo de Santa Catarina.</p>
      </div>
      <nav aria-label="Saberes no rodapé">
        <h2>Saberes</h2>
        <ul data-template="rodape"></ul>
      </nav>
      <nav aria-label="Portal">
        <h2>Portal</h2>
        <ul>
          <li><a href="<?php echo esc_url($ps_home); ?>quem-somos/">Quem somos</a></li>
          <li><a href="<?php echo esc_url($ps_home); ?>noticias/">Notícias</a></li>
          <li><a href="https://portaldesabereslak.wixsite.com/portaldesaberes" target="_blank"
              rel="noopener noreferrer">Portal de 2020 (Wix)</a></li>
          <li><a
              href="https://docs.google.com/forms/d/e/1FAIpQLSfLuDjUyBYIzC82rAC3DHTnHwgbKJuY-0c3Hr7EeCORfgDaqg/viewform"
              target="_blank" rel="noopener noreferrer">Enviar material</a></li>
          <li><a href="https://www.instagram.com/portaldesaberes/" target="_blank"
              rel="noopener noreferrer">Instagram</a></li>
          <li><a href="https://www.youtube.com/channel/UCgkMnKJ4myj13WGmxMz8v0Q/videos" target="_blank"
              rel="noopener noreferrer">YouTube</a></li>
          <li><a href="https://drive.google.com/drive/u/7/folders/1MEw9a3ER3H98KoiL-UoSNyLmNsU6C_n9" target="_blank"
              rel="noopener noreferrer">Política de privacidade</a></li>
        </ul>
      </nav>
    </div>
  </footer>

  <script type="module">
    const ASSETS = "<?php echo esc_url($ps_theme . 'assets/'); ?>";
    const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)");
    const WIX = (id, ext = "jpg", w = 640, h = 640) =>
      `https://static.wixstatic.com/media/380868_${id}~mv2.${ext}/v1/fill/w_${w},h_${h},al_c,q_85/380868_${id}~mv2.${ext}`;

    const SABERES = [
      {
        slug: "arqueologia", caminho: "<?php echo esc_url($ps_home); ?>saberes/arqueologia/", titulo: "Arqueologia", rotulo: "Copa",
        foto: "<?php echo esc_url($ps_theme . 'assets/'); ?>capa-arqueologia.jpg",
        texto: "Acampamentos antigos no Vale do Itajaí, casas tradicionais, arcos, flechas e artefatos arqueológicos Laklãnõ."
      },
      {
        slug: "arte", caminho: "<?php echo esc_url($ps_home); ?>saberes/arte/", titulo: "Arte", rotulo: "Artesanato · Desenhos · Danças",
        foto: WIX("4daaab6428d14e1fb01fb9b9b5f3099e"),
        subtopicos: [
          { titulo: "Artesanato", caminho: "<?php echo esc_url($ps_home); ?>saberes/arte/?sub=artesanato" },
          { titulo: "Desenhos", caminho: "<?php echo esc_url($ps_home); ?>saberes/arte/?sub=desenhos" },
          { titulo: "Danças", caminho: "<?php echo esc_url($ps_home); ?>saberes/arte/?sub=dancas" },
        ],
        texto: "Artesanato, desenhos e danças produzidos pelas famílias, artistas e escolas das aldeias."
      },
      {
        slug: "audiovisual", caminho: "<?php echo esc_url($ps_home); ?>saberes/audiovisual/", titulo: "Audiovisual", rotulo: "Copa · Vídeos",
        foto: "https://static.wixstatic.com/media/380868_c880162b18e3428583439b93fa1a75d4~mv2.jpg/v1/fill/w_640,h_640,al_c,q_85/003_edited.jpg",
        texto: "Filmes, entrevistas e registros em vídeo realizados na Terra Indígena Laklãnõ."
      },
      {
        slug: "biblioteca", caminho: "<?php echo esc_url($ps_home); ?>saberes/biblioteca/", titulo: "Biblioteca", rotulo: "Livros · Acadêmicos · Escolares",
        foto: WIX("57a71a76b6584438b713188b69b13d95"),
        subtopicos: [
          { titulo: "Livros", caminho: "<?php echo esc_url($ps_home); ?>saberes/biblioteca/?sub=livros" },
          { titulo: "Trabalhos acadêmicos", caminho: "<?php echo esc_url($ps_home); ?>saberes/biblioteca/?sub=academicos" },
          { titulo: "Trabalhos escolares", caminho: "<?php echo esc_url($ps_home); ?>saberes/biblioteca/?sub=escolares" },
        ],
        texto: "Livros, pesquisas acadêmicas e produções escolares sobre a história e os saberes Laklãnõ Xokleng."
      },
      {
        slug: "comida", caminho: "<?php echo esc_url($ps_home); ?>saberes/comida/", titulo: "Comida", rotulo: "Alimentação tradicional",
        foto: "<?php echo esc_url($ps_theme . 'assets/'); ?>capa-comida.jpg",
        texto: "Comida Laklãnõ na atualidade, alimentos tradicionais, pinhão, modos de preparo, colheita e memória alimentar."
      },
      {
        slug: "cura", caminho: "<?php echo esc_url($ps_home); ?>saberes/cura/", titulo: "Cura", rotulo: "Ervas tradicionais",
        foto: "<?php echo esc_url($ps_theme . 'assets/'); ?>capa-cura.jpg",
        texto: "Apresentação de medicamentos Laklãnõ, ervas medicinais e práticas de cuidado compartilhadas pela comunidade."
      },
      {
        slug: "fotografias", caminho: "<?php echo esc_url($ps_home); ?>saberes/fotografias/", titulo: "Fotografias", rotulo: "Memória visual",
        foto: "<?php echo esc_url($ps_theme . 'assets/'); ?>capa-fotografias.png",
        texto: "Imagens antigas Laklãnõ, retratos, lugares e momentos históricos guardados pela comunidade."
      },
      {
        slug: "linguas", caminho: "<?php echo esc_url($ps_home); ?>saberes/linguas/", titulo: "Línguas", rotulo: "Língua Laklãnõ",
        foto: WIX("709ae7c6e1754de2b74c2d2d7b6454c8"),
        texto: "Palavras, expressões, áudios e materiais didáticos para aprender e fortalecer a língua Laklãnõ."
      },
      {
        slug: "mapa", caminho: "<?php echo esc_url($ps_home); ?>saberes/mapa/", titulo: "Mapa", rotulo: "Copa · Território", claro: true,
        foto: "https://static.wixstatic.com/media/380868_2bca86f43fcd4594bc01ca6cb1cb080e~mv2.png/v1/fill/w_800,h_580,al_c,q_85/AUSDHUAHSDHUAS3.png",
        texto: "Cartografia viva das aldeias, rios e lugares de memória na Terra Indígena Laklãnõ."
      },
      {
        slug: "sons", caminho: "<?php echo esc_url($ps_home); ?>saberes/sons/", titulo: "Sons", rotulo: "Cantigas e Paisagens Sonoras",
        foto: "https://static.wixstatic.com/media/380868_0b00cb4193664c0d97b2a1d97bcd68b1~mv2.jpg/v1/fill/w_640,h_640,al_c,q_85/380868_0b00cb4193664c0d97b2a1d97bcd68b1~mv2.webp",
        texto: "Cantos, histórias orais e paisagens sonoras gravadas com os mais velhos e lideranças."
      },
    ];

    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
    const porSlug = (slug) => SABERES.find((s) => s.slug === slug);

    /* Renderiza cartões das 10 seções e rodapé */
    $("[data-template=rodape]").innerHTML = SABERES.map((s) => `<li><a href="${s.caminho}">${s.titulo}</a></li>`).join("");
    $("[data-template=cartoes]").innerHTML = SABERES.map((s) => `
      <a class="cartao${s.claro ? " cartao--claro" : ""}" href="${s.caminho}" style="--cartao-foto:url('${s.foto}')">
        <div class="cartao-fundo" aria-hidden="true"></div>
        <div class="cartao-pelicula" aria-hidden="true"></div>
        <div class="cartao-topo">
          <span class="cartao-rotulo">${s.rotulo}</span>
          <span class="cartao-seta" aria-hidden="true"><svg><use href="#i-seta"/></svg></span>
        </div>
        <div class="cartao-base">
          <h3>${s.titulo}</h3>
          <p>${s.texto}</p>
          ${s.subtopicos ? `<div class="cartao-subtopicos">${s.subtopicos.map((sub) => `<span>${sub.titulo}</span>`).join("")}</div>` : ""}
        </div>
      </a>`).join("");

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

    function animarCena(agora) {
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
    const PAINEIS = {
      anciaos: {
        // Enquadramento idêntico ao frame 00:26: medalhão amarelo+preto vivo no canto inferior esquerdo e Sol suave ao fundo
        foco: { x: 1090, y: 272, s: 2.38 },
        titulo: "Biografia<br>dos anciões",
        subtitulo: "Texto de introdução",
        texto: "Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Quis ipsum suspendisse ultrices gravida. Risus commodo viverra maecenas.",
        chamada: "Clique nas imagens abaixo para ler as biografias:",
        itens: [
          { nome: "Pessoa 1", href: "saberes/biblioteca/", svg: RETRATO_FEMININO },
          { nome: "Pessoa 2", href: "saberes/audiovisual/", svg: RETRATO_MASCULINO },
          { nome: "Pessoa 3", href: "saberes/fotografias/", svg: RETRATO_FEMININO },
          { nome: "Pessoa 4", href: "saberes/sons/", svg: RETRATO_MASCULINO },
        ],
      },
      comida: {
        foco: { x: 960, y: 465, s: 2.3 },
        titulo: "Alimentação<br>tradicional",
        subtitulo: "Colheita do pinhão, preparo tradicional e memória alimentar",
        texto: "A araucária e o pinhão estão no centro da alimentação e do calendário cultural Laklãnõ Xokleng, ao lado das receitas de família, do preparo tradicional e da memória alimentar das aldeias.",
        chamada: "Clique nas imagens abaixo para explorar os registros:",
        itens: [
          { nome: "Comida Laklãnõ", href: "saberes/comida/", foto: porSlug("comida").foto },
          { nome: "Ervas e Cuidado", href: "saberes/cura/", foto: porSlug("cura").foto },
          { nome: "Mapa e Coleta", href: "saberes/mapa/", foto: porSlug("mapa").foto },
          { nome: "Memória em Fotos", href: "saberes/fotografias/", foto: porSlug("fotografias").foto },
        ],
      },
      cantigas: {
        foco: { x: 1080, y: 690, s: 2.35 },
        titulo: "Cantigas",
        subtitulo: "Cantos tradicionais, língua viva e paisagens sonoras",
        texto: "Cantigas entoadas pelos mais velhos, histórias narradas em Laklãnõ, danças e paisagens sonoras gravadas nas aldeias e escolas da Terra Indígena Laklãnõ.",
        chamada: "Clique nas imagens abaixo para ouvir e explorar:",
        itens: [
          { nome: "Sons e Cantigas", href: "saberes/sons/", foto: porSlug("sons").foto },
          { nome: "Língua Laklãnõ", href: "saberes/linguas/", foto: porSlug("linguas").foto },
          { nome: "Danças e Arte", href: "saberes/arte/?sub=dancas", foto: porSlug("arte").foto },
          { nome: "Registros em Vídeo", href: "saberes/audiovisual/", foto: porSlug("audiovisual").foto },
        ],
      },
      ervas: {
        foco: { x: 1380, y: 545, s: 2.35 },
        titulo: "Ervas<br>tradicionais",
        subtitulo: "Medicamentos Laklãnõ e saberes da serra",
        texto: "Saberes de cuidado passados entre gerações sobre o reconhecimento, o preparo e o uso respeitoso das ervas medicinais da Mata Atlântica e das encostas da serra.",
        chamada: "Clique nas imagens abaixo para conhecer o acervo:",
        itens: [
          { nome: "Medicamentos Laklãnõ", href: "saberes/cura/", foto: porSlug("cura").foto },
          { nome: "Alimentação", href: "saberes/comida/", foto: porSlug("comida").foto },
          { nome: "Biblioteca", href: "saberes/biblioteca/", foto: porSlug("biblioteca").foto },
          { nome: "Território e Mata", href: "saberes/mapa/", foto: porSlug("mapa").foto },
        ],
      },
      lutas: {
        foco: { x: 1208, y: 290, s: 2.25 },
        titulo: "Trabalho sobre<br>nossas lutas",
        subtitulo: "Território, história e oficina de digitalização",
        texto: "Dos acampamentos antigos no Vale do Itajaí à defesa do território diante da barragem, da educação escolar indígena e das oficinas comunitárias de digitalização.",
        chamada: "Clique nas imagens abaixo para acessar os registros:",
        itens: [
          { nome: "Arqueologia", href: "saberes/arqueologia/", foto: porSlug("arqueologia").foto },
          { nome: "Mapa do Território", href: "saberes/mapa/", foto: porSlug("mapa").foto },
          { nome: "Audiovisual", href: "saberes/audiovisual/", foto: porSlug("audiovisual").foto },
          { nome: "Livros e Pesquisas", href: "saberes/biblioteca/", foto: porSlug("biblioteca").foto },
        ],
      },
      publico: {
        foco: { x: 681, y: 403, s: 2.3 },
        titulo: "Conteúdos<br>públicos",
        subtitulo: "Materiais pedagógicos e culturais abertos",
        texto: "Materiais pedagógicos e culturais abertos a todo público: arte, artesanato, desenhos, danças, língua Laklãnõ, livros, vídeos e fotografias compartilhados pela comunidade.",
        chamada: "Clique nas imagens abaixo para explorar as seções:",
        itens: [
          { nome: "Arte e Desenhos", href: "saberes/arte/", foto: porSlug("arte").foto },
          { nome: "Língua Laklãnõ", href: "saberes/linguas/", foto: porSlug("linguas").foto },
          { nome: "Biblioteca", href: "saberes/biblioteca/", foto: porSlug("biblioteca").foto },
          { nome: "Fotografias", href: "saberes/fotografias/", foto: porSlug("fotografias").foto },
        ],
      },
    };

    const zoomInterno = $("#zoom-interno");
    const painelMenu = $("#painel-menu");
    const botaoMenu = $("#botao-menu");

    function marcarPontoAtivo(chave) {
      for (const el of $$(".ponto-cena")) {
        el.classList.toggle("ativo", el.dataset.ponto === chave);
      }
    }

    function abreMenuMovel(abrir) {
      if (!painelMenu || !botaoMenu) return;
      painelMenu.classList.toggle("aberto", abrir);
      botaoMenu.setAttribute("aria-expanded", String(abrir));
    }
    if (botaoMenu && painelMenu) {
      botaoMenu.addEventListener("click", () => abreMenuMovel(botaoMenu.getAttribute("aria-expanded") !== "true"));
      painelMenu.addEventListener("click", (e) => {
        if (e.target === painelMenu || e.target.hasAttribute("data-fechar-menu")) abreMenuMovel(false);
      });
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
      abreMenuMovel(false);
      if (scrollY > 80) window.scrollTo({ top: 0, behavior: "smooth" });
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
              <button type="button" class="btn-voltar" data-voltar>← voltar</button>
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
            : `<span class="pilula-resultado">Nenhum resultado para "${e.target.value}"</span>`;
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
              <button type="button" class="btn-voltar" data-voltar>← voltar</button>
            </div>
            <div class="editorial-dir">
              <h3>Acesso e envio colaborativo de materiais</h3>
              <p class="editorial-texto">Memórias, saberes e registros de família alimentados pela oficina de digitalização. Envie novos materiais da cultura indígena de Santa Catarina ou solicite acesso autorizado pela comunidade a arquivos em alta resolução.</p>
              <div class="acoes-painel">
                <a class="btn-acao-primaria" href="https://docs.google.com/forms/d/e/1FAIpQLSfLuDjUyBYIzC82rAC3DHTnHwgbKJuY-0c3Hr7EeCORfgDaqg/viewform" target="_blank" rel="noopener noreferrer">Enviar material ao acervo →</a>
                <a class="btn-acao-secundaria" href="https://docs.google.com/forms/d/e/1FAIpQLSewEoH32jibc45Q00YF-wXwaeA2lRuDl-H_6W9a26q63jZT2Q/viewform" target="_blank" rel="noopener noreferrer">Pedir material em alta resolução</a>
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
            <h2>${cfg.titulo}</h2>
            <button type="button" class="btn-voltar" data-voltar>← voltar</button>
          </div>
          <div class="editorial-dir">
            <h3>${cfg.subtitulo}</h3>
            <p class="editorial-texto">${cfg.texto}</p>
            <p class="editorial-chamada">${cfg.chamada}</p>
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
          </div>
        </div>`;

      const grade = $("#grade-carrossel", zoomInterno);
      const cardHtml = (it) => `
        <a class="card-pessoa" href="${it.href}">
          <div class="card-pessoa-quadro">
            ${it.svg ? it.svg : `<img src="${it.foto}" alt="${it.nome}">`}
          </div>
          <strong>${it.nome}</strong>
        </a>`;

      let animFila = null;
      const renderRest = () => {
        grade.style.gridTemplateColumns = "";
        grade.style.transform = "";
        const visiveis = [];
        for (let i = 0; i < Math.min(3, total); i++) visiveis.push(cfg.itens[(offset + i) % total]);
        grade.innerHTML = visiveis.map(cardHtml).join("");
      };

      const moverFila = (dir) => {
        const prevOffset = offset;
        offset = (offset + dir + total) % total;

        const cols = getComputedStyle(grade).gridTemplateColumns.trim().split(/\s+/).length;
        if (reduzirMovimento.matches || total <= 3 || cols < 2 || !grade.children.length) {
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
        for (let i = 0; i < 4; i++) fila.push(cfg.itens[(base + i) % total]);

        grade.style.gridTemplateColumns = `repeat(4, ${cardW}px)`;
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
        if (painelMenu?.classList.contains("aberto")) abreMenuMovel(false);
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

    const topoAcoes = $("#topo-acoes");
    const aoRolar = () => topoAcoes?.classList.toggle("rolado", scrollY > 24);
    addEventListener("scroll", aoRolar, { passive: true });
    aoRolar();
  </script>
<?php wp_footer(); ?>
</body>

</html>