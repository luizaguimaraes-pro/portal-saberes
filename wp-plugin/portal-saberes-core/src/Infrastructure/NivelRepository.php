<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\NivelAcesso;

/**
 * Lê e grava o nível de acesso dos conteúdos protegidos.
 * Invariante: todo conteúdo protegido tem o meta gravado (garantir() no insert + preencherFaltantes() no setup).
 * Isso deixa o filtro das consultas simples e seguro.
 */
final class NivelRepository
{
    /** @return array<string,NivelAcesso> post type => nível padrão */
    public function tipos(): array
    {
        $tipos = [];
        foreach (Config::acesso()['tipos'] as $tipo => $nivel) {
            $tipos[(string) $tipo] = NivelAcesso::deEntrada($nivel, NivelAcesso::Povo); // config errada fecha, não abre
        }
        return $tipos;
    }

    public function protegido(string $postType): bool
    {
        return isset($this->tipos()[$postType]);
    }

    public function padrao(string $postType): NivelAcesso
    {
        return $this->tipos()[$postType] ?? NivelAcesso::Publico;
    }

    public function de(\WP_Post $post): NivelAcesso
    {
        return NivelAcesso::deEntrada(get_post_meta($post->ID, NivelAcesso::META, true), $this->padrao($post->post_type));
    }

    public function gravar(int $postId, NivelAcesso $nivel): void
    {
        $antes = (string) get_post_meta($postId, NivelAcesso::META, true);
        update_post_meta($postId, NivelAcesso::META, $nivel->value);
        if ($antes !== $nivel->value) {
            do_action('portal_saberes/nivel_alterado', $postId, $nivel); // ex.: mídia muda de pasta
        }
    }

    /** Conteúdo criado por qualquer caminho (painel, REST, importação) nasce com o nível padrão do tipo. */
    public function garantir(int $postId, \WP_Post $post): void
    {
        if ($this->protegido($post->post_type) && !metadata_exists('post', $postId, NivelAcesso::META)) {
            add_post_meta($postId, NivelAcesso::META, $this->padrao($post->post_type)->value, true);
        }
    }

    /** Conteúdo antigo, de antes do controle de acesso. */
    public function preencherFaltantes(): int
    {
        $n = 0;
        foreach ($this->tipos() as $tipo => $padrao) {
            $ids = get_posts([
                'post_type' => $tipo, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
                'suppress_filters' => true, 'ps_sem_filtro_acesso' => true,
                'meta_query' => [['key' => NivelAcesso::META, 'compare' => 'NOT EXISTS']],
            ]);
            foreach ($ids as $id) {
                add_post_meta((int) $id, NivelAcesso::META, $padrao->value, true);
                $n++;
            }
        }
        return $n;
    }
}
