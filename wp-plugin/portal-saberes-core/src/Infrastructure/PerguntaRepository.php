<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/** Perguntas frequentes (CPT pergunta), na ordem do campo "Ordem". */
final class PerguntaRepository
{
    /** @return list<array{pergunta:string,resposta:string}> */
    public function todas(): array
    {
        $posts = get_posts(['post_type' => 'pergunta', 'post_status' => 'publish', 'numberposts' => 30, 'orderby' => 'menu_order', 'order' => 'ASC']);
        return array_map(static fn($p) => ['pergunta' => get_the_title($p), 'resposta' => $p->post_content], $posts);
    }
}
