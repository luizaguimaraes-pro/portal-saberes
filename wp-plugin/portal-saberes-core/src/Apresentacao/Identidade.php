<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

use PortalSaberes\Registrable;

/**
 * Identidade visual que o TEMA entrega ao plugin. A lógica e os componentes ficam no plugin;
 * cores, fontes e raio vêm da configuração do tema:
 *
 *   add_theme_support('portal-saberes', ['cores' => [...], 'fontes' => [...], 'raio' => 10]);
 *
 * Tudo é conferido (cor #RRGGBB, fonte com caracteres seguros, raio 0–24); o que faltar ou vier
 * errado fica com o padrão de componentes.css. Vale no site e nas telas do acervo no painel.
 */
final class Identidade implements Registrable
{
    /** chave da configuração => variáveis CSS que ela define (componentes e painel) */
    private const CORES = [
        'tinta' => ['--pc-tinta', '--ps-tinta'], 'grafite' => ['--pc-grafite', '--ps-grafite'], 'cinza' => ['--pc-cinza', '--ps-cinza'],
        'papel' => ['--pc-papel', '--ps-papel'], 'papel2' => ['--pc-papel-2', '--ps-papel-2'], 'destaque' => ['--pc-urucum', '--ps-urucum'],
        'erro' => ['--pc-erro'], 'erroFundo' => ['--pc-erro-fundo'], 'ok' => ['--pc-ok', '--ps-ok'], 'okFundo' => ['--pc-ok-fundo', '--ps-ok-fundo'],
    ];
    private const FONTES = ['sans' => ['--pc-sans', '--ps-sans'], 'serifa' => ['--pc-serifa', '--ps-serifa']];

    /** @param array<string,string> $variaveis variável CSS => valor já conferido */
    public function __construct(private readonly array $variaveis = []) {}

    public function register(): void
    {
        add_action('wp_head', static fn() => self::doTema()->imprimir(), 20);
        add_action('admin_head', static function (): void {
            if ((new TelasDoAcervo())->atual()) {
                self::doTema()->imprimir();
            }
        }, 20);
    }

    public static function doTema(): self
    {
        $suporte = get_theme_support('portal-saberes');
        return self::deConfig(is_array($suporte) && is_array($suporte[0] ?? null) ? $suporte[0] : []);
    }

    /** Configuração externa (do tema): só entra o que passa na conferência. */
    public static function deConfig(array $config): self
    {
        $v = [];
        foreach (self::CORES as $chave => $vars) {
            $cor = $config['cores'][$chave] ?? null;
            if (is_string($cor) && preg_match('/^#[0-9a-fA-F]{6}$/', $cor)) {
                foreach ($vars as $var) {
                    $v[$var] = strtoupper($cor);
                }
            }
        }
        foreach (self::FONTES as $chave => $vars) {
            $fonte = $config['fontes'][$chave] ?? null;
            if (is_string($fonte) && preg_match('/^[A-Za-z0-9 ,"\'\-]{1,120}$/', $fonte)) {
                foreach ($vars as $var) {
                    $v[$var] = $fonte;
                }
            }
        }
        $raio = $config['raio'] ?? null;
        if (is_int($raio) && $raio >= 0 && $raio <= 24) {
            $v['--pc-raio'] = $raio . 'px';
        }
        return new self($v);
    }

    /** CSS com as variáveis; seletor forte para valer sobre os padrões do plugin. */
    public function css(): string
    {
        if (!$this->variaveis) {
            return '';
        }
        $linhas = array_map(static fn(string $k, string $val): string => "$k:$val", array_keys($this->variaveis), $this->variaveis);
        return ':root:root,body.ps-painel.ps-painel.ps-painel{' . implode(';', $linhas) . '}';
    }

    public function imprimir(): void
    {
        if ($css = $this->css()) {
            echo '<style id="ps-identidade">' . $css . "</style>\n"; // valores conferidos em deConfig
        }
    }
}
