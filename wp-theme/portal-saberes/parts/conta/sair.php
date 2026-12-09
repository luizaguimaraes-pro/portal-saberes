<?php
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
?>
<h2 id="titulo-cartao"><?php echo $tx('sair_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>
  <input type="hidden" name="redirect_to" value="">
  <div class="conta-acoes">
    <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Saindo…">Sair agora</button>
    <a class="btn btn-contorno btn-largo" href="<?php echo esc_url($c['destino']); ?>">Continuar conectado</a>
  </div>
</form>
