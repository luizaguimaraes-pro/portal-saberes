<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Pessoas;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * Convite de uma pessoa para o povo: nome, e-mail e papel, limpos e validados. Puro PHP.
 * As mesmas regras vão ao navegador (regrasNavegador).
 */
final class ConvitePessoa
{
    private function __construct(public readonly string $nome, public readonly string $email, public readonly string $papel) {}

    /** @param list<PapelPovo> $permitidos */
    public static function regras(array $permitidos): array
    {
        return [
            'nome' => new Regra(obrigatorio: true, min: 3, max: 120, msg: ['vazio' => __('Informe o nome da pessoa.', 'portal-saberes-core'), 'curto' => __('Use pelo menos 3 letras.', 'portal-saberes-core'), 'longo' => __('Use no máximo 120 caracteres.', 'portal-saberes-core')]),
            'email' => new Regra(obrigatorio: true, max: 190, email: true, msg: ['vazio' => __('Informe o e-mail da pessoa.', 'portal-saberes-core'), 'longo' => __('Use no máximo 190 caracteres.', 'portal-saberes-core'), 'email' => __('Este e-mail parece incompleto. Ele deve ser como nome@provedor.com', 'portal-saberes-core')]),
            'papel' => new Regra(obrigatorio: true, opcoes: array_map(static fn(PapelPovo $p): string => $p->value, $permitidos), msg: ['vazio' => __('Escolha o papel da pessoa.', 'portal-saberes-core'), 'invalido' => __('Escolha um papel da lista.', 'portal-saberes-core')]),
        ];
    }

    public static function regrasNavegador(array $permitidos): array
    {
        return array_map(static fn(Regra $r): array => $r->paraNavegador(), self::regras($permitidos));
    }

    public static function de(array $e): self
    {
        return new self(trim(preg_replace('/\s+/u', ' ', Regra::texto($e['nome'] ?? '')) ?? ''), strtolower(trim(Regra::texto($e['email'] ?? ''))), Regra::texto($e['papel'] ?? ''));
    }

    /** @param list<PapelPovo> $permitidos @return array<string,string> */
    public function validar(array $permitidos): array
    {
        $erros = [];
        foreach (self::regras($permitidos) as $campo => $regra) {
            if ($m = $regra->validar($this->{$campo})) {
                $erros[$campo] = $m;
            }
        }
        return $erros;
    }

    public function papel(): PapelPovo
    {
        return PapelPovo::from($this->papel);
    }
}
