<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\MidiaSaber;
use PortalSaberes\Domain\YouTubeId;
use PortalSaberes\Domain\Paginacao;
use WP_Query;

/** Model/Repository: único lugar que consulta saberes publicados. Views recebem arrays prontos. */
final class SaberRepository
{
    /** @return list<array<string,string>> */
    /** Mais novos primeiro; mesma data, maior id primeiro (ordem estável para a paginação). */
    private const ORDEM = ['date' => 'DESC', 'ID' => 'DESC'];

    public function publicadosPorArea(string $area, int $limite = 40, ?\WP_Post $previa = null): array
    {
        return $this->paginaDaArea($area, new Paginacao(1, $limite, 0), $previa)['itens'];
    }

    /**
     * Uma página dos saberes publicados da área. A prévia (rascunho de quem pode editar) entra só na primeira página.
     * @return array{itens:list<array>,paginacao:Paginacao}
     */
    public function paginaDaArea(string $area, Paginacao $pedido, ?\WP_Post $previa = null): array
    {
        $query = new WP_Query([
            'post_type' => 'saber',
            'post_status' => 'publish',
            'posts_per_page' => $pedido->porPagina,
            'offset' => $pedido->deslocamento(),
            'orderby' => self::ORDEM,
            'tax_query' => [['taxonomy' => 'area_saber', 'field' => 'slug', 'terms' => $area]],
        ]);
        $itens = [];
        if ($previa && $previa->post_status !== 'publish' && $pedido->pagina === 1) {
            $itens[] = ['previa' => '1'] + $this->paraArray($previa);
        }
        foreach ($query->posts as $post) {
            $itens[] = $this->paraArray($post) + ($previa && $previa->ID === $post->ID ? ['previa' => '1'] : []);
        }
        return ['itens' => $itens, 'paginacao' => new Paginacao($pedido->pagina, $pedido->porPagina, (int) $query->found_posts)];
    }

    /** Quantos saberes publicados da área vêm antes deste na lista (mesma ordem e mesmo filtro de acesso). */
    public function posicaoNaArea(\WP_Post $post, string $area): int
    {
        $base = ['post_type' => 'saber', 'post_status' => 'publish', 'fields' => 'ids',
            'tax_query' => [['taxonomy' => 'area_saber', 'field' => 'slug', 'terms' => $area]]];
        // Mais novos: só a contagem (uma consulta, sem trazer os posts)
        $novos = new WP_Query($base + ['posts_per_page' => 1, 'date_query' => [['column' => 'post_date', 'after' => $post->post_date, 'inclusive' => false]]]);
        // Mesma data e id maior: empate, desfeito pelo id como na lista
        $mesmaData = (new WP_Query($base + ['posts_per_page' => -1, 'no_found_rows' => true,
            'date_query' => [['column' => 'post_date', 'after' => $post->post_date, 'before' => $post->post_date, 'inclusive' => true]]]))->posts;
        return (int) $novos->found_posts + count(array_filter($mesmaData, static fn($id): bool => (int) $id > $post->ID));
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
            'midias'    => \PortalSaberes\Midia\MidiasDoConteudo::listar($id), // todas: o card abre o visor
            'linksMidia' => \PortalSaberes\Midia\MidiasDoConteudo::urlLinks($id),
        ];
    }
}
