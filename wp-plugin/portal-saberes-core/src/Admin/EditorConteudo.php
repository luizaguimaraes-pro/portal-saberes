<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\TelasDoAcervo;
use PortalSaberes\Apresentacao\Visao;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Domain\Conteudo\EdicaoConteudo;
use PortalSaberes\Domain\MidiaSaber;
use PortalSaberes\Envio\SalvarConteudo;
use PortalSaberes\Http\EnderecoDoSaber;
use PortalSaberes\Http\EnvioArquivosRest;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Editor do acervo, no lugar do editor de blocos: criar, editar e mandar para a lixeira os conteúdos
 * do portal (saberes, raiz, perguntas). post.php / post-new.php desses tipos vêm para cá.
 * Os quadros registrados para o tipo (Quem pode ver, Mídia, Envio… inclusive os de outros plugins)
 * são desenhados aqui dentro e continuam salvando a si mesmos no save_post.
 */
final class EditorConteudo implements Registrable
{
    public const PAGINA = 'ps-editor';
    private const NONCE = 'ps_editor_';
    /** Quadros do núcleo que o editor substitui pelos seus próprios campos. */
    private const SITUACOES = ['publish' => 'Publicado', 'pending' => 'Aguardando curadoria', 'draft' => 'Rascunho', 'future' => 'Agendado', 'private' => 'Privado', 'auto-draft' => 'Novo'];
    private const SUCESSO = ['publish' => 'Publicado. Já está no site.', 'pending' => 'Enviado para a curadoria.', 'draft' => 'Rascunho salvo.'];
    private const QUADROS_DO_NUCLEO = ['submitdiv', 'postexcerpt', 'postimagediv', 'slugdiv', 'authordiv', 'revisionsdiv', 'commentstatusdiv',
        'commentsdiv', 'trackbacksdiv', 'postcustom', 'pageparentdiv', 'formatdiv', 'tagsdiv-post_tag', 'categorydiv'];

    public function __construct(private SalvarConteudo $salvar, private TenantRepository $povos) {}

    public function register(): void
    {
        add_filter('use_block_editor_for_post_type', static fn(bool $usa, string $tipo): bool => in_array($tipo, TelasDoAcervo::TIPOS, true) ? false : $usa, 10, 2);
        add_action('load-post-new.php', [$this, 'desviar']);
        add_action('load-post.php', [$this, 'desviar']);
        add_filter('get_edit_post_link', [$this, 'linkEditar'], 10, 2);
        PaginaOculta::registrar(self::PAGINA, static fn(): string => empty($_GET['id']) ? 'Novo conteúdo' : 'Editar conteúdo', 'edit_posts', [$this, 'tela']);
        add_filter('parent_file', [$this, 'menuAtivo']);
        add_filter('submenu_file', [$this, 'submenuAtivo']);
        add_action('admin_enqueue_scripts', [$this, 'recursos']);
        add_action('admin_post_ps_editor_salvar', [$this, 'gravar']);
        add_action('admin_post_ps_editor_lixeira', [$this, 'lixeira']);
        add_action('wp_ajax_ps_anexos_situacao', [$this, 'situacaoAnexos']);
    }

    /**
     * Arquivos do conteúdo ainda na fila (o editor acompanha e avisa quando ficam prontos).
     * Só quem pode editar o conteúdo; resposta sem cache. {pendentes: [códigos], falhas: [{nome, motivo}]}
     */
    public function situacaoAnexos(): void
    {
        $id = absint($_GET['id'] ?? 0);
        if (!$id || !check_ajax_referer('ps_anexos_' . $id, 'nonce', false) || !current_user_can('edit_post', $id)) {
            wp_send_json_error(null, 403);
        }
        nocache_headers();
        $repo = new ArquivoRepository();
        wp_send_json_success([
            'pendentes' => array_column($repo->anexandoDoPost(get_current_blog_id(), $id), 'codigo'),
            'falhas' => array_map(static fn(array $f): array => ['nome' => (string) $f['nome_original'], 'motivo' => (string) $f['motivo']], $repo->falhasDoPost(get_current_blog_id(), $id)),
        ]);
    }

    public static function url(array $args): string
    {
        return add_query_arg(['page' => self::PAGINA] + $args, admin_url('admin.php'));
    }

    // ---- caminhos ----

    /** Criar ou editar um conteúdo nosso cai no editor do portal. Outras ações de post.php seguem normais. */
    public function desviar(): void
    {
        global $typenow, $pagenow;
        if (!in_array($typenow, TelasDoAcervo::TIPOS, true)) {
            return;
        }
        if ($pagenow === 'post-new.php') {
            wp_safe_redirect(self::url(['tipo' => $typenow]));
            exit;
        }
        $id = (int) ($_GET['post'] ?? 0);
        if ($id && ($_GET['action'] ?? '') === 'edit') {
            wp_safe_redirect(self::url(['id' => $id]));
            exit;
        }
    }

    public function linkEditar(?string $link, int $id): ?string
    {
        return in_array(get_post_type($id), TelasDoAcervo::TIPOS, true) && is_admin() ? self::url(['id' => $id]) : $link;
    }

    public function menuAtivo(?string $pai): ?string
    {
        $tipo = $this->tipoDaTela();
        return $tipo ? "edit.php?post_type=$tipo" : $pai;
    }

    public function submenuAtivo(?string $sub): ?string
    {
        $tipo = $this->tipoDaTela();
        return $tipo ? (empty($_GET['id']) ? "post-new.php?post_type=$tipo" : "edit.php?post_type=$tipo") : $sub;
    }

    public function recursos(string $gancho): void
    {
        if ($gancho !== 'admin_page_' . self::PAGINA) {
            return;
        }
        $base = plugin_dir_url(dirname(__DIR__)) . 'assets/admin/';
        wp_enqueue_style('ps-editor', $base . 'editor.css', ['ps-painel'], (string) filemtime(dirname(__DIR__, 2) . '/assets/admin/editor.css'));
        foreach (['formulario', 'seletor', 'envio', 'editor-texto'] as $c) {
            wp_enqueue_script("ps-$c", Portal::componente($c), $c === 'editor-texto' ? ['ps-seletor'] : [], null, true);
        }
        wp_enqueue_script('ps-biblioteca', $base . 'biblioteca.js', [], (string) filemtime(dirname(__DIR__, 2) . '/assets/admin/biblioteca.js'), true);
        wp_enqueue_script('ps-anexos-fila', $base . 'anexos-fila.js', [], (string) filemtime(dirname(__DIR__, 2) . '/assets/admin/anexos-fila.js'), true);
    }

    // ---- tela ----

    public function tela(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $enderecoNovo = '';
        if ($id) {
            $post = get_post($id);
            if (!$post || !in_array($post->post_type, TelasDoAcervo::TIPOS, true) || !current_user_can('edit_post', $id)) {
                wp_die('Este conteúdo não existe ou você não pode editá-lo.', 403);
            }
            if (($_GET['acao'] ?? '') === 'excluir') {
                $this->telaExcluir($post);
                return;
            }
        } else {
            $tipo = sanitize_key((string) ($_GET['tipo'] ?? ''));
            $obj = get_post_type_object($tipo);
            if (!in_array($tipo, TelasDoAcervo::TIPOS, true) || !$obj || !current_user_can($obj->cap->create_posts)) {
                wp_die('Você não pode criar este tipo de conteúdo.', 403);
            }
            require_once ABSPATH . 'wp-admin/includes/post.php';
            $post = get_default_post_to_edit($tipo, true); // rascunho automático: dá um id para anexos e quadros
            $enderecoNovo = self::url(['id' => $post->ID]);
        }
        $this->telaEditar($post, $enderecoNovo);
    }

    /** Prepara os dados do editor; o HTML fica em views/admin/editor/editar.php. */
    private function telaEditar(\WP_Post $post, string $enderecoNovo): void
    {
        $tipo = get_post_type_object($post->post_type);
        $volta = get_transient($this->chave($post->ID));
        delete_transient($this->chave($post->ID));
        $v = is_array($volta) ? $volta['valores'] : [];
        $erros = is_array($volta) ? $volta['erros'] : [];
        $novo = $post->post_status === 'auto-draft';
        $publicado = $post->post_status === 'publish';
        // Quadros que se desenham sozinhos (mídia) pegam daqui os erros e o que foi digitado
        add_filter('portal_saberes/devolucao_editor', static fn(array $d, int $id): array => $id === $post->ID ? ['erros' => $erros, 'valores' => $v] : $d, 10, 2);

        // Quadros registrados para o tipo (os do plugin e os de outros plugins), sem os do núcleo
        require_once ABSPATH . 'wp-admin/includes/meta-boxes.php';
        do_action('add_meta_boxes', $post->post_type, $post);
        do_action("add_meta_boxes_{$post->post_type}", $post);
        $quadros = $this->quadros($post->post_type);
        $regras = EdicaoConteudo::regrasNavegador();
        if ($this->temMidia($quadros)) {
            $regras += array_map(static fn(Regra $r): array => $r->paraNavegador(), MidiaSaber::regras());
        }

        $resumo = null;
        $resumoRecusado = false;
        if (post_type_supports($post->post_type, 'excerpt')) {
            $resumo = (string) ($v['resumo'] ?? $post->post_excerpt);
            $resumoRecusado = $volta ? Regra::recusado($v, 'resumo') : (!$novo && $resumo === ''); // já salvo sem resumo = "Não informar" marcado
        }
        $texto = null;
        if (post_type_supports($post->post_type, 'editor')) {
            $texto = isset($v['conteudo']) ? SalvarConteudo::limpar((string) $v['conteudo']) : SalvarConteudo::paraEditor($post->post_content);
        }
        $lugar = null;
        if (!$novo && is_post_type_viewable($post->post_type)) {
            $lugar = $post->post_type === 'saber' && EnderecoDoSaber::area($post) === null ? 'sem-area'
                : ['url' => $publicado ? (string) get_permalink($post) : (string) get_preview_post_link($post), 'rotulo' => $publicado ? 'Ver no site' : 'Ver prévia'];
        }

        $dados = [
            'post' => $post,
            'enderecoNovo' => $enderecoNovo,
            'trilha' => $this->trilha($post, [[$novo ? (string) ($tipo->labels->add_new_item ?? 'Novo') : $this->tituloOuVazio($post), '']]),
            'regras' => (string) wp_json_encode((object) $regras, JSON_UNESCAPED_UNICODE),
            'nonce' => self::NONCE . $post->ID,
            'erros' => $erros,
            'sucesso' => isset($_GET['feito']) && !$erros ? self::SUCESSO[$post->post_status] ?? 'Salvo.' : '',
            'titulo' => (string) ($v['titulo'] ?? ($novo ? '' : $post->post_title)),
            'resumo' => $resumo,
            'resumoRecusado' => $resumoRecusado,
            'texto' => $texto,
            'quadros' => $quadros,
            'situacao' => self::SITUACOES[$post->post_status] ?? $post->post_status,
            'lugar' => $lugar,
            'rotuloPublicar' => current_user_can($tipo->cap->publish_posts) ? ($publicado ? 'Atualizar' : 'Publicar') : 'Enviar para a curadoria',
            'rotuloRascunho' => $publicado ? 'Voltar a rascunho' : 'Salvar rascunho',
            'urlLixeira' => !$novo && current_user_can('delete_post', $post->ID) ? self::url(['id' => $post->ID, 'acao' => 'excluir', 'de' => 'editor']) : '',
            'anexos' => $this->anexos($post),
            'processando' => $novo ? [] : (new ArquivoRepository())->anexandoDoPost(get_current_blog_id(), $post->ID),
            'falhas' => $novo ? [] : (new ArquivoRepository())->falhasDoPost(get_current_blog_id(), $post->ID),
            'situacaoAnexos' => $novo ? '' : add_query_arg(['action' => 'ps_anexos_situacao', 'id' => $post->ID, 'nonce' => wp_create_nonce('ps_anexos_' . $post->ID)], admin_url('admin-ajax.php')),
            'envio' => $this->envio(),
            'taxonomias' => $this->taxonomias($post, $v),
        ];
        Visao::mostrar('editor/editar', $dados);
    }

    private function telaExcluir(\WP_Post $post): void
    {
        if (!current_user_can('delete_post', $post->ID)) {
            wp_die('Você não pode mandar este conteúdo para a lixeira.', 403);
        }
        $anexos = count(get_attached_media('', $post->ID));
        Visao::mostrar('_excluir', [
            'trilha' => $this->trilha($post, [[$this->tituloOuVazio($post), self::url(['id' => $post->ID])], ['Mandar para a lixeira', '']]),
            'titulo' => sprintf('Mandar “%s” para a lixeira?', $post->post_title ?: 'Sem título'),
            'itens' => ['Sai do site e das listas do acervo na hora.', 'Fica na lixeira por 30 dias. Dá para restaurar nesse tempo.',
                ...($anexos ? [sprintf('Os %d arquivos anexados continuam guardados na biblioteca de mídia.', $anexos)] : [])],
            'acao' => 'ps_editor_lixeira',
            'nonce' => self::NONCE . 'lixeira_' . $post->ID,
            'campoNonce' => '_ps_editor',
            'ocultos' => ['post_ID' => $post->ID],
            'botao' => 'Mandar para a lixeira',
            // Cancelar volta para onde a pessoa estava: a listagem ou o editor (valor fora da lista = editor)
            'voltar' => ($_GET['de'] ?? '') === 'lista' ? admin_url('edit.php?post_type=' . $post->post_type) : self::url(['id' => $post->ID]),
        ]);
    }

    /**
     * Trilha de navegação: Painel › <tipo> › ... O último item é a página atual (sem link).
     * @param list<array{0:string,1:string}> $itens [texto, endereço]
     * @return list<array{0:string,1:string}>
     */
    private function trilha(\WP_Post $post, array $itens): array
    {
        $tipo = get_post_type_object($post->post_type);
        return [['Painel', admin_url()], [(string) ($tipo->labels->name ?? $tipo->label), admin_url('edit.php?post_type=' . $post->post_type)], ...$itens];
    }

    private function tituloOuVazio(\WP_Post $post): string
    {
        return trim($post->post_title) !== '' ? $post->post_title : 'Sem título';
    }

    // ---- gravar ----

    public function gravar(): void
    {
        $id = (int) ($_POST['post_ID'] ?? 0);
        if (!$id || !current_user_can('edit_post', $id)) {
            wp_die('Sem permissão.', 403);
        }
        check_admin_referer(self::NONCE . $id, '_ps_editor');
        $post = get_post($id);
        if (!$post || !in_array($post->post_type, TelasDoAcervo::TIPOS, true)) {
            wp_die('Conteúdo desconhecido.', 400);
        }
        $entrada = wp_unslash($_POST);
        $termos = [];
        foreach (get_object_taxonomies($post->post_type, 'objects') as $tax) {
            if ($tax->show_ui) {
                $termos[$tax->name] = array_map('intval', get_terms(['taxonomy' => $tax->name, 'hide_empty' => false, 'fields' => 'ids']));
            }
        }
        $edicao = EdicaoConteudo::de($entrada, $termos);
        $erros = $edicao->validar() + MidiaSaber::validar($entrada, $edicao->publica());
        $res = $erros ? ['erros' => $erros] : $this->salvar->salvar($edicao, $id, get_current_user_id());
        if (isset($res['erros'])) {
            set_transient($this->chave($id), ['erros' => $res['erros'], 'valores' => array_intersect_key($entrada, array_flip(['titulo', 'resumo', 'conteudo', 'termos', ...array_keys(MidiaSaber::CAMPOS), ...array_map(static fn(string $c): string => $c . Regra::RECUSA, ['resumo', ...array_keys(MidiaSaber::CAMPOS)])]))], 300);
            wp_safe_redirect(self::url(['id' => $id]));
            exit;
        }
        wp_safe_redirect(self::url(['id' => $id, 'feito' => 1]));
        exit;
    }

    public function lixeira(): void
    {
        $id = (int) ($_POST['post_ID'] ?? 0);
        if (!$id || !current_user_can('delete_post', $id)) {
            wp_die('Sem permissão.', 403);
        }
        check_admin_referer(self::NONCE . 'lixeira_' . $id, '_ps_editor');
        $tipo = get_post_type($id);
        if (!in_array($tipo, TelasDoAcervo::TIPOS, true) || !wp_trash_post($id)) {
            wp_die('Não foi possível mandar para a lixeira.', 400);
        }
        wp_safe_redirect(add_query_arg(['post_type' => $tipo, 'trashed' => 1, 'ids' => $id], admin_url('edit.php')));
        exit;
    }

    // ---- partes ----

    /** Áreas e outras taxonomias com tela: todos os termos e os marcados (o que foi digitado vence o salvo). */
    private function taxonomias(\WP_Post $post, array $v): array
    {
        $saida = [];
        foreach (get_object_taxonomies($post->post_type, 'objects') as $tax) {
            if (!$tax->show_ui) {
                continue;
            }
            $termos = get_terms(['taxonomy' => $tax->name, 'hide_empty' => false]);
            $saida[] = [
                'nome' => $tax->name,
                'rotulo' => (string) $tax->labels->name,
                'termos' => is_array($termos) ? $termos : [],
                'marcados' => isset($v['termos'][$tax->name]) ? array_map('intval', (array) $v['termos'][$tax->name]) : array_map('intval', wp_get_object_terms($post->ID, $tax->name, ['fields' => 'ids'])),
                'criar' => admin_url("edit-tags.php?taxonomy={$tax->name}&post_type={$post->post_type}"),
            ];
        }
        return $saida;
    }

    /** Arquivos já anexados: miniatura ou extensão, tamanho e se é a capa. */
    private function anexos(\WP_Post $post): array
    {
        $capa = (int) get_post_thumbnail_id($post->ID);
        $saida = [];
        foreach (get_attached_media('', $post->ID) as $a) {
            $arquivo = (string) get_attached_file($a->ID);
            $imagem = wp_attachment_is_image($a->ID);
            $mime = (string) $a->post_mime_type;
            $saida[] = [
                'id' => (int) $a->ID,
                'titulo' => (string) $a->post_title,
                'tamanho' => (string) (size_format(is_file($arquivo) ? (int) filesize($arquivo) : 0, 1) ?: ''),
                'imagem' => $imagem,
                'miniatura' => $imagem ? wp_get_attachment_image($a->ID, 'thumbnail', false, ['alt' => '']) : '',
                'extensao' => strtoupper((string) pathinfo($arquivo, PATHINFO_EXTENSION)),
                'capa' => $capa === (int) $a->ID,
                'url' => (string) wp_get_attachment_url($a->ID), // passa pelo offload (link assinado) quando houver
                'tipo' => $imagem ? 'imagem' : match (true) {
                    str_starts_with($mime, 'video/') => 'video',
                    str_starts_with($mime, 'audio/') => 'audio',
                    $mime === 'application/pdf' => 'pdf',
                    default => 'outro',
                },
            ];
        }
        return $saida;
    }

    /** Envio de arquivos novos pela esteira segura; null fora de um povo (só no painel do povo). */
    private function envio(): ?array
    {
        if ($this->povos->atual() === null) {
            return null;
        }
        $x = EnvioArquivosRest::configNavegador(EdicaoConteudo::MAX_ARQUIVOS);
        return [
            // minimo 0: no editor, anexar é opcional (os arquivos que já estão no conteúdo continuam)
            'config' => ['minimo' => 0, 'api' => $x['api'], 'nonce' => $x['apiNonce'], 'parte' => $x['parte'], 'max' => $x['maxArquivos'], 'extensoes' => $x['extensoes'], 'limites' => $x['limites']],
            'aceita' => implode(',', array_map(static fn(string $e): string => '.' . $e, array_keys($x['extensoes']))),
            'limites' => $x['limites'],
        ];
    }

    /** @return array{normal:list<array>,side:list<array>} */
    private function quadros(string $tipo): array
    {
        global $wp_meta_boxes;
        $saida = ['normal' => [], 'side' => []];
        foreach ((array) ($wp_meta_boxes[$tipo] ?? []) as $contexto => $prioridades) {
            foreach ((array) $prioridades as $caixas) {
                foreach ((array) $caixas as $id => $q) {
                    if (!$q || in_array($id, self::QUADROS_DO_NUCLEO, true) || !is_callable($q['callback'] ?? null)) {
                        continue;
                    }
                    $saida[$contexto === 'side' ? 'side' : 'normal'][] = $q;
                }
            }
        }
        return $saida;
    }

    private function temMidia(array $quadros): bool
    {
        return (bool) array_filter([...$quadros['normal'], ...$quadros['side']], static fn(array $q): bool => $q['id'] === 'ps_midia_saber');
    }

    private function tipoDaTela(): string
    {
        if (($_GET['page'] ?? '') !== self::PAGINA) {
            return '';
        }
        $tipo = !empty($_GET['id']) ? (string) get_post_type((int) $_GET['id']) : sanitize_key((string) ($_GET['tipo'] ?? ''));
        return in_array($tipo, TelasDoAcervo::TIPOS, true) ? $tipo : '';
    }

    private function chave(int $id): string
    {
        return 'ps_editor_' . get_current_user_id() . '_' . $id;
    }
}
