<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Senha nova (recuperação). Regras pensadas para quem tem pouca familiaridade digital:
 * tamanho mínimo em vez de exigir símbolos (frases curtas são fáceis de lembrar e difíceis de adivinhar).
 */
final class NovaSenha
{
    public const MIN = 10;
    public const MAX = 200;

    public const MSG = [
        'vazio'       => 'Crie uma senha nova.',
        'longo'       => 'Use no máximo ' . self::MAX . ' caracteres.',
        'diferente'   => 'A senha não pode ser igual ao seu usuário.',
        'conf_vazio'  => 'Repita a senha nova.',
        'conf_igual'  => 'As duas senhas não estão iguais.',
    ];

    /** @param int $min tamanho mínimo (configuração da rede); nunca abaixo de MIN */
    public function __construct(
        public readonly string $senha,
        public readonly string $confirmacao,
        public readonly string $login,
        private readonly int $min = self::MIN,
    ) {}

    private static function msgCurto(int $min): string
    {
        return 'Use pelo menos ' . $min . ' caracteres.';
    }

    public static function de(array $dados, string $login, int $min = self::MIN): self
    {
        $t = static fn(mixed $v): string => is_string($v) ? $v : '';
        return new self($t($dados['senha_nova'] ?? ''), $t($dados['senha_confirma'] ?? ''), $login, max(self::MIN, $min));
    }

    /** @return array<string,string> */
    public function validar(): array
    {
        $s = $this->senha;
        return array_filter([
            'senha_nova' => match (true) {
                $s === ''                       => self::MSG['vazio'],
                mb_strlen($s) < $this->min      => self::msgCurto($this->min),
                mb_strlen($s) > self::MAX       => self::MSG['longo'],
                $this->login !== '' && mb_strtolower(trim($s)) === mb_strtolower($this->login) => self::MSG['diferente'],
                default                         => '',
            },
            'senha_confirma' => match (true) {
                $this->confirmacao === ''       => self::MSG['conf_vazio'],
                $this->confirmacao !== $s       => self::MSG['conf_igual'],
                default                         => '',
            },
        ]);
    }

    /** Regras para o navegador. "diferente" compara com o campo oculto "login". */
    public static function regras(int $min = self::MIN): array
    {
        $min = max(self::MIN, $min);
        return [
            'senha_nova' => ['obrigatorio' => true, 'min' => $min, 'max' => self::MAX, 'diferente' => 'login',
                'msg' => ['vazio' => self::MSG['vazio'], 'curto' => self::msgCurto($min), 'longo' => self::MSG['longo'], 'diferente' => self::MSG['diferente']]],
            'senha_confirma' => ['obrigatorio' => true, 'igual' => 'senha_nova',
                'msg' => ['vazio' => self::MSG['conf_vazio'], 'igual' => self::MSG['conf_igual']]],
        ];
    }
}
