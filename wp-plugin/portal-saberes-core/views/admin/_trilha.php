<?php
/**
 * Parte: trilha de navegação das telas próprias do painel (editor do acervo, áreas). Variável: $trilha (list<array{0:string,1:string}> texto e endereço).
 * O último item é a página atual, sem link.
 */
if (!defined('ABSPATH')) {
    exit;
}
$ultimoTrilha = count($trilha) - 1;
?>
<nav class="ps-trilha" aria-label="Você está em"><ol>
<?php foreach ($trilha as $iTrilha => [$rotuloTrilha, $urlTrilha]) :
    $rotuloTrilha = wp_html_excerpt($rotuloTrilha, 60, '…'); ?>
  <?php if ($iTrilha === $ultimoTrilha || $urlTrilha === '') : ?>
  <li><span aria-current="page"><?php echo esc_html($rotuloTrilha); ?></span></li>
  <?php else : ?>
  <li><a href="<?php echo esc_url($urlTrilha); ?>"><?php echo esc_html($rotuloTrilha); ?></a></li>
  <?php endif; ?>
<?php endforeach; ?>
</ol></nav>
