<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Registrable;

/** Acervo (CPT saber + taxonomia), memórias da comunidade (CPT memoria_raiz) e status Arquivo morto. */
final class ContentTypes implements Registrable
{
    public const TAX_AREA = 'area_saber';

    public function register(): void
    {
        add_action('init', [$this, 'registrar']);
    }

    public function registrar(): void
    {
        register_post_type('saber', [
            'labels' => [
                'name' => 'Acervo', 'menu_name' => 'Acervo', 'singular_name' => 'Saber', 'add_new' => 'Novo saber', 'search_items' => 'Buscar saberes', 'not_found' => 'Nenhum saber encontrado.', 'not_found_in_trash' => 'A lixeira está vazia.',
                'add_new_item' => 'Adicionar novo saber', 'edit_item' => 'Editar saber', 'all_items' => 'Todos os saberes',
            ],
            'public' => true,
            'has_archive' => false,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-book-alt',
            'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author'],
            'rewrite' => ['slug' => 'acervo', 'with_front' => false],
        ]);

        register_taxonomy('area_saber', ['saber'], [
            'labels' => [
                'name' => 'Áreas do acervo', 'singular_name' => 'Área', 'all_items' => 'Todas as áreas',
                'edit_item' => 'Editar área', 'add_new_item' => 'Adicionar nova área', 'search_items' => 'Buscar áreas',
                'not_found' => 'Nenhuma área encontrada.', 'no_terms' => 'Nenhuma área', 'parent_item' => 'Área-mãe', 'parent_item_colon' => 'Área-mãe:',
                'view_item' => 'Ver área', 'update_item' => 'Salvar área', 'new_item_name' => 'Nome da nova área', 'menu_name' => 'Áreas do acervo',
                'back_to_items' => 'Voltar para as áreas', 'items_list' => 'Lista de áreas', 'items_list_navigation' => 'Navegação da lista de áreas',
                'item_updated' => 'Área salva.', 'item_deleted' => 'Área excluída.', 'item_added' => 'Área criada.',
            ],
            'hierarchical' => true,
            'public' => true,
            'show_in_rest' => true,
            'show_admin_column' => true,
            'rewrite' => ['slug' => 'area-saber', 'with_front' => false],
        ]);

        register_post_type('memoria_raiz', [
            'labels' => [
                'name' => 'Memórias da comunidade', 'menu_name' => 'Memórias da comunidade', 'singular_name' => 'Memória da comunidade', 'add_new' => 'Nova memória', 'search_items' => 'Buscar memórias', 'not_found' => 'Nenhuma memória encontrada.', 'not_found_in_trash' => 'A lixeira está vazia.',
                'add_new_item' => 'Nova memória da comunidade', 'edit_item' => 'Editar memória', 'all_items' => 'Todas as memórias',
            ],
            'public' => false,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-lock',
            'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'author'],
            'rewrite' => ['slug' => 'comunidade/memorias', 'with_front' => false],
        ]);

        // Perguntas frequentes da página inicial (ordem pelo campo "Ordem")
        register_post_type('pergunta', [
            'labels' => [
                'name' => 'Perguntas frequentes', 'menu_name' => 'Perguntas frequentes', 'singular_name' => 'Pergunta', 'add_new' => 'Nova pergunta', 'search_items' => 'Buscar perguntas', 'not_found' => 'Nenhuma pergunta encontrada.', 'not_found_in_trash' => 'A lixeira está vazia.',
                'add_new_item' => 'Adicionar pergunta', 'all_items' => 'Todas as perguntas',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-editor-help',
            'supports' => ['title', 'editor', 'page-attributes'],
        ]);

        // Painéis que abrem ao clicar nos desenhos da pintura (um por ponto; não se criam novos)
        register_post_type('painel_cena', [
            'labels' => [
                'name' => 'Pintura da capa', 'menu_name' => 'Pintura da capa', 'singular_name' => 'Ponto da pintura', 'search_items' => 'Buscar painéis',
                'edit_item' => 'Editar ponto da pintura', 'all_items' => 'Pontos da pintura',
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => false,
            'menu_icon' => 'dashicons-art',
            'supports' => ['title'],
            'map_meta_cap' => true,
            'capabilities' => ['create_posts' => 'do_not_allow'],
        ]);

        register_post_status('arquivo_morto', [
            'label' => 'Arquivo morto',
            'public' => false,
            'internal' => true,
            'exclude_from_search' => true,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop('Arquivo morto (%s)', 'Arquivo morto (%s)'),
        ]);
    }
}
