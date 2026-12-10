<?php
declare(strict_types=1);

namespace PortalSaberesTema;

use PortalSaberes\Portal;

/**
 * ViewModel da página inicial: junta dados do domínio (via fachada Portal do plugin)
 * com o que é da apresentação (textos do Customizer e menus). O template só faz foreach + esc_*.
 */
final class HomeViewModel
{
    private string $home;
    private ?array $povo;

    public function __construct()
    {
        $this->home = trailingslashit(home_url('/'));
        $this->povo = Portal::povo();
    }

    public function povo(): ?array
    {
        return $this->povo;
    }

    /** Quem está navegando: logado, nome, urlEntrar, urlSair (do plugin). */
    public function sessao(): array
    {
        return Portal::sessao();
    }

    public function temPintura(): bool
    {
        return (bool) ($this->povo['temPintura'] ?? false);
    }

    public function texto(string $chave): string
    {
        return (string) get_theme_mod('ps_' . $chave, ConteudoPadrao::texto($chave, $this->povo));
    }

    public function areas(): array
    {
        return Portal::areas();
    }

    public function perguntas(): array
    {
        return Portal::perguntas();
    }

    public function paineis(): array
    {
        return $this->temPintura() ? Portal::paineis() : [];
    }

    /**
     * Dados que o script da pintura lê do bloco JSON da página:
     * mesma fonte dos cards renderizados no servidor, sem PHP dentro do JS.
     */
    public function dadosDaCena(): array
    {
        $sessao = $this->sessao();
        return [
            'assets'   => trailingslashit(get_theme_file_uri('assets')),
            'home'     => $this->home,
            'saberes'  => $this->areas(),
            'sessao'   => [
                'logado' => $sessao['logado'], 'nome' => $sessao['nome'],
                'urlEntrar' => $sessao['urlEntrar'], 'urlSair' => $sessao['urlSair'],
                'rotuloEntrar' => $this->texto('botao_entrar'), 'rotuloSair' => $this->texto('botao_sair'),
            ],
            // Envio e pedido são telas do próprio portal; sem povo, sem botão
            'links'    => !empty($this->povo['nome'])
                ? ['envio' => \PortalSaberes\Http\EnviarController::url(), 'solicitacao' => \PortalSaberes\Http\PedirController::url()]
                : (object) [],
            'paineis'  => $this->paineis(),
        ];
    }

    public function povos(): array
    {
        return Portal::povos();
    }

    /** Lista de povos no site principal da rede (o portal comum). */
    public function urlTodosPovos(): string
    {
        return trailingslashit(network_home_url('/')) . '#povos';
    }

    /** @return list<array{titulo:string,url:string,atual:bool,externo:bool}> */
    public function menu(string $local): array
    {
        $locais = get_nav_menu_locations();
        $itens = isset($locais[$local]) ? (wp_get_nav_menu_items($locais[$local]) ?: []) : [];
        $pares = $itens
            ? array_map(static fn($i) => [$i->title, $i->url], array_filter($itens, static fn($i) => !$i->menu_item_parent))
            : ConteudoPadrao::menu($local, $this->povo, Portal::tiposLink());

        $atual = trailingslashit(strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?'));
        return array_values(array_map(function (array $par) use ($atual) {
            $url = preg_match('#^(https?:)?//|^\#|^mailto:#', $par[1]) ? $par[1] : $this->home . ltrim($par[1], '/');
            return [
                'titulo'  => $par[0],
                'url'     => $url,
                'atual'   => $url !== $this->home && trailingslashit((string) wp_parse_url($url, PHP_URL_PATH)) === $atual,
                'externo' => !str_starts_with($url, $this->home) && !str_starts_with($url, '#'),
            ];
        }, $pares));
    }

    /** Dados de SEO do portal comum (meta tags + JSON-LD), a partir dos mesmos textos e povos da página. */
    public function seoPortal(array $povos): array
    {
        $nome = get_bloginfo('name');
        $titulo = $this->texto('portal_titulo');
        $descricao = $this->texto('portal_apoio');
        $sobre = $this->texto('portal_rodape');
        $acervos = array_map(static fn(array $p, int $n) => [
            '@type' => 'ListItem',
            'position' => $n + 1,
            'item' => array_filter([
                '@type' => 'WebSite',
                'name' => $p['nome'],
                'url' => $p['url'],
                'description' => $p['resumo'] ?? '',
                'inLanguage' => array_values(array_filter(['pt-BR', $p['lingua'] ?? ''])),
            ]),
        ], $povos, array_keys($povos));

        return [
            'titulo' => $nome . ' · ' . $titulo,
            'descricao' => $descricao,
            'url' => $this->home,
            'imagem' => get_theme_file_uri('assets/og-saberes.jpg'),
            'jsonld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    ['@type' => 'Organization', '@id' => $this->home . '#rede', 'name' => $nome, 'url' => $this->home, 'description' => $sobre],
                    ['@type' => 'WebSite', '@id' => $this->home . '#site', 'name' => $nome, 'url' => $this->home,
                        'description' => $descricao, 'inLanguage' => 'pt-BR', 'publisher' => ['@id' => $this->home . '#rede']],
                    ['@type' => 'ItemList', 'name' => $this->texto('portal_lista_titulo'), 'itemListElement' => $acervos],
                ],
            ],
        ];
    }
}
