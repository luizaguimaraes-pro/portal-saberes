<?php
/** Aba Ajuda: vídeo "Como fazer" de cada tela. Variáveis da moldura (rede-configuracao.php). */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\Ajuda\ComoFazer;

$grupos = ['Painel' => [], 'Site' => []];
foreach (ComoFazer::telas() as $tela => [$titulo, $onde]) {
    $grupos[in_array($tela, ComoFazer::DO_PAINEL, true) ? 'Painel' : 'Site'][$tela] = [$titulo, $onde];
}
$apoio = ['Painel' => __('Para as equipes de cada povo, nas telas do painel. O botão “Como fazer” aparece no topo da tela.', 'portal-saberes-core'),
    'Site' => __('Para a comunidade, nas telas de entrar, enviar e pedir material.', 'portal-saberes-core')];
?>
<?php foreach ($grupos as $grupo => $telas) : ?>
<section class="ps-cartao">
  <h2><?php echo esc_html($grupo === 'Painel' ? __('Vídeos do painel', 'portal-saberes-core') : __('Vídeos do site', 'portal-saberes-core')); ?></h2>
  <p class="ps-cartao-apoio"><?php echo esc_html($apoio[$grupo] . ' ' . __('Use vídeos curtos, de até 3 minutos, publicados no YouTube como “não listado”. Com “Não informar”, a tela fica sem o botão.', 'portal-saberes-core')); ?></p>
  <?php foreach ($telas as $tela => [$titulo, $onde]) :
      $n = ComoFazer::campo($tela);
      $campos->campo($n, $titulo, sprintf('<input type="url"%s value="%s" maxlength="200" inputmode="url" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o endereço do vídeo">',
          $campos->attrs($n), esc_attr($campos->val($n))), __('Aparece em ', 'portal-saberes-core') . $onde . '.', 'https://www.youtube.com/watch?v=…', true);
  endforeach; ?>
</section>
<?php endforeach; ?>
