<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\NaoInformar;
use PortalSaberes\Apresentacao\TelasDoAcervo;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Domain\Conteudo\EdicaoConteudo;
use PortalSaberes\Domain\MidiaSaber;
use PortalSaberes\Envio\SalvarConteudo;
use PortalSaberes\Http\EnvioArquivosRest;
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
    }

    // ---- tela ----

    public function tela(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id) {
            $post = get_post($id);
            if (!$post || !in_array($post->post_type, TelasDoAcervo::TIPOS, true) || !current_user_can('edit_post', $id)) {
                wp_die('Este conteúdo não existe ou você não pode editá-lo.', 403);
            }
        } else {
            $tipo = sanitize_key((string) ($_GET['tipo'] ?? ''));
            $obj = get_post_type_object($tipo);
            if (!in_array($tipo, TelasDoAcervo::TIPOS, true) || !$obj || !current_user_can($obj->cap->create_posts)) {
                wp_die('Você não pode criar este tipo de conteúdo.', 403);
            }
            require_once ABSPATH . 'wp-admin/includes/post.php';
            $post = get_default_post_to_edit($tipo, true); // rascunho automático: dá um id para anexos e quadros
            echo '<script>history.replaceState(null, "", ' . wp_json_encode(self::url(['id' => $post->ID])) . ');</script>';
        }
        if (($_GET['acao'] ?? '') === 'excluir') {
            $this->telaExcluir($post);
            return;
        }
        $this->telaEditar($post);
    }

    private function telaEditar(\WP_Post $post): void
    {
        $tipo = get_post_type_object($post->post_type);
        $volta = get_transient($this->chave($post->ID));
        delete_transient($this->chave($post->ID));
        $v = is_array($volta) ? $volta['valores'] : [];
        $erros = is_array($volta) ? $volta['erros'] : [];
        $titulo = (string) ($v['titulo'] ?? ($post->post_status === 'auto-draft' ? '' : $post->post_title));
        $resumo = (string) ($v['resumo'] ?? $post->post_excerpt);
        $texto = isset($v['conteudo']) ? SalvarConteudo::limpar((string) $v['conteudo']) : SalvarConteudo::paraEditor($post->post_content);
        $novo = $post->post_status === 'auto-draft';
        $podePublicar = current_user_can($tipo->cap->publish_posts);
        // Quadros que se desenham sozinhos (mídia) pegam daqui os erros e o que foi digitado
        add_filter('portal_saberes/devolucao_editor', static fn(array $d, int $id): array => $id === $post->ID ? ['erros' => $erros, 'valores' => $v] : $d, 10, 2);
        $situacoes = ['publish' => 'Publicado', 'pending' => 'Aguardando curadoria', 'draft' => 'Rascunho', 'future' => 'Agendado', 'private' => 'Privado', 'auto-draft' => 'Novo'];

        // Quadros registrados para o tipo (os do plugin e os de outros plugins), sem os do núcleo
        require_once ABSPATH . 'wp-admin/includes/meta-boxes.php';
        do_action('add_meta_boxes', $post->post_type, $post);
        do_action("add_meta_boxes_{$post->post_type}", $post);
        $quadros = $this->quadros($post->post_type);

        echo '<div class="wrap ps-editor">';
        $novoItem = $post->post_status === 'auto-draft';
        $this->trilha($post, [$novoItem ? (string) ($tipo->labels->add_new_item ?? 'Novo') : (trim($post->post_title) !== '' ? $post->post_title : '(sem título)')]);

        printf('<form method="post" action="%s" class="ps-editor-form form-conta" data-form-conta data-regras="%s" novalidate>',
            esc_url(admin_url('admin-post.php')), esc_attr(wp_json_encode((object) ($this->temMidia($quadros)
                ? EdicaoConteudo::regrasNavegador() + array_map(static fn($r) => $r->paraNavegador(), MidiaSaber::regras())
                : EdicaoConteudo::regrasNavegador()), JSON_UNESCAPED_UNICODE)));
        wp_nonce_field(self::NONCE . $post->ID, '_ps_editor');
        wp_nonce_field('update-post_' . $post->ID); // alguns quadros conferem o nonce padrão do post
        printf('<input type="hidden" name="action" value="ps_editor_salvar"><input type="hidden" name="post_ID" value="%d"><input type="hidden" name="post_type" value="%s">', $post->ID, esc_attr($post->post_type));
        echo '<div class="ps-editor-grade"><div class="ps-editor-principal">';
        if (isset($_GET['feito']) && !$erros) {
            printf('<div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo">%s</strong></div></div>',
                esc_html(['publish' => 'Publicado. Já está no site.', 'pending' => 'Enviado para a curadoria.', 'draft' => 'Rascunho salvo.'][$post->post_status] ?? 'Salvo.'));
        }
        $this->alertaErros($erros);
        // Título
        $this->campoErro('titulo', $erros, function () use ($titulo, $tipo) {
            printf('<label class="leitor" for="titulo">Título</label><textarea id="titulo" name="titulo" class="ps-editor-titulo" rows="1" maxlength="200" required placeholder="Título" aria-describedby="erro-titulo">%s</textarea>', esc_textarea($titulo));
        });
        // Resumo logo abaixo do título, como linha fina. Já salvo sem resumo = "Não informar" marcado
        if (post_type_supports($post->post_type, 'excerpt')) {
            $recusado = $volta ? Regra::recusado($v, 'resumo') : (!$novo && $resumo === '');
            $this->campoErro('resumo', $erros, function () use ($resumo, $recusado) {
                echo '<div class="campo-linha"><label for="resumo">Resumo</label>' . NaoInformar::html('resumo', $recusado) . '</div>';
                printf('<textarea id="resumo" name="resumo" rows="2" maxlength="600" placeholder="Informe um resumo" aria-describedby="ajuda-resumo erro-resumo">%s</textarea>', esc_textarea($resumo));
                echo \PortalSaberes\Apresentacao\Ajuda::html('resumo', 'Escreva uma ou duas frases contando do que se trata. Aparece nas listas do acervo e quando o link é compartilhado.',
                    'Canto entoado na colheita do milho, gravado com os anciãos da aldeia em 2024.');
            });
        }
        // Texto
        if (post_type_supports($post->post_type, 'editor')) {
            echo '<div class="campo ps-editor-texto' . (isset($erros['conteudo']) ? ' com-erro' : '') . '"><span class="ps-rotulo" id="rotulo-conteudo">Texto</span>';
            echo '<div class="editor-texto" data-editor-texto><div class="editor-barra" role="toolbar" aria-label="Formatação do texto" data-barra>';
            echo self::barraDoEditor();
            echo '<span class="editor-contador" data-contador aria-live="polite"></span></div>';
            echo '<div class="editor-area" contenteditable="true" role="textbox" aria-multiline="true" id="texto-editor" aria-labelledby="rotulo-conteudo" aria-describedby="erro-conteudo" data-placeholder="Escreva o texto" data-area>' . $texto . '</div>'; // já limpo por SalvarConteudo
            echo '<textarea name="conteudo" hidden>' . esc_textarea($texto) . '</textarea></div>';
            printf('<p class="campo-erro" id="erro-conteudo">%s</p></div>', esc_html($erros['conteudo'] ?? ''));
        }
        $this->arquivos($post, $erros);
        foreach ($quadros['normal'] as $q) {
            $this->quadro($q, $post);
        }
        echo '</div><aside class="ps-editor-lado">';

        // Situação e ações
        echo '<section class="ps-cartao ps-situacao"><h2>Situação</h2>';
        printf('<p class="ps-situacao-atual ps-situacao-%s">%s</p>', esc_attr($post->post_status), esc_html($situacoes[$post->post_status] ?? $post->post_status));
        // Onde o conteúdo aparece: saber só tem lugar no site quando tem área (cartão na página da área)
        if (!$novo && is_post_type_viewable($post->post_type)) {
            $semLugar = $post->post_type === 'saber' && \PortalSaberes\Http\EnderecoDoSaber::area($post) === null;
            if ($semLugar) {
                echo '<p class="campo-dica">Escolha uma área para o saber aparecer no site.</p>';
            } else {
                $publicado = $post->post_status === 'publish';
                printf('<p><a class="ps-ver" href="%s" target="_blank" rel="noopener">%s<span class="screen-reader-text"> (abre em nova aba)</span></a></p>',
                    esc_url($publicado ? (string) get_permalink($post) : (string) get_preview_post_link($post)), $publicado ? 'Ver no site' : 'Ver prévia');
            }
        }
        echo '<div class="ps-acoes">';
        printf('<button class="button button-primary" type="submit" name="acao" value="publicar" data-rotulo-enviando="Salvando…">%s</button>',
            esc_html($podePublicar ? ($post->post_status === 'publish' ? 'Atualizar' : 'Publicar') : 'Enviar para a curadoria'));
        echo '<button class="button" type="submit" name="acao" value="rascunho" data-rascunho data-rotulo-enviando="Salvando…">' . esc_html($post->post_status === 'publish' ? 'Voltar a rascunho' : 'Salvar rascunho') . '</button>';
        echo '</div>';
        if (!$novo && current_user_can('delete_post', $post->ID)) {
            printf('<p class="ps-lixeira"><a href="%s">Mandar para a lixeira</a></p>', esc_url(self::url(['id' => $post->ID, 'acao' => 'excluir', 'de' => 'editor'])));
        }
        echo '</section>';
        foreach ($quadros['side'] as $q) {
            $this->quadro($q, $post);
        }
        $this->termos($post, $erros, $v);
        echo '</aside></div></form></div>';
    }

    /**
     * Trilha de navegação: Painel › <tipo> › ... O último item é a página atual (sem link).
     * @param list<string|array{0:string,1:string}> $itens texto, ou [texto, endereço]
     */
    private function trilha(\WP_Post $post, array $itens): void
    {
        $tipo = get_post_type_object($post->post_type);
        $todos = [['Painel', admin_url()], [(string) ($tipo->labels->name ?? $tipo->label), admin_url('edit.php?post_type=' . $post->post_type)], ...$itens];
        echo '<nav class="ps-trilha" aria-label="Você está em"><ol>';
        $ultimo = count($todos) - 1;
        foreach ($todos as $i => $item) {
            [$texto, $url] = is_array($item) ? $item : [$item, ''];
            $texto = wp_html_excerpt($texto, 60, '…');
            echo $i === $ultimo || $url === ''
                ? '<li><span aria-current="page">' . esc_html($texto) . '</span></li>'
                : '<li><a href="' . esc_url($url) . '">' . esc_html($texto) . '</a></li>';
        }
        echo '</ol></nav>';
    }

    private function telaExcluir(\WP_Post $post): void
    {
        if (!current_user_can('delete_post', $post->ID)) {
            wp_die('Você não pode mandar este conteúdo para a lixeira.', 403);
        }
        $anexos = count(get_attached_media('', $post->ID));
        echo '<div class="wrap ps-editor ps-excluir">';
        $this->trilha($post, [[trim($post->post_title) !== '' ? $post->post_title : '(sem título)', self::url(['id' => $post->ID])], 'Mandar para a lixeira']);
        echo '<section class="ps-cartao ps-excluir-cartao">';
        echo '<span class="ps-excluir-icone" aria-hidden="true">!</span>';
        printf('<h1>Mandar “%s” para a lixeira?</h1>', esc_html($post->post_title ?: '(sem título)'));
        echo '<ul class="ps-excluir-lista">';
        echo '<li>Sai do site e das listas do acervo na hora.</li>';
        echo '<li>Fica na lixeira por 30 dias. Dá para restaurar nesse tempo.</li>';
        if ($anexos) {
            printf('<li>Os %d arquivos anexados continuam guardados na biblioteca de mídia.</li>', (int) $anexos);
        }
        echo '</ul>';
        printf('<form method="post" action="%s">', esc_url(admin_url('admin-post.php')));
        wp_nonce_field(self::NONCE . 'lixeira_' . $post->ID, '_ps_editor');
        printf('<input type="hidden" name="action" value="ps_editor_lixeira"><input type="hidden" name="post_ID" value="%d">', $post->ID);
        echo '<div class="ps-acoes"><button class="button ps-botao-perigo" type="submit">Mandar para a lixeira</button>';
        // Cancelar volta para onde a pessoa estava: a listagem ou o editor (valor fora da lista = editor)
        $voltar = ($_GET['de'] ?? '') === 'lista' ? admin_url('edit.php?post_type=' . $post->post_type) : self::url(['id' => $post->ID]);
        printf('<a class="button" href="%s">Cancelar</a></div></form></section></div>', esc_url($voltar));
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

    /**
     * Aviso geral (#erro-geral): só para o que não é de um campo, como falha ao salvar.
     * Erro de campo aparece no próprio campo, e a página rola até o primeiro (assets/js/formulario.js).
     */
    private function alertaErros(array $erros): void
    {
        $geral = (string) ($erros['geral'] ?? '');
        printf('<div class="aviso-erro ps-alerta" id="erro-geral" role="alert" tabindex="-1"%s>%s</div>', $geral === '' ? ' hidden' : '',
            $geral === '' ? '' : '<div class="alerta-corpo"><strong class="alerta-titulo">' . esc_html($geral) . '</strong></div>');
    }

    private function campoErro(string $nome, array $erros, callable $conteudo): void
    {
        echo '<div class="campo' . (isset($erros[$nome]) ? ' com-erro' : '') . '">';
        $conteudo();
        printf('<p class="campo-erro" id="erro-%s">%s</p></div>', esc_attr($nome), esc_html($erros[$nome] ?? ''));
    }

    /** Áreas e outras taxonomias: chips de marcar. */
    private function termos(\WP_Post $post, array $erros, array $v): void
    {
        foreach (get_object_taxonomies($post->post_type, 'objects') as $tax) {
            if (!$tax->show_ui) {
                continue;
            }
            $todos = get_terms(['taxonomy' => $tax->name, 'hide_empty' => false]);
            $marcados = isset($v['termos'][$tax->name]) ? array_map('intval', (array) $v['termos'][$tax->name]) : wp_get_object_terms($post->ID, $tax->name, ['fields' => 'ids']);
            printf('<section class="ps-cartao"><fieldset class="campo%s" id="areas" data-areas aria-describedby="erro-termos"><legend><h2>%s</h2></legend><div class="ps-chips">', isset($erros['termos']) ? ' com-erro' : '', esc_html($tax->labels->name));
            foreach (is_array($todos) ? $todos : [] as $t) {
                printf('<label class="ps-chip"><input type="checkbox" name="termos[%s][]" value="%d"%s><span>%s</span></label>',
                    esc_attr($tax->name), $t->term_id, checked(in_array($t->term_id, $marcados, true), true, false), esc_html($t->name));
            }
            echo '</div>';
            if (!$todos) {
                printf('<p class="campo-dica"><a href="%s">Criar a primeira</a></p>', esc_url(admin_url("edit-tags.php?taxonomy={$tax->name}&post_type={$post->post_type}")));
            }
            printf('<p class="campo-erro" id="erro-termos">%s</p></fieldset></section>', esc_html($erros['termos'] ?? ''));
        }
    }

    /** Ícones de traço (24×24, currentColor) da barra do editor de texto. */
    private const ICONES = [
        'bold' => '<path d="M7 5h6.5a3.5 3.5 0 0 1 0 7H7zM7 12h7.5a3.5 3.5 0 0 1 0 7H7z" stroke-width="2.4"/>',
        'italic' => '<path d="M11 5h7M6 19h7M14.5 5l-5 14"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'removeFormat' => '<path d="M5 5h11M10.5 5 8 13"/><path d="m14 14 6 6m0-6-6 6"/>',
        'insertUnorderedList' => '<path d="M10 6h10M10 12h10M10 18h10"/><circle cx="5" cy="6" r="1.3" fill="currentColor" stroke="none"/><circle cx="5" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="5" cy="18" r="1.3" fill="currentColor" stroke="none"/>',
        'insertOrderedList' => '<path d="M11 6h9M11 12h9M11 18h9"/><path d="M4 4.5 5.5 4v5" stroke-width="1.6"/><path d="M4 14.2a1.3 1.3 0 0 1 2.4.7c0 1-2.4 1.6-2.4 3.1h2.6" stroke-width="1.6"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'redo' => '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>',
    ];

    /** Barra do editor: grupos (texto, listas, histórico), cada botão com dica e atalho. */
    public static function barraDoEditor(): string
    {
        $grupos = [
            'Texto' => [['bold', 'Negrito', 'Ctrl+B', 'Control+B'], ['italic', 'Itálico', 'Ctrl+I', 'Control+I'], ['link', 'Link', 'Ctrl+K', 'Control+K'], ['removeFormat', 'Limpar formatação', '', '']],
            'Listas' => [['insertUnorderedList', 'Lista com marcadores', 'Ctrl+Shift+8', 'Control+Shift+8'], ['insertOrderedList', 'Lista numerada', 'Ctrl+Shift+7', 'Control+Shift+7']],
            'Histórico' => [['undo', 'Desfazer', 'Ctrl+Z', 'Control+Z'], ['redo', 'Refazer', 'Ctrl+Shift+Z', 'Control+Shift+Z']],
        ];
        $marcaveis = ['bold', 'italic', 'insertUnorderedList', 'insertOrderedList'];
        $html = '';
        foreach ($grupos as $nome => $botoes) {
            $html .= sprintf('<span class="editor-grupo" role="group" aria-label="%s">', esc_attr($nome));
            foreach ($botoes as [$cmd, $rotulo, $atalho, $aria]) {
                $html .= sprintf('<button type="button" data-cmd="%s" aria-label="%s" data-dica="%s"%s%s%s><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg></button>',
                    esc_attr($cmd), esc_attr($rotulo), esc_attr($rotulo), $atalho !== '' ? ' data-atalho="' . esc_attr($atalho) . '"' : '',
                    $aria !== '' ? ' aria-keyshortcuts="' . esc_attr($aria) . '"' : '', in_array($cmd, $marcaveis, true) ? ' aria-pressed="false"' : '', self::ICONES[$cmd]);
            }
            $html .= '</span>';
        }
        return $html;
    }

    /** Arquivos do conteúdo: os já anexados (capa, remover) e novos pela esteira segura. */
    private function arquivos(\WP_Post $post, array $erros): void
    {
        $anexos = get_attached_media('', $post->ID);
        $capa = (int) get_post_thumbnail_id($post->ID);
        echo '<section class="ps-cartao ps-arquivos"><h2>Arquivos</h2>';
        if ($anexos) {
            echo '<ul class="ps-anexos">';
            foreach ($anexos as $a) {
                $imagem = wp_attachment_is_image($a->ID);
                printf('<li class="ps-anexo">%s<span class="ps-anexo-nome"><span class="ps-anexo-titulo">%s</span><small>%s</small><small class="ps-anexo-sai">Sai do conteúdo ao salvar.</small></span>',
                    $imagem ? wp_get_attachment_image($a->ID, 'thumbnail', false, ['alt' => '']) : '<span class="ps-anexo-tipo" aria-hidden="true">' . esc_html(strtoupper((string) pathinfo((string) get_attached_file($a->ID), PATHINFO_EXTENSION))) . '</span>',
                    esc_html($a->post_title), esc_html(size_format((int) @filesize((string) get_attached_file($a->ID)), 1) ?: ''));
                if ($imagem) {
                    printf('<label class="ps-anexo-capa"><input type="radio" name="capa" value="%d"%s> Capa</label>', $a->ID, checked($capa, $a->ID, false));
                }
                printf('<label class="ps-anexo-tirar"><input type="checkbox" name="remover[]" value="%d" autocomplete="off"><span class="tirar-nao">Tirar</span><span class="tirar-sim">Desfazer</span></label></li>', $a->ID);
            }
            echo '</ul>';
        }
        if ($this->povos->atual() === null) {
            echo '<p class="campo-dica">Arquivos novos são anexados no painel do povo.</p></section>';
            return;
        }
        $x = EnvioArquivosRest::configNavegador(EdicaoConteudo::MAX_ARQUIVOS);
        // minimo 0: no editor, anexar é opcional (os arquivos que já estão no conteúdo continuam)
        $config = ['minimo' => 0, 'api' => $x['api'], 'nonce' => $x['apiNonce'], 'parte' => $x['parte'], 'max' => $x['maxArquivos'], 'extensoes' => $x['extensoes'], 'limites' => $x['limites']];
        $aceita = implode(',', array_map(static fn(string $e): string => '.' . $e, array_keys($x['extensoes'])));
        printf('<div class="campo campo-arquivos%s" data-envio="%s">', isset($erros['arquivos']) ? ' com-erro' : '', esc_attr(wp_json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        echo '<label class="soltar" for="seletor-arquivos"><span class="soltar-texto"><strong>Escolher arquivos</strong> ou arraste para cá</span><span class="soltar-limites">';
        foreach ($x['limites'] as $l) {
            printf('<span>%s até %s</span>', esc_html($l['rotulo']), esc_html($l['mb'] >= 1024 ? ($l['mb'] / 1024) . ' GB' : $l['mb'] . ' MB'));
        }
        printf('</span></label><input class="seletor" id="seletor-arquivos" type="file" multiple accept="%s" aria-describedby="dica-arquivos erro-arquivos" data-seletor>', esc_attr($aceita));
        echo '<p class="campo-dica" id="dica-arquivos">Se ainda não houver capa, a primeira imagem enviada vira a capa.</p>';
        printf('<ul class="fichas" data-fichas aria-live="polite"></ul><p class="campo-erro" id="erro-arquivos" data-erro-arquivos>%s</p></div></section>', esc_html($erros['arquivos'] ?? ''));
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

    private function quadro(array $q, \WP_Post $post): void
    {
        printf('<section class="ps-cartao ps-quadro" id="%s"><h2>%s</h2><div class="ps-quadro-corpo">', esc_attr('quadro-' . $q['id']), wp_kses_post($q['title']));
        call_user_func($q['callback'], $post, $q);
        echo '</div></section>';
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
