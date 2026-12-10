<?php
/**
 * Campo de formulário das telas de conta. $args: c (estado), nome, rotulo, tipo, autocomplete,
 * dica (ajuda abaixo do campo), exemplo (vai junto na ajuda), placeholder, link ([texto, url] à direita do rótulo), senha (bool: botão Mostrar + Caps Lock),
 * texto (bool: escrita comum, com corretor e maiúscula automática — títulos e nomes),
 * modo (inputmode: numeric, tel… teclado certo no celular).
 * Erro do servidor já vem marcado (aria-invalid + mensagem): funciona sem JS.
 */
if (!defined('ABSPATH')) {
    exit;
}
$c = $args['c'];
$nome = $args['nome'];
$erro = $c['erros'][$nome] ?? '';
$regra = $c['regras'][$nome] ?? [];
$senha = !empty($args['senha']);
$recusa = !empty($regra['naoInformar']); // opcional: preencher ou marcar "Não informar"
$dica = (string) ($args['dica'] ?? '');
$ids = ($dica !== '' ? "ajuda-$nome " : '') . "erro-$nome" . ($senha ? " caps-$nome" : '');
?>
<div class="campo<?php echo $erro !== '' ? ' com-erro' : ''; ?>">
  <div class="campo-linha">
    <label for="<?php echo esc_attr($nome); ?>"><?php echo esc_html($args['rotulo']); ?><?php echo $regra && empty($regra['obrigatorio']) && !$recusa ? ' <span class="opcional">(se quiser)</span>' : ''; ?></label>
    <?php if (!empty($args['link'])) : ?><a class="link-discreto" href="<?php echo esc_url($args['link'][1]); ?>"><?php echo esc_html($args['link'][0]); ?></a><?php endif; ?>
    <?php if ($recusa) { echo PortalSaberes\Portal::naoInformar($nome, $c['valores']); } ?>
  </div>
  <div class="<?php echo $senha ? 'senha-caixa' : 'campo-caixa'; ?>">
    <input id="<?php echo esc_attr($nome); ?>" name="<?php echo esc_attr($nome); ?>" type="<?php echo esc_attr($senha ? 'password' : ($args['tipo'] ?? 'text')); ?>"
      <?php echo !empty($regra['obrigatorio']) ? 'required' : ''; ?>
      <?php echo isset($regra['max']) ? 'maxlength="' . (int) $regra['max'] . '"' : ''; ?>
      <?php echo isset($regra['min']) ? 'minlength="' . (int) $regra['min'] . '"' : ''; ?>
      autocomplete="<?php echo esc_attr($args['autocomplete'] ?? 'off'); ?>"<?php echo !empty($args['modo']) ? ' inputmode="' . esc_attr($args['modo']) . '"' : ''; ?>
      <?php echo $senha || !empty($args['texto']) ? '' : 'autocapitalize="none" autocorrect="off" spellcheck="false"'; ?>
      value="<?php echo $senha ? '' : esc_attr($c['valores'][$nome] ?? ''); ?>"<?php echo !empty($args['placeholder']) ? ' placeholder="' . esc_attr($args['placeholder']) . '"' : ''; ?>
      aria-describedby="<?php echo esc_attr(trim($ids)); ?>"<?php echo $erro !== '' ? ' aria-invalid="true"' : ''; ?>>
    <?php if ($senha) : ?><button class="ver-senha" type="button" aria-controls="<?php echo esc_attr($nome); ?>" aria-pressed="false" data-ver-senha hidden>Mostrar</button><?php endif; ?>
  </div>
  <?php echo PortalSaberes\Portal::ajuda($nome, $dica, (string) ($args['exemplo'] ?? '')); // HTML pronto do plugin ?>
  <?php if ($senha) : ?><p class="campo-aviso" id="caps-<?php echo esc_attr($nome); ?>" data-caps hidden>A tecla de letras maiúsculas (Caps Lock) está ligada.</p><?php endif; ?>
  <p class="campo-erro" id="erro-<?php echo esc_attr($nome); ?>"><?php echo esc_html($erro); ?></p>
</div>
