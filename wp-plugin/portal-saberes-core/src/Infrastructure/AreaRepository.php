<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\AreaMeta;

/** Áreas da Copa (taxonomia area_saber) prontas para exibição. Só dados reais do site atual. */
final class AreaRepository
{
    /** @return list<array<string,mixed>> */
    public function todas(): array
    {
        $termos = get_terms(['taxonomy' => 'area_saber', 'parent' => 0, 'hide_empty' => false, 'orderby' => 'name']);
        if (is_wp_error($termos)) {
            return [];
        }

        $home = trailingslashit(home_url('/'));
        $areas = [];
        foreach ($termos as $t) {
            $caminho = $home . 'saberes/' . $t->slug . '/';
            $areas[] = [
                'slug'       => $t->slug,
                'titulo'     => $t->name,
                'caminho'    => $caminho,
                'rotulo'     => (string) get_term_meta($t->term_id, AreaMeta::ROTULO, true),
                'texto'      => $t->description,
                'foto'       => self::url((string) get_term_meta($t->term_id, AreaMeta::CAPA, true)),
                'claro'      => (bool) get_term_meta($t->term_id, AreaMeta::CLARO, true),
                'subtopicos' => $this->subtopicos($t->term_id, $caminho),
            ];
        }
        return $areas;
    }

    /**
     * Ponto ÚNICO de resolução de imagem de conteúdo, nesta ordem:
     *  1. já importada para a Biblioteca de Mídia (armazenamento) → URL do anexo;
     *  2. semente do plugin (data/midia/<arquivo>) → URL do plugin;
     *  3. URL absoluta → como está (link externo ainda não importado);
     *  4. filtro "portal_saberes/asset_url" (extensão).
     */
    public static function url(string $valor): string
    {
        if ($valor === '') {
            return '';
        }
        if ($importada = \PortalSaberes\Midia\AcervoMidia::resolver($valor)) {
            return $importada;
        }
        if (preg_match('#^(https?:)?//#', $valor)) {
            return $valor;
        }
        $semente = 'data/midia/' . basename($valor);
        if (is_readable(PS_CORE_DIR . $semente)) {
            return plugins_url($semente, PS_CORE_DIR . 'portal-saberes-core.php');
        }
        return (string) apply_filters('portal_saberes/asset_url', $valor);
    }

    private function subtopicos(int $termId, string $caminho): array
    {
        $filhos = get_terms(['taxonomy' => 'area_saber', 'parent' => $termId, 'hide_empty' => false]);
        if (is_wp_error($filhos)) {
            return [];
        }
        return array_map(static fn($f) => ['titulo' => $f->name, 'caminho' => $caminho . '?sub=' . rawurlencode($f->slug)], $filhos);
    }
}
