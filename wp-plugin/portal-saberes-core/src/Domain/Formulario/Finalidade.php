<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/** Para que a pessoa quer o material em alta resolução. Mesmos valores no ENUM do banco (ps_pedidos). */
enum Finalidade: string
{
    case Pesquisa   = 'pesquisa';
    case Escola     = 'escola';
    case Publicacao = 'publicacao';
    case Exposicao  = 'exposicao';
    case Familia    = 'familia';
    case Outra      = 'outra';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pesquisa   => 'Pesquisa acadêmica',
            self::Escola     => 'Aula ou material escolar',
            self::Publicacao => 'Livro, revista ou site',
            self::Exposicao  => 'Exposição ou evento',
            self::Familia    => 'Memória da família ou da comunidade',
            self::Outra      => 'Outra finalidade',
        };
    }

    /** @return array<string,string> valor => rótulo */
    public static function opcoes(): array
    {
        return array_combine(
            array_map(static fn(self $f) => $f->value, self::cases()),
            array_map(static fn(self $f) => $f->rotulo(), self::cases()),
        );
    }
}
