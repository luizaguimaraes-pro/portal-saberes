<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\CampoPainel;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Domain\Pessoas\ConvitePessoa;
use PortalSaberes\Domain\Pessoas\PapelPovo;
use PortalSaberes\Domain\Pessoas\PoliticaPessoas;
use PortalSaberes\Infrastructure\PessoasRepository;
use PortalSaberes\Infrastructure\RegistroAlteracoes;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

final class PessoasPagina implements Registrable
{
    public const CAP = 'ps_pessoas';
    private const PAGINA = 'ps-pessoas';
    private const NONCE_CONVITE = 'ps_pessoa_convidar';
    private const NONCE_PESSOA = 'ps_pessoa_';

    public function __construct(private PessoasRepository $pessoas) {}

    public function register(): void
    {
        add_filter('user_has_cap', [$this, 'capacidade'], 10, 4);
        add_action('admin_menu', function (): void {
            $gancho = add_menu_page(__('Pessoas do povo', 'portal-saberes-core'), __('Pessoas do povo', 'portal-saberes-core'), self::CAP, self::PAGINA, [$this, 'tela'], 'dashicons-groups', 28);
            add_action('load-' . $gancho, [$this, 'carregar']);
        });
        add_action('admin_post_ps_pessoa_convidar', [$this, 'convidar']);
        add_action('admin_post_ps_pessoa_papel', [$this, 'mudarPapel']);
        add_action('admin_post_ps_pessoa_tirar', [$this, 'tirar']);
    }

    /** Administração do site sempre; no site de um povo, também a curadoria. O portal comum não tem povo. */
    public function capacidade(array $tem, array $pedidas, array $args, \WP_User $u): array
    {
        if (in_array(self::CAP, $pedidas, true)) {
            $tem[self::CAP] = !(is_multisite() && is_main_site()) && (!empty($tem['manage_options']) || in_array('curador_comunidade', (array) $u->roles, true));
        }
        return $tem;
    }

    public function carregar(): void
    {
        add_action('admin_enqueue_scripts', static function (): void {
            $arquivo = 'assets/admin/editor.css';
            wp_enqueue_style('ps-editor', plugins_url($arquivo, PS_CORE_DIR . 'portal-saberes-core.php'), ['ps-painel'], (string) filemtime(PS_CORE_DIR . $arquivo));
            foreach (['formulario', 'seletor', 'dialogo'] as $c) {
                wp_enqueue_script("ps-$c", Portal::componente($c), [], null, true);
            }
        }, 101);
    }

    public function tela(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $administra = self::administra();
        $permitidos = PoliticaPessoas::papeisQuePodeDar($administra);
        $busca = trim(sanitize_text_field(wp_unslash($_GET['s'] ?? '')));
        $lista = $this->pessoas->doSite(get_current_blog_id(), $busca);
        $eu = get_current_user_id();
        [$erros, $voltou] = $this->devolucao();
        $campos = new CampoPainel($erros, $voltou ?: ['papel' => PapelPovo::Membro->value], static fn(): bool => false);
        $regras = ConvitePessoa::regrasNavegador($permitidos);
        $feito = sanitize_key(wp_unslash($_GET['feito'] ?? ''));
        $falha = $erros['geral'] ?? '';
        $podeMexer = static fn(array $p): string => PoliticaPessoas::motivoParaNaoMexer($eu, $p['id'], $administra, $p['papel'], $p['outro']);
        $nonce = self::NONCE_PESSOA;
        require PS_CORE_DIR . 'views/admin/pessoas.php';
    }

    public function convidar(): void
    {
        $this->autorizar(self::NONCE_CONVITE);
        $e = wp_unslash($_POST);
        $permitidos = PoliticaPessoas::papeisQuePodeDar(self::administra());
        $c = ConvitePessoa::de($e);
        $erros = $c->validar($permitidos);
        $r = $erros ? null : $this->pessoas->convidar(get_current_blog_id(), $c);
        if ($r && $r['erro'] !== '') {
            $erros = [($r['campo'] ?? '') ?: 'geral' => $r['erro']];
        }
        if ($erros) {
            set_transient($this->chave(), ['erros' => $erros, 'valores' => array_intersect_key($e, array_flip(['nome', 'email', 'papel']))], 300);
            $this->ir();
        }
        RegistroAlteracoes::avisar('pessoas', $r['nova'] ? 'convidou' : 'incluiu', ['pessoa:' . $r['id'], 'papel:' . $c->papel()->value]);
        $this->ir(['feito' => $r['nova'] ? 'convite' : 'incluida']);
    }

    public function mudarPapel(): void
    {
        $id = absint($_POST['id'] ?? 0);
        $this->autorizar(self::NONCE_PESSOA . $id);
        $papel = PapelPovo::tryFrom(sanitize_key(wp_unslash($_POST['papel'] ?? '')));
        $motivo = $this->motivo($id) ?: ($papel ? PoliticaPessoas::motivoParaNaoDar(self::administra(), $papel) : __('Escolha um papel da lista.', 'portal-saberes-core'));
        if ($motivo === '' && $this->pessoas->mudarPapel(get_current_blog_id(), $id, $papel)) {
            RegistroAlteracoes::avisar('pessoas', 'mudou_papel', ['pessoa:' . $id, 'papel:' . $papel->value]);
            $this->ir(['feito' => 'papel']);
        }
        $this->falhar($motivo ?: __('Não foi possível trocar o papel agora. Tente de novo.', 'portal-saberes-core'));
    }

    public function tirar(): void
    {
        $id = absint($_POST['id'] ?? 0);
        $this->autorizar(self::NONCE_PESSOA . $id);
        $motivo = $this->motivo($id);
        if ($motivo === '' && $this->pessoas->tirar(get_current_blog_id(), $id)) {
            RegistroAlteracoes::avisar('pessoas', 'tirou', ['pessoa:' . $id]);
            $this->ir(['feito' => 'tirada']);
        }
        $this->falhar($motivo ?: __('Não foi possível tirar a pessoa do povo agora. Tente de novo.', 'portal-saberes-core'));
    }

    public static function url(array $args = []): string
    {
        return add_query_arg(['page' => self::PAGINA] + $args, admin_url('admin.php'));
    }

    /** Motivo para não mexer na pessoa ('' = pode). Quem não faz parte do povo também não. */
    private function motivo(int $id): string
    {
        $blog = get_current_blog_id();
        if ($id <= 0 || !$this->pessoas->fazParte($blog, $id)) {
            return __('Esta pessoa não faz parte do povo.', 'portal-saberes-core');
        }
        $p = $this->pessoas->pessoa($blog, $id);
        return PoliticaPessoas::motivoParaNaoMexer(get_current_user_id(), $id, self::administra(), $p['papel'] ?? null, (bool) ($p['outro'] ?? false));
    }

    private static function administra(): bool
    {
        return current_user_can('manage_options');
    }

    private function autorizar(string $nonce): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die(__('Sem permissão.', 'portal-saberes-core'), 403);
        }
        check_admin_referer($nonce, '_ps_pessoas');
    }

    private function falhar(string $motivo): never
    {
        set_transient($this->chave(), ['erros' => ['geral' => $motivo], 'valores' => []], 300);
        $this->ir();
    }

    private function ir(array $args = []): never
    {
        $busca = sanitize_text_field(wp_unslash($_POST['s'] ?? ''));
        wp_safe_redirect(self::url(array_filter($args + ['s' => $busca])));
        exit;
    }

    /** @return array{0:array<string,string>,1:array<string,mixed>} */
    private function devolucao(): array
    {
        $d = get_transient($this->chave());
        delete_transient($this->chave());
        return is_array($d) ? [(array) $d['erros'], (array) $d['valores']] : [[], []];
    }

    private function chave(): string
    {
        return 'ps_pessoas_' . get_current_user_id();
    }
}
