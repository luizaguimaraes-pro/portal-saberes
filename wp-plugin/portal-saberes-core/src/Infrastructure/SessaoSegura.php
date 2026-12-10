<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Registrable;

/**
 * Aplica a política de sessão da rede (Rede → Portal Saberes → Acesso e segurança):
 * quanto tempo a sessão dura, com e sem "Manter conectado", e a validade do link de recuperação de senha.
 */
final class SessaoSegura implements Registrable
{
    public function register(): void
    {
        add_filter('auth_cookie_expiration', static fn(int $padrao, int $usuario, bool $lembrar): int => Config::sessao()->duracao($lembrar), 20, 3);
        add_filter('password_reset_expiration', static fn(): int => Config::sessao()->validadeRecuperacao(), 20);
    }
}
