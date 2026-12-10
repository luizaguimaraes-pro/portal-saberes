<?php
/** Aba Povos: padrões que os sites de um povo herdam. Variáveis da moldura (rede-configuracao.php). */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\ConfiguracaoPovo;
use PortalSaberes\Infrastructure\Config;

$doArquivo = (array) ($padrao['povos'][$povo] ?? []);
$exemplo = static fn(string $k): string => (string) ($doArquivo[$k] ?? '');
?>
<section class="ps-cartao">
  <h2>Identidade do povo</h2>
  <p class="ps-cartao-apoio">Valores padrão de todos os sites deste povo. O site do povo pode trocar o nome, o resumo e os links na tela Povo deste site. O quadro ao lado mostra o que ele já trocou.</p>
  <?php
  $campos->campo('nome', 'Nome do povo', sprintf('<input type="text"%s value="%s" maxlength="60" autocomplete="off" placeholder="Informe o nome">', $campos->attrs('nome'), esc_attr($campos->val('nome'))),
      'Como o povo é chamado no site, no menu e nos buscadores. Use a grafia que o povo usa.', $exemplo('nome'), false, 'ps-medio');
  $campos->campo('lingua_nome', 'Nome da língua', sprintf('<input type="text"%s value="%s" maxlength="60" autocomplete="off" placeholder="Informe o nome da língua">', $campos->attrs('lingua_nome'), esc_attr($campos->val('lingua_nome'))),
      'Nome da língua do povo, mostrado junto dos textos e áudios na língua.', $exemplo('lingua_nome'), false, 'ps-medio');
  $campos->campo('lingua', 'Código da língua', sprintf('<input type="text"%s value="%s" maxlength="3" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o código">', $campos->attrs('lingua'), esc_attr($campos->val('lingua'))),
      'Código internacional de 2 ou 3 letras. Buscadores e leitores de tela usam esse código para reconhecer a língua.', $exemplo('lingua'), false, 'ps-curto');
  $campos->campo('resumo', 'Resumo', sprintf('<textarea%s rows="3" maxlength="300" placeholder="Informe o resumo">%s</textarea>', $campos->attrs('resumo'), esc_textarea($campos->val('resumo'))),
      'Uma frase sobre o povo e o acervo. Aparece no portal comum e nos resultados de buscadores.', $exemplo('resumo'), false);
  ?>
</section>
<section class="ps-cartao">
  <h2>Links padrão</h2>
  <p class="ps-cartao-apoio">Os sites deste povo usam estes links quando não informam os próprios. Com “Não informar”, o link só aparece se o site informar um.</p>
  <?php foreach (Config::todosTiposLink() as $tipo => [$rotulo, $descricao]) :
      $n = ConfiguracaoPovo::campoLink($tipo);
      $campos->campo($n, $rotulo, sprintf('<input type="url"%s value="%s" maxlength="500" inputmode="url" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o endereço">',
          $campos->attrs($n), esc_attr($campos->val($n))), $descricao . '.', (string) ($doArquivo['links'][$tipo] ?? ''), true);
  endforeach; ?>
</section>
