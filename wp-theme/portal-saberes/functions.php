<?php
/**
 * Tema Vozes do Tempo — só apresentação.
 * Dados e regras vêm do plugin "Vozes do Tempo — Core" pela fachada PortalSaberes\Portal.
 *
 *   src/HomeViewModel   junta dados do plugin + textos/menus do tema para os templates
 *   src/HomeCustomizer  textos editoriais da capa (Aparência → Personalizar)
 *   src/ConteudoPadrao  valores iniciais dos textos e menus
 */
if (!defined('ABSPATH')) {
    exit;
}

spl_autoload_register(static function (string $classe): void {
    if (str_starts_with($classe, 'PortalSaberesTema\\')) {
        $arquivo = __DIR__ . '/src/' . str_replace('\\', '/', substr($classe, 18)) . '.php';
        if (is_file($arquivo)) {
            require $arquivo;
        }
    }
});

/** O tema depende do plugin; sem ele, avisa em vez de quebrar. */
function ps_tema_plugin_ativo(): bool
{
    return class_exists('PortalSaberes\\Portal');
}

add_action('after_setup_theme', static function (): void {
    load_theme_textdomain('portal-saberes', get_template_directory() . '/languages'); // traduções do tema (scripts/i18n.sh)
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    // Identidade entregue ao plugin: os componentes dele (listas, alertas, "Não informar", painel do acervo) usam estas cores e fontes
    add_theme_support('portal-saberes', [
        'cores' => [
            'tinta' => '#181613', 'grafite' => '#4A443C', 'cinza' => '#6B645A', 'papel' => '#FAF8F3', 'papel2' => '#F1EBDF',
            'destaque' => '#B83E22', 'erro' => '#9A2F18', 'erroFundo' => '#FBEDE7', 'ok' => '#2F5D3A', 'okFundo' => '#E9F1E7',
        ],
        'fontes' => ['sans' => '"Manrope", system-ui, sans-serif', 'serifa' => '"Newsreader", Georgia, serif'],
        'raio' => 4, // mesmo canto dos campos do site
    ]);
    register_nav_menus(['principal' => 'Menu principal (topo)', 'rodape' => 'Menu do rodapé']);
});

add_action('init', static function (): void {
    if (ps_tema_plugin_ativo()) {
        (new PortalSaberesTema\HomeCustomizer(PortalSaberes\Portal::povo()))->register();
    }
});

/** Barra preta do WordPress só para quem edita conteúdo; membros e professores veem o site limpo. */
add_filter('show_admin_bar', static fn(bool $mostrar): bool => $mostrar && current_user_can('edit_posts'));


add_action('admin_notices', static function (): void {
    if (!ps_tema_plugin_ativo() && current_user_can('activate_plugins')) {
        echo '<div class="notice notice-error"><p>O tema Vozes do Tempo precisa do plugin <strong>Vozes do Tempo — Core</strong> ativo.</p></div>';
    }
});
