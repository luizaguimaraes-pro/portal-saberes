<?php
/**
 * Pedir material em alta resolução. Aberto a qualquer pessoa: a curadoria responde por e-mail.
 * Os campos vêm do painel (Formulários → Pedido de material). Além do nonce e da armadilha,
 * leva um relógio assinado (envio rápido demais = robô).
 */
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
$x = $c['extra'];
?>
<h2 id="titulo-cartao"><?php echo $tx('pedir_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>
  <input type="hidden" name="<?php echo esc_attr(PortalSaberes\Http\PedirController::RELOGIO); ?>" value="<?php echo esc_attr($x['relogio']); ?>">
  <?php if (!empty($x['saber'])) : ?><input type="hidden" name="saber" value="<?php echo (int) $x['saber']; ?>"><?php endif; ?>
  <?php get_template_part('parts/conta/formulario', null, ['c' => $c]); ?>
  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Enviando o pedido…">Enviar pedido</button>
</form>
<p class="conta-rodape"><?php echo $tx('pedir_rodape'); ?></p>
