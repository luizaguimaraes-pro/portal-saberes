<?php
/**
 * Parte: cartões de áreas e outras taxonomias, como chips de marcar. Variáveis: $taxonomias
 * (list<array{nome:string,rotulo:string,termos:list<\WP_Term>,marcados:list<int>,criar:string}>), $erros.
 */
if (!defined('ABSPATH')) {
    exit;
}
foreach ($taxonomias as $t) : ?>
<section class="ps-cartao"><fieldset class="campo<?php echo isset($erros['termos']) ? ' com-erro' : ''; ?>" id="areas" data-areas aria-describedby="erro-termos"><legend><h2><?php echo esc_html($t['rotulo']); ?></h2></legend>
  <div class="ps-chips">
  <?php foreach ($t['termos'] as $termo) : ?>
    <label class="ps-chip"><input type="checkbox" name="termos[<?php echo esc_attr($t['nome']); ?>][]" value="<?php echo (int) $termo->term_id; ?>"<?php checked(in_array($termo->term_id, $t['marcados'], true)); ?>><span><?php echo esc_html($termo->name); ?></span></label>
  <?php endforeach; ?>
  </div>
  <?php if (!$t['termos']) : ?>
  <p class="campo-dica"><a href="<?php echo esc_url($t['criar']); ?>">Criar a primeira</a></p>
  <?php endif; ?>
  <p class="campo-erro" id="erro-termos"><?php echo esc_html($erros['termos'] ?? ''); ?></p></fieldset></section>
<?php endforeach;
