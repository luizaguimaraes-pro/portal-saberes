<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\RotulosRegistro;
use PortalSaberes\Domain\Paginacao;
use PortalSaberes\Domain\Registro\FiltroRegistro;
use PortalSaberes\Infrastructure\RegistroAlteracoes;
use PortalSaberes\Infrastructure\RegistroRepository;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Rede → Vozes do Tempo → Registro de alterações (controlador): só leitura, para o administrador da rede.
 * Filtros por lugar, ação, pessoa e período, paginados no servidor; tudo vai na URL (dá para guardar e mandar o link).
 */
final class RegistroPagina implements Registrable
{
    public const PAGINA = 'ps-registro';
    private const CAP = 'manage_network_options';
    /** Itens por página oferecidos; o primeiro é o padrão. */
    public const POR_PAGINA = [20, 50, 100];

    public function __construct(private RegistroRepository $registro) {}

    public function register(): void
    {
        add_action('network_admin_menu', function (): void {
            $hook = add_submenu_page(ConfiguracaoRedePagina::PAGINA, 'Registro de alterações', 'Registro de alterações', self::CAP, self::PAGINA, [$this, 'tela']);
            add_action('admin_enqueue_scripts', static function (string $atual) use ($hook): void {
                if ($atual === $hook) {
                    wp_enqueue_script('ps-seletor', Portal::componente('seletor'), [], null, true);
                }
            });
        }, 20);
    }

    public static function url(array $args = []): string
    {
        return add_query_arg(['page' => self::PAGINA] + array_filter($args, static fn($v): bool => $v !== '' && $v !== null), network_admin_url('admin.php'));
    }

    /** Itens por página pedidos na URL; fora da lista, o padrão. */
    public static function porPagina(mixed $valor): int
    {
        return is_scalar($valor) && in_array((int) $valor, self::POR_PAGINA, true) ? (int) $valor : self::POR_PAGINA[0];
    }

    /** Começo do período em UTC (o registro grava em UTC); "hoje" conta do início do dia no fuso do site. */
    public static function desde(?int $dias, \DateTimeZone $fuso, ?\DateTimeImmutable $agora = null): ?string
    {
        if ($dias === null) {
            return null;
        }
        $agora = ($agora ?? new \DateTimeImmutable('now'))->setTimezone($fuso);
        $inicio = $dias === 0 ? $agora->setTime(0, 0) : $agora->modify("-$dias days");
        return $inicio->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public function tela(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $get = wp_unslash($_GET);
        $sites = [];
        foreach (get_sites(['number' => 500]) as $s) {
            $sites[(int) $s->blog_id] = (string) ($s->blogname ?: $s->domain . $s->path);
        }
        // Sites que já saíram da rede continuam filtráveis pelo que deixaram no registro
        foreach ($this->registro->sites() as $id) {
            $sites[$id] ??= sprintf(__('Site removido (nº %d)', 'portal-saberes-core'), $id);
        }
        $acoes = RotulosRegistro::acoes();
        $pessoas = $this->registro->pessoas();
        $filtro = FiltroRegistro::daUrl($get, array_keys($sites), array_keys($acoes), array_keys($pessoas));
        $por = self::porPagina($get['por'] ?? '');
        $desde = self::desde($filtro->dias(), wp_timezone());

        $total = $this->registro->total($filtro, $desde);
        // Página inválida na URL (texto, 0, acima de 9999) vira uma que não existe: a tela avisa, sem estourar a conta
        $paginacao = new Paginacao(Paginacao::lerPagina($get['pagina'] ?? '') ?: 10000, $por, $total);
        $itens = $paginacao->existe() ? $this->registro->listar($por, $paginacao->deslocamento(), $filtro, $desde) : [];
        // Mantém filtros e tamanho da página em todo link (paginação, chips, "Limpar")
        $base = $filtro->query() + ($por !== self::POR_PAGINA[0] ? ['por' => (string) $por] : []);
        $dias = RegistroAlteracoes::DIAS;
        require PS_CORE_DIR . 'views/admin/registro.php';
    }
}
