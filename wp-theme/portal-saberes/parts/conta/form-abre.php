<?php
/** Abertura comum dos formulários de conta: aviso geral, nonce e campo-armadilha. $args: c. */
if (!defined('ABSPATH')) {
    exit;
}
$c = $args['c'];
?>
<form class="form-conta" method="post" action="<?php echo esc_url($c['acao']); ?>" data-form-conta
  data-regras="<?php echo esc_attr(wp_json_encode((object) $c['regras'], JSON_UNESCAPED_UNICODE)); ?>">
  <div class="aviso-erro" id="erro-geral" role="alert" tabindex="-1"<?php echo $c['geral'] === '' ? ' hidden' : ''; ?>><?php echo esc_html($c['geral']); ?></div>
  <input type="hidden" name="<?php echo esc_attr($c['nonceCampo']); ?>" value="<?php echo esc_attr($c['nonce']); ?>">
  <div class="armadilha" aria-hidden="true">
    <label for="<?php echo esc_attr($c['armadilha']); ?>">Não preencha</label>
    <input id="<?php echo esc_attr($c['armadilha']); ?>" name="<?php echo esc_attr($c['armadilha']); ?>" type="text" tabindex="-1" autocomplete="off">
  </div>
