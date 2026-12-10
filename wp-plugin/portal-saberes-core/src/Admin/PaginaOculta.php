<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

/**
 * Tela do painel aberta só por link (sem item no menu).
 *
 * O WordPress não acha o título de telas registradas sem menu-pai e passa null
 * ao cabeçalho (aviso de strip_tags + "headers already sent"). Aqui o título é
 * definido no carregamento da tela, antes do cabeçalho.
 */
final class PaginaOculta
{
    /** @param callable(): string|string $titulo texto fixo ou função que decide o título na hora */
    public static function registrar(string $slug, string|callable $titulo, string $permissao, callable $tela): void
    {
        add_action('admin_menu', static function () use ($slug, $titulo, $permissao, $tela): void {
            $texto = is_callable($titulo) ? '' : $titulo;
            $hook = add_submenu_page('', $texto, '', $permissao, $slug, $tela);
            if (!$hook) {
                return;
            }
            add_action('load-' . $hook, static function () use ($titulo): void {
                $GLOBALS['title'] = is_callable($titulo) ? (string) $titulo() : $titulo;
            });
        });
    }
}
