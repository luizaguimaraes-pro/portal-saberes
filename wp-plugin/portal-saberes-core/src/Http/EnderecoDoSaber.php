<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/**
 * Onde um saber aparece no site: no cartão dele, na página da sua área (/saberes/<área>/#<nome-do-saber>).
 * O tema não tem página própria para um saber, então o endereço do WordPress (/acervo/<slug>/) é trocado
 * aqui, e tudo que usa get_permalink (painel, "Ver no site", cartões, busca) aponta para o lugar certo.
 * Prévia (rascunho ou pendente): a mesma página com ?previa=<chave>, só para quem pode editar.
 * A chave é aleatória (UUID) e própria de cada saber: o endereço não expõe o número interno nem dá para adivinhar.
 */
final class EnderecoDoSaber implements Registrable
{
    public const PREVIA = 'previa';
    private const META_CHAVE = '_ps_chave_previa';
    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    /** Âncora do cartão: o nome do saber no endereço (rascunho ainda sem nome usa o título). */
    public static function ancora(\WP_Post $post): string
    {
        return $post->post_name !== '' && !str_starts_with($post->post_status, 'auto') ? $post->post_name : (sanitize_title($post->post_title) ?: 'saber');
    }

    /** Chave da prévia: criada na primeira vez e guardada no saber. */
    public static function chave(\WP_Post $post): string
    {
        $chave = (string) get_post_meta($post->ID, self::META_CHAVE, true);
        if (!preg_match(self::UUID, $chave)) {
            $chave = wp_generate_uuid4();
            update_post_meta($post->ID, self::META_CHAVE, $chave);
        }
        return $chave;
    }

    public function register(): void
    {
        add_filter('post_type_link', [$this, 'endereco'], 10, 2);
        add_filter('preview_post_link', [$this, 'previa'], 10, 2);
        add_filter('query_vars', static fn(array $v): array => [...$v, self::PREVIA]);
        // Depois da proteção de acesso (AccessGuard, prioridade 1): quem não pode ver recebe "entrar" ou "sem acesso" antes
        add_action('template_redirect', [$this, 'redirecionarAntigo'], 20);
    }

    /** Área em que o saber aparece (a primeira, em ordem alfabética) ou null se ainda não tem. */
    public static function area(\WP_Post $post): ?\WP_Term
    {
        $termos = wp_get_object_terms($post->ID, 'area_saber', ['orderby' => 'name', 'number' => 1]);
        return is_array($termos) && ($termos[0] ?? null) instanceof \WP_Term ? $termos[0] : null;
    }

    /** Endereço do cartão na página da área; '' quando não há onde mostrar. */
    public static function url(\WP_Post $post): string
    {
        $area = $post->post_type === 'saber' ? self::area($post) : null;
        if (!$area) {
            return '';
        }
        // O cartão fica na página da lista em que o saber aparece
        $pagina = $post->post_status === 'publish'
            ? \PortalSaberes\Domain\Paginacao::paginaDaPosicao((new \PortalSaberes\Infrastructure\SaberRepository())->posicaoNaArea($post, $area->slug), \PortalSaberes\Portal::porPagina())
            : 1;
        return home_url('/saberes/' . $area->slug . '/' . ($pagina > 1 ? 'pagina/' . $pagina . '/' : '')) . '#' . self::ancora($post);
    }

    public function endereco(string $link, \WP_Post $post): string
    {
        return $post->post_type === 'saber' && ($url = self::url($post)) !== '' ? $url : $link;
    }

    public function previa(string $link, \WP_Post $post): string
    {
        $area = $post->post_type === 'saber' ? self::area($post) : null;
        return $area ? add_query_arg(self::PREVIA, self::chave($post), home_url('/saberes/' . $area->slug . '/')) . '#' . self::ancora($post) : $link;
    }

    /**
     * Saber em prévia pedido na página atual: só se existe, é saber, quem pede pode editar e ele é desta área.
     * Retorna o post ou null (pedido inválido é simplesmente ignorado).
     */
    public static function previaPedida(string $areaSlug): ?\WP_Post
    {
        $chave = strtolower((string) get_query_var(self::PREVIA));
        if (!preg_match(self::UUID, $chave) || !is_user_logged_in()) {
            return null;
        }
        $achados = get_posts(['post_type' => 'saber', 'post_status' => ['draft', 'pending', 'future', 'private', 'publish'], 'numberposts' => 1,
            'meta_key' => self::META_CHAVE, 'meta_value' => $chave, 'ps_sem_filtro_acesso' => true, 'suppress_filters' => false]);
        $post = $achados[0] ?? null;
        if (!$post instanceof \WP_Post || !current_user_can('edit_post', $post->ID)
            || !has_term($areaSlug, 'area_saber', $post)) {
            return null;
        }
        nocache_headers();
        return $post;
    }

    /** /acervo/<slug>/ (endereço antigo) leva ao cartão na página da área. */
    public function redirecionarAntigo(): void
    {
        // A proteção de acesso já respondeu "sem acesso" (403): a tela dela fica, sem redirecionar
        if (!is_singular('saber') || http_response_code() === 403) {
            return;
        }
        $post = get_queried_object();
        if ($post instanceof \WP_Post && $post->post_status === 'publish' && ($url = self::url($post)) !== '') {
            wp_safe_redirect($url, 301);
            exit;
        }
    }
}
