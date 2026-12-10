<?php
declare(strict_types=1);

namespace PortalSaberes;

/** Todo módulo do tema registra seus próprios hooks (Open/Closed: adicionar módulo não altera os outros). */
interface Registrable
{
    public function register(): void;
}
