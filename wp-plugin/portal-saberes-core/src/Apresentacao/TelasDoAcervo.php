<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

/**
 * Quais telas do painel são "do acervo" (ganham o visual do portal e a blindagem):
 * listagem, criação e edição dos nossos conteúdos, suas áreas, e as páginas Formulários, Pedidos, Povo deste site e, na rede, Vozes do Tempo.
 */
final class TelasDoAcervo
{
    public const TIPOS = ['saber', 'memoria_raiz', 'pergunta'];
    public const TAXONOMIAS = ['area_saber'];
    public const PAGINAS = ['toplevel_page_ps-formularios', 'toplevel_page_ps-pedidos', 'toplevel_page_ps-pessoas', 'admin_page_ps-editor', 'admin_page_ps-area', 'settings_page_ps-povo', 'toplevel_page_ps-rede-network'];
    /** Subpáginas: o começo do id vem do título do menu-pai (muda se o menu for renomeado), então vale o final. */
    public const SUBPAGINAS = ['_page_ps-registro-network'];

    public function atual(): bool
    {
        $tela = function_exists('get_current_screen') ? get_current_screen() : null;
        return $tela !== null && $this->eh($tela->id, (string) $tela->post_type, (string) $tela->taxonomy);
    }

    /** Tela de edição de conteúdo (editor de blocos). */
    public function editor(): bool
    {
        $tela = function_exists('get_current_screen') ? get_current_screen() : null;
        return $tela !== null && $tela->base === 'post' && in_array($tela->post_type, self::TIPOS, true);
    }

    public function eh(string $id, string $tipo, string $taxonomia): bool
    {
        return in_array($tipo, self::TIPOS, true) || in_array($taxonomia, self::TAXONOMIAS, true) || in_array($id, self::PAGINAS, true)
            || array_filter(self::SUBPAGINAS, static fn(string $fim): bool => str_ends_with($id, $fim)) !== [];
    }
}
