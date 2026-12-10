<?php
declare(strict_types=1);

namespace PortalSaberes\Seguranca;

use PortalSaberes\Infrastructure\LimiteTentativas;
use PortalSaberes\Registrable;
use WP_Error;
use WP_User;

/**
 * Freio de senha em TODA autenticação do WordPress, não só na tela /entrar/.
 * Antes, wp-login.php, xmlrpc.php e a REST conferiam senhas sem limite e sem somar no mesmo contador.
 * O contador é o mesmo do LoginController (espaço "login"): errar por uma porta bloqueia todas.
 */
final class FreioLogin implements Registrable
{
    public const CODIGO = 'ps_muitas_tentativas';

    public function __construct(private LimiteTentativas $limite) {}

    public function register(): void
    {
        // Depois de o WordPress conferir a senha (prioridades 20 e 30): bloqueado continua bloqueado, mesmo acertando
        add_filter('authenticate', [$this, 'barrar'], 99, 2);
        add_action('wp_login_failed', [$this, 'falhou']);
        add_action('wp_login', [$this, 'entrou'], 10, 2);
    }

    public function barrar(mixed $usuario, mixed $login): mixed
    {
        if (!is_string($login) || trim($login) === '') {
            return $usuario;
        }
        $espera = $this->limite->espera($login);
        return $espera > 0 ? new WP_Error(self::CODIGO, LimiteTentativas::mensagem($espera)) : $usuario;
    }

    public function falhou(mixed $login): void
    {
        if (is_string($login) && trim($login) !== '') {
            $this->limite->falhou($login);
        }
    }

    /** Quem entrou pode ter errado pelo usuário ou pelo e-mail: zera os dois. */
    public function entrou(string $login, WP_User $usuario): void
    {
        $this->limite->limpar($login);
        $this->limite->limpar((string) $usuario->user_email);
    }
}
