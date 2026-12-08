<?php
/**
 * Template interno em duas colunas (Ref. 3): menu lateral à esquerda e conteúdo à direita.
 * Exibe automaticamente os posts publicados no WordPress (CPT "saber") para esta área
 * junto ao acervo base importado do Portal de Saberes Laklãnõ.
 */
if (!defined('ABSPATH')) {
    exit;
}

$slug = sanitize_title(get_query_var('ps_secao') ?: 'arqueologia');
$theme_url = trailingslashit(get_template_directory_uri());
$home_url = trailingslashit(home_url('/'));

// Busca conteúdos publicados no painel do WordPress nesta área
$wp_itens = [];
$query = new WP_Query([
    'post_type' => 'saber',
    'post_status' => 'publish',
    'posts_per_page' => 40,
    'tax_query' => [
        [
            'taxonomy' => 'area_saber',
            'field' => 'slug',
            'terms' => $slug,
        ],
    ],
]);
if ($query->have_posts()) {
    while ($query->have_posts()) {
        $query->the_post();
        $yt = ps_youtube_id(get_post_meta(get_the_ID(), '_ps_youtube_url', true));
        $pdf = get_post_meta(get_the_ID(), '_ps_pdf_url', true);
        $tipo = get_post_meta(get_the_ID(), '_ps_tipo_midia', true) ?: 'Acervo da comunidade';
        $wp_itens[] = [
            'titulo' => get_the_title(),
            'descricao' => wp_strip_all_tags(get_the_excerpt() ?: wp_trim_words(get_the_content(), 32)),
            'tipo' => $tipo,
            'thumb' => get_the_post_thumbnail_url(get_the_ID(), 'large') ?: '',
            'youtubeId' => $yt,
            'pdfUrl' => $pdf ?: '',
            'url' => get_permalink(),
        ];
    }
    wp_reset_postdata();
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232F4A2C' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 22V7M12 15c-3 0-6-1.5-7-6M12 15c3 0 6-1.5 7-6M12 11c-2 0-3.5-1-4-4M12 11c2 0 3.5-1 4-4M3 9h4M17 9h4M6 7h4M14 7h4M10 5h4'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?php echo esc_url($theme_url . 'assets/pagina-saber.css'); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-slug="<?php echo esc_attr($slug); ?>" data-base="<?php echo esc_url($home_url); ?>" data-assets="<?php echo esc_url($theme_url . 'assets/'); ?>">
<script>
  window.PS_WP_ITENS = <?php echo wp_json_encode($wp_itens); ?>;
</script>
<script type="module" src="<?php echo esc_url($theme_url . 'assets/pagina-saber.js'); ?>"></script>
<?php wp_footer(); ?>
</body>
</html>
