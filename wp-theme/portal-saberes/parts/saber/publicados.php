<?php
/**
 * Saberes publicados pela comunidade no painel (CPT "saber").
 * $args: itens (Portal::saberesPorArea), seta (SVG).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberesTema\SaberViewModel;

$itens = (array) ($args['itens'] ?? []);
$seta = (string) ($args['seta'] ?? '');
?>
<section class="bloco" aria-labelledby="titulo-publicados">
  <div class="bloco-cab"><span class="rotulo">Novos no acervo</span><h2 id="titulo-publicados">Publicados pela comunidade</h2></div>
  <div class="publicados">
    <?php foreach ($itens as $it) : ?>
    <article class="publicado<?php echo !empty($it['previa']) ? ' em-previa' : ''; ?>"<?php echo !empty($it['ancora']) ? ' id="' . esc_attr($it['ancora']) . '"' : ''; ?>>
      <?php if (!empty($it['previa'])) : ?><p class="aviso-previa">Prévia: só você está vendo. Ainda não está publicado.</p><?php endif; ?>
      <?php if (!empty($it['youtubeId'])) : ?>
      <div class="video-quadro"><iframe src="<?php echo esc_url(SaberViewModel::YOUTUBE_EMBED . $it['youtubeId']); ?>" title="<?php echo esc_attr($it['titulo']); ?>" loading="lazy" allowfullscreen></iframe></div>
      <?php elseif (!empty($it['thumb'])) : ?>
      <span class="publicado-foto"><img src="<?php echo esc_url($it['thumb']); ?>" alt="" loading="lazy" decoding="async"></span>
      <?php endif; ?>
      <span class="meta"><?php echo esc_html($it['tipo']); ?></span>
      <h3><?php echo esc_html($it['titulo']); ?></h3>
      <?php if (!empty($it['descricao'])) : ?><p><?php echo esc_html($it['descricao']); ?></p><?php endif; ?>
      <?php if (!empty($it['pdfUrl'])) : ?><a class="ler" href="<?php echo esc_url($it['pdfUrl']); ?>" target="_blank" rel="noopener noreferrer">Abrir PDF<?php echo $seta; ?><span class="sr"> (abre em nova aba)</span></a><?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
</section>
