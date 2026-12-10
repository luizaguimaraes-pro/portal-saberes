<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Pedidos de material: limite por hora para cada conexão (contra spam) e por quanto tempo
 * os pedidos já concluídos ficam guardados (dados pessoais só pelo tempo necessário, como pede a LGPD).
 * Pedidos ainda sem resposta nunca são apagados pela limpeza automática.
 */
final class PoliticaPedidos
{
    /** campo => [mínimo, máximo, padrão] */
    public const LIMITES = [
        'por_hora' => [1, 20, 5],
        'guardar_dias' => [30, 3650, 730],
    ];
    /** Situações que a limpeza pode apagar. */
    public const CONCLUIDOS = ['atendido', 'recusado'];

    private function __construct(public readonly int $porHora, public readonly int $guardarDias) {}

    /** @param array<string,mixed> $cfg */
    public static function de(array $cfg): self
    {
        $v = static function (string $c) use ($cfg): int {
            [$min, $max, $padrao] = self::LIMITES[$c];
            return max($min, min($max, is_numeric($cfg[$c] ?? null) ? (int) $cfg[$c] : $padrao));
        };
        return new self($v('por_hora'), $v('guardar_dias'));
    }
}
