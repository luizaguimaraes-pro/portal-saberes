<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/**
 * Acervo-base de cada povo (conteúdo herdado do portal anterior), em data/acervo/<povo>.json.
 * O caminho é filtrável ("portal_saberes/acervo_arquivo"). Povo sem arquivo = acervo vazio.
 * Imagens com caminho relativo passam pelo filtro "portal_saberes/asset_url" (resolvido pelo tema).
 */
final class AcervoRepository
{
    /** Campos que guardam endereço de imagem. */
    private const IMAGENS = ['slides', 'mapaImagem', 'imagem', 'thumb'];

    /** @var array<string,array> cache por povo */
    private static array $cache = [];

    public function __construct(private string $povo) {}

    public function pagina(string $slug): ?array
    {
        $pagina = $this->todas()[$slug] ?? null;
        return is_array($pagina) ? $this->resolverImagens($pagina) : null;
    }

    /** Dados como estão no arquivo (sem resolver imagens): usado pelo importador de mídia. */
    public function bruto(): array
    {
        return $this->todas();
    }

    private function todas(): array
    {
        if ($this->povo === '') {
            return [];
        }
        if (!isset(self::$cache[$this->povo])) {
            $arquivo = (string) apply_filters('portal_saberes/acervo_arquivo', PS_CORE_DIR . 'data/acervo/' . sanitize_key($this->povo) . '.json', $this->povo);
            $dados = is_readable($arquivo) ? json_decode((string) file_get_contents($arquivo), true) : null;
            self::$cache[$this->povo] = is_array($dados) ? $dados : [];
        }
        return self::$cache[$this->povo];
    }

    private function resolverImagens(array $no): array
    {
        foreach ($no as $chave => $valor) {
            if (is_array($valor)) {
                $no[$chave] = $chave === 'slides'
                    ? array_map(static fn($s) => AreaRepository::url((string) $s), $valor)
                    : $this->resolverImagens($valor);
            } elseif (is_string($valor) && in_array($chave, self::IMAGENS, true)) {
                $no[$chave] = AreaRepository::url($valor);
            }
        }
        return $no;
    }
}
