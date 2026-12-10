<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

/**
 * Barra do editor de texto do painel: grupos (texto, listas, histórico), cada botão com dica, atalho
 * e ícone de traço (24×24, currentColor). Quem dá vida aos botões é assets/js/editor-texto.js.
 */
final class BarraEditorTexto
{
    private const ICONES = [
        'bold' => '<path d="M7 5h6.5a3.5 3.5 0 0 1 0 7H7zM7 12h7.5a3.5 3.5 0 0 1 0 7H7z" stroke-width="2.4"/>',
        'italic' => '<path d="M11 5h7M6 19h7M14.5 5l-5 14"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'removeFormat' => '<path d="M5 5h11M10.5 5 8 13"/><path d="m14 14 6 6m0-6-6 6"/>',
        'insertUnorderedList' => '<path d="M10 6h10M10 12h10M10 18h10"/><circle cx="5" cy="6" r="1.3" fill="currentColor" stroke="none"/><circle cx="5" cy="12" r="1.3" fill="currentColor" stroke="none"/><circle cx="5" cy="18" r="1.3" fill="currentColor" stroke="none"/>',
        'insertOrderedList' => '<path d="M11 6h9M11 12h9M11 18h9"/><path d="M4 4.5 5.5 4v5" stroke-width="1.6"/><path d="M4 14.2a1.3 1.3 0 0 1 2.4.7c0 1-2.4 1.6-2.4 3.1h2.6" stroke-width="1.6"/>',
        'undo' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'redo' => '<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>',
    ];

    /** Comandos que ficam “ligados” quando o trecho selecionado já tem o formato. */
    private const MARCAVEIS = ['bold', 'italic', 'insertUnorderedList', 'insertOrderedList'];

    /** @var array<string, list<array{0:string,1:string,2:string,3:string}>> grupo => [comando, rótulo, atalho visível, atalho para leitor de tela] */
    private const GRUPOS = [
        'Texto' => [['bold', 'Negrito', 'Ctrl+B', 'Control+B'], ['italic', 'Itálico', 'Ctrl+I', 'Control+I'], ['link', 'Link', 'Ctrl+K', 'Control+K'], ['removeFormat', 'Limpar formatação', '', '']],
        'Listas' => [['insertUnorderedList', 'Lista com marcadores', 'Ctrl+Shift+8', 'Control+Shift+8'], ['insertOrderedList', 'Lista numerada', 'Ctrl+Shift+7', 'Control+Shift+7']],
        'Histórico' => [['undo', 'Desfazer', 'Ctrl+Z', 'Control+Z'], ['redo', 'Refazer', 'Ctrl+Shift+Z', 'Control+Shift+Z']],
    ];

    public static function html(): string
    {
        $html = '';
        foreach (self::GRUPOS as $nome => $botoes) {
            $html .= sprintf('<span class="editor-grupo" role="group" aria-label="%s">', esc_attr($nome));
            foreach ($botoes as [$cmd, $rotulo, $atalho, $aria]) {
                $html .= sprintf('<button type="button" data-cmd="%s" aria-label="%s" data-dica="%s"%s%s%s><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg></button>',
                    esc_attr($cmd), esc_attr($rotulo), esc_attr($rotulo), $atalho !== '' ? ' data-atalho="' . esc_attr($atalho) . '"' : '',
                    $aria !== '' ? ' aria-keyshortcuts="' . esc_attr($aria) . '"' : '', in_array($cmd, self::MARCAVEIS, true) ? ' aria-pressed="false"' : '', self::ICONES[$cmd]);
            }
            $html .= '</span>';
        }
        return $html;
    }
}
