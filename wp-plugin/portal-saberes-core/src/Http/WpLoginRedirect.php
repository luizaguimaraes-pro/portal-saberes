<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/**
 * Quem cai no wp-login.php (link antigo, favorito, e-mail do WordPress) vai para a tela equivalente do site.
 * Só GET: o formulário clássico continua aceitando POST, como saída de emergência para a administração.
 */
final class WpLoginRedirect implements Registrable
{
    public function register(): void
    {
        add_action('login_init', [$this, 'redirecionar']);
    }

    public function redirecionar(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || !empty($_GET['interim-login'])) {
            return; // interim-login = janelinha de sessão expirada dentro do painel
        }
        $g = wp_unslash($_GET);
        $acao = (is_string($g['action'] ?? null) && $g['action'] !== '') ? $g['action'] : 'login';
        $destino = match ($acao) {
            'lostpassword', 'retrievepassword' => RecuperarSenhaController::url(),
            'rp', 'resetpass' => isset($g['key'], $g['login'])
                ? NovaSenhaController::url(['key' => (string) $g['key'], 'login' => (string) $g['login']])
                : NovaSenhaController::url(),
            'logout' => SairController::url(),
            'login' => !empty($g['loggedout']) ? SairController::url(['feito' => '1'])
                : wp_login_url(is_string($g['redirect_to'] ?? null) ? $g['redirect_to'] : '', !empty($g['reauth'])),
            default => '',
        };
        if ($destino !== '') {
            wp_safe_redirect($destino);
            exit;
        }
    }
}
