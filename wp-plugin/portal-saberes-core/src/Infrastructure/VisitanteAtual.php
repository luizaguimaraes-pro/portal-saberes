<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Visitante;

/** Traduz o usuário do WordPress (no site atual da rede) para o Visitante do domínio. */
final class VisitanteAtual
{
    private ?Visitante $cache = null;
    private int $cacheDe = -1;

    public function obter(): Visitante
    {
        $usuario = wp_get_current_user();
        $chave = (int) $usuario->ID * 100000 + (int) get_current_blog_id(); // muda se trocar de usuário ou de site
        if ($this->cache && $this->cacheDe === $chave) {
            return $this->cache;
        }
        $this->cacheDe = $chave;
        if (!$usuario->exists()) {
            return $this->cache = Visitante::anonimo();
        }
        return $this->cache = new Visitante(
            logado: true,
            membroDoPovo: is_user_member_of_blog($usuario->ID),
            professor: in_array(Config::acesso()['papel_professor'], (array) $usuario->roles, true),
            curador: is_super_admin($usuario->ID) || user_can($usuario, 'edit_others_posts'),
        );
    }
}
