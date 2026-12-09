<?php
/**
 * Pedir material em alta resolução. Aberto a qualquer pessoa: a curadoria responde por e-mail.
 * Além do nonce e da armadilha, leva um relógio assinado (envio rápido demais = robô).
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

  <fieldset class="etapa">
    <legend class="passo"><span class="passo-numero" aria-hidden="true">1</span>Quem pede</legend>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'nome', 'rotulo' => 'Seu nome', 'texto' => true, 'autocomplete' => 'name']); ?>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'email', 'rotulo' => 'E-mail para a resposta', 'tipo' => 'email', 'autocomplete' => 'email']); ?>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'instituicao', 'rotulo' => 'Escola, universidade ou organização', 'texto' => true, 'autocomplete' => 'organization']); ?>
  </fieldset>

  <fieldset class="etapa">
    <legend class="passo"><span class="passo-numero" aria-hidden="true">2</span>O que você precisa</legend>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'material', 'rotulo' => 'Material', 'texto' => true, 'dica' => 'O título que aparece no acervo, ou uma descrição.']); ?>
    <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'finalidade', 'tipo' => 'select', 'rotulo' => 'Para que vai usar', 'opcoes' => $x['finalidades'], 'vazio' => 'Escolha a finalidade']); ?>
    <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'mensagem', 'tipo' => 'textarea', 'linhas' => 5, 'rotulo' => 'Conte como vai usar', 'dica' => 'Onde vai aparecer, para quem e por quanto tempo. Isso ajuda a comunidade a decidir.']); ?>
  </fieldset>

  <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'aceite', 'tipo' => 'checkbox', 'rotulo' => 'Vou citar o povo e quem guarda o saber, e usar o material só para o que descrevi', 'dica' => 'O material continua sendo da comunidade.']); ?>

  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Enviando o pedido…">Enviar pedido</button>
</form>
<p class="conta-rodape"><?php echo $tx('pedir_rodape'); ?></p>
