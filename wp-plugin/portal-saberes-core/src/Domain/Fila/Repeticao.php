<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Fila;

/**
 * Quando tentar de novo uma tarefa que falhou: espera dobra a cada tentativa (30 s, 1 min, 2 min…),
 * com teto de 30 min e uma folga aleatória pequena para muitas tarefas não voltarem juntas. Sem WordPress.
 */
final class Repeticao
{
    public const BASE = 30;
    public const TETO = 1800;

    /** Segundos até a próxima tentativa, depois de $tentativas já feitas (1 = falhou a primeira). */
    public static function espera(int $tentativas, int $folga = 0): int
    {
        $n = max(1, $tentativas);
        $segundos = $n >= 12 ? self::TETO : min(self::TETO, self::BASE * (2 ** ($n - 1)));
        return $segundos + max(0, min($folga, intdiv($segundos, 5)));
    }

    /** Já tentou o bastante: a tarefa fica como falha e quem enviou é avisado. */
    public static function desistir(int $tentativas, TipoTarefa $tipo): bool
    {
        return $tentativas >= $tipo->maxTentativas();
    }
}
