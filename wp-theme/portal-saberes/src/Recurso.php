<?php
declare(strict_types=1);

namespace PortalSaberesTema;

/**
 * Endereço de um arquivo do tema com a versão pela data de modificação:
 * o navegador guarda em cache e busca de novo só quando o arquivo muda.
 */
final class Recurso
{
    public static function url(string $arquivo): string
    {
        $caminho = get_theme_file_path($arquivo);
        $versao = is_file($caminho) ? (string) filemtime($caminho) : '';
        return add_query_arg('v', $versao, get_theme_file_uri($arquivo));
    }
}
