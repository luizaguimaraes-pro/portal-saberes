<?php
/**
 * Campos que não são caixa de uma linha: texto longo, lista, escolha única e caixa de aceite.
 * $args: c (estado), nome, rotulo, tipo (textarea|select|radio|multipla|checkbox), dica,
 * opcoes (valor => rótulo | valor => [rotulo, descricao]), linhas (textarea), vazio (primeira opção da lista).
 * Mesmo contrato do campo.php: erro do servidor já vem marcado e funciona sem JS.
 */
if (!defined('ABSPATH')) {
    exit;
}
$c = $args['c'];
$nome = $args['nome'];
$tipo = $args['tipo'];
$erro = $c['erros'][$nome] ?? '';
// Várias escolhas: o HTML usa nome[] e a regra do navegador vem com essa chave
$regra = $c['regras'][$tipo === 'multipla' ? $nome . '[]' : $nome] ?? [];
$bruto = $c['valores'][$nome] ?? '';
$marcadas = is_array($bruto) ? array_map('strval', $bruto) : [];
$valor = is_array($bruto) ? '' : (string) $bruto;
$dica = (string) ($args['dica'] ?? '');
$descritores = trim(($dica !== '' ? "dica-$nome " : '') . "erro-$nome");
$invalido = $erro !== '' ? ' aria-invalid="true"' : '';
$obrigatorio = !empty($regra['obrigatorio']) ? ' required' : '';
$opcoes = $args['opcoes'] ?? [];
$recusa = !empty($regra['naoInformar']) ? PortalSaberes\Portal::naoInformar($nome, $c['valores']) : ''; // opcional: preencher ou marcar
$classe = 'campo campo-' . $tipo . ($erro !== '' ? ' com-erro' : '');
?>
<?php if ($tipo === 'radio' || $tipo === 'multipla') : $multipla = $tipo === 'multipla'; ?>
<fieldset class="<?php echo esc_attr($classe); ?>" aria-describedby="<?php echo esc_attr($descritores); ?>">
  <legend><?php echo esc_html($args['rotulo']); ?><?php echo empty($regra['obrigatorio']) && $recusa === '' ? ' <span class="opcional">(se quiser)</span>' : ''; ?><?php echo $multipla && !empty($regra['max']) ? ' <span class="opcional">(até ' . (int) $regra['max'] . ')</span>' : ''; ?></legend>
  <?php if ($dica !== '') : ?><p class="campo-dica" id="dica-<?php echo esc_attr($nome); ?>"><?php echo esc_html($dica); ?></p><?php endif; ?>
  <div class="escolhas">
    <?php foreach ($opcoes as $v => $o) : [$rot, $desc] = is_array($o) ? [$o['rotulo'], $o['descricao'] ?? ''] : [$o, '']; ?>
    <label class="escolha">
      <input type="<?php echo $multipla ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr($multipla ? $nome . '[]' : $nome); ?>" value="<?php echo esc_attr((string) $v); ?>"<?php echo $multipla ? checked(in_array((string) $v, $marcadas, true), true, false) : checked($valor, (string) $v, false); echo $multipla ? $invalido : $obrigatorio . $invalido; ?>>
      <span><strong><?php echo esc_html($rot); ?></strong><?php if ($desc !== '') : ?><small><?php echo esc_html($desc); ?></small><?php endif; ?></span>
    </label>
    <?php endforeach; ?>
  </div>
  <?php echo $recusa; // HTML pronto do plugin ?>
  <p class="campo-erro" id="erro-<?php echo esc_attr($nome); ?>"><?php echo esc_html($erro); ?></p>
</fieldset>

<?php elseif ($tipo === 'checkbox') : ?>
<div class="<?php echo esc_attr($classe); ?>">
  <label class="lembrar aceite">
    <input id="<?php echo esc_attr($nome); ?>" type="checkbox" name="<?php echo esc_attr($nome); ?>" value="1"<?php checked($valor !== ''); echo $obrigatorio . $invalido; ?> aria-describedby="<?php echo esc_attr($descritores); ?>">
    <span><?php echo esc_html($args['rotulo']); ?><?php if ($dica !== '') : ?><small id="dica-<?php echo esc_attr($nome); ?>"><?php echo esc_html($dica); ?></small><?php endif; ?></span>
  </label>
  <p class="campo-erro" id="erro-<?php echo esc_attr($nome); ?>"><?php echo esc_html($erro); ?></p>
</div>

<?php else : ?>
<div class="<?php echo esc_attr($classe); ?>">
  <div class="campo-linha"><label for="<?php echo esc_attr($nome); ?>"><?php echo esc_html($args['rotulo']); ?><?php echo empty($regra['obrigatorio']) && $recusa === '' ? ' <span class="opcional">(se quiser)</span>' : ''; ?></label><?php echo $recusa; ?></div>
  <?php if ($dica !== '') : ?><p class="campo-dica" id="dica-<?php echo esc_attr($nome); ?>"><?php echo esc_html($dica); ?></p><?php endif; ?>
  <?php if ($tipo === 'select') : ?>
  <div class="lista-caixa">
    <select id="<?php echo esc_attr($nome); ?>" name="<?php echo esc_attr($nome); ?>"<?php echo $obrigatorio . $invalido; ?> aria-describedby="<?php echo esc_attr($descritores); ?>">
      <option value=""><?php echo esc_html($args['vazio'] ?? 'Escolha uma opção'); ?></option>
      <?php foreach ($opcoes as $v => $o) : ?>
      <option value="<?php echo esc_attr((string) $v); ?>"<?php selected($valor, (string) $v); ?>><?php echo esc_html(is_array($o) ? $o['rotulo'] : $o); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <?php else : ?>
  <textarea id="<?php echo esc_attr($nome); ?>" name="<?php echo esc_attr($nome); ?>" rows="<?php echo (int) ($args['linhas'] ?? 5); ?>"
    <?php echo isset($regra['max']) ? 'maxlength="' . (int) $regra['max'] . '"' : ''; ?>
    <?php echo isset($regra['min']) ? 'minlength="' . (int) $regra['min'] . '"' : ''; ?>
    <?php echo $obrigatorio . $invalido; ?> aria-describedby="<?php echo esc_attr($descritores); ?>"><?php echo esc_textarea($valor); ?></textarea>
  <?php endif; ?>
  <p class="campo-erro" id="erro-<?php echo esc_attr($nome); ?>"><?php echo esc_html($erro); ?></p>
</div>
<?php endif; ?>
