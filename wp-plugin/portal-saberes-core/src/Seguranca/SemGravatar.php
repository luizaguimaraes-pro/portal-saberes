<?php
declare(strict_types=1);

namespace PortalSaberes\Seguranca;

use PortalSaberes\Registrable;

/**
 * Sem fotos do Gravatar: o WordPress mandaria a assinatura do e-mail de quem está conectado a um serviço de fora
 * a cada página. A barra do painel mostra o nome, sem foto.
 */
final class SemGravatar implements Registrable
{
    public function register(): void
    {
        add_filter('pre_option_show_avatars', static fn(): string => '0');
    }
}
