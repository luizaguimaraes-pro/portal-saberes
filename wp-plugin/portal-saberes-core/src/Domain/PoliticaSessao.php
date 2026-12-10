<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Sessão e senha da rede: quanto tempo a pessoa fica conectada, tamanho mínimo da senha e validade do link de recuperação.
 * Vem da configuração da rede, sempre dentro dos limites seguros abaixo (nunca senha menor que 10, sessão sem prazo, etc.).
 */
final class PoliticaSessao
{
    /** campo => [mínimo, máximo, padrão] */
    public const LIMITES = [
        'horas' => [1, 168, 48],
        'dias_lembrar' => [1, 30, 14],
        'senha_min' => [10, 64, 10],
        'recuperacao_horas' => [1, 72, 24],
    ];

    private function __construct(
        public readonly int $horas,
        public readonly int $diasLembrar,
        public readonly int $senhaMin,
        public readonly int $recuperacaoHoras,
    ) {}

    /** @param array<string,mixed> $cfg */
    public static function de(array $cfg): self
    {
        $v = static function (string $c) use ($cfg): int {
            [$min, $max, $padrao] = self::LIMITES[$c];
            return max($min, min($max, is_numeric($cfg[$c] ?? null) ? (int) $cfg[$c] : $padrao));
        };
        return new self($v('horas'), $v('dias_lembrar'), $v('senha_min'), $v('recuperacao_horas'));
    }

    /** Segundos de validade da sessão; com "Manter conectado", o prazo longo. */
    public function duracao(bool $lembrar): int
    {
        return $lembrar ? $this->diasLembrar * 86400 : $this->horas * 3600;
    }

    public function validadeRecuperacao(): int
    {
        return $this->recuperacaoHoras * 3600;
    }
}
