<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\Formulario\Esqueleto;
use PortalSaberes\Domain\Formulario\TipoCampo;
use PortalSaberes\Infrastructure\DefinicaoRepository;
use PortalSaberes\Registrable;

/**
 * Painel → Formulários: edita os campos do envio e do pedido de material.
 * No portal comum, edita o modelo da rede; no site de um povo, o ajuste daquele povo.
 * Quem pode: administradores e a curadoria do povo (capacidade ps_editar_formularios).
 * A tela só monta o editor (assets/admin/formularios.js); quem decide se é válido é o domínio.
 */
final class FormulariosPagina implements Registrable
{
    public const CAP = 'ps_editar_formularios';
    private const PAGINA = 'ps-formularios';
    private const NONCE = 'ps_formulario';
    private const MAX_JSON = 65536;

    public function __construct(private DefinicaoRepository $definicoes) {}

    public function register(): void
    {
        add_filter('user_has_cap', [$this, 'capacidade'], 10, 4);
        add_action('admin_menu', function (): void {
            add_menu_page('Formulários', 'Formulários', self::CAP, self::PAGINA, [$this, 'tela'], 'dashicons-feedback', 27);
        });
        add_action('admin_enqueue_scripts', [$this, 'recursos']);
        add_action('admin_post_ps_formulario_salvar', [$this, 'salvar']);
        add_action('admin_post_ps_formulario_descartar', [$this, 'descartar']);
    }

    /** Administradores (e super admins) sempre; no site de um povo, também a curadoria daquele povo. */
    public function capacidade(array $tem, array $pedidas, array $args, \WP_User $u): array
    {
        if (in_array(self::CAP, $pedidas, true)) {
            $curadoria = !is_main_site() && in_array('curador_comunidade', (array) $u->roles, true);
            $tem[self::CAP] = !empty($tem['manage_options']) || is_super_admin($u->ID) || $curadoria;
        }
        return $tem;
    }

    public function recursos(string $gancho): void
    {
        if ($gancho !== 'toplevel_page_' . self::PAGINA) {
            return;
        }
        $base = plugin_dir_url(dirname(__DIR__)) . 'assets/admin/';
        $dir = dirname(__DIR__, 2) . '/assets/admin/';
        wp_enqueue_style('ps-editor', $base . 'editor.css', ['ps-painel'], (string) filemtime($dir . 'editor.css'));
        wp_enqueue_style('ps-formularios', $base . 'formularios.css', ['ps-editor'], (string) filemtime($dir . 'formularios.css'));
        wp_enqueue_script('ps-seletor', \PortalSaberes\Portal::componente('seletor'), [], null, true);
        wp_enqueue_script('ps-dialogo', \PortalSaberes\Portal::componente('dialogo'), [], null, true);
        wp_enqueue_script('ps-formularios', $base . 'formularios.js', ['ps-seletor', 'ps-dialogo'], (string) filemtime($dir . 'formularios.js'), true);
    }

    public function tela(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $todos = Esqueleto::todos();
        $id = sanitize_key(wp_unslash($_GET['formulario'] ?? '')) ?: array_key_first($todos);
        $esq = $todos[$id] ?? reset($todos);
        $id = $esq->id();
        $blog = get_current_blog_id();
        $rede = is_main_site();
        $origem = $rede ? ($this->definicoes->daRede($id) ? DefinicaoRepository::ORIGEM_REDE : DefinicaoRepository::ORIGEM_FABRICA) : $this->definicoes->origem($id, $blog);
        $def = $rede ? $this->definicoes->modelo($id) : $this->definicoes->efetiva($id, $blog);
        $erros = get_transient($this->chaveErros());
        delete_transient($this->chaveErros());

        $tetos = [];
        foreach (TipoCampo::cases() as $t) {
            $tetos[$t->value] = ['tamanho' => $t->temTamanho(), 'faixa' => $t->temFaixa(), 'opcoes' => $t->temOpcoes(), 'teto' => $t->teto(), 'rotulo' => $t->rotulo()];
        }
        $dados = [
            'definicao' => is_array($erros) && isset($erros['rascunho']) ? $erros['rascunho'] : $def->paraArray(),
            'travas' => array_map(static fn($t) => $t->paraEditor(), $esq->essenciais()),
            'tipos' => $tetos,
            'criaveis' => TipoCampo::criaveis(),
            'fontes' => ['areas' => 'As áreas do saber deste povo', 'niveis' => 'Os níveis de acesso do acervo'],
        ];

        echo '<div class="wrap ps-editor ps-formularios">' . Cabecalho::html('Formulários', $rede
            ? 'Modelo usado por todos os povos que ainda não fizeram a própria versão. Veja na prévia como fica no site.'
            : 'Escolha o formulário, ajuste as perguntas e veja na prévia como fica no site. A mudança vale só para este povo.');
        echo '<nav class="ps-abas" aria-label="Formulários">';
        foreach ($todos as $k => $e) {
            printf('<a href="%s"%s>%s</a>', esc_url(add_query_arg(['page' => self::PAGINA, 'formulario' => $k], admin_url('admin.php'))),
                $k === $id ? ' aria-current="page"' : '', esc_html($e->titulo()));
        }
        echo '</nav>';

        // Só texto vira chave: um endereço com feito[]=x não pode derrubar a tela
        $feito = is_string($_GET['feito'] ?? null) ? sanitize_key($_GET['feito']) : '';
        if ($feito !== '') {
            $msg = ['salvo' => 'Formulário salvo. A página já mostra os campos novos.', 'descartado' => $rede ? 'O modelo voltou ao desenho original.' : 'Este povo voltou a usar o modelo da rede.'][$feito] ?? '';
            if ($msg) {
                printf('<div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo">%s</strong></div></div>', esc_html($msg));
            }
        }
        if (is_array($erros) && !empty($erros['lista'])) {
            echo '<div class="aviso-erro ps-alerta" role="alert" tabindex="-1"><div class="alerta-corpo"><strong class="alerta-titulo">O formulário não foi salvo.</strong><ul class="ps-form-erros">';
            foreach ($erros['lista'] as $e) {
                echo '<li>' . esc_html((string) $e) . '</li>';
            }
            echo '</ul></div></div>';
        }

        $rotuloOrigem = [
            DefinicaoRepository::ORIGEM_POVO => 'Versão própria deste povo',
            DefinicaoRepository::ORIGEM_REDE => $rede ? 'Modelo da rede (editado)' : 'Usando o modelo da rede',
            DefinicaoRepository::ORIGEM_FABRICA => $rede ? 'Desenho original do portal' : 'Usando o modelo da rede (original)',
        ][$origem];
        echo '<div class="ps-form-origem"><span class="ps-form-selo ps-form-selo-' . esc_attr($origem) . '">' . esc_html($rotuloOrigem) . '</span>';
        if (($rede && $origem === DefinicaoRepository::ORIGEM_REDE) || (!$rede && $origem === DefinicaoRepository::ORIGEM_POVO)) {
            $pergunta = $rede ? 'Voltar ao desenho original?|As mudanças feitas no modelo da rede serão perdidas.|Voltar ao original'
                : 'Voltar ao modelo da rede?|A versão própria deste povo será apagada e ele passa a usar o modelo da rede.|Voltar ao modelo';
            printf('<form method="post" action="%s" data-confirmar="%s" data-perigo>', esc_url(admin_url('admin-post.php')), esc_attr($pergunta));
            wp_nonce_field(self::NONCE);
            printf('<input type="hidden" name="action" value="ps_formulario_descartar"><input type="hidden" name="formulario" value="%s">', esc_attr($id));
            echo '<button class="button-link ps-form-descartar">' . esc_html($rede ? 'Voltar ao desenho original' : 'Voltar ao modelo da rede') . '</button></form>';
        }
        echo '</div>';

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" id="ps-form-editor-form">';
        wp_nonce_field(self::NONCE);
        printf('<input type="hidden" name="action" value="ps_formulario_salvar"><input type="hidden" name="formulario" value="%s">', esc_attr($id));
        echo '<textarea name="definicao" id="ps-form-json" hidden></textarea>';
        printf('<div id="ps-form-editor" data-config="%s"><p>Carregando o editor…</p></div>', esc_attr(wp_json_encode($dados, JSON_UNESCAPED_UNICODE)));
        echo '<noscript><p>O editor de formulários precisa de JavaScript.</p></noscript>';
        echo '</form></div>';
    }

    public function salvar(): void
    {
        $id = $this->conferir();
        $json = (string) wp_unslash($_POST['definicao'] ?? '');
        $dados = strlen($json) <= self::MAX_JSON ? json_decode($json, true, 16) : null;
        $erros = is_array($dados)
            ? (is_main_site() ? $this->definicoes->salvarRede($id, $dados) : $this->definicoes->salvarPovo($id, get_current_blog_id(), $dados))
            : ['O editor enviou dados que não puderam ser lidos. Recarregue a página e tente de novo.'];
        if ($erros) {
            // O rascunho volta ao editor para a pessoa corrigir sem perder o que fez
            set_transient($this->chaveErros(), ['lista' => $erros, 'rascunho' => is_array($dados) ? $dados : null], 300);
            $this->voltar($id);
        }
        $this->voltar($id, 'salvo');
    }

    public function descartar(): void
    {
        $id = $this->conferir();
        is_main_site() ? $this->definicoes->descartarRede($id) : $this->definicoes->descartarPovo($id, get_current_blog_id());
        $this->voltar($id, 'descartado');
    }

    private function conferir(): string
    {
        if (!current_user_can(self::CAP)) {
            wp_die('Sem permissão para editar formulários.', 403);
        }
        check_admin_referer(self::NONCE);
        $id = sanitize_key(wp_unslash($_POST['formulario'] ?? ''));
        if (Esqueleto::de($id) === null) {
            wp_die('Formulário desconhecido.', 400);
        }
        return $id;
    }

    private function voltar(string $id, string $feito = ''): never
    {
        wp_safe_redirect(add_query_arg(array_filter(['page' => self::PAGINA, 'formulario' => $id, 'feito' => $feito]), admin_url('admin.php')));
        exit;
    }

    private function chaveErros(): string
    {
        return 'ps_form_erros_' . get_current_user_id();
    }
}
