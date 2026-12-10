<?php
/**
 * Página 404 da rede. O estilo é pequeno e fica na própria página: carrega sem pedir outro arquivo.
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php echo PortalSaberes\Portal::fontes(); // Fontes do próprio site, pré-carregadas ?>
<style>
  :root{--papel:#F4EFE6;--tinta:#1F1A14;--grafite:#4A443C;--urucum:#B8371F;--branco:#FFFFFF;--sans:"Manrope",system-ui,sans-serif}
  *{box-sizing:border-box;margin:0;padding:0}
  body{min-height:100vh;display:grid;place-items:center;padding:32px;background:var(--papel);color:var(--tinta);font-family:var(--sans);text-align:center}
  main{max-width:520px}
  .etiqueta{display:inline-block;padding:4px 10px;border-radius:4px;background:var(--urucum);color:var(--branco);font-size:12px;font-weight:600;letter-spacing:.1em;text-transform:uppercase}
  h1{font-size:48px;line-height:1.1;margin-top:16px}
  p{font-size:16px;line-height:24px;color:var(--grafite);margin-top:12px}
  a{display:inline-flex;align-items:center;justify-content:center;margin-top:24px;padding:12px 20px;border-radius:8px;background:var(--urucum);color:var(--branco);text-decoration:none;font-weight:600}
</style>
<?php wp_head(); ?>
<?php
$ps404 = new PortalSaberesTema\HomeViewModel(); // textos editáveis em Personalizar → Página não encontrada
?>
</head>
<body <?php body_class(); ?>>
<main>
  <span class="etiqueta">404</span>
  <h1><?php echo esc_html($ps404->texto('erro404_titulo')); ?></h1>
  <p><?php echo esc_html($ps404->texto('erro404_apoio')); ?></p>
  <a href="<?php echo esc_url(home_url('/')); ?>"><span aria-hidden="true">←</span> <?php echo esc_html($ps404->texto('erro404_voltar')); ?></a>
</main>
<?php wp_footer(); ?>
</body>
</html>
