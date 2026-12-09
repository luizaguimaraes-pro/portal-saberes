<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/** Base dos formulários: os valores já limpos, as regras de cada campo e a validação de todos. */
abstract class Formulario
{
    /** @param array<string,string> $valores campo => valor limpo */
    final protected function __construct(public readonly array $valores) {}

    /** @return array<string,Regra> */
    abstract public static function regras(): array;

    /** Monta a partir da entrada externa (POST). Campos desconhecidos são ignorados. */
    public static function de(array $entrada): static
    {
        $valores = [];
        foreach (static::regras() as $campo => $regra) {
            $valores[$campo] = Regra::texto($entrada[$campo] ?? '');
        }
        return new static($valores);
    }

    /** @return array<string,string> campo => mensagem; vazio = válido */
    public function validar(): array
    {
        $erros = [];
        foreach (static::regras() as $campo => $regra) {
            if ($m = $regra->validar($this->valores[$campo] ?? '')) {
                $erros[$campo] = $m;
            }
        }
        return $erros;
    }

    /** @return array<string,array> campo => regra no formato do navegador */
    public static function regrasNavegador(): array
    {
        return array_map(static fn(Regra $r): array => $r->paraNavegador(), static::regras());
    }

    public function valor(string $campo): string
    {
        return $this->valores[$campo] ?? '';
    }
}
