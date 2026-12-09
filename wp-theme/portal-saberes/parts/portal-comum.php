<?php
/**
 * Portal comum (site principal da rede): apresenta os povos e como a rede funciona.
 * Recebe $args['vm'] (HomeViewModel). Textos em Aparência → Personalizar → Página inicial;
 * resumo de cada povo em Configurações → Povo deste site (de cada site).
 */
if (!defined('ABSPATH')) {
    exit;
}
$vm = $args['vm'];
$povos = $vm->povos();
$seo = $vm->seoPortal($povos);
$t = static fn(string $chave): string => $vm->texto($chave);
$num = static fn(int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
$pontos = [1, 2, 3];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?php echo esc_html($seo['titulo']); ?></title>
<meta name="description" content="<?php echo esc_attr($seo['descricao']); ?>">
<link rel="canonical" href="<?php echo esc_url($seo['url']); ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="<?php bloginfo('name'); ?>">
<meta property="og:title" content="<?php echo esc_attr($seo['titulo']); ?>">
<meta property="og:description" content="<?php echo esc_attr($seo['descricao']); ?>">
<meta property="og:url" content="<?php echo esc_url($seo['url']); ?>">
<meta property="og:image" content="<?php echo esc_url($seo['imagem']); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#FAF8F3">
<script type="application/ld+json"><?php echo wp_json_encode($seo['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,500;1,6..72,400&display=swap">
<style>
  :root{
    --papel:#FAF8F3;--papel-2:#F1EBDF;--tinta:#181613;--grafite:#4A443C;--cinza:#6B645A;--urucum:#B83E22;
    --fio:1px solid rgba(24,22,19,.14);--fio-forte:1px solid var(--tinta);
    --serifa:"Newsreader",Georgia,serif;--sans:"Manrope",system-ui,sans-serif;
    --sai:cubic-bezier(.23,1,.32,1);--largura:1180px;--margem:clamp(20px,4vw,40px);--toque:44px
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}
  body{min-height:100svh;display:flex;flex-direction:column;background:var(--papel);color:var(--tinta);font:16px/1.6 var(--sans);-webkit-font-smoothing:antialiased}
  a{color:inherit}
  .limite{width:100%;max-width:calc(var(--largura) + var(--margem)*2);margin:0 auto;padding:0 var(--margem)}
  .pular{position:absolute;left:var(--margem);top:-60px;z-index:10;padding:10px 16px;background:var(--tinta);color:var(--papel);font-weight:700;text-decoration:none;border-radius:4px;transition:top 160ms var(--sai)}
  .pular:focus{top:12px}
  :focus-visible{outline:2px solid var(--urucum);outline-offset:3px;border-radius:2px}

  /* Cabeçalho */
  .topo{border-bottom:var(--fio)}
  .topo .limite{display:flex;align-items:center;justify-content:space-between;gap:24px;min-height:72px}
  .marca{display:inline-flex;align-items:center;min-height:var(--toque);font:500 22px/1 var(--serifa);letter-spacing:-.01em;text-decoration:none}
  .topo nav{display:flex;gap:4px}
  .topo nav a{display:inline-flex;align-items:center;min-height:var(--toque);padding:0 12px;font-size:14px;font-weight:600;text-decoration:none;color:var(--grafite);background:linear-gradient(currentColor,currentColor) left calc(100% - 10px)/0 1px no-repeat;background-origin:content-box;transition:background-size 200ms var(--sai),color 160ms var(--sai)}

  /* Abertura */
  .abertura{padding-top:clamp(56px,10vw,128px);padding-bottom:clamp(40px,6vw,72px)}
  .etiqueta{display:inline-flex;align-items:center;gap:12px;color:var(--urucum);font-size:13px;font-weight:700;letter-spacing:.02em}
  .etiqueta::before{content:"";width:32px;height:1px;background:currentColor}
  h1{max-width:14ch;margin-top:18px;font:500 clamp(44px,7.4vw,96px)/.98 var(--serifa);letter-spacing:-.025em;text-wrap:balance}
  .apoio{max-width:46ch;margin-top:24px;font-size:clamp(17px,1.6vw,19px);line-height:1.55;color:var(--grafite);text-wrap:pretty}

  /* Lista de povos */
  .povos{padding-bottom:clamp(64px,9vw,112px)}
  .cab-lista{display:flex;align-items:baseline;justify-content:space-between;gap:16px;padding-bottom:14px;border-bottom:var(--fio-forte)}
  .cab-lista h2{font-size:13px;font-weight:700;letter-spacing:.02em}
  .cab-lista span{font-size:13px;color:var(--cinza);font-variant-numeric:tabular-nums}
  .povos ol{list-style:none}
  .povos li{border-bottom:var(--fio)}
  a.povo{position:relative;isolation:isolate;display:grid;grid-template-columns:64px minmax(0,1fr) 220px auto;align-items:start;gap:8px 24px;padding:28px 12px;text-decoration:none;transition:transform 160ms var(--sai)}
  a.povo::before{content:"";position:absolute;inset:0;z-index:-1;background:var(--papel-2);transform:scaleX(0);transform-origin:left;transition:transform 260ms var(--sai)}
  a.povo:active{transform:scale(.995)}
  a.povo:focus-visible{outline-offset:-2px}
  a.povo:focus-visible::before{transform:scaleX(1)}
  .num{padding-top:.9em;font-size:13px;font-weight:700;color:var(--urucum);font-variant-numeric:tabular-nums}
  .nome{display:block;font:500 clamp(32px,4.2vw,54px)/1.05 var(--serifa);letter-spacing:-.02em;text-decoration:underline;text-decoration-color:transparent;text-decoration-thickness:1px;text-underline-offset:8px;transition:text-decoration-color 200ms var(--sai)}
  .resumo{display:block;max-width:52ch;margin-top:10px;color:var(--grafite);text-wrap:pretty}
  .ficha{display:grid;gap:2px;padding-top:.9em;font-size:14px;color:var(--grafite)}
  .ficha dt{font-size:12px;font-weight:700;color:var(--cinza)}
  .ficha dd+dt{margin-top:8px}
  .ficha .lingua{font:italic 400 17px/1.3 var(--serifa);color:var(--tinta)}
  .ver{display:inline-flex;align-items:center;gap:8px;min-height:var(--toque);margin-top:.35em;font-size:14px;font-weight:700;white-space:nowrap}
  .ver svg{width:16px;height:16px;color:var(--urucum);transition:transform 200ms var(--sai)}
  .vazio{padding:32px 0;color:var(--grafite)}

  /* Como funciona */
  .sobre{padding:clamp(64px,9vw,112px) 0;background:var(--tinta);color:var(--papel)}
  .sobre .etiqueta{color:#E8896F}
  .sobre h2{max-width:18ch;margin-top:16px;font:500 clamp(32px,4.4vw,56px)/1.05 var(--serifa);letter-spacing:-.02em;text-wrap:balance}
  .pontos{list-style:none;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));margin-top:clamp(40px,6vw,64px);border-top:1px solid rgba(250,248,243,.24)}
  .pontos li{padding:28px 28px 0 0}
  .pontos li+li{padding-left:28px;border-left:1px solid rgba(250,248,243,.24)}
  .pontos .num{display:block;padding:0;color:#E8896F}
  .pontos h3{margin-top:14px;font:500 24px/1.2 var(--serifa)}
  .pontos p{max-width:36ch;margin-top:10px;color:rgba(250,248,243,.78);text-wrap:pretty}

  /* Rodapé */
  .rodape{padding:40px 0 calc(32px + env(safe-area-inset-bottom));border-top:var(--fio);margin-top:auto}
  .rodape .limite{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:24px 48px;align-items:start}
  .rodape p{max-width:56ch;color:var(--grafite);font-size:14px}
  .rodape nav{display:flex;flex-wrap:wrap;gap:0 4px;margin:-10px -10px 0}
  .rodape nav a{display:inline-flex;align-items:center;min-height:var(--toque);padding:0 10px;font-size:14px;font-weight:600;text-decoration:underline;text-decoration-color:transparent;text-underline-offset:5px;transition:text-decoration-color 160ms var(--sai)}
  .rodape small{grid-column:1/-1;color:var(--cinza);font-size:13px}

  @media (hover:hover){
    .topo nav a:hover{color:var(--tinta);background-size:100% 1px}
    a.povo:hover::before{transform:scaleX(1)}
    a.povo:hover .nome{text-decoration-color:currentColor}
    a.povo:hover .ver svg{transform:translateX(3px)}
    .rodape nav a:hover{text-decoration-color:currentColor}
  }

  /* Entrada: sobe 10px em sequência, só quando o movimento é permitido */
  @media (prefers-reduced-motion:no-preference){
    .entra{animation:entra 600ms var(--sai) both;animation-delay:calc(var(--i,0) * 60ms + 80ms)}
    @keyframes entra{from{opacity:0;transform:translateY(10px)}}
  }
  @media (prefers-reduced-motion:reduce){*,*::before{transition:none!important;animation:none!important}html{scroll-behavior:auto}}

  @media (max-width:900px){
    a.povo{grid-template-columns:48px minmax(0,1fr)}
    .ficha{grid-column:2;grid-template-columns:auto 1fr;gap:4px 12px;padding-top:6px}
    .ficha dd+dt{margin-top:0}
    .ver{grid-column:2;margin-top:0}
    .pontos{grid-template-columns:1fr}
    .pontos li,.pontos li+li{padding:24px 0;border-left:0}
    .pontos li+li{border-top:1px solid rgba(250,248,243,.24)}
  }
  @media (max-width:560px){
    .topo nav a:not(:last-child){display:none}
    a.povo{grid-template-columns:36px minmax(0,1fr);gap:6px 12px;padding:24px 4px}
    .rodape .limite{grid-template-columns:1fr}
  }
</style>
<?php remove_action('wp_head', '_wp_render_title_tag', 1); wp_head(); ?>
</head>
<body <?php body_class('portal-comum'); ?>>
<a class="pular" href="#povos">Pular para a lista de povos</a>

<header class="topo">
  <div class="limite">
    <a class="marca" href="<?php echo esc_url(home_url('/')); ?>" aria-current="page"><?php bloginfo('name'); ?></a>
    <nav aria-label="Seções da página">
      <a href="#povos"><?php echo esc_html($t('portal_lista_titulo')); ?></a>
      <a href="#sobre"><?php echo esc_html($t('portal_sobre_etiqueta')); ?></a>
    </nav>
  </div>
</header>

<main>
  <section class="abertura limite" aria-labelledby="titulo">
    <span class="etiqueta entra"><?php echo esc_html($t('portal_etiqueta')); ?></span>
    <h1 id="titulo" class="entra" style="--i:1"><?php echo esc_html($t('portal_titulo')); ?></h1>
    <p class="apoio entra" style="--i:2"><?php echo esc_html($t('portal_apoio')); ?></p>
  </section>

  <section class="povos limite" id="povos" aria-labelledby="titulo-povos">
    <div class="cab-lista entra" style="--i:3">
      <h2 id="titulo-povos"><?php echo esc_html($t('portal_lista_titulo')); ?></h2>
      <?php if ($povos) : ?>
      <span><?php echo esc_html(sprintf(_n('%d acervo', '%d acervos', count($povos)), count($povos))); ?></span>
      <?php endif; ?>
    </div>

    <?php if ($povos) : ?>
    <ol>
      <?php foreach ($povos as $n => $p) : ?>
      <li class="entra" style="--i:<?php echo (int) ($n + 4); ?>">
        <a class="povo" href="<?php echo esc_url($p['url']); ?>">
          <span class="num" aria-hidden="true"><?php echo esc_html($num($n + 1)); ?></span>
          <span>
            <span class="nome"><?php echo esc_html($p['nome']); ?></span>
            <?php if ($p['resumo'] !== '') : ?><span class="resumo"><?php echo esc_html($p['resumo']); ?></span><?php endif; ?>
          </span>
          <dl class="ficha">
            <?php if ($p['linguaNome'] !== '') : ?>
            <dt>Língua</dt><dd class="lingua"><?php echo esc_html($p['linguaNome']); ?></dd>
            <?php endif; ?>
            <?php if ($p['areas'] > 0) : ?>
            <dt>Acervo</dt><dd><?php echo esc_html(sprintf(_n('%d área de saber', '%d áreas de saber', $p['areas']), $p['areas'])); ?></dd>
            <?php endif; ?>
          </dl>
          <span class="ver"><?php echo esc_html($t('portal_entrar')); ?> <svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M221.66,133.66l-72,72a8,8,0,0,1-11.32-11.32L196.69,136H40a8,8,0,0,1,0-16H196.69L138.34,61.66a8,8,0,0,1,11.32-11.32l72,72A8,8,0,0,1,221.66,133.66Z"/></svg></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ol>
    <?php else : ?>
    <p class="vazio">Nenhum povo configurado ainda. Em cada site da rede, defina o povo em Configurações → Povo deste site.</p>
    <?php endif; ?>
  </section>

  <section class="sobre" id="sobre" aria-labelledby="titulo-sobre">
    <div class="limite">
      <span class="etiqueta"><?php echo esc_html($t('portal_sobre_etiqueta')); ?></span>
      <h2 id="titulo-sobre"><?php echo esc_html($t('portal_sobre_titulo')); ?></h2>
      <ol class="pontos">
        <?php foreach ($pontos as $i) : ?>
        <li>
          <span class="num" aria-hidden="true"><?php echo esc_html($num($i)); ?></span>
          <h3><?php echo esc_html($t("portal_p{$i}_titulo")); ?></h3>
          <p><?php echo esc_html($t("portal_p{$i}_texto")); ?></p>
        </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>
</main>

<footer class="rodape">
  <div class="limite">
    <p><?php echo esc_html($t('portal_rodape')); ?></p>
    <?php if ($povos) : ?>
    <nav aria-label="Acervos da rede">
      <?php foreach ($povos as $p) : ?><a href="<?php echo esc_url($p['url']); ?>"><?php echo esc_html($p['nome']); ?></a><?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <small>© <?php echo esc_html(wp_date('Y')); ?> <?php bloginfo('name'); ?></small>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
