<?php
declare(strict_types=1);

namespace PortalSaberes\Seguranca;

use PortalSaberes\Registrable;

/**
 * Entradas de autenticação que o portal não usa e que servem de atalho para adivinhar senha:
 * XML-RPC (aceita dezenas de senhas numa requisição) e senhas de aplicativo (login pela REST).
 * O .htaccess também barra /xmlrpc.php; aqui é a segunda camada, caso o servidor mude.
 */
final class PortasFechadas implements Registrable
{
    public function register(): void
    {
        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('xmlrpc_methods', static fn(): array => []);
        add_filter('wp_headers', static function (array $cabecalhos): array {
            unset($cabecalhos['X-Pingback']);
            return $cabecalhos;
        });
        add_filter('pings_open', '__return_false');
        remove_action('wp_head', 'rsd_link');
        add_filter('wp_is_application_passwords_available', '__return_false');
    }
}
