<?php
/**
 * Aba Armazenamento: chave e segredo do armazenamento de mídia, cifrados no cofre e testados antes de gravar.
 * Bucket e endereço vêm do arquivo de ambiente. Variáveis da moldura e $armazenamento (situação atual).
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<section class="ps-cartao">
  <h2>Onde ficam as fotos e arquivos</h2>
  <p class="ps-cartao-apoio">As mídias do acervo ficam num serviço de armazenamento separado do site. O endereço é definido no servidor; aqui ficam só a chave e o segredo de acesso.</p>
  <?php if (!$armazenamento['configurado']) : ?>
    <p class="ps-situacao-senha falta"><?php echo esc_html('O servidor ainda não tem um armazenamento definido. Enquanto isso, as mídias ficam no disco do próprio site.'); ?></p>
  <?php else : ?>
    <dl class="ps-dados">
      <div><dt>Local</dt><dd><?php echo esc_html($armazenamento['bucket']); ?></dd></div>
      <div><dt>Endereço</dt><dd><?php echo esc_html($armazenamento['endereco']); ?></dd></div>
    </dl>
    <p class="ps-situacao-senha <?php echo $armazenamento['falha'] === '' ? 'tem' : 'falta'; ?>"><?php echo $armazenamento['falha'] === ''
        ? esc_html('Conectado. As fotos e arquivos estão abrindo normalmente.')
        : esc_html('Sem conexão com o armazenamento. Confira a chave e o segredo abaixo.'); ?></p>
  <?php endif; ?>
</section>
<section class="ps-cartao">
  <h2>Chave de acesso</h2>
  <p class="ps-cartao-apoio">Dados criados no painel do serviço de armazenamento. Antes de salvar, o portal testa a conexão: se o serviço recusar, nada muda e o acervo continua no ar.</p>
  <?php
  foreach ([
      's3_chave' => ['Chave de acesso', 'Identificação da chave, criada no serviço de armazenamento.', 'Informe a chave de acesso', 'Informe a nova chave de acesso'],
      's3_segredo' => ['Segredo da chave', 'Segredo que o serviço mostra uma única vez, ao criar a chave.', 'Informe o segredo', 'Informe o novo segredo'],
  ] as $nome => [$rotulo, $ajuda, $placeholder, $placeholderNovo]) {
      require __DIR__ . '/_campo-segredo.php';
  }
  ?>
</section>
