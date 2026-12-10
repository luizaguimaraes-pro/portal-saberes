<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\TelasDoAcervo;
use PortalSaberes\Registrable;

/**
 * Avisos de sucesso das telas do portal no painel aparecem uma vez só:
 *  - os parâmetros que os disparam saem do endereço assim que a tela abre (lista "removable_query_args"
 *    do WordPress), então recarregar a página não mostra o aviso de novo;
 *  - o aviso de sucesso some sozinho depois de alguns segundos (assets/admin/aviso.js).
 * Avisos de erro ficam até a pessoa corrigir: eles vêm do servidor uma única vez (transient), sem parâmetro.
 */
final class AvisosDoPainel implements Registrable
{
    public const PARAMETROS = ['feito', 'ps_criada', 'ps_excluida'];

    public function __construct(private TelasDoAcervo $telas) {}

    public function register(): void
    {
        add_filter('removable_query_args', static fn(array $args): array => array_merge($args, self::PARAMETROS));
        add_action('admin_enqueue_scripts', function (): void {
            if (!$this->telas->atual()) {
                return;
            }
            $arquivo = 'assets/admin/aviso.js';
            wp_enqueue_script('ps-aviso', plugins_url($arquivo, PS_CORE_DIR . 'portal-saberes-core.php'), [], (string) filemtime(PS_CORE_DIR . $arquivo), true);
        });
    }
}
