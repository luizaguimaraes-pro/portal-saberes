<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

use PortalSaberes\Registrable;

/**
 * Blindagem visual: nenhum plugin de estilização (nem o CSS de design que o próprio WordPress injeta)
 * altera o tema do portal nem as telas do painel do acervo.
 *
 * No site (com o tema portal-saberes): só ficam estilos e scripts do núcleo, do tema e do nosso
 * plugin; os ganchos de <head>/rodapé de plugins de fora saem; o CSS de design do núcleo
 * (global-styles, biblioteca de blocos, emoji, CSS adicional) também.
 * No painel, nas telas do acervo: saem os ESTILOS de plugins de fora (scripts ficam: são função).
 *
 * Plugin que precisa continuar (SEO, estatísticas…): filtro portal_saberes/plugins_permitidos
 * ou a constante PS_PLUGINS_PERMITIDOS ('pasta-um,pasta-dois').
 */
final class Blindagem implements Registrable
{
    public const TEMA = 'portal-saberes';
    /** Estilos de design do núcleo que brigam com o tema (cores, espaçamentos, tipografia globais). */
    private const NUCLEO_DESIGN = ['wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'core-block-supports', 'core-block-supports-duotone', 'wp-emoji-styles'];
    private const GANCHOS_SITE = ['wp_head', 'wp_footer', 'wp_body_open', 'wp_print_styles', 'wp_print_footer_scripts'];
    private const GANCHOS_PAINEL = ['admin_head', 'admin_print_styles'];

    private ?Origem $origem = null;

    public function __construct(private TelasDoAcervo $telas) {}

    public function register(): void
    {
        if (is_admin()) {
            add_action('current_screen', function (): void {
                if (!$this->telas->atual()) {
                    return;
                }
                add_action('admin_enqueue_scripts', fn() => $this->limparEstilos(false), PHP_INT_MAX);
                add_action('admin_print_styles', fn() => $this->limparEstilos(false), 0);
                add_action('enqueue_block_assets', fn() => $this->limparEstilos(false), PHP_INT_MAX); // canvas do editor
                $this->limparGanchos(self::GANCHOS_PAINEL);
            });
            return;
        }
        add_action('template_redirect', function (): void {
            if (get_template() !== self::TEMA || is_feed() || is_embed() || is_customize_preview()) {
                return;
            }
            $this->limparGanchos(self::GANCHOS_SITE);
            $this->tirarDesignDoNucleo();
            foreach (['wp_enqueue_scripts' => PHP_INT_MAX, 'wp_print_styles' => 0, 'wp_print_footer_scripts' => 0] as $gancho => $prioridade) {
                add_action($gancho, fn() => $this->limparEstilos(true), $prioridade);
            }
        }, PHP_INT_MAX);
    }

    /** Plugins aceitos: o nosso sempre; outros por filtro ou constante. */
    public static function permitidos(): array
    {
        $nosso = basename(dirname(__DIR__, 2));
        $extra = defined('PS_PLUGINS_PERMITIDOS') ? array_map('trim', explode(',', (string) PS_PLUGINS_PERMITIDOS)) : [];
        return array_values(array_unique(array_filter([$nosso, ...$extra, ...(array) apply_filters('portal_saberes/plugins_permitidos', [])])));
    }

    private function origem(): Origem
    {
        return $this->origem ??= (new Origem(WP_PLUGIN_DIR, self::permitidos(), self::TEMA, basename(WP_CONTENT_DIR)))
            ->comHost((string) parse_url(home_url(), PHP_URL_HOST));
    }

    /** Estilos (e, no site, scripts) cuja origem não é nossa saem da fila. */
    private function limparEstilos(bool $site): void
    {
        $filas = $site ? [wp_styles(), wp_scripts()] : [wp_styles()];
        foreach ($filas as $fila) {
            foreach ($fila->queue as $handle) {
                $item = $fila->registered[$handle] ?? null;
                $src = $item && is_string($item->src) ? $item->src : '';
                $fora = $src === ''
                    ? $site && $fila instanceof \WP_Styles   // só CSS em linha, sem dono conhecido: no site, sai
                    : !$this->origem()->urlPermitida($src);
                if ($fora || ($site && in_array($handle, self::NUCLEO_DESIGN, true))) {
                    $fila->dequeue($handle);
                }
            }
        }
    }

    /** Funções de plugins de fora ligadas aos ganchos que escrevem no <head>/rodapé. */
    private function limparGanchos(array $ganchos): void
    {
        global $wp_filter;
        foreach ($ganchos as $gancho) {
            if (!isset($wp_filter[$gancho])) {
                continue;
            }
            foreach ($wp_filter[$gancho]->callbacks as $prioridade => $funcoes) {
                foreach ($funcoes as $f) {
                    $arquivo = Origem::arquivoDe($f['function']);
                    if ($arquivo !== '' && !$this->origem()->arquivoPermitido($arquivo)) {
                        remove_action($gancho, $f['function'], $prioridade);
                    }
                }
            }
        }
    }

    private function tirarDesignDoNucleo(): void
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
        remove_action('wp_head', 'wp_custom_css_cb', 101);           // "CSS adicional" do Personalizar
        remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
        remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
        remove_action('wp_body_open', 'wp_global_styles_render_svg_filters');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles');
        add_filter('should_load_separate_core_block_assets', '__return_false');
    }
}
