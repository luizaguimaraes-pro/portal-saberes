<?php
/**
 * View: confirmar uma exclusão (conteúdo do acervo para a lixeira, área do acervo).
 * Variáveis: $trilha, $titulo (pergunta), $itens (list<string> o que acontece), $acao (admin-post),
 * $nonce (ação), $campoNonce, $ocultos (array nome => valor), $botao, $voltar (endereço do Cancelar).
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap ps-editor ps-excluir">
  <?php require __DIR__ . '/_trilha.php'; ?>
  <section class="ps-cartao ps-excluir-cartao">
    <span class="ps-excluir-icone" aria-hidden="true">!</span>
    <h1><?php echo esc_html($titulo); ?></h1>
    <ul class="ps-excluir-lista">
      <?php foreach ($itens as $item) : ?>
      <li><?php echo esc_html($item); ?></li>
      <?php endforeach; ?>
    </ul>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <?php wp_nonce_field($nonce, $campoNonce); ?>
      <input type="hidden" name="action" value="<?php echo esc_attr($acao); ?>"><?php foreach ($ocultos as $nome => $valor) : ?><input type="hidden" name="<?php echo esc_attr($nome); ?>" value="<?php echo esc_attr((string) $valor); ?>"><?php endforeach; ?>
      <div class="ps-acoes"><button class="button ps-botao-perigo" type="submit"><?php echo esc_html($botao); ?></button>
        <a class="button" href="<?php echo esc_url($voltar); ?>">Cancelar</a></div>
    </form>
  </section>
</div>
