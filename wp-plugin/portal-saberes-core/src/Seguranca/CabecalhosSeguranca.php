<?php
declare(strict_types=1);

namespace PortalSaberes\Seguranca;

use PortalSaberes\Registrable;

/**
 * Cabeçalhos de proteção em todas as páginas do site (as telas de conta endurecem mais: DENY e no-referrer)
 * e sem anunciar a versão do WordPress (meta generator, feeds).
 * Sem Content-Security-Policy por enquanto: o tema usa scripts embutidos e YouTube; exige revisão própria.
 */
final class CabecalhosSeguranca implements Registrable
{
    public const CABECALHOS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options'        => 'SAMEORIGIN',
        'Referrer-Policy'        => 'strict-origin-when-cross-origin',
        'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
    ];

    public function register(): void
    {
        add_action('send_headers', [$this, 'enviar']);
        add_action('admin_init', [$this, 'enviar']);
        remove_action('wp_head', 'wp_generator');
        add_filter('the_generator', '__return_empty_string');
    }

    public function enviar(): void
    {
        if (headers_sent()) {
            return;
        }
        header_remove('X-Powered-By');
        foreach (self::CABECALHOS as $nome => $valor) {
            header("$nome: $valor");
        }
        if (is_ssl()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
