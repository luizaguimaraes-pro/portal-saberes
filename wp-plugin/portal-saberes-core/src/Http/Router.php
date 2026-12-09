<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/** Rotas limpas /saberes/<slug>/, /quem-somos/, /noticias/. Proteção de conteúdo: AccessGuard. */
final class Router implements Registrable
{
    public const QUERY_VAR = 'ps_secao';

    public function register(): void
    {
        add_action('init', [$this, 'regras']);
        add_filter('query_vars', [$this, 'queryVars']);
        add_filter('template_include', [$this, 'template']);
    }

    public function regras(): void
    {
        add_rewrite_rule('^saberes/([^/]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
        add_rewrite_rule('^quem-somos/?$', 'index.php?' . self::QUERY_VAR . '=quem-somos', 'top');
        add_rewrite_rule('^noticias/?$', 'index.php?' . self::QUERY_VAR . '=noticias', 'top');
    }

    public function queryVars(array $vars): array
    {
        $vars[] = self::QUERY_VAR;
        return $vars;
    }

    public function template(string $template): string
    {
        if (get_query_var(self::QUERY_VAR)) {
            // Apresentação é do tema; o plugin só decide a rota
            $template = locate_template('template-saber.php') ?: $template;
        }
        return $template;
    }
}
