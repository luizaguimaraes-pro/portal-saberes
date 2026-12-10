<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

use PortalSaberes\Domain\Ajuda\ComoFazer;
use PortalSaberes\Infrastructure\Config;

/**
 * Botão "Como fazer" de uma tela (painel ou site). Sem vídeo escolhido pela rede, não aparece.
 * O vídeo só é carregado ao abrir (assets/js/como-fazer.js), do youtube-nocookie (permitido na CSP).
 */
final class BotaoComoFazer
{
    public static function html(string $tela): string
    {
        $id = ComoFazer::videoDe(Config::ajuda(), $tela);
        if ($id === '') {
            return '';
        }
        return sprintf('<button type="button" class="ps-como-fazer" data-como-fazer="%s" data-titulo="%s" aria-haspopup="dialog">'
            . '<svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="8"/><path d="M8.5 7v6l5-3z"/></svg><span>%s</span></button>',
            esc_attr($id), esc_attr(ComoFazer::telas()[$tela][0]), esc_html__('Como fazer', 'portal-saberes-core'));
    }
}
