<?php
declare(strict_types=1);

namespace PortalSaberesTema;

use PortalSaberes\Portal;

/**
 * ViewModel da página interna (/saberes/<área>/, /quem-somos/, /noticias/).
 * Junta: termo da área (editável), acervo-base do povo (data/acervo/<povo>.json no plugin),
 * saberes publicados no painel e links do povo. O template só faz foreach + esc_*.
 */
final class SaberViewModel
{
    public const YOUTUBE_EMBED = 'https://www.youtube-nocookie.com/embed/';
    public const YOUTUBE_VER = 'https://www.youtube.com/watch?v=';

    /** Páginas fora da taxonomia (rotas do plugin), na ordem do índice: slug => [caminho, título padrão]. */
    private const PAGINAS_EXTRAS = ['quem-somos' => ['quem-somos/', 'Quem somos'], 'noticias' => ['noticias/', 'Notícias']];

    private HomeViewModel $capa;
    private string $home;
    private ?array $area;
    private ?array $acervo;
    private array $areas;

    public function __construct(private string $slug, private string $sub = '')
    {
        $this->capa = new HomeViewModel();
        $this->home = trailingslashit(home_url('/'));
        $this->areas = Portal::areas();
        $this->area = $this->acharArea($slug);
        $this->acervo = Portal::acervo($slug);
    }

    public function existe(): bool
    {
        return $this->area !== null || $this->acervo !== null || isset(self::PAGINAS_EXTRAS[$this->slug]);
    }

    public function povo(): ?array
    {
        return $this->capa->povo();
    }

    public function texto(string $chave): string
    {
        return $this->capa->texto($chave);
    }

    public function home(): string
    {
        return $this->home;
    }

    /** @return array{etiqueta:string,titulo:string,resumo:string,marcadores:list<string>,fonte:string,foto:string,legenda:string} */
    public function cabecalho(): array
    {
        $povo = $this->povo()['nome'] ?? '';
        return [
            'etiqueta'   => (string) ($this->acervo['etiqueta'] ?? sprintf('Saberes %s', $povo)),
            'titulo'     => (string) ($this->area['titulo'] ?? $this->acervo['titulo'] ?? self::PAGINAS_EXTRAS[$this->slug][1] ?? ''),
            'resumo'     => (string) (($this->acervo['resumo'] ?? '') ?: ($this->area['texto'] ?? '')),
            'marcadores' => array_map('strval', (array) ($this->acervo['tags'] ?? [])),
            'fonte'      => (string) ($this->acervo['fonteUrl'] ?? ''),
            // Capa da área (painel → Áreas de saber). No mapa a própria cartografia já é a imagem.
            'foto'       => empty($this->acervo['mapaImagem']) ? (string) ($this->area['foto'] ?? '') : '',
            'legenda'    => (string) ($this->area['rotulo'] ?? ''),
        ];
    }

    /** Índice lateral: áreas (com subtópicos) + páginas extras que o povo tiver. */
    public function indice(): array
    {
        $itens = array_map(fn(array $a) => [
            'titulo' => $a['titulo'],
            'url'    => $a['caminho'],
            'atual'  => $a['slug'] === $this->slug && $this->sub === '',
            'aberto' => $a['slug'] === $this->slug,
            'subs'   => array_map(fn(array $s) => [
                'titulo' => $s['titulo'],
                'url'    => $s['caminho'],
                'atual'  => $a['slug'] === $this->slug && str_ends_with($s['caminho'], '?sub=' . rawurlencode($this->sub)),
            ], $a['subtopicos']),
        ], $this->areas);

        $extras = [];
        foreach (self::PAGINAS_EXTRAS as $slug => [$caminho, $titulo]) {
            $pagina = $slug === $this->slug ? $this->acervo : Portal::acervo($slug);
            $extras[] = ['titulo' => (string) ($pagina['titulo'] ?? $titulo), 'url' => $this->home . $caminho, 'atual' => $slug === $this->slug, 'aberto' => false, 'subs' => []];
        }
        return ['areas' => $itens, 'extras' => $extras];
    }

    /** Abas (subtópicos): do acervo-base ou, sem ele, dos subtermos da área. */
    public function abas(): array
    {
        $fonte = $this->acervo['abas'] ?? array_map(
            static fn(array $s) => ['id' => (string) wp_parse_url($s['caminho'], PHP_URL_QUERY), 'titulo' => $s['titulo']],
            $this->area['subtopicos'] ?? []
        );
        $ativa = $this->abaAtivaId($fonte);
        $base = $this->area['caminho'] ?? $this->home;
        return array_map(static function (array $a) use ($ativa, $base) {
            $id = str_starts_with((string) $a['id'], 'sub=') ? substr((string) $a['id'], 4) : (string) $a['id'];
            return ['id' => $id, 'titulo' => (string) $a['titulo'], 'url' => $base . '?sub=' . rawurlencode($id), 'atual' => $id === $ativa];
        }, $fonte);
    }

    /** Conteúdo da aba ativa (do acervo-base) ou null. */
    public function abaAtiva(): ?array
    {
        $abas = $this->acervo['abas'] ?? [];
        $id = $this->abaAtivaId($abas);
        foreach ($abas as $a) {
            if (($a['id'] ?? '') === $id) {
                return $a;
            }
        }
        return null;
    }

    /** Conteúdo da página (blocos do acervo-base, sem as abas). */
    public function conteudo(): array
    {
        $c = $this->acervo ?? [];
        unset($c['abas'], $c['titulo'], $c['etiqueta'], $c['resumo'], $c['tags'], $c['fonteUrl']);
        return $c;
    }

    /** Saberes publicados no painel para a área (ou para o subtópico ativo): a página pedida. */
    public function publicados(): array
    {
        return $this->paginaPublicados()['itens'] ?? [];
    }

    /** @return array{itens?:list<array>,paginacao?:\PortalSaberes\Domain\Paginacao,links?:array} */
    public function paginaPublicados(): array
    {
        if ($this->area === null) {
            return [];
        }
        if ($this->paginaPublicados === null) {
            $id = $this->abas() ? $this->abaAtivaId($this->abas()) : '';
            $this->paginaPublicados = Portal::paginaDeSaberes($id !== '' && term_exists($id, 'area_saber') ? $id : $this->slug);
        }
        return $this->paginaPublicados;
    }

    private ?array $paginaPublicados = null;

    public function vazio(): bool
    {
        return !$this->conteudo() && !$this->abaAtiva() && !$this->publicados();
    }

    /** @return array{envio:string,solicitacao:string} */
    public function links(): array
    {
        // Telas do próprio portal; o pedido já leva o saber aberto (o título só aparece se a pessoa pode vê-lo)
        if (empty($this->povo()['nome']) || !class_exists(\PortalSaberes\Http\EnviarController::class)) {
            return ['envio' => '', 'solicitacao' => ''];
        }
        $id = is_singular('saber') ? (int) get_queried_object_id() : 0;
        return [
            'envio' => \PortalSaberes\Http\EnviarController::url(),
            'solicitacao' => $id ? \PortalSaberes\Http\PedirController::paraSaber($id) : \PortalSaberes\Http\PedirController::url(),
        ];
    }

    public function rodape(): array
    {
        return $this->capa->menu('rodape');
    }

    public function seo(): array
    {
        $cab = $this->cabecalho();
        $marca = $this->texto('marca');
        $url = $this->urlAtual();
        $trilha = [['Capa', $this->home], [$cab['titulo'], $url]];
        $grafo = [
            ['@type' => 'CollectionPage', '@id' => $url . '#pagina', 'url' => $url, 'name' => $cab['titulo'],
                'description' => $cab['resumo'], 'inLanguage' => 'pt-BR',
                'isPartOf' => ['@type' => 'WebSite', 'name' => $marca, 'url' => $this->home]],
            ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(
                static fn(array $t, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $t[0], 'item' => $t[1]],
                $trilha, array_keys($trilha)
            )],
        ];
        if (!empty($this->acervo['aldeias'])) {
            $grafo[] = ['@type' => 'ItemList', 'name' => 'Aldeias', 'itemListElement' => array_map(
                static fn(string $a, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'item' => ['@type' => 'Place', 'name' => $a]],
                $this->acervo['aldeias'], array_keys($this->acervo['aldeias'])
            )];
        }
        $videos = array_merge((array) ($this->acervo['embedsYoutube'] ?? []), (array) ($this->abaAtiva()['embedsYoutube'] ?? []));
        foreach ($videos as $v) {
            $grafo[] = ['@type' => 'VideoObject', 'name' => (string) $v['titulo'], 'embedUrl' => self::YOUTUBE_EMBED . $v['id'],
                'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $v['id'] . '/hqdefault.jpg', 'url' => self::YOUTUBE_VER . $v['id']];
        }
        return [
            'titulo'    => $cab['titulo'] . ' · ' . $marca,
            'descricao' => wp_trim_words($cab['resumo'], 30, '…'),
            'url'       => $url,
            'imagem'    => get_theme_file_uri('assets/og-saberes.jpg'),
            'trilha'    => $trilha,
            'jsonld'    => ['@context' => 'https://schema.org', '@graph' => $grafo],
        ];
    }

    private function urlAtual(): string
    {
        $base = $this->area['caminho'] ?? $this->home . (self::PAGINAS_EXTRAS[$this->slug][0] ?? '');
        $valido = $this->sub !== '' && $this->abaAtivaId($this->acervo['abas'] ?? $this->abas()) === $this->sub;
        return $valido ? $base . '?sub=' . rawurlencode($this->sub) : $base;
    }

    private function acharArea(string $slug): ?array
    {
        foreach ($this->areas as $a) {
            if ($a['slug'] === $slug) {
                return $a;
            }
        }
        return null;
    }

    private function abaAtivaId(array $abas): string
    {
        $ids = array_map(static fn($a) => (string) ($a['id'] ?? ''), $abas);
        $ids = array_map(static fn($id) => str_starts_with($id, 'sub=') ? substr($id, 4) : $id, $ids);
        return in_array($this->sub, $ids, true) ? $this->sub : ($ids[0] ?? '');
    }
}
