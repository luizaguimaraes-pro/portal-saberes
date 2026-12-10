<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * O que o painel NÃO pode mudar num campo essencial (o código ou o banco dependem dele):
 * o tipo, se é obrigatório, o tamanho mínimo e máximo aceitos (iguais aos CHECK da tabela),
 * a origem das opções e as mensagens próprias. Texto, dica e posição continuam editáveis.
 */
final class Trava
{
    /** @param array<string,string> $msg */
    public function __construct(
        public readonly TipoCampo $tipo,
        public readonly bool $obrigatorio = false,
        public readonly int $piso = 0,
        public readonly int $teto = 0,
        /** '' = opções editáveis; 'areas' ou 'niveis' = vêm do sistema */
        public readonly string $fonte = '',
        public readonly string $padrao = '',
        public readonly array $msg = [],
    ) {}

    /** Descrição curta para o painel. */
    public function paraEditor(): array
    {
        return array_filter([
            'tipo' => $this->tipo->value,
            'obrigatorio' => $this->obrigatorio,
            'piso' => $this->piso ?: null,
            'teto' => $this->teto ?: null,
            'fonte' => $this->fonte ?: null,
        ], static fn($v) => $v !== null && $v !== false);
    }
}
