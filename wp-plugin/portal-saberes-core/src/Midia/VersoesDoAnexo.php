<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\Midia\VersaoMidia;
use PortalSaberes\Domain\Midia\VersoesMidia;

/**
 * Versões de um anexo do WordPress: guardadas no metadado META e com endereço próprio.
 * O endereço passa pelo filtro portal_saberes/url_arquivo (o armazenamento assina; sem ele, o da pasta de envios).
 */
final class VersoesDoAnexo
{
    public const META = '_ps_versoes';
    public const ERRO = '_ps_versoes_erro';
    /** Envio novo, ainda com os metadados de origem: fica só para quem edita até as versões ficarem prontas. */
    public const AGUARDANDO = '_ps_versoes_aguardando';

    public static function tipo(int $id): ?TipoArquivo
    {
        return TipoArquivo::doMime((string) get_post_mime_type($id));
    }

    /** Imagem ou vídeo: ganha original limpo e versões para a web. */
    public static function processavel(int $id): bool
    {
        $tipo = self::tipo($id);
        return $tipo !== null && VersaoMidia::de($tipo) !== [];
    }

    public static function ler(int $id): ?VersoesMidia
    {
        return VersoesMidia::daMeta(get_post_meta($id, self::META, true));
    }

    public static function gravar(int $id, VersoesMidia $v): void
    {
        update_post_meta($id, self::META, $v->paraMeta());
        delete_post_meta($id, self::ERRO);
        delete_post_meta($id, self::AGUARDANDO);
    }

    public static function prontas(int $id): bool
    {
        return (bool) self::ler($id)?->prontas();
    }

    /** Endereço de uma versão ('' se ela não existe); $baixar = o navegador salva com o nome do título. */
    public static function url(int $id, VersaoMidia $versao, bool $baixar = false): string
    {
        $arquivo = (string) get_post_meta($id, '_wp_attached_file', true);
        $nome = $versao === VersaoMidia::Original ? basename($arquivo) : self::ler($id)?->arquivo($versao);
        if (!$nome || $arquivo === '') {
            return '';
        }
        $pasta = dirname($arquivo);
        $local = wp_get_upload_dir()['baseurl'] . '/' . ($pasta === '.' ? '' : $pasta . '/') . rawurlencode($nome);
        $comoBaixar = $baixar ? (sanitize_file_name((string) get_the_title($id)) ?: 'arquivo') . '.' . pathinfo($nome, PATHINFO_EXTENSION) : null;
        return (string) apply_filters('portal_saberes/url_arquivo', $local, $id, $nome, $comoBaixar);
    }
}
