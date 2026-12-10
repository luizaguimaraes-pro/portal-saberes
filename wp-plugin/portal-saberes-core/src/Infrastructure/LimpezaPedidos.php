<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\PoliticaPedidos;
use PortalSaberes\Registrable;

/**
 * Uma vez por dia, apaga os pedidos já concluídos (atendidos ou recusados) mais antigos que o prazo da rede:
 * os dados pessoais ficam guardados só pelo tempo necessário. Pedidos sem resposta nunca são apagados aqui.
 */
final class LimpezaPedidos implements Registrable
{
    public const GANCHO = 'portal_saberes/limpar_pedidos';

    public function __construct(private PedidoRepository $pedidos) {}

    public function register(): void
    {
        add_action(self::GANCHO, [$this, 'limpar']);
        add_action('init', static function (): void {
            if (is_main_site() && !wp_next_scheduled(self::GANCHO)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::GANCHO);
            }
        });
    }

    public function limpar(): int
    {
        return $this->pedidos->apagarConcluidosAntigos(Config::pedidos()->guardarDias, PoliticaPedidos::CONCLUIDOS);
    }
}
