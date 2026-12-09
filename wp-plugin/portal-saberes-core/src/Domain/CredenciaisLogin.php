<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Formulário de entrada. Fonte ÚNICA das regras: o back-end usa validar(),
 * o front-end recebe as mesmas por regras() (JSON). Mensagens idênticas nos dois lados.
 * Não exige tamanho mínimo de senha: entrar não é cadastrar (senhas antigas continuam valendo).
 */
final class CredenciaisLogin
{
    public const IDENTIFICADOR_MAX = Identificador::MAX;
    public const SENHA_MAX = 200;

    private const MSG_SENHA = [
        'vazio' => 'Digite sua senha.',
        'longo' => 'A senha pode ter no máximo ' . self::SENHA_MAX . ' caracteres.',
    ];

    public function __construct(
        public readonly string $identificador,
        public readonly string $senha,
        public readonly bool $lembrar,
    ) {}

    public static function de(array $dados): self
    {
        $senha = $dados['senha'] ?? '';
        return new self(
            Identificador::normalizar($dados['identificador'] ?? ''),
            is_string($senha) ? $senha : '',   // senha nunca é aparada: espaços podem fazer parte dela
            !empty($dados['lembrar']),
        );
    }

    /** @return array<string,string> campo => mensagem; vazio = válido. */
    public function validar(): array
    {
        $erros = array_filter([
            'identificador' => Identificador::validar($this->identificador),
            'senha' => match (true) {
                $this->senha === ''                         => self::MSG_SENHA['vazio'],
                mb_strlen($this->senha) > self::SENHA_MAX   => self::MSG_SENHA['longo'],
                default                                     => '',
            },
        ]);
        return $erros;
    }

    public static function regras(): array
    {
        return [
            'identificador' => Identificador::regra(),
            'senha' => ['obrigatorio' => true, 'max' => self::SENHA_MAX, 'msg' => self::MSG_SENHA],
        ];
    }
}
