<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Registro;

/** Quais campos mudaram entre dois retratos de um formulário (só os nomes; os valores não vão para o registro). */
final class Diferenca
{
    /**
     * @param array<string,mixed> $antes
     * @param array<string,mixed> $depois
     * @return list<string>
     */
    public static function campos(array $antes, array $depois): array
    {
        $mudou = [];
        foreach (array_unique([...array_keys($antes), ...array_keys($depois)]) as $campo) {
            if (self::texto($antes[$campo] ?? null) !== self::texto($depois[$campo] ?? null)) {
                $mudou[] = (string) $campo;
            }
        }
        sort($mudou);
        return $mudou;
    }

    private static function texto(mixed $v): string
    {
        return is_array($v) ? (string) json_encode($v, JSON_UNESCAPED_UNICODE) : trim((string) $v);
    }
}

