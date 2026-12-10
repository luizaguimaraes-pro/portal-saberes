<?php
declare(strict_types=1);

namespace PortalSaberes\Fila;

use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Infrastructure\LimpezaPedidos;
use PortalSaberes\Registrable;

/**
 * A fila dentro do WordPress: plano B e limpeza.
 * Quem processa de verdade é o trabalhador dedicado (bin/fila.php, serviço "fila" do Docker).
 * Se ele não deu sinal no último minuto e meio, o WP-Cron assume: a cada minuto e logo depois de
 * cada tarefa nova (cron disparado em segundo plano, sem segurar a página de quem enviou).
 */
final class FilaDoPortal implements Registrable
{
    public const EVENTO = 'ps_fila_processar';
    public const INTERVALO = 'ps_minuto';
    /** Plano B: poucas tarefas por vez, para o WP-Cron não ocupar o servidor web. */
    private const LOTE = 5;
    private const SEGUNDOS = 50;
    /** Tarefas terminadas saem da tabela depois disto (as que falharam ficam o dobro). */
    public const GUARDAR_DIAS = 14;

    public function __construct(private FilaRepository $fila, private Trabalhador $trabalhador) {}

    public function register(): void
    {
        add_filter('cron_schedules', static function (array $s): array {
            $s[self::INTERVALO] ??= ['interval' => 60, 'display' => 'A cada minuto (fila do portal)'];
            return $s;
        });
        // Tabela da rede: um agendamento só, no site principal
        add_action('init', static function (): void {
            if (is_main_site() && !wp_next_scheduled(self::EVENTO)) {
                wp_schedule_event(time() + 60, self::INTERVALO, self::EVENTO);
            }
        });
        add_action(self::EVENTO, [$this, 'planoB']);
        add_action(self::EVENTO . '_agora', [$this, 'planoB']);
        add_action('portal_saberes/fila_nova', [$this, 'chamarLogo']);
        add_action(LimpezaPedidos::GANCHO, fn(): int => $this->fila->limpar(self::GUARDAR_DIAS));
    }

    public function planoB(): void
    {
        if (Trabalhador::dedicadoAtivo()) {
            return;
        }
        // Um cron de cada vez (dois disparos juntos não processam em dobro no servidor web)
        if (get_site_transient('ps_fila_cron')) {
            return;
        }
        set_site_transient('ps_fila_cron', 1, self::SEGUNDOS + 10);
        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(self::SEGUNDOS + 900); // uma tarefa começada pode ir até o limite dela
            }
            $this->trabalhador->processar(self::LOTE, self::SEGUNDOS);
        } finally {
            delete_site_transient('ps_fila_cron');
        }
    }

    /** Tarefa nova e trabalhador dedicado parado: agenda o plano B para agora (o cron roda em outra requisição). */
    public function chamarLogo(): void
    {
        if (Trabalhador::dedicadoAtivo() || (defined('PS_TRABALHADOR') && PS_TRABALHADOR)) {
            return;
        }
        if (!wp_next_scheduled(self::EVENTO . '_agora')) {
            wp_schedule_single_event(time(), self::EVENTO . '_agora');
        }
        add_action('shutdown', 'spawn_cron');
    }
}
