<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\AccessPolicy;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Infrastructure\NivelRepository;
use PortalSaberes\Infrastructure\VisitanteAtual;
use PortalSaberes\Registrable;
use WP_Query;

/**
 * Aplica a AccessPolicy em TODOS os pontos de saída: consultas (listagens, busca, feeds, REST),
 * página do conteúdo e item da REST. Templates não filtram nada por conta própria.
 */
final class AccessGuard implements Registrable
{
    public function __construct(
        private AccessPolicy $politica,
        private VisitanteAtual $visitantes,
        private NivelRepository $niveis,
        private EstadoConta $estado,
    ) {}

    public function register(): void
    {
        add_action('wp_insert_post', [$this->niveis, 'garantir'], 10, 2);
        add_action('pre_get_posts', [$this, 'filtrarConsulta']);
        add_action('template_redirect', [$this, 'protegerPagina'], 1);
        add_action('init', function (): void {
            foreach (array_keys($this->niveis->tipos()) as $tipo) {
                add_filter("rest_prepare_{$tipo}", [$this, 'protegerRest'], 10, 2);
            }
        }, 20);
    }

    /** Pode ver este conteúdo? (política + quem pode editar sempre vê o que edita) */
    public function podeVer(\WP_Post $post): bool
    {
        if (!$this->niveis->protegido($post->post_type)) {
            return true;
        }
        return $this->politica->podeVer($this->visitantes->obter(), $this->niveis->de($post))
            || current_user_can('edit_post', $post->ID);
    }

    public function filtrarConsulta(WP_Query $q): void
    {
        if ((is_admin() && !wp_doing_ajax()) || $q->get('ps_sem_filtro_acesso')) {
            return; // painel tem permissões próprias por papel
        }
        // Página de um conteúdo: não esconde (viraria 404); protegerPagina decide entre entrar e "sem acesso"
        if ($q->is_main_query() && $q->is_singular()) {
            return;
        }
        if (!$this->consultaTemProtegidos($q->get('post_type'))) {
            return;
        }
        $visitante = $this->visitantes->obter();
        $visiveis = array_map(static fn(NivelAcesso $n) => $n->value, $this->politica->visiveis($visitante));
        if (count($visiveis) === count(NivelAcesso::cases())) {
            return;
        }
        $regra = [
            'relation' => 'OR',
            ['key' => NivelAcesso::META, 'value' => $visiveis, 'compare' => 'IN'],
            // Tipos não protegidos (páginas, posts) não têm o meta. Protegidos sempre têm (ver NivelRepository).
            ['key' => NivelAcesso::META, 'compare' => 'NOT EXISTS'],
        ];
        $atual = $q->get('meta_query');
        $q->set('meta_query', $atual ? ['relation' => 'AND', $atual, $regra] : [$regra]);
    }

    public function protegerPagina(): void
    {
        if (!is_singular()) {
            return;
        }
        $post = get_queried_object();
        if (!$post instanceof \WP_Post || $this->podeVer($post)) {
            return;
        }
        nocache_headers();
        if ($this->politica->precisaEntrar($this->visitantes->obter())) {
            wp_safe_redirect(wp_login_url((string) get_permalink($post)));
            exit;
        }
        // Já entrou mas não tem permissão: entrar de novo não resolve
        status_header(403);
        $this->estado->ativo = true; // TemplateConta entrega a tela
        $this->estado->tela = EstadoConta::SEM_ACESSO;
        $this->estado->destino = (string) get_permalink($post);
    }

    /** Item único da REST (/wp/v2/<tipo>/<id>) não passa por pre_get_posts. */
    public function protegerRest(\WP_REST_Response $resposta, \WP_Post $post): \WP_REST_Response
    {
        if ($this->podeVer($post)) {
            return $resposta;
        }
        return new \WP_REST_Response(
            ['code' => 'ps_sem_acesso', 'message' => 'Conteúdo restrito.', 'data' => ['status' => 403]],
            is_user_logged_in() ? 403 : 401
        );
    }

    private function consultaTemProtegidos(mixed $tipo): bool
    {
        if ($tipo === '' || $tipo === null || $tipo === 'any') {
            return true; // busca, taxonomias e "qualquer tipo" podem trazer conteúdo protegido
        }
        foreach ((array) $tipo as $t) {
            if ($this->niveis->protegido((string) $t)) {
                return true;
            }
        }
        return false;
    }
}
