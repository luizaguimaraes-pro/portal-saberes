<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Infrastructure\Esquema;
use PortalSaberes\Registrable;

/** Tabelas criadas/atualizadas sozinhas e limpeza da quarentena a cada hora (envios abandonados). */
final class Manutencao implements Registrable
{
    public const EVENTO = 'ps_limpar_envios';

    public function __construct(private RecebimentoArquivos $recebimento) {}

    public function register(): void
    {
        add_action('init', [Esquema::class, 'garantir'], 1);
        add_action(self::EVENTO, [$this->recebimento, 'limpar']);
        // Tabelas e quarentena são da rede: um agendamento só, no site principal
        add_action('init', static function (): void {
            if (is_main_site() && !wp_next_scheduled(self::EVENTO)) {
                wp_schedule_event(time() + 300, 'hourly', self::EVENTO);
            }
        });
    }
}
