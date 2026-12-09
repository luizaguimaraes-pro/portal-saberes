<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * Uma regra de campo, usada nos dois lados: aqui (servidor) e em assets/conta.js (navegador),
 * que recebe paraNavegador(). Assim as mensagens são idênticas e o servidor nunca confia no navegador.
 */
final class Regra
{
    /** E-mail: algo@algo.dominio, sem espaços. */
    public const EMAIL = '^[^\s@<>()\[\],;:"]+@[^\s@<>()\[\],;:"]+\.[^\s@<>()\[\],;:"]{2,}$';

    /** @param array<string,string> $msg vazio, curto, longo, invalido, email */
    public function __construct(
        public readonly bool $obrigatorio = false,
        public readonly int $min = 0,
        public readonly int $max = 0,
        public readonly string $padrao = '',
        public readonly bool $email = false,
        /** @var list<string> valores permitidos (campo de escolha) */
        public readonly array $opcoes = [],
        public readonly bool $marcado = false,
        public readonly array $msg = [],
    ) {}

    /** Mensagem do primeiro problema; '' = válido. */
    public function validar(string $v): string
    {
        $t = mb_strlen($v);
        return match (true) {
            $this->marcado && $v === '' => $this->msg['vazio'] ?? 'Marque para continuar.',
            $this->obrigatorio && $v === '' => $this->msg['vazio'] ?? 'Preencha este campo.',
            $v === '' => '',
            !mb_check_encoding($v, 'UTF-8') || (bool) preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $v) => 'O texto tem caracteres inválidos.',
            $this->min > 0 && $t < $this->min => $this->msg['curto'] ?? "Use pelo menos {$this->min} caracteres.",
            $this->max > 0 && $t > $this->max => $this->msg['longo'] ?? "Use no máximo {$this->max} caracteres.",
            $this->opcoes !== [] && !in_array($v, $this->opcoes, true) => $this->msg['invalido'] ?? 'Escolha uma das opções.',
            $this->padrao !== '' && !preg_match('/' . $this->padrao . '/u', $v) => $this->msg['invalido'] ?? 'Confira o que foi digitado.',
            $this->email && !preg_match('/' . self::EMAIL . '/u', $v) => $this->msg['email'] ?? 'Este e-mail parece incompleto. Ele deve ser como nome@provedor.com',
            default => '',
        };
    }

    /** Formato lido por assets/conta.js. */
    public function paraNavegador(): array
    {
        return array_filter([
            'aparar' => true,
            'obrigatorio' => $this->obrigatorio || $this->marcado,
            'min' => $this->min ?: null,
            'max' => $this->max ?: null,
            'padrao' => $this->padrao ?: null,
            'email' => $this->email ? self::EMAIL : null,
            'opcoes' => $this->opcoes ?: null,
            'msg' => $this->msg + ['vazio' => $this->marcado ? 'Marque para continuar.' : 'Preencha este campo.'],
        ], static fn($v) => $v !== null && $v !== false);
    }

    /** Texto de entrada externa: só string, sem espaços nas pontas, quebras de linha padronizadas. */
    public static function texto(mixed $v): string
    {
        return is_string($v) ? trim(str_replace(["\r\n", "\r"], "\n", $v)) : '';
    }
}
