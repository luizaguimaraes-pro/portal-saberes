<?php
/**
 * Blocos de conteúdo do acervo-base (página ou aba ativa).
 * $args: c (array do acervo), seta (SVG), textos (videos, mapa_legenda: editáveis no Personalizar),
 * titulo/descricao (opcionais, cabeçalho da aba).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberesTema\SaberViewModel;

$c = (array) ($args['c'] ?? []);
$seta = (string) ($args['seta'] ?? '');
$textos = (array) ($args['textos'] ?? []) + ['videos' => 'Para ver e ouvir', 'mapa_legenda' => ''];
$num = static fn(int $n): string => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
$externo = ' target="_blank" rel="noopener noreferrer"';
?>
<?php if (!empty($args['titulo'])) : ?>
<div class="bloco-cab bloco-cab-aba">
  <h2><?php echo esc_html($args['titulo']); ?></h2>
  <?php if (!empty($args['descricao'])) : ?><p><?php echo esc_html($args['descricao']); ?></p><?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($c['paragrafos'])) : ?>
<section class="bloco texto">
  <?php foreach ($c['paragrafos'] as $p) : ?><p><?php echo esc_html($p); ?></p><?php endforeach; ?>
</section>
<?php endif; ?>

<?php if (!empty($c['mapaImagem'])) : ?>
<section class="bloco" aria-labelledby="titulo-mapa">
  <div class="bloco-cab"><span class="rotulo">Cartografia</span><h2 id="titulo-mapa">O território e suas aldeias</h2></div>
  <figure class="mapa" data-biblioteca>
    <?php get_template_part('parts/saber/ampliar', null, ['url' => $c['mapaImagem'], 'titulo' => 'O território e suas aldeias',
        'img' => '<img src="' . esc_url($c['mapaImagem']) . '" alt="Mapa desenhado à mão do território, com aldeias, rios, estradas principais e a escola indígena" width="1200" height="872" loading="lazy" decoding="async">']); ?>
    <?php if ($textos['mapa_legenda'] !== '') : ?><figcaption><?php echo esc_html($textos['mapa_legenda']); ?></figcaption><?php endif; ?>
  </figure>
  <?php if (!empty($c['aldeias'])) : ?>
  <h3 class="sub-titulo"><?php echo esc_html(sprintf(_n('%d aldeia', '%d aldeias', count($c['aldeias'])), count($c['aldeias']))); ?></h3>
  <ol class="aldeias">
    <?php foreach ($c['aldeias'] as $i => $a) : ?>
    <li><span class="num" aria-hidden="true"><?php echo esc_html($num($i + 1)); ?></span><?php echo esc_html($a); ?></li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!empty($c['albuns'])) : ?>
<section class="bloco" aria-labelledby="titulo-albuns">
  <div class="bloco-cab">
    <span class="rotulo">Mini álbuns</span>
    <h2 id="titulo-albuns">Fotografias do acervo</h2>
    <p>Folheie cada álbum pelas setas ou toque na foto para ampliar.</p>
  </div>
  <div class="albuns">
    <?php foreach ($c['albuns'] as $al) :
        $slides = array_values(array_filter((array) ($al['slides'] ?? [])));
        if (!$slides) { continue; } ?>
    <figure class="album" data-slides="<?php echo esc_attr(wp_json_encode($slides)); ?>" data-titulo="<?php echo esc_attr($al['titulo']); ?>" data-biblioteca>
      <?php foreach ($slides as $n => $s) {
          get_template_part('parts/saber/ampliar', null, ['url' => $s, 'titulo' => sprintf('%s (%d de %d)', $al['titulo'], $n + 1, count($slides))]);
      } ?>
      <div class="album-palco">
        <button class="album-abrir" type="button" aria-label="Ampliar álbum: <?php echo esc_attr($al['titulo']); ?>">
          <img src="<?php echo esc_url($slides[0]); ?>" alt="" loading="lazy" decoding="async">
        </button>
        <?php if (count($slides) > 1) : ?>
        <div class="album-controles">
          <button type="button" data-dir="-1" aria-label="Foto anterior"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M165.66,202.34a8,8,0,0,1-11.32,11.32l-80-80a8,8,0,0,1,0-11.32l80-80a8,8,0,0,1,11.32,11.32L91.31,128Z"/></svg></button>
          <span class="album-contador" aria-live="polite">1 / <?php echo count($slides); ?></span>
          <button type="button" data-dir="1" aria-label="Próxima foto"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M181.66,133.66l-80,80a8,8,0,0,1-11.32-11.32L164.69,128,90.34,53.66a8,8,0,0,1,11.32-11.32l80,80A8,8,0,0,1,181.66,133.66Z"/></svg></button>
        </div>
        <?php endif; ?>
      </div>
      <figcaption>
        <span class="album-titulo"><?php echo esc_html($al['titulo']); ?></span>
        <?php if (!empty($al['totalOriginal'])) : ?><span class="album-total"><?php echo esc_html(sprintf(_n('%d item no acervo', '%d itens no acervo', (int) $al['totalOriginal']), (int) $al['totalOriginal'])); ?></span><?php endif; ?>
      </figcaption>
    </figure>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($c['embedsYoutube'])) : ?>
<section class="bloco" aria-labelledby="titulo-videos">
  <div class="bloco-cab"><span class="rotulo">Áudio e vídeo</span><h2 id="titulo-videos"><?php echo esc_html($textos['videos']); ?></h2></div>
  <div class="videos">
    <?php foreach ($c['embedsYoutube'] as $v) : ?>
    <figure class="video">
      <div class="video-quadro">
        <iframe src="<?php echo esc_url(SaberViewModel::YOUTUBE_EMBED . $v['id']); ?>" title="<?php echo esc_attr($v['titulo']); ?>" loading="lazy" allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
      </div>
      <figcaption><?php echo esc_html($v['titulo']); ?> <a href="<?php echo esc_url(SaberViewModel::YOUTUBE_VER . $v['id']); ?>"<?php echo $externo; ?>>Abrir no YouTube<span class="sr">, abre em nova aba</span></a></figcaption>
    </figure>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($c['itensLista'])) : ?>
<section class="bloco" aria-labelledby="titulo-registros-<?php echo esc_attr(md5(wp_json_encode($c['itensLista']))); ?>">
  <div class="bloco-cab"><span class="rotulo">Registros</span><h2 id="titulo-registros-<?php echo esc_attr(md5(wp_json_encode($c['itensLista']))); ?>">Materiais do acervo</h2></div>
  <ol class="registros">
    <?php foreach ($c['itensLista'] as $i => $it) : ?>
    <li>
      <span class="num" aria-hidden="true"><?php echo esc_html($num($i + 1)); ?></span>
      <div>
        <?php if (!empty($it['tipo'])) : ?><span class="meta"><?php echo esc_html($it['tipo']); ?></span><?php endif; ?>
        <h3><?php echo esc_html($it['titulo']); ?></h3>
        <?php if (!empty($it['descricao'])) : ?><p><?php echo esc_html($it['descricao']); ?></p><?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<?php if (!empty($c['artigos'])) : ?>
<section class="bloco" aria-labelledby="titulo-artigos">
  <div class="bloco-cab"><span class="rotulo">Publicações</span><h2 id="titulo-artigos">Notícias recentes</h2></div>
  <div class="artigos">
    <?php foreach ($c['artigos'] as $a) : ?>
    <article class="artigo">
      <a href="<?php echo esc_url($a['url']); ?>"<?php echo $externo; ?>>
        <?php if (!empty($a['imagem'])) : ?><span class="artigo-foto"><img src="<?php echo esc_url($a['imagem']); ?>" alt="" loading="lazy" decoding="async"></span><?php endif; ?>
        <span class="artigo-texto">
          <?php if (!empty($a['data'])) : ?><span class="meta"><?php echo esc_html($a['data']); ?></span><?php endif; ?>
          <span class="artigo-titulo"><?php echo esc_html($a['titulo']); ?></span>
          <?php if (!empty($a['resumo'])) : ?><span class="artigo-resumo"><?php echo esc_html($a['resumo']); ?></span><?php endif; ?>
          <span class="ler">Ler matéria completa<?php echo $seta; ?><span class="sr">, abre em nova aba</span></span>
        </span>
      </a>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($c['curadores'])) : ?>
<section class="bloco" aria-labelledby="titulo-curadoria">
  <div class="bloco-cab"><span class="rotulo">Quem faz</span><h2 id="titulo-curadoria">Curadoria</h2></div>
  <ul class="pessoas">
    <?php foreach ($c['curadores'] as $p) : ?>
    <li><h3><?php echo esc_html($p['nome']); ?></h3><p><?php echo esc_html($p['bio']); ?></p></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if (!empty($c['fichaTecnica'])) : ?>
<section class="bloco" aria-labelledby="titulo-ficha">
  <div class="bloco-cab"><span class="rotulo">Créditos</span><h2 id="titulo-ficha">Ficha técnica</h2></div>
  <dl class="ficha">
    <?php foreach ($c['fichaTecnica'] as [$k, $v]) : ?>
    <div><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd></div>
    <?php endforeach; ?>
  </dl>
</section>
<?php endif; ?>
