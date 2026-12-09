<?php
/** View: campos extras da área. Variáveis: $valores, $edicao, $nonceAction. */
if (!defined('ABSPATH')) {
    exit;
}
wp_nonce_field($nonceAction, $nonceAction);
$campos = [
    ['ps_rotulo', 'Rótulo do card', '<input type="text" name="ps_rotulo" id="ps_rotulo" value="' . esc_attr($valores['rotulo']) . '" placeholder="Ex.: Alimentação tradicional">', 'Texto curto exibido no topo do card.'],
    ['ps_capa', 'Imagem de capa', '<input type="url" name="ps_capa" id="ps_capa" value="' . esc_attr($valores['capa']) . '" style="width:70%"> <button type="button" class="button" data-ps-escolher="ps_capa">Escolher imagem</button>', 'Foto de fundo do card na página inicial.'],
    ['ps_claro', 'Card claro', '<label><input type="checkbox" name="ps_claro" id="ps_claro" value="1" ' . checked($valores['claro'], true, false) . '> Usar fundo claro (para imagens claras, como mapas)</label>', ''],
];
foreach ($campos as [$id, $rotulo, $campo, $ajuda]) :
    if ($edicao) : ?>
<tr class="form-field"><th scope="row"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($rotulo); ?></label></th>
  <td><?php echo $campo; // phpcs:ignore -- montado acima com esc_attr ?><?php if ($ajuda) : ?><p class="description"><?php echo esc_html($ajuda); ?></p><?php endif; ?></td></tr>
    <?php else : ?>
<div class="form-field"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($rotulo); ?></label>
  <?php echo $campo; // phpcs:ignore ?><?php if ($ajuda) : ?><p><?php echo esc_html($ajuda); ?></p><?php endif; ?></div>
    <?php endif;
endforeach; ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-ps-escolher]');
  if (!b || !window.wp || !wp.media) return;
  var alvo = document.getElementById(b.dataset.psEscolher);
  var f = wp.media({ title: 'Imagem de capa', library: { type: 'image' }, multiple: false });
  f.on('select', function () { alvo.value = f.state().get('selection').first().toJSON().url; });
  f.open();
});
</script>
