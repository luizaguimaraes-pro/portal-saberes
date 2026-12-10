<?php
/**
 * Imagem que abre no visor do portal (zoom e tela cheia: assets/js/visor.js no plugin).
 * O bloco em volta precisa de [data-biblioteca]. $args: url, titulo, classe (opcional),
 * img (HTML da imagem já escapado; vazio = item só do visor, escondido, ex.: fotos de um álbum).
 */
if (!defined('ABSPATH')) {
    exit;
}
$img = (string) ($args['img'] ?? '');
printf(
    '<button type="button" class="%s" data-abrir data-tipo="imagem" data-url="%s" data-miniatura="%2$s" data-titulo="%s" aria-label="%s"%s>%s</button>',
    esc_attr(trim('ampliar ' . ($args['classe'] ?? ''))),
    esc_url($args['url']),
    esc_attr($args['titulo']),
    esc_attr(sprintf('Ampliar: %s', $args['titulo'])),
    $img === '' ? ' hidden' : '',
    $img
);
