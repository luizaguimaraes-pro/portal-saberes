<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\TelasDoAcervo;
use PortalSaberes\Registrable;

/**
 * Visual do portal nas telas do acervo (listagem, criação e edição, áreas, Formulários, Pedidos):
 * mesma tipografia, papel, tinta e urucum do tema. Tudo preso à classe .ps-painel do <body>,
 * carregado por último e com o esquema de cores fixo, para plugins de cor/tema do painel não repintarem.
 * O canvas do editor de blocos recebe o próprio CSS (assets/admin/editor-conteudo.css).
 */
final class PainelVisual implements Registrable
{
    public function __construct(private TelasDoAcervo $telas) {}

    public function register(): void
    {
        add_action('current_screen', function (): void {
            if (!$this->telas->atual()) {
                return;
            }
            add_filter('admin_body_class', static fn(string $c): string => $c . ' ps-painel');
            add_filter('get_user_option_admin_color', static fn(): string => 'fresh', PHP_INT_MAX);
            add_action('admin_enqueue_scripts', [$this, 'estilos'], 100);
            // Fontes do próprio site, no começo do <head>, antes de qualquer CSS
            add_action('admin_head', static function (): void { echo \PortalSaberes\Portal::fontes(); }, 0);
            add_filter('admin_footer_text', static fn(): string => 'Vozes do Tempo', PHP_INT_MAX);
            add_filter('update_footer', static fn(): string => '', PHP_INT_MAX);
        });
        add_filter('block_editor_settings_all', [$this, 'canvas'], PHP_INT_MAX, 2);
    }

    public function estilos(): void
    {
        wp_enqueue_style('ps-painel', $this->url('painel.css'), [], $this->versao('painel.css'));
        // Componentes do portal (lista, "Não informar", alerta, campo desabilitado), depois do painel
        wp_enqueue_style('ps-componentes', \PortalSaberes\Portal::componente('componentes.css'), ['ps-painel'], null);
        wp_enqueue_script('ps-dialogo', \PortalSaberes\Portal::componente('dialogo'), [], null, true);
        wp_enqueue_script('ps-como-fazer', \PortalSaberes\Portal::componente('como-fazer'), [], null, true);
        // Colunas laterais que acompanham a rolagem sem barra própria
        wp_enqueue_script('ps-coluna-fixa', $this->url('coluna-fixa.js'), [], $this->versao('coluna-fixa.js'), true);
    }

    /** CSS do conteúdo dentro do editor (o canvas é um iframe: o CSS do painel não chega lá). */
    public function canvas(array $config, \WP_Block_Editor_Context $contexto): array
    {
        if (!$contexto->post || !in_array($contexto->post->post_type, TelasDoAcervo::TIPOS, true)) {
            return $config;
        }
        $css = \PortalSaberes\Portal::fontesCss() . (string) file_get_contents($this->caminho('editor-conteudo.css'));
        $config['styles'][] = ['css' => $css, '__unstableType' => 'theme', 'isGlobalStyles' => false];
        return $config;
    }

    private function caminho(string $arquivo): string
    {
        return dirname(__DIR__, 2) . '/assets/admin/' . $arquivo;
    }

    private function url(string $arquivo): string
    {
        return plugin_dir_url(dirname(__DIR__)) . 'assets/admin/' . $arquivo;
    }

    private function versao(string $arquivo): string
    {
        return (string) filemtime($this->caminho($arquivo));
    }
}
