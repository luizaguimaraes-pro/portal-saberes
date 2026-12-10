<?php
/** Aba Tipos de link: quais links os povos podem ter, com nome e descrição. Variáveis da moldura. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\ConfiguracaoRede;
use PortalSaberes\Infrastructure\Config;
?>
<section class="ps-cartao">
  <h2>Tipos de link</h2>
  <p class="ps-cartao-apoio">Links que os sites podem mostrar no rodapé, nas perguntas frequentes e na área da comunidade. Um tipo desligado some de todos os sites e da tela Povo deste site.</p>
</section>
<?php foreach (Config::todosTiposLink() as $tipo => [$rotulo]) :
    $r = ConfiguracaoRede::campoRotulo($tipo);
    $d = ConfiguracaoRede::campoDescricao($tipo);
    $a = ConfiguracaoRede::campoAtivo($tipo);
    $doArquivo = (array) ($padrao['tipos_link'][$tipo] ?? []); ?>
  <section class="ps-cartao">
    <h2><?php echo esc_html($campos->val($r) ?: $rotulo); ?></h2>
    <div class="campo"><label class="ps-marcar"><input type="checkbox" name="<?php echo esc_attr($a); ?>" value="1"<?php checked($campos->val($a), '1'); ?>>
      <span><strong>Mostrar este link nos sites</strong><small>Desligado, o link não aparece em nenhum site, mesmo que o povo tenha informado o endereço.</small></span></label></div>
    <?php
    $campos->campo($r, 'Nome do link', sprintf('<input type="text"%s value="%s" maxlength="40" autocomplete="off" placeholder="Informe o nome">', $campos->attrs($r), esc_attr($campos->val($r))),
        'Texto do botão e do item no rodapé do site.', (string) ($doArquivo[0] ?? ''), false, 'ps-medio');
    $campos->campo($d, 'Descrição', sprintf('<input type="text"%s value="%s" maxlength="120" autocomplete="off" placeholder="Informe a descrição">', $campos->attrs($d), esc_attr($campos->val($d))),
        'Explica para a curadoria de cada povo o que informar neste link.', (string) ($doArquivo[1] ?? ''), false);
    ?>
  </section>
<?php endforeach; ?>
