<?php
/**
 * Saberes publicados pela comunidade no painel (CPT "saber").
 * $args: itens, paginacao e links (Portal::paginaDeSaberes), seta (SVG).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberesTema\SaberViewModel;

$itens = (array) ($args['itens'] ?? []);
$seta = (string) ($args['seta'] ?? '');
$paginacao = $args['paginacao'] ?? null;
$links = (array) ($args['links'] ?? []);
?>
<section class="bloco" aria-labelledby="titulo-publicados">
  <div class="bloco-cab"><span class="rotulo">Novos no acervo</span><h2 id="titulo-publicados">Publicados pela comunidade</h2></div>
  <div class="publicados">
    <?php foreach ($itens as $it) : ?>
    <?php $midias = (array) ($it['midias'] ?? []); ?>
    <article class="publicado<?php echo !empty($it['previa']) ? ' em-previa' : ''; ?>"<?php echo !empty($it['ancora']) ? ' id="' . esc_attr($it['ancora']) . '"' : ''; ?><?php echo $midias ? ' data-biblioteca data-links="' . esc_url($it['linksMidia'] ?? '') . '"' : (!empty($it['thumb']) && empty($it['youtubeId']) ? ' data-biblioteca' : ''); ?>>
      <?php if (!empty($it['previa'])) : ?><p class="aviso-previa">Prévia: só você está vendo. Ainda não está publicado.</p><?php endif; ?>
      <?php if (!empty($it['youtubeId'])) : ?>
      <div class="video-quadro"><iframe src="<?php echo esc_url(SaberViewModel::YOUTUBE_EMBED . $it['youtubeId']); ?>" title="<?php echo esc_attr($it['titulo']); ?>" loading="lazy" allowfullscreen></iframe></div>
      <?php elseif ($midias) : ?>
      <?php get_template_part('parts/saber/midias', null, ['midias' => $midias, 'titulo' => $it['titulo'], 'thumb' => $it['thumb'] ?? '']); ?>
      <?php elseif (!empty($it['thumb'])) : ?>
      <?php get_template_part('parts/saber/ampliar', null, ['url' => $it['thumb'], 'titulo' => $it['titulo'], 'classe' => 'publicado-foto',
          'img' => '<img src="' . esc_url($it['thumb']) . '" alt="" loading="lazy" decoding="async">']); ?>
      <?php endif; ?>
      <span class="meta"><?php echo esc_html($it['tipo']); ?></span>
      <h3><?php echo esc_html($it['titulo']); ?></h3>
      <?php if (!empty($it['descricao'])) : ?><p><?php echo esc_html($it['descricao']); ?></p><?php endif; ?>
      <?php if (!empty($it['pdfUrl'])) : ?><a class="ler" href="<?php echo esc_url($it['pdfUrl']); ?>" target="_blank" rel="noopener noreferrer">Abrir PDF<?php echo $seta; ?><span class="sr">, abre em nova aba</span></a><?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
  <?php if ($paginacao && $paginacao->temVarias()) : ?>
  <nav class="paginacao" aria-label="Páginas dos saberes publicados">
    <?php if (!empty($links['anterior'])) : ?><a class="pag-seta" href="<?php echo esc_url($links['anterior'] . '#titulo-publicados'); ?>" rel="prev">Anterior</a><?php else : ?><span class="pag-seta" aria-hidden="true">Anterior</span><?php endif; ?>
    <ol>
      <?php foreach ((array) ($links['numeros'] ?? []) as $n) : ?>
      <li><?php if ($n['numero'] === null) : ?><span class="pag-salto" aria-hidden="true">…</span><?php elseif ($n['atual']) : ?><span class="pag-numero" aria-current="page"><span class="sr">Página </span><?php echo (int) $n['numero']; ?></span><?php else : ?><a class="pag-numero" href="<?php echo esc_url($n['url'] . '#titulo-publicados'); ?>"><span class="sr">Página </span><?php echo (int) $n['numero']; ?></a><?php endif; ?></li>
      <?php endforeach; ?>
    </ol>
    <?php if (!empty($links['proxima'])) : ?><a class="pag-seta" href="<?php echo esc_url($links['proxima'] . '#titulo-publicados'); ?>" rel="next">Próxima</a><?php else : ?><span class="pag-seta" aria-hidden="true">Próxima</span><?php endif; ?>
    <p class="pag-resumo"><?php echo esc_html(sprintf('Página %d de %d, %d saberes no total', $paginacao->pagina, $paginacao->paginas(), $paginacao->total)); ?></p>
  </nav>
  <?php endif; ?>
</section>
