<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/** Resultado da inspeção: aprovado com o formato real, ou recusado com o motivo para mostrar a quem enviou. */
final class ResultadoInspecao
{
    private function __construct(
        public readonly bool $aprovado,
        public readonly ?Formato $formato,
        public readonly string $motivo,
        /** Recusa por ameaça conhecida ou código escondido (registrada para a curadoria). */
        public readonly bool $suspeito,
    ) {}

    public static function aprovado(Formato $formato): self
    {
        return new self(true, $formato, '', false);
    }

    public static function recusado(string $motivo, ?Formato $formato = null, bool $suspeito = false): self
    {
        return new self(false, $formato, $motivo, $suspeito);
    }
}
