<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Registrable;

/** Configurações → Povo deste site: tenant do site, nome exibido e links do acervo. */
final class TenantSettings implements Registrable
{
    private const PAGINA = 'ps-povo';

    public function register(): void
    {
        add_action('admin_init', [$this, 'registrarCampos']);
        add_action('admin_menu', [$this, 'menu']);
    }

    public function menu(): void
    {
        add_options_page('Povo deste site', 'Povo deste site', 'manage_options', self::PAGINA, [$this, 'renderizar']);
    }

    public function registrarCampos(): void
    {
        register_setting(self::PAGINA, TenantRepository::OPCAO_POVO, [
            'type' => 'string',
            'sanitize_callback' => static fn($v) => TenantRepository::slugValido((string) $v) ? (string) $v : '',
        ]);
        register_setting(self::PAGINA, TenantRepository::OPCAO_NOME, [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        register_setting(self::PAGINA, TenantRepository::OPCAO_RESUMO, [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
        ]);
        register_setting(self::PAGINA, TenantRepository::OPCAO_LINKS, [
            'type' => 'array',
            'sanitize_callback' => static function ($v): array {
                $limpos = [];
                foreach (array_keys(Config::tiposLink()) as $tipo) {
                    $limpos[$tipo] = esc_url_raw(trim((string) ($v[$tipo] ?? '')));
                }
                return $limpos;
            },
        ]);
    }

    public function renderizar(): void
    {
        $povo = (string) get_option(TenantRepository::OPCAO_POVO, '');
        $nome = (string) get_option(TenantRepository::OPCAO_NOME, '');
        $resumo = (string) get_option(TenantRepository::OPCAO_RESUMO, '');
        $links = (array) get_option(TenantRepository::OPCAO_LINKS, []);
        $povos = Config::povos();
        $tipos = Config::tiposLink();
        $padroes = (array) ($povos[$povo]['links'] ?? []);
        $pagina = self::PAGINA;
        require PS_CORE_DIR . 'views/admin/povo-configuracao.php';
    }
}
