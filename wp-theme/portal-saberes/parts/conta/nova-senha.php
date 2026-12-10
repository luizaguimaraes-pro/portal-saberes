<?php
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
?>
<h2 id="titulo-cartao"><?php echo $tx('nova_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>
  <!-- Usuário visível aos gerenciadores de senha (salvam a senha nova na conta certa) -->
  <input type="text" name="login" value="<?php echo esc_attr($c['usuario']); ?>" autocomplete="username" readonly hidden>
  <p class="conta-usuario">Conta: <strong><?php echo esc_html($c['usuario']); ?></strong></p>
  <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'senha_nova', 'rotulo' => 'Senha nova', 'autocomplete' => 'new-password', 'senha' => true, 'dica' => wp_strip_all_tags($tx('nova_dica'))]); ?>
  <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'senha_confirma', 'rotulo' => 'Repita a senha nova', 'autocomplete' => 'new-password', 'senha' => true]); ?>
  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Salvando…">Salvar senha</button>
</form>
