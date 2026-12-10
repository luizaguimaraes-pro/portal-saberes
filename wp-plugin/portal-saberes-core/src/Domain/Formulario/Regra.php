<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * Uma regra de campo, usada nos dois lados: aqui (servidor) e em assets/js/formulario.js (navegador),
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
        /** numero: min/max passam a ser o menor e o maior valor; data: AAAA-MM-DD que existe no calendário */
        public readonly string $valor = '',
        /** Várias escolhas: o valor é uma lista; max = máximo de marcadas */
        public readonly bool $multipla = false,
        /** Opcional com escolha explícita: ou preenche, ou marca "Não informar" (aí o valor não conta) */
        public readonly bool $naoInformar = false,
    ) {}

    /** Sufixo da caixa "Não informar" no formulário: <campo>__nao=1 */
    public const RECUSA = '__nao';
    public const MSG_RECUSA = 'Preencha ou marque “Não informar”.';

    /** A mesma regra, pedindo preenchimento ou "Não informar". */
    public function comNaoInformar(): self
    {
        return new self($this->obrigatorio, $this->min, $this->max, $this->padrao, $this->email, $this->opcoes, $this->marcado, $this->msg, $this->valor, $this->multipla, true);
    }

    /** A pessoa marcou "Não informar" neste campo (nome sem [] nas várias escolhas). */
    public static function recusado(array $entrada, string $nome): bool
    {
        return ($entrada[preg_replace('/\[\]$/', '', $nome) . self::RECUSA] ?? '') === '1';
    }

    public const NUMERO = '^-?\\d{1,12}$';
    public const DATA = '^\\d{4}-\\d{2}-\\d{2}$';
    public const TELEFONE = '^[0-9 ()+\\-]{8,20}$';

    /** Mensagem do primeiro problema; '' = válido. */
    public function validar(string|array $v, bool $recusado = false): string
    {
        if ($this->naoInformar && !$this->obrigatorio && !$this->marcado) {
            if ($recusado) {
                return '';
            }
            if ($v === '' || $v === []) {
                return $this->msg['recusa'] ?? self::MSG_RECUSA;
            }
        }
        if ($this->multipla || is_array($v)) {
            return $this->validarLista(is_array($v) ? $v : []);
        }
        if ($this->valor === 'numero' && $v !== '') {
            return $this->validarNumero($v);
        }
        if ($this->valor === 'data' && $v !== '' && !self::dataReal($v)) {
            return $this->msg['invalido'] ?? 'Use uma data que exista, no formato dia/mês/ano.';
        }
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

    private function validarLista(array $marcadas): string
    {
        $n = count($marcadas);
        return match (true) {
            $this->obrigatorio && $n === 0 => $this->msg['vazio'] ?? 'Marque pelo menos uma opção.',
            array_filter($marcadas, fn($m) => !is_string($m) || !in_array($m, $this->opcoes, true)) !== [] => $this->msg['invalido'] ?? 'Escolha entre as opções da lista.',
            $this->max > 0 && $n > $this->max => $this->msg['longo'] ?? "Marque no máximo {$this->max}.",
            default => '',
        };
    }

    private function validarNumero(string $v): string
    {
        if (!preg_match('/' . self::NUMERO . '/', $v)) {
            return $this->msg['invalido'] ?? 'Digite só números inteiros.';
        }
        $n = (int) $v;
        return match (true) {
            $this->min !== 0 && $n < $this->min => $this->msg['curto'] ?? "Use um número a partir de {$this->min}.",
            $this->max !== 0 && $n > $this->max => $this->msg['longo'] ?? "Use um número até {$this->max}.",
            default => '',
        };
    }

    public static function dataReal(string $v): bool
    {
        return (bool) preg_match('/' . self::DATA . '/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4));
    }

    /** Formato lido por assets/js/formulario.js. */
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
            'valor' => $this->valor ?: null,
            'multipla' => $this->multipla ?: null,
            'naoInformar' => $this->naoInformar ?: null,
            'msg' => $this->msg + ['vazio' => $this->marcado ? 'Marque para continuar.' : 'Preencha este campo.'],
        ], static fn($v) => $v !== null && $v !== false);
    }

    /** Texto de entrada externa: só string, sem espaços nas pontas, quebras de linha padronizadas. */
    public static function texto(mixed $v): string
    {
        return is_string($v) ? trim(str_replace(["\r\n", "\r"], "\n", $v)) : '';
    }
}
