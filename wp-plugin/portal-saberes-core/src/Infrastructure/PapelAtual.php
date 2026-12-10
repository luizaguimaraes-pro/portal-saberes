<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/**
 * Nome do papel da pessoa NO SITE ATUAL, em palavras da comunidade (não "Subscriber"/"Editor").
 * O mais alto vence: quem é admin e professor aparece como administração.
 */
final class PapelAtual
{
    /** papel do WordPress => rótulo, do mais alto ao mais baixo */
    private const ROTULOS = [
        'administrator'      => 'Administração do acervo',
        'curador_comunidade' => 'Curadoria',
        'editor'             => 'Curadoria',
        'colaborador_aldeia' => 'Colaboração',
        'author'             => 'Colaboração',
        'contributor'        => 'Colaboração',
        'professor_indigena' => 'Professor indígena',
        'subscriber'         => 'Membro',
    ];

    /** '' = não tem papel neste site. */
    public static function rotulo(\WP_User $usuario): string
    {
        if (!$usuario->exists()) {
            return '';
        }
        $papeis = (array) $usuario->roles;
        foreach (self::ROTULOS as $papel => $rotulo) {
            if (in_array($papel, $papeis, true)) {
                return $rotulo;
            }
        }
        return is_super_admin($usuario->ID) ? 'Administração da rede' : '';
    }
}
