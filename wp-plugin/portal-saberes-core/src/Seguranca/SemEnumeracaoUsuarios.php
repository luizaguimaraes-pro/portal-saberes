<?php
declare(strict_types=1);

namespace PortalSaberes\Seguranca;

use PortalSaberes\Registrable;

/**
 * Não entrega nomes de login a quem não é da equipe. Saber o login é metade de adivinhar a senha.
 * Fechava: /wp-json/wp/v2/users, ?author=N (redirecionava para /author/<login>/), mapa do site de autores
 * e autor no oEmbed. O portal não tem página de autor.
 */
final class SemEnumeracaoUsuarios implements Registrable
{
    public function register(): void
    {
        add_filter('rest_endpoints', [$this, 'esconderRest']);
        add_filter('request', [$this, 'semPaginaDeAutor']);
        add_filter('wp_sitemaps_add_provider', static fn($provedor, string $nome) => $nome === 'users' ? false : $provedor, 10, 2);
        add_filter('oembed_response_data', static function (array $dados): array {
            unset($dados['author_name'], $dados['author_url']);
            return $dados;
        });
    }

    /** O editor de blocos usa a lista de autores: quem edita conteúdo continua vendo. */
    public function esconderRest(array $rotas): array
    {
        if (current_user_can('edit_posts')) {
            return $rotas;
        }
        foreach (array_keys($rotas) as $rota) {
            if (str_starts_with($rota, '/wp/v2/users')) {
                unset($rotas[$rota]);
            }
        }
        return $rotas;
    }

    public function semPaginaDeAutor(array $vars): array
    {
        if (is_admin() || (!isset($vars['author']) && !isset($vars['author_name']))) {
            return $vars;
        }
        unset($vars['author'], $vars['author_name']);
        return $vars + ['error' => '404'];
    }
}
