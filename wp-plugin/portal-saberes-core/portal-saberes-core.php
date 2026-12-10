<?php
/**
 * Plugin Name: Portal Saberes — Core
 * Description: Domínio do portal Vozes do Tempo: povos (tenants), áreas de saberes, acervo, perguntas, painéis da pintura e curadoria. A apresentação fica no tema.
 * Version: 1.0.0
 * Requires PHP: 8.1
 * Network: true
 * Text Domain: portal-saberes-core
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('PS_CORE_DIR', plugin_dir_path(__FILE__));

require_once PS_CORE_DIR . 'src/Plugin.php';
PortalSaberes\Plugin::autoload();
// Traduções da interface (languages/portal-saberes-core-<idioma>.mo). Gerar o modelo: scripts/i18n.sh
add_action('init', static fn() => load_plugin_textdomain('portal-saberes-core', false, dirname(plugin_basename(__FILE__)) . '/languages'), 0);
PortalSaberes\Plugin::boot();

register_activation_hook(__FILE__, static function (bool $emRede = false): void {
    // Tipos de conteúdo precisam existir antes de popular
    (new PortalSaberes\Infrastructure\ContentTypes())->registrar();
    PortalSaberes\Plugin::setup()->aoAtivar($emRede);
});

/** Compatibilidade com templates antigos. */
if (!function_exists('ps_youtube_id')) {
    function ps_youtube_id($raw): string
    {
        return PortalSaberes\Domain\YouTubeId::from((string) $raw);
    }
}
