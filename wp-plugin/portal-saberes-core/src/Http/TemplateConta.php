<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/** Entrega as telas de conta ao tema (template-conta.php). Apresentação é do tema. */
final class TemplateConta implements Registrable
{
    public function __construct(private EstadoConta $estado) {}

    public function register(): void
    {
        add_filter('template_include', fn(string $t): string => $this->estado->ativo ? (locate_template('template-conta.php') ?: $t) : $t, 30);
    }
}
