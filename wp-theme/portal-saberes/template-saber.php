<?php
/**
 * Página interna: /saberes/<área>/, /quem-somos/, /noticias/.
 * Controller fino: monta o SaberViewModel e entrega para as partes em parts/saber/.
 * Conteúdo: termo da área (painel) + acervo-base do povo (plugin) + saberes publicados (CPT).
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!ps_tema_plugin_ativo()) {
    wp_die(esc_html__('Ative o plugin Vozes do Tempo — Core.', 'portal-saberes'));
}

$vm = new PortalSaberesTema\SaberViewModel(
    sanitize_title((string) get_query_var('ps_secao')),
    sanitize_title((string) ($_GET['sub'] ?? ''))
);
if (!$vm->existe()) {
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
}
$seo = $vm->seo();
$cab = $vm->cabecalho();
$indice = $vm->indice();
$abas = $vm->abas();
$links = $vm->links();
$povo = $vm->povo();
$textosBlocos = ['videos' => $vm->texto('acervo_videos'), 'mapa_legenda' => $vm->texto('acervo_mapa_legenda')];
$seta = '<svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M221.66,133.66l-72,72a8,8,0,0,1-11.32-11.32L196.69,136H40a8,8,0,0,1,0-16H196.69L138.34,61.66a8,8,0,0,1,11.32-11.32l72,72A8,8,0,0,1,221.66,133.66Z"/></svg>';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?php echo esc_html($vm->existe() ? $seo['titulo'] : 'Página não encontrada · ' . $vm->texto('marca')); ?></title>
<?php if ($vm->existe()) : ?>
<meta name="description" content="<?php echo esc_attr($seo['descricao']); ?>">
<link rel="canonical" href="<?php echo esc_url($seo['url']); ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="<?php echo esc_attr($vm->texto('marca')); ?>">
<meta property="og:title" content="<?php echo esc_attr($seo['titulo']); ?>">
<meta property="og:description" content="<?php echo esc_attr($seo['descricao']); ?>">
<meta property="og:url" content="<?php echo esc_url($seo['url']); ?>">
<meta property="og:image" content="<?php echo esc_url($seo['imagem']); ?>">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json"><?php echo wp_json_encode($seo['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<?php else : ?>
<meta name="robots" content="noindex">
<?php endif; ?>
<meta name="theme-color" content="#FAF8F3">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232F4A2C' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 22V7M12 15c-3 0-6-1.5-7-6M12 15c3 0 6-1.5 7-6M12 11c-2 0-3.5-1-4-4M12 11c2 0 3.5-1 4-4M3 9h4M17 9h4M6 7h4M14 7h4M10 5h4'/%3E%3C/svg%3E">
<?php echo PortalSaberes\Portal::fontes(); // Fontes do próprio site, pré-carregadas ?>
<link rel="stylesheet" href="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/pagina-saber.css')); ?>">
<?php if (ps_tema_plugin_ativo() && ($visorCss = PortalSaberes\Portal::componente('visor.css'))) : ?><link rel="stylesheet" href="<?php echo esc_url($visorCss); ?>"><?php endif; ?>
<script src="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/js-ativo.js')); ?>"></script>
<?php remove_action('wp_head', '_wp_render_title_tag', 1); wp_head(); ?>
</head>
<body <?php body_class('pagina-saber'); ?>>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>

<header class="topo">
  <div class="topo-limite">
    <a class="marca" href="<?php echo esc_url($vm->home()); ?>"><?php echo esc_html($vm->texto('marca')); ?></a>
    <div class="topo-acoes">
      <a class="voltar" href="<?php echo esc_url($vm->home() . '#secoes'); ?>"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M224,128a8,8,0,0,1-8,8H59.31l58.35,58.34a8,8,0,0,1-11.32,11.32l-72-72a8,8,0,0,1,0-11.32l72-72a8,8,0,0,1,11.32,11.32L59.31,120H216A8,8,0,0,1,224,128Z"/></svg>Voltar à capa</a>
      <button class="botao-indice" type="button" aria-expanded="false" aria-controls="indice" data-abrir-indice>Seções</button>
    </div>
  </div>
</header>

<div class="layout">
  <aside class="indice" id="indice" aria-label="Seções do acervo">
    <div class="indice-cab">
      <span>Seções</span>
      <button class="indice-fechar" type="button" data-fechar-indice aria-label="Fechar seções">
        <svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M205.66,194.34a8,8,0,0,1-11.32,11.32L128,139.31,61.66,205.66a8,8,0,0,1-11.32-11.32L116.69,128,50.34,61.66A8,8,0,0,1,61.66,50.34L128,116.69l66.34-66.35a8,8,0,0,1,11.32,11.32L139.31,128Z"/></svg>
      </button>
    </div>
    <nav aria-label="Seções do acervo">
      <ol class="indice-lista">
        <?php foreach ($indice['areas'] as $n => $item) : ?>
        <li>
          <a href="<?php echo esc_url($item['url']); ?>"<?php echo $item['atual'] ? ' aria-current="page"' : ''; ?><?php echo $item['aberto'] ? ' class="aberto"' : ''; ?>>
            <span class="indice-num" aria-hidden="true"><?php echo esc_html(str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT)); ?></span><?php echo esc_html($item['titulo']); ?>
          </a>
          <?php if ($item['aberto'] && $item['subs']) : ?>
          <ul class="indice-sub">
            <?php foreach ($item['subs'] as $s) : ?>
            <li><a href="<?php echo esc_url($s['url']); ?>"<?php echo $s['atual'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html($s['titulo']); ?></a></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php if ($indice['extras']) : ?>
      <ul class="indice-extras">
        <?php foreach ($indice['extras'] as $item) : ?>
        <li><a href="<?php echo esc_url($item['url']); ?>"<?php echo $item['atual'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html($item['titulo']); ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </nav>
    <?php if ($links['envio']) : ?>
    <a class="indice-enviar" href="<?php echo esc_url($links['envio']); ?>"><?php echo esc_html($vm->texto('acervo_enviar')); ?><?php echo $seta; // SVG fixo ?></a>
    <?php endif; ?>
  </aside>
  <div class="indice-fundo" data-fechar-indice hidden></div>

  <main class="conteudo" id="conteudo">
    <?php if (!$vm->existe()) : ?>
    <header class="cabecalho">
      <span class="etiqueta">Erro 404</span>
      <h1>Esta página não existe</h1>
      <p class="resumo">O endereço pode ter mudado. Escolha uma seção no índice ou volte à capa.</p>
      <p><a class="btn btn-contorno" href="<?php echo esc_url($vm->home()); ?>">Voltar à capa</a></p>
    </header>
    <?php else : ?>
    <header class="cabecalho<?php echo $cab['foto'] !== '' ? ' com-foto' : ''; ?>">
      <nav class="trilha" aria-label="Você está em">
        <ol>
          <?php foreach ($seo['trilha'] as $i => [$nome, $url]) : ?>
          <li><?php if ($i < count($seo['trilha']) - 1) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($nome); ?></a><?php else : ?><span aria-current="page"><?php echo esc_html($nome); ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ol>
      </nav>
      <span class="etiqueta entra"><?php echo esc_html($cab['etiqueta']); ?></span>
      <h1 class="entra" style="--i:1"><?php echo esc_html($cab['titulo']); ?></h1>
      <?php if ($cab['resumo'] !== '') : ?><p class="resumo entra" style="--i:2"><?php echo esc_html($cab['resumo']); ?></p><?php endif; ?>
      <?php if ($cab['marcadores']) : ?>
      <ul class="marcadores entra" style="--i:3" aria-label="Assuntos">
        <?php foreach ($cab['marcadores'] as $m) : ?><li><?php echo esc_html($m); ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($cab['foto'] !== '') : ?>
      <figure class="capa-area entra" style="--i:2">
        <img src="<?php echo esc_url($cab['foto']); ?>" alt="" width="640" height="800" fetchpriority="high" decoding="async">
        <?php if ($cab['legenda'] !== '') : ?><figcaption><?php echo esc_html($cab['legenda']); ?></figcaption><?php endif; ?>
      </figure>
      <?php endif; ?>
    </header>
    <div class="grafismo" aria-hidden="true"></div>

    <?php if ($abas) : ?>
    <nav class="abas" aria-label="Subtópicos de <?php echo esc_attr($cab['titulo']); ?>">
      <?php foreach ($abas as $a) : ?>
      <a href="<?php echo esc_url($a['url']); ?>"<?php echo $a['atual'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html($a['titulo']); ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php
    $publicados = $vm->paginaPublicados();
    if (!empty($publicados['itens'])) {
        get_template_part('parts/saber/publicados', null, ['itens' => $publicados['itens'], 'paginacao' => $publicados['paginacao'], 'links' => $publicados['links'], 'seta' => $seta]);
    }
    if ($aba = $vm->abaAtiva()) {
        get_template_part('parts/saber/blocos', null, ['c' => $aba, 'seta' => $seta, 'textos' => $textosBlocos, 'titulo' => $aba['titulo'] ?? '', 'descricao' => $aba['descricao'] ?? '']);
    }
    get_template_part('parts/saber/blocos', null, ['c' => $vm->conteudo(), 'seta' => $seta, 'textos' => $textosBlocos]);

    if ($vm->vazio()) : ?>
    <section class="bloco vazio" aria-labelledby="titulo-vazio">
      <h2 id="titulo-vazio"><?php echo esc_html($vm->texto('acervo_vazio_titulo')); ?></h2>
      <p><?php echo esc_html($vm->texto('acervo_vazio_apoio')); ?></p>
    </section>
    <?php endif; ?>

    <?php if ($cab['fonte'] !== '') : ?>
    <p class="fonte"><?php echo esc_html($vm->texto('acervo_herdado')); ?> <a href="<?php echo esc_url($cab['fonte']); ?>" target="_blank" rel="noopener noreferrer">Ver página original<span class="sr">, abre em nova aba</span></a></p>
    <?php endif; ?>
    <?php endif; ?>
  </main>
</div>

<?php if ($links['envio'] || $links['solicitacao']) : ?>
<section class="colaboracao" aria-labelledby="titulo-colab">
  <div class="grafismo grafismo-claro" aria-hidden="true"></div>
  <div class="colab-limite">
    <div>
      <span class="etiqueta"><?php echo esc_html($vm->texto('colab_etiqueta')); ?></span>
      <h2 id="titulo-colab"><?php echo esc_html($vm->texto('colab_titulo')); ?></h2>
      <p><?php echo esc_html($vm->texto('colab_apoio')); ?></p>
    </div>
    <div class="colab-acoes">
      <?php if ($links['envio']) : ?><a class="btn btn-primario" href="<?php echo esc_url($links['envio']); ?>"><?php echo esc_html($vm->texto('acervo_enviar')); ?><?php echo $seta; ?></a><?php endif; ?>
      <?php if ($links['solicitacao']) : ?><a class="btn btn-contorno-claro" href="<?php echo esc_url($links['solicitacao']); ?>"><?php echo esc_html($vm->texto('acervo_pedir')); ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<footer class="rodape">
  <div class="rodape-limite">
    <div>
      <p><?php echo esc_html($vm->texto('rodape_texto')); ?></p>
      <?php get_template_part('parts/rodape-contato', null, ['texto' => esc_html($vm->texto('rodape_contato'))]); ?>
    </div>
    <nav aria-label="Rodapé">
      <?php foreach ($vm->rodape() as $l) : ?>
      <a href="<?php echo esc_url($l['url']); ?>"<?php echo !empty($l['externo']) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html($l['titulo']); ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</footer>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Álbum ampliado" hidden>
  <figure>
    <img alt="" id="lb-img">
    <figcaption id="lb-legenda"></figcaption>
  </figure>
  <button class="lb-btn lb-fechar" type="button" data-lb="fechar" aria-label="Fechar álbum"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M205.66,194.34a8,8,0,0,1-11.32,11.32L128,139.31,61.66,205.66a8,8,0,0,1-11.32-11.32L116.69,128,50.34,61.66A8,8,0,0,1,61.66,50.34L128,116.69l66.34-66.35a8,8,0,0,1,11.32,11.32L139.31,128Z"/></svg></button>
  <button class="lb-btn lb-ant" type="button" data-lb="-1" aria-label="Foto anterior"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M165.66,202.34a8,8,0,0,1-11.32,11.32l-80-80a8,8,0,0,1,0-11.32l80-80a8,8,0,0,1,11.32,11.32L91.31,128Z"/></svg></button>
  <button class="lb-btn lb-prox" type="button" data-lb="1" aria-label="Próxima foto"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M181.66,133.66l-80,80a8,8,0,0,1-11.32-11.32L164.69,128,90.34,53.66a8,8,0,0,1,11.32-11.32l80,80A8,8,0,0,1,181.66,133.66Z"/></svg></button>
</div>
<script src="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/pagina-saber.js')); ?>" defer></script>
<?php if (ps_tema_plugin_ativo() && ($visorJs = PortalSaberes\Portal::componente('visor'))) : ?><script src="<?php echo esc_url($visorJs); ?>" defer></script><?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
