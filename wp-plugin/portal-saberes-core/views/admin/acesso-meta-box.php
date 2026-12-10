<?php
/** View do campo "Quem pode ver". Variáveis: $nonceAcao, $nonceCampo, $campo, $atual, $opcoes. */
if (!defined('ABSPATH')) {
    exit;
}
wp_nonce_field($nonceAcao, $nonceCampo);
?>
<fieldset>
  <legend class="screen-reader-text">Quem pode ver este conteúdo</legend>
  <?php foreach ($opcoes as $valor => $o) : ?>
  <p style="margin:0 0 10px">
    <label style="display:flex;gap:8px;align-items:flex-start">
      <input type="radio" name="<?php echo esc_attr($campo); ?>" value="<?php echo esc_attr($valor); ?>" required <?php checked($atual, $valor); ?> style="margin-top:3px">
      <span><strong><?php echo esc_html($o['rotulo']); ?></strong><br><span class="description"><?php echo esc_html($o['descricao']); ?></span></span>
    </label>
  </p>
  <?php endforeach; ?>
</fieldset>
