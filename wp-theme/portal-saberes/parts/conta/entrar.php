<?php
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
?>
<h2 id="titulo-cartao"><?php echo $tx('entrar_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>
  <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'identificador', 'rotulo' => 'Usuário ou e-mail', 'autocomplete' => 'username']); ?>
  <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'senha', 'rotulo' => 'Senha', 'autocomplete' => 'current-password', 'senha' => true, 'link' => ['Esqueci a senha', $c['urls']['recuperar']]]); ?>
  <label class="lembrar">
    <input type="checkbox" name="lembrar" value="1"<?php checked($c['lembrar']); ?>>
    <span>Manter conectado neste aparelho<small><?php echo $tx('entrar_lembrar'); ?></small></span>
  </label>
  <input type="hidden" name="redirect_to" value="<?php echo esc_attr($c['destino']); ?>">
  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Entrando…">Entrar</button>
</form>
<p class="conta-rodape"><?php echo $tx('entrar_sem_conta'); ?></p>
