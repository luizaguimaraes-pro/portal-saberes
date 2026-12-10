<?php
if (!defined("ABSPATH")) exit;
$ps_theme = trailingslashit(get_template_directory_uri());
$ps_home = trailingslashit(home_url("/"));
if (!ps_tema_plugin_ativo()) {
  wp_die('Ative o plugin Vozes do Tempo — Core para exibir o portal.', 'Portal em manutenção', ['response' => 503]);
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
$ps_descricao = 'Vozes do Tempo — saberes do povo ' . $ps_povo['nome'] . ': ' . implode(', ', array_map(static fn($a) => mb_strtolower($a['titulo']), $ps_areas)) . '.';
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
  <?php echo PortalSaberes\Portal::fontes(); // Fontes do próprio site, pré-carregadas ?>

  <?php if ($ps_sessao['logado']) : ?>
  <link rel="stylesheet" href="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/menu-conta.css')); ?>">
  <script src="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/menu-conta.js')); ?>" defer></script>
  <?php endif; ?>
  <link rel="stylesheet" href="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/capa.css')); ?>">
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
      <a href="<?php echo esc_url($ps->urlTodosPovos()); ?>"><?php echo $ps_t('todos_povos'); ?></a>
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
      <li><a href="<?php echo esc_url($ps->urlTodosPovos()); ?>"><?php echo $ps_t('todos_povos'); ?></a></li>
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
            <a class="atalho-todas" href="#secoes"><?php echo $ps_t('capa_explorar'); ?> <svg aria-hidden="true"><use href="#i-seta" /></svg></a>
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
            <text x="360" y="1972" font-size="21" fill="#4A443C"><?php echo $ps_t('capa_raiz_apoio'); ?></text>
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
        <?php get_template_part('parts/rodape-contato', null, ['texto' => $ps_t('rodape_contato')]); ?>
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
  <script type="module" src="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/capa-base.js')); ?>"></script>

<?php if ($ps->temPintura()) : ?>
  <!-- Script da pintura: só para povos com cena em aquarela -->
  <script type="application/json" id="dados-cena"><?php echo wp_json_encode($ps->dadosDaCena(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
  <script type="module" src="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/capa-pintura.js')); ?>"></script>
<?php endif; ?>
<?php wp_footer(); ?>
</body>

</html>