<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\TelasDoAcervo;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Listagens do acervo no painel (saberes, memórias, perguntas e áreas):
 * - textos em português mesmo sem o pacote de idioma do WordPress (só nestas telas);
 * - ações de cada linha próprias: Editar (nosso editor), Ver e Lixeira (com confirmação);
 * - sem edição rápida nem edição em massa, que gravariam sem passar pela validação do editor;
 * - listas de filtro com o nosso componente de lista (assets/js/seletor.js).
 */
final class ListaDoAcervo implements Registrable
{
    /** Textos do núcleo nestas telas => português */
    private const TEXTOS = [
        'Bulk actions' => 'Ações em massa', 'Bulk Actions' => 'Ações em massa', 'Apply' => 'Aplicar', 'All dates' => 'Todas as datas', 'Filter' => 'Filtrar',
        'Title' => 'Título', 'Author' => 'Autoria', 'Date' => 'Data', 'Name' => 'Nome', 'Description' => 'Descrição', 'Slug' => 'Endereço', 'Count' => 'Uso',
        'Edit' => 'Editar', 'Move to Trash' => 'Mover para a lixeira', 'Restore' => 'Restaurar', 'Delete Permanently' => 'Excluir de vez', 'Delete' => 'Excluir',
        'Empty Trash' => 'Esvaziar a lixeira', 'Screen Options' => 'Opções da tela', 'Help' => 'Ajuda', 'Select All' => 'Selecionar tudo',
        'Last Modified' => 'Modificado', 'Published' => 'Publicado', 'Scheduled' => 'Agendado', 'Pending' => 'Aguardando curadoria', 'Draft' => 'Rascunho',
        'Private' => 'Privado', 'Search Posts' => 'Buscar', 'Search Pages' => 'Buscar', 'Search Tags' => 'Buscar', 'Search Categories' => 'Buscar',
        'No posts found.' => 'Nada por aqui ainda.', 'No posts found in Trash.' => 'A lixeira está vazia.', 'No tags found.' => 'Nenhuma área ainda.',
        'View' => 'Ver', 'Preview' => 'Prévia', 'Quick Edit' => 'Edição rápida', 'Sort ascending.' => 'Ordenar do menor para o maior.',
        'Sort descending.' => 'Ordenar do maior para o menor.', 'Select %s' => 'Selecionar %s', 'Toggle panel: %s' => 'Abrir ou fechar: %s',
        'Columns' => 'Colunas', 'Pagination' => 'Paginação', 'Number of items per page:' => 'Itens por página:', 'Apply changes' => 'Aplicar',
        'Current Page' => 'Página atual', 'First page' => 'Primeira página', 'Last page' => 'Última página', 'Next page' => 'Próxima página',
        'Previous page' => 'Página anterior', '%1$s of %2$s' => '%1$s de %2$s', '%1$s at %2$s' => '%1$s às %2$s',
        'Y/m/d' => 'd/m/Y', 'g:i a' => 'H:i', 'Show more details' => 'Mostrar mais detalhes', 'Select bulk action' => 'Escolha uma ação em massa', 'Pending Review' => 'Aguardando curadoria',
        'Status' => 'Situação', 'Search' => 'Buscar', 'Filter by date' => 'Filtrar por data', 'Filter posts list' => 'Filtrar a lista', 'Posts list navigation' => 'Navegação da lista', 'Posts list' => 'Lista', 'Add New Tag' => 'Adicionar área', 'Parent' => 'Área-mãe', 'None' => 'Nenhuma',
    ];
    private const SITUACOES = ['all' => 'Todos', 'mine' => 'Meus', 'publish' => 'Publicados', 'pending' => 'Aguardando curadoria', 'draft' => 'Rascunhos',
        'future' => 'Agendados', 'private' => 'Privados', 'trash' => 'Lixeira'];

    public function __construct(private TelasDoAcervo $telas) {}

    public function register(): void
    {
        add_action('current_screen', function (\WP_Screen $tela): void {
            if (!$this->telas->atual() || !in_array($tela->base, ['edit', 'edit-tags', 'term'], true)) {
                return;
            }
            add_filter('gettext', [$this, 'traduzir'], 10, 2);
            add_filter('ngettext', static fn(string $t, string $um, string $varios, int $n): string => $um === '%s item' ? ($n === 1 ? '%s item' : '%s itens') : $t, 10, 4);
            add_filter('gettext_with_context', fn(string $t, string $o): string => self::TEXTOS[$o] ?? $t, 10, 2);
            if ($tela->base === 'edit') {
                add_filter("views_{$tela->id}", [$this, 'situacoes']);
                add_filter("bulk_actions-{$tela->id}", static function (array $a): array {
                    unset($a['edit']); // edição em massa grava sem a validação do editor
                    return $a;
                });
            }
            add_action('admin_enqueue_scripts', static function (): void {
                wp_enqueue_script('ps-painel-lista', plugins_url('assets/admin/painel-lista.js', dirname(__DIR__, 2) . '/portal-saberes-core.php'), [], (string) filemtime(dirname(__DIR__, 2) . '/assets/admin/painel-lista.js'), true);
                wp_enqueue_script('ps-seletor', Portal::componente('seletor'), ['ps-painel-lista'], null, true);
            }, 110);
        });
        add_filter('post_row_actions', [$this, 'acoes'], 20, 2);
        // Edição rápida desligada também no servidor (a chamada direta continua possível sem a tela)
        add_action('wp_ajax_inline-save', static function (): void {
            $id = (int) ($_POST['post_ID'] ?? 0);
            if ($id && in_array(get_post_type($id), TelasDoAcervo::TIPOS, true)) {
                wp_die('Edite pelo editor do acervo.', 403);
            }
        }, 0);
    }

    public function traduzir(string $traducao, string $original): string
    {
        return self::TEXTOS[$original] ?? $traducao;
    }

    /** "All (4)" => "Todos 4": rótulo nosso, contagem mantida. */
    public function situacoes(array $vistas): array
    {
        foreach ($vistas as $chave => $html) {
            if (isset(self::SITUACOES[$chave])) {
                $vistas[$chave] = (string) preg_replace('#(<a[^>]*>)[^<]*(<span class="count">)#u', '$1' . esc_html(self::SITUACOES[$chave]) . ' $2', $html, 1);
            }
        }
        return $vistas;
    }

    /** Ações da linha: só as nossas, como botões. */
    public function acoes(array $acoes, \WP_Post $post): array
    {
        if (!in_array($post->post_type, TelasDoAcervo::TIPOS, true)) {
            return $acoes;
        }
        $titulo = esc_html($post->post_title ?: '(sem título)');
        $saida = [];
        if ($post->post_status === 'trash') {
            foreach (['untrash' => 'ps-acao', 'delete' => 'ps-acao ps-acao-perigo'] as $k => $classe) {
                if (isset($acoes[$k])) {
                    $saida[$k] = (string) preg_replace('/class="[^"]*"/', 'class="' . $classe . '"', $acoes[$k], 1);
                    $saida[$k] = str_contains($saida[$k], 'class=') ? $saida[$k] : str_replace('<a ', '<a class="' . $classe . '" ', $saida[$k]);
                }
            }
            return $saida;
        }
        if (current_user_can('edit_post', $post->ID)) {
            $saida['editar'] = sprintf('<a class="ps-acao" href="%s">Editar<span class="screen-reader-text"> %s</span></a>', esc_url(EditorConteudo::url(['id' => $post->ID])), $titulo);
        }
        if (is_post_type_viewable($post->post_type) && ($post->post_type !== 'saber' || \PortalSaberes\Http\EnderecoDoSaber::area($post) !== null)) {
            $publicado = $post->post_status === 'publish';
            $saida['ver'] = sprintf('<a class="ps-acao" href="%s" target="_blank" rel="noopener">%s<span class="screen-reader-text"> %s (abre em nova aba)</span></a>',
                esc_url($publicado ? (string) get_permalink($post) : (string) get_preview_post_link($post)), $publicado ? 'Ver no site' : 'Prévia', $titulo);
        }
        if (current_user_can('delete_post', $post->ID)) {
            $saida['lixeira'] = sprintf('<a class="ps-acao ps-acao-perigo" href="%s">Lixeira<span class="screen-reader-text"> %s</span></a>',
                esc_url(EditorConteudo::url(['id' => $post->ID, 'acao' => 'excluir', 'de' => 'lista'])), $titulo);
        }
        return $saida;
    }
}
