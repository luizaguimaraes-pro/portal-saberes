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
<?php echo PortalSaberes\Portal::fontes(); // Fontes do próprio site, pré-carregadas ?>
<link rel="stylesheet" href="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/portal-comum.css')); ?>">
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
