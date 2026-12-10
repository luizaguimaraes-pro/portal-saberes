<?php
/**
 * Telas de conta: /entrar/, /sair/, /recuperar-senha/, /nova-senha/ e o aviso de conteúdo restrito.
 * Fluxo, validação e segurança ficam no plugin (Http\*Controller + Domain); aqui só a apresentação.
 * Esquerda: textos da tela (Personalizar → Página de entrada). Direita: parts/conta/<tela>.php.
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!ps_tema_plugin_ativo()) {
    wp_die(esc_html__('Ative o plugin Vozes do Tempo — Core.', 'portal-saberes'));
}

$c = PortalSaberes\Portal::conta();
$povo = PortalSaberes\Portal::povo();
$capa = new PortalSaberesTema\HomeViewModel();
$marca = $capa->texto('marca');
$tela = $c['tela'];
$prefixo = PortalSaberesTema\ConteudoPadrao::PREFIXO_TELA[$tela] ?? 'entrar';
// {usuario} vira o nome de quem entrou, em negrito (o resto já sai escapado)
$tx = static fn(string $k): string => str_replace('{usuario}', '<strong>' . esc_html($c['sessao']['nome']) . '</strong>', esc_html($capa->texto($k)));
$parte = in_array($tela, ['saiu', 'saiu-todos', 'enviado', 'nova-senha-ok', 'link-invalido', 'sem-acesso', 'fora-do-povo', 'material-enviado', 'envio-sem-povo', 'pedido-enviado'], true) ? 'resultado' : $tela;
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?php echo esc_html(wp_strip_all_tags($capa->texto($prefixo . '_titulo')) . ' · ' . $marca); ?></title>
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<meta name="theme-color" content="#FAF8F3">
<?php echo PortalSaberes\Portal::fontes(); // Fontes do próprio site, pré-carregadas ?>
<link rel="stylesheet" href="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/pagina-saber.css')); ?>">
<link rel="stylesheet" href="<?php echo esc_url(PortalSaberes\Portal::componente('componentes.css')); ?>">
<link rel="stylesheet" href="<?php echo esc_url(PortalSaberesTema\Recurso::url('assets/conta.css')); ?>">
<?php remove_action('wp_head', '_wp_render_title_tag', 1); wp_head(); ?>
</head>
<body <?php body_class('pagina-conta tela-' . sanitize_html_class($tela)); ?>>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>

<header class="topo">
  <div class="topo-limite">
    <a class="marca" href="<?php echo esc_url($c['urls']['capa']); ?>"><?php echo esc_html($marca); ?></a>
    <div class="topo-acoes">
      <a class="voltar" href="<?php echo esc_url($c['urls']['capa']); ?>"><svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M224,128a8,8,0,0,1-8,8H59.31l58.35,58.34a8,8,0,0,1-11.32,11.32l-72-72a8,8,0,0,1,0-11.32l72-72a8,8,0,0,1,11.32,11.32L59.31,120H216A8,8,0,0,1,224,128Z"/></svg>Voltar à capa</a>
    </div>
  </div>
</header>
<div class="grafismo" aria-hidden="true"></div>

<main class="conta" id="conteudo">
  <section class="conta-texto">
    <span class="etiqueta"><?php echo esc_html($capa->texto('conta_etiqueta')); ?><?php echo !empty($povo['nome']) ? ' · ' . esc_html($povo['nome']) : ''; ?></span>
    <h1><?php echo $tx($prefixo . '_titulo'); ?></h1>
    <?php foreach (['_apoio', '_ajuda'] as $sufixo) : if ($capa->texto($prefixo . $sufixo) === '') continue; ?>
    <p><?php echo $tx($prefixo . $sufixo); ?></p>
    <?php endforeach; ?>
    <?php if ($tela === 'entrar') : ?>
    <ul class="conta-passos">
      <?php foreach ([1, 2, 3] as $n) : if ($capa->texto('entrar_passo_' . $n) === '') continue; ?>
      <li><span aria-hidden="true">0<?php echo (int) $n; ?></span><?php echo $tx('entrar_passo_' . $n); ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php $ps_ajuda = PortalSaberes\Portal::comoFazer($tela); // vídeo "Como fazer" escolhido pela rede (sem vídeo, nada) ?>
    <?php if ($ps_ajuda !== '') : ?><div class="conta-como-fazer"><?php echo $ps_ajuda; ?></div><?php endif; ?>
  </section>

  <section class="conta-cartao" aria-labelledby="titulo-cartao">
    <?php get_template_part('parts/conta/' . $parte, null, ['c' => $c, 'tx' => $tx, 'capa' => $capa, 'prefixo' => $prefixo]); ?>
  </section>
</main>

<script src="<?php echo esc_url(PortalSaberes\Portal::componente('formulario')); ?>" defer></script>
<script src="<?php echo esc_url(PortalSaberes\Portal::componente('dialogo')); ?>" defer></script>
<?php if ($ps_ajuda !== '') : ?><script src="<?php echo esc_url(PortalSaberes\Portal::componente('como-fazer')); ?>" defer></script><?php endif; ?>
<?php if ($tela === 'enviar') : ?><script src="<?php echo esc_url(PortalSaberes\Portal::componente('envio')); ?>" defer></script><?php endif; ?>
<?php if (in_array($tela, ['enviar', 'pedir'], true)) : ?><script src="<?php echo esc_url(PortalSaberes\Portal::componente('seletor')); ?>" defer></script><?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
