<?php
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
?>
<h2 id="titulo-cartao"><?php echo $tx('recuperar_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>
  <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'identificador', 'rotulo' => 'Usuário ou e-mail', 'autocomplete' => 'username']); ?>
  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Enviando…">Enviar link</button>
</form>
<p class="conta-rodape"><?php echo $tx('recuperar_sem_email'); ?> <a href="<?php echo esc_url($c['urls']['entrar']); ?>">Voltar para entrar</a></p>
