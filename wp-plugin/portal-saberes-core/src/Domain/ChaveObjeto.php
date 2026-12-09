<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Fonte ÚNICA da estrutura de pastas do armazenamento (S3/MinIO). Puro PHP, testado em tests/dominio.php.
 *
 *   <visibilidade>/<escopo>/<area>/<caminho>
 *     visibilidade  publico | restrito | sistema
 *     escopo        rede (portal comum) | povos/<slug>
 *     area          midia (Biblioteca de Mídia: <ano>/<mes>/<arquivo>)
 *                   acervo (acervo-base importado: <area-do-saber>/<arquivo>)
 *
 *   publico/povos/xokleng/midia/2026/12/foto.jpg
 *   restrito/povos/xokleng/midia/2026/12/entrevista.mp4
 *   publico/povos/xokleng/acervo/arqueologia/acampamento-1a2b3c4d.png
 *   publico/rede/midia/2026/12/logo.png
 *
 * Expandir = nova "area" aqui (ex.: "pedagogico", "exportacoes"); o resto do sistema não muda.
 * Cada segmento é validado: nada de "..", barras extras ou caracteres fora do padrão.
 */
final class ChaveObjeto
{
    public const AREA_MIDIA = 'midia';
    public const AREA_ACERVO = 'acervo';
    /** Pasta (relativa ao uploads do site) que vira a área "acervo" em vez de "midia". */
    public const PASTA_ACERVO = 'acervo';
    private const SEGMENTO = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,150}$/';

    private function __construct(public readonly string $valor) {}

    /** Escopo do site: "povos/<slug>" ou "rede" para o portal comum. */
    public static function escopo(?string $povo): string
    {
        return $povo !== null && $povo !== '' ? 'povos/' . self::segmento(strtolower($povo)) : 'rede';
    }

    /**
     * Chave de um arquivo da Biblioteca de Mídia a partir do caminho relativo ao uploads do site
     * ("2026/12/foto.jpg" → .../midia/2026/12/foto.jpg; "acervo/mapa/x.png" → .../acervo/mapa/x.png).
     */
    public static function deUpload(Visibilidade $vis, string $escopo, string $relativo): self
    {
        $partes = self::partes($relativo);
        $area = self::AREA_MIDIA;
        if ($partes[0] === self::PASTA_ACERVO && count($partes) > 1) {
            $area = self::AREA_ACERVO;
            array_shift($partes);
        }
        return new self(implode('/', [$vis->value, self::validarEscopo($escopo), $area, ...$partes]));
    }

    /** A mesma chave em outra visibilidade (conteúdo mudou de nível de acesso). */
    public function comVisibilidade(Visibilidade $vis): self
    {
        return new self($vis->value . substr($this->valor, strpos($this->valor, '/')));
    }

    public function visibilidade(): Visibilidade
    {
        return Visibilidade::from(strtok($this->valor, '/'));
    }

    /** Outro arquivo na mesma pasta (tamanhos gerados de uma imagem). */
    public function irmao(string $arquivo): self
    {
        return new self(substr($this->valor, 0, strrpos($this->valor, '/') + 1) . self::segmento($arquivo));
    }

    public static function de(string $valor): self
    {
        $partes = self::partes($valor);
        Visibilidade::from($partes[0]); // primeiro segmento precisa ser uma visibilidade conhecida
        return new self(implode('/', $partes));
    }

    public function __toString(): string
    {
        return $this->valor;
    }

    /** @return non-empty-list<string> */
    private static function partes(string $caminho): array
    {
        $partes = array_values(array_filter(explode('/', str_replace('\\', '/', $caminho)), static fn(string $p): bool => $p !== ''));
        if (!$partes) {
            throw new \InvalidArgumentException('Caminho vazio.');
        }
        return array_map([self::class, 'segmento'], $partes);
    }

    private static function validarEscopo(string $escopo): string
    {
        if ($escopo !== 'rede' && !preg_match('#^povos/[a-z0-9][a-z0-9_-]*$#', $escopo)) {
            throw new \InvalidArgumentException("Escopo inválido: $escopo");
        }
        return $escopo;
    }

    private static function segmento(string $s): string
    {
        if ($s === '.' || $s === '..' || !preg_match(self::SEGMENTO, $s)) {
            throw new \InvalidArgumentException("Segmento de caminho inválido: $s");
        }
        return $s;
    }
}
