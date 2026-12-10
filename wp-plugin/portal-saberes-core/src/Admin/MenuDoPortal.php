<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Registrable;

/**
 * Ordem do menu do painel: o que a comunidade usa vem primeiro, agrupado.
 * 1º bloco: o dia a dia (acervo, memórias, pedidos, pessoas do povo).
 * 2º bloco: o que muda pouco (capa, perguntas, formulários).
 * Depois, os itens nativos do WordPress e dos plugins, na ordem deles.
 */
final class MenuDoPortal implements Registrable
{
    private const DIA_A_DIA = ['edit.php?post_type=saber', 'edit.php?post_type=memoria_raiz', 'ps-pedidos', 'ps-pessoas'];
    private const SITE = ['edit.php?post_type=painel_cena', 'edit.php?post_type=pergunta', 'ps-formularios'];
    private const DIVISORES = ['separator-ps-1', 'separator-ps-2'];

    public function register(): void
    {
        add_action('admin_menu', static function (): void {
            foreach (self::DIVISORES as $i => $slug) {
                $GLOBALS['menu']['90.' . $i] = ['', 'read', $slug, '', 'wp-menu-separator'];
            }
        }, 99);
        add_filter('custom_menu_order', '__return_true');
        add_filter('menu_order', [$this, 'ordenar'], 20);
    }

    /** @param list<string> $atual @return list<string> */
    public function ordenar(array $atual): array
    {
        $nossos = array_merge(self::DIA_A_DIA, self::SITE);
        $resto = array_values(array_diff($atual, $nossos, self::DIVISORES, ['index.php', 'separator1']));
        $existe = static fn(array $grupo): array => array_values(array_intersect($grupo, $atual));
        $dia = $existe(self::DIA_A_DIA);
        $site = $existe(self::SITE);

        return array_merge(['index.php', 'separator1'], $dia, $dia ? [self::DIVISORES[0]] : [], $site, $site ? [self::DIVISORES[1]] : [], $resto);
    }
}
