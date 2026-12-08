<?php
/**
 * Portal de Saberes Laklãnõ Xokleng — Funções do tema
 *
 * Implementa o mapa do site do documento de referência:
 * - Copa (público): Custom Post Type "saber" + Taxonomia hierárquica "area_saber"
 * - Tronco (curadoria): papéis "colaborador_aldeia" (rascunho/pendente) e "curador_comunidade" (revisa/publica)
 * - Raiz (privado): Custom Post Type "memoria_raiz" restrito a usuários logados
 * - Arquivo morto: status "arquivo_morto" visível apenas para administradores
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
});

/**
 * 1. Custom Post Types (Saberes da Copa + Memórias da Raiz) e Taxonomia das Áreas
 */
add_action('init', function () {
    // Saberes públicos da Copa
    register_post_type('saber', [
        'labels' => [
            'name' => 'Saberes (Copa)',
            'singular_name' => 'Saber',
            'add_new' => 'Novo saber',
            'add_new_item' => 'Adicionar novo saber',
            'edit_item' => 'Editar saber',
            'all_items' => 'Todos os saberes',
        ],
        'public' => true,
        'has_archive' => false,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-palmtree',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author'],
        'rewrite' => ['slug' => 'acervo'],
    ]);

    // Taxonomia hierárquica das 10 seções + subtópicos
    register_taxonomy('area_saber', ['saber'], [
        'labels' => [
            'name' => 'Áreas de Saberes',
            'singular_name' => 'Área de Saber',
            'all_items' => 'Todas as áreas',
            'edit_item' => 'Editar área',
            'add_new_item' => 'Adicionar nova área',
        ],
        'hierarchical' => true,
        'public' => true,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'rewrite' => ['slug' => 'area-saber'],
    ]);

    // Raiz — Memórias e saberes privados (só comunidade autenticada)
    register_post_type('memoria_raiz', [
        'labels' => [
            'name' => 'Raiz (Privado)',
            'singular_name' => 'Memória da Raiz',
            'add_new' => 'Nova memória',
            'add_new_item' => 'Adicionar memória (Raiz)',
            'all_items' => 'Todas as memórias',
        ],
        'public' => false,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-lock',
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author'],
        'rewrite' => ['slug' => 'comunidade/memorias'],
    ]);

    // Arquivo morto — guardado apenas para administradores (não aparece no site)
    register_post_status('arquivo_morto', [
        'label' => 'Arquivo morto',
        'public' => false,
        'internal' => true,
        'exclude_from_search' => true,
        'show_in_admin_all_list' => true,
        'show_in_admin_status_list' => true,
        'label_count' => _n_noop('Arquivo morto (%s)', 'Arquivo morto (%s)'),
    ]);
});

/**
 * 2. Rotas limpas para /saberes/<slug>/, /quem-somos/ e /noticias/
 */
add_action('init', function () {
    add_rewrite_rule('^saberes/([^/]+)/?$', 'index.php?ps_secao=$matches[1]', 'top');
    add_rewrite_rule('^quem-somos/?$', 'index.php?ps_secao=quem-somos', 'top');
    add_rewrite_rule('^noticias/?$', 'index.php?ps_secao=noticias', 'top');
});

add_filter('query_vars', function ($vars) {
    $vars[] = 'ps_secao';
    return $vars;
});

add_filter('template_include', function ($template) {
    $secao = get_query_var('ps_secao');
    if ($secao) {
        $custom = get_template_directory() . '/template-saber.php';
        if (file_exists($custom)) {
            return $custom;
        }
    }
    // Protege memórias da raiz para usuários não autenticados
    if (is_singular('memoria_raiz') && !is_user_logged_in()) {
        auth_redirect();
    }
    return $template;
});

/**
 * 3. Meta Box de Mídia do Saber (YouTube, PDF e tipos de mídia)
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'ps_midia_saber',
        'Mídia do Saber (Áudio/Vídeo, PDF e Fotos)',
        function ($post) {
            wp_nonce_field('ps_midia_nonce', 'ps_midia_nonce_field');
            $yt = get_post_meta($post->ID, '_ps_youtube_url', true);
            $pdf = get_post_meta($post->ID, '_ps_pdf_url', true);
            $tipo = get_post_meta($post->ID, '_ps_tipo_midia', true);
            echo '<p><label><strong>Link ou ID do YouTube (vídeo ou som):</strong><br>';
            echo '<input type="text" name="ps_youtube_url" value="' . esc_attr($yt) . '" style="width:100%" placeholder="https://www.youtube.com/watch?v=... ou ID de 11 caracteres"></label></p>';
            echo '<p><label><strong>Link do PDF / Documento (Biblioteca):</strong><br>';
            echo '<input type="url" name="ps_pdf_url" value="' . esc_attr($pdf) . '" style="width:100%" placeholder="https://.../arquivo.pdf"></label></p>';
            echo '<p><label><strong>Etiqueta de formato:</strong><br>';
            echo '<input type="text" name="ps_tipo_midia" value="' . esc_attr($tipo) . '" style="width:100%" placeholder="Ex.: Áudio e vídeo, Livro digital, Pesquisa, Fotografia"></label></p>';
        },
        ['saber', 'memoria_raiz'],
        'normal',
        'high'
    );
});

add_action('save_post', function ($post_id) {
    if (!isset($_POST['ps_midia_nonce_field']) || !wp_verify_nonce($_POST['ps_midia_nonce_field'], 'ps_midia_nonce')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    if (isset($_POST['ps_youtube_url'])) {
        update_post_meta($post_id, '_ps_youtube_url', sanitize_text_field($_POST['ps_youtube_url']));
    }
    if (isset($_POST['ps_pdf_url'])) {
        update_post_meta($post_id, '_ps_pdf_url', esc_url_raw($_POST['ps_pdf_url']));
    }
    if (isset($_POST['ps_tipo_midia'])) {
        update_post_meta($post_id, '_ps_tipo_midia', sanitize_text_field($_POST['ps_tipo_midia']));
    }
});

/**
 * 4. Ao ativar o tema: cria termos das 10 áreas, papéis de curadoria e atualiza permalinks
 */
add_action('after_switch_theme', function () {
    // Papéis do Tronco (curadoria) e da Raiz
    add_role('colaborador_aldeia', 'Colaborador da Aldeia', [
        'read' => true,
        'edit_posts' => true,
        'delete_posts' => true,
        'upload_files' => true,
    ]);
    add_role('curador_comunidade', 'Curador da Comunidade', [
        'read' => true,
        'edit_posts' => true,
        'edit_others_posts' => true,
        'publish_posts' => true,
        'delete_posts' => true,
        'upload_files' => true,
        'read_private_posts' => true,
    ]);

    // Popula áreas padrão da Copa
    $areas = [
        'arqueologia' => ['Arqueologia', []],
        'arte' => ['Arte', ['artesanato' => 'Artesanato', 'desenhos' => 'Desenhos', 'dancas' => 'Danças']],
        'audiovisual' => ['Audiovisual', []],
        'biblioteca' => ['Biblioteca', ['livros' => 'Livros', 'academicos' => 'Trabalhos acadêmicos', 'escolares' => 'Trabalhos escolares']],
        'comida' => ['Comida', []],
        'cura' => ['Cura', []],
        'fotografias' => ['Fotografias', []],
        'linguas' => ['Línguas', []],
        'mapa' => ['Mapa', []],
        'sons' => ['Sons', []],
    ];
    foreach ($areas as $slug => [$nome, $subs]) {
        $pai = term_exists($slug, 'area_saber');
        if (!$pai) {
            $pai = wp_insert_term($nome, 'area_saber', ['slug' => $slug]);
        }
        if (!is_wp_error($pai) && !empty($subs)) {
            $pai_id = is_array($pai) ? (int) $pai['term_id'] : (int) $pai;
            foreach ($subs as $sub_slug => $sub_nome) {
                if (!term_exists($sub_slug, 'area_saber')) {
                    wp_insert_term($sub_nome, 'area_saber', ['slug' => $sub_slug, 'parent' => $pai_id]);
                }
            }
        }
    }
    flush_rewrite_rules();
});

/**
 * Helper: extrai ID de 11 caracteres do YouTube a partir de URL ou ID
 */
function ps_youtube_id($raw) {
    $raw = trim((string) $raw);
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $raw)) {
        return $raw;
    }
    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $raw, $m)) {
        return $m[1];
    }
    return '';
}
