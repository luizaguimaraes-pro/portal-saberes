<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\MidiaSaber;
use PortalSaberes\Domain\YouTubeId;
use WP_Query;

/** Model/Repository: único lugar que consulta saberes publicados. Views recebem arrays prontos. */
final class SaberRepository
{
    /** @return list<array<string,string>> */
    public function publicadosPorArea(string $area, int $limite = 40, ?\WP_Post $previa = null): array
    {
        $query = new WP_Query([
            'post_type' => 'saber',
            'post_status' => 'publish',
            'posts_per_page' => $limite,
            'no_found_rows' => true,
            'tax_query' => [['taxonomy' => 'area_saber', 'field' => 'slug', 'terms' => $area]],
        ]);

        $itens = [];
        // Prévia (rascunho/pendente de quem pode editar) vem primeiro, marcada; já publicado não repete
        if ($previa && $previa->post_status !== 'publish') {
            $itens[] = ['previa' => '1'] + $this->paraArray($previa);
        }
        foreach ($query->posts as $post) {
            $itens[] = $this->paraArray($post) + ($previa && $previa->ID === $post->ID ? ['previa' => '1'] : []);
        }
        return $itens;
    }

    private function paraArray(\WP_Post $post): array
    {
        $id = $post->ID;
        $resumo = $post->post_excerpt ?: wp_trim_words($post->post_content, 32);
        return [
            'ancora'    => \PortalSaberes\Http\EnderecoDoSaber::ancora($post),
            'titulo'    => get_the_title($post),
            'descricao' => wp_strip_all_tags($resumo),
            'tipo'      => get_post_meta($id, MidiaSaber::TIPO, true) ?: 'Acervo da comunidade',
            'thumb'     => get_the_post_thumbnail_url($id, 'large') ?: '',
            'youtubeId' => YouTubeId::from(get_post_meta($id, MidiaSaber::YOUTUBE, true)),
            'pdfUrl'    => get_post_meta($id, MidiaSaber::PDF, true) ?: '',
            'url'       => get_permalink($post),
        ];
    }
}
