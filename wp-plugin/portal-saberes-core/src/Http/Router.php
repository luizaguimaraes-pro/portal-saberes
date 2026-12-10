<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/** Rotas limpas /saberes/<slug>/, /quem-somos/, /noticias/. Proteção de conteúdo: AccessGuard. */
final class Router implements Registrable
{
    public const QUERY_VAR = 'ps_secao';
    public const PAGINA = 'ps_pagina';

    public function register(): void
    {
        add_action('init', [$this, 'regras']);
        add_filter('query_vars', [$this, 'queryVars']);
        add_filter('template_include', [$this, 'template']);
        add_action('template_redirect', [$this, 'paginar'], 30); // depois da proteção de acesso
    }

    /** /saberes/<área>/ ou /saberes/<área>/pagina/<n>/, mantendo o resto da consulta (ex.: ?sub=). */
    public static function urlDaPagina(string $secao, int $pagina): string
    {
        $base = home_url('/saberes/' . rawurlencode($secao) . '/' . ($pagina > 1 ? 'pagina/' . $pagina . '/' : ''));
        $sub = isset($_GET['sub']) && is_string($_GET['sub']) ? sanitize_title($_GET['sub']) : '';
        return $sub !== '' ? add_query_arg('sub', $sub, $base) : $base;
    }

    /** /pagina/1/ vira o endereço da área (301); página que não existe responde 404. */
    public function paginar(): void
    {
        $secao = (string) get_query_var(self::QUERY_VAR);
        $bruto = get_query_var(self::PAGINA);
        if ($secao === '' || $bruto === '' || http_response_code() === 403) {
            return;
        }
        if ((string) $bruto === '1') {
            wp_safe_redirect(self::urlDaPagina($secao, 1), 301);
            exit;
        }
        $n = \PortalSaberes\Domain\Paginacao::lerPagina($bruto);
        $sub = isset($_GET['sub']) && is_string($_GET['sub']) ? sanitize_title($_GET['sub']) : '';
        $area = $sub !== '' && term_exists($sub, 'area_saber') ? $sub : $secao;
        $existe = $n > 0 && (new \PortalSaberes\Infrastructure\SaberRepository())
            ->paginaDaArea($area, new \PortalSaberes\Domain\Paginacao($n, \PortalSaberes\Portal::porPagina(), 0))['paginacao']->existe();
        if (!$existe) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
        }
    }

    public function regras(): void
    {
        add_rewrite_rule('^saberes/([^/]+)/pagina/([^/]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]&' . self::PAGINA . '=$matches[2]', 'top');
        add_rewrite_rule('^saberes/([^/]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
        add_rewrite_rule('^quem-somos/?$', 'index.php?' . self::QUERY_VAR . '=quem-somos', 'top');
        add_rewrite_rule('^noticias/?$', 'index.php?' . self::QUERY_VAR . '=noticias', 'top');
    }

    public function queryVars(array $vars): array
    {
        $vars[] = self::QUERY_VAR;
        $vars[] = self::PAGINA;
        return $vars;
    }

    public function template(string $template): string
    {
        if (is_404()) {
            return get_404_template() ?: $template;
        }
        if (get_query_var(self::QUERY_VAR)) {
            // Apresentação é do tema; o plugin só decide a rota
            $template = locate_template('template-saber.php') ?: $template;
        }
        return $template;
    }
}
