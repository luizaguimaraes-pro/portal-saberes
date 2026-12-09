<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/** Quem está olhando o site, já traduzido do WordPress para fatos simples. */
final class Visitante
{
    public function __construct(
        public readonly bool $logado = false,
        public readonly bool $membroDoPovo = false,
        public readonly bool $professor = false,
        public readonly bool $curador = false,
    ) {}

    public static function anonimo(): self
    {
        return new self();
    }
}
