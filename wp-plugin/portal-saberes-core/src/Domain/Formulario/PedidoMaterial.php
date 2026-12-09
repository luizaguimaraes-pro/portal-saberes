<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/** Pedido de material em alta resolução. Campos e textos vêm da definição (EsqueletoPedido). */
final class PedidoMaterial extends Formulario
{
    public function finalidade(): string
    {
        return $this->valor('finalidade');
    }

    public function finalidadeRotulo(): string
    {
        return $this->rotuloDe('finalidade');
    }
}
