<?php
/**
 * Enviar material ao acervo. Os campos vêm do painel (Formulários → Envio ao acervo);
 * a zona de arquivos é o campo essencial "arquivos" (parts/conta/campo-arquivos.php).
 */
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
?>
<h2 id="titulo-cartao"><?php echo $tx('enviar_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>
  <?php get_template_part('parts/conta/formulario', null, ['c' => $c]); ?>
  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Enviando para a curadoria…">Enviar para a curadoria</button>
</form>
<p class="conta-rodape"><?php echo $tx('enviar_rodape'); ?></p>
