<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\Paginacao;
use PortalSaberes\Infrastructure\RegistroAlteracoes;
use PortalSaberes\Infrastructure\RegistroRepository;
use PortalSaberes\Registrable;

/** Rede → Portal Saberes → Registro de alterações (controlador): só leitura, para o administrador da rede. */
final class RegistroPagina implements Registrable
{
    public const PAGINA = 'ps-registro';
    private const CAP = 'manage_network_options';
    private const POR_PAGINA = 30;

    public function __construct(private RegistroRepository $registro) {}

    public function register(): void
    {
        add_action('network_admin_menu', function (): void {
            add_submenu_page(ConfiguracaoRedePagina::PAGINA, 'Registro de alterações', 'Registro de alterações', self::CAP, self::PAGINA, [$this, 'tela']);
        }, 20);
    }

    public static function url(array $args = []): string
    {
        return add_query_arg(['page' => self::PAGINA] + $args, network_admin_url('admin.php'));
    }

    public function tela(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $total = $this->registro->total();
        $paginacao = new Paginacao(Paginacao::lerPagina(wp_unslash($_GET['pagina'] ?? '')) ?: 1, self::POR_PAGINA, $total);
        $itens = $paginacao->existe() ? $this->registro->listar(self::POR_PAGINA, $paginacao->deslocamento()) : [];
        $dias = RegistroAlteracoes::DIAS;
        require PS_CORE_DIR . 'views/admin/registro.php';
    }
}
