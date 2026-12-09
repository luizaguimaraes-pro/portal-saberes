<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * O contrato fixo de um formulário: o id, os campos essenciais (com suas travas) e o desenho
 * de fábrica, usado quando ninguém personalizou ou quando o que está salvo deixou de ser válido.
 * Formulário novo = uma classe que estende esta + registrar em Esqueleto::todos().
 */
abstract class Esqueleto
{
    abstract public function id(): string;

    abstract public function titulo(): string;

    /** @return array<string,Trava> chave => trava */
    abstract public function essenciais(): array;

    /** Definição de fábrica, no formato salvo. */
    abstract public function fabrica(): array;

    /** @return array<string,self> */
    public static function todos(): array
    {
        $lista = [new EsqueletoPedido(), new EsqueletoEnvio()];
        return array_combine(array_map(static fn(self $e) => $e->id(), $lista), $lista);
    }

    public static function de(string $id): ?self
    {
        return self::todos()[$id] ?? null;
    }

    public function padrao(): Definicao
    {
        [$d, $erros] = Definicao::deArray($this->fabrica(), $this);
        if ($d === null) {
            throw new \LogicException('Definição de fábrica inválida (' . $this->id() . '): ' . implode(' ', $erros));
        }
        return $d;
    }
}
