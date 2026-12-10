<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;


/**
 * Painéis da pintura prontos para o front-end.
 * Lê o CPT "painel_cena" (um post por ponto da pintura).
 */
final class PainelRepository
{
    public const META = '_ps_painel';
    public const CHAVE = '_ps_chave';

    /** @param array<string,string> $fotosPorArea slug da área => URL da capa */
    public function __construct(private array $fotosPorArea, private string $home) {}

    /** @return array<string,array<string,mixed>> chave do ponto => painel (só os existentes no site) */
    public function todos(): array
    {
        $saida = [];
        $posts = get_posts(['post_type' => 'painel_cena', 'post_status' => 'publish', 'numberposts' => 20]);
        foreach ($posts as $post) {
            $chave = (string) get_post_meta($post->ID, self::CHAVE, true);
            $p = get_post_meta($post->ID, self::META, true);
            if ($chave === '' || !is_array($p)) {
                continue;
            }
            $saida[$chave] = [
                'titulo'    => get_the_title($post),
                'subtitulo' => (string) ($p['subtitulo'] ?? ''),
                'texto'     => (string) ($p['texto'] ?? ''),
                'chamada'   => (string) ($p['chamada'] ?? ''),
                'itens'     => $this->itens($p['itens'] ?? []),
            ];
        }
        return $saida;
    }

    private function itens(array $itens): array
    {
        $saida = [];
        $retratos = 0;
        foreach ($itens as $it) {
            if (trim((string) ($it['nome'] ?? '')) === '') {
                continue;
            }
            $link = (string) ($it['link'] ?? '');
            $modo = $it['modo'] ?? 'area';
            $foto = match ($modo) {
                'propria' => AreaRepository::url((string) ($it['imagem'] ?? '')),
                'retrato' => '',
                default   => $this->fotoDaArea($link),
            };
            $saida[] = [
                'nome'    => (string) $it['nome'],
                'href'    => $this->absoluto($link),
                'foto'    => $foto,
                // Sem foto: retrato desenhado, alternando feminino/masculino como no original
                'retrato' => $foto === '' ? (($retratos++ % 2) ? 'masculino' : 'feminino') : '',
            ];
        }
        return $saida;
    }

    private function fotoDaArea(string $link): string
    {
        return preg_match('#saberes/([a-z0-9-]+)#', $link, $m) ? ($this->fotosPorArea[$m[1]] ?? '') : '';
    }

    private function absoluto(string $link): string
    {
        if ($link === '' || preg_match('#^(https?:)?//|^\#|^mailto:#', $link)) {
            return $link;
        }
        return $this->home . ltrim($link, '/');
    }
}
