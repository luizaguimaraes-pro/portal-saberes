<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Domain\Arquivo\TipoArquivo;

/**
 * Recodifica imagens: abre os pixels e grava um arquivo novo, do zero.
 * Tudo que não é pixel some: código escondido em metadados ou depois do fim, perfis, e os dados
 * de localização (GPS) da foto, que exporiam onde a pessoa ou a aldeia está.
 * Antes de abrir, recusa imagens gigantes feitas para estourar a memória ("bomba de descompressão").
 * Usa GD de propósito: o Imagick do WordPress preserva parte dos metadados ao salvar.
 */
final class ImagemSegura
{
    public const MAX_LADO = 12000;
    public const MAX_PIXELS = 60_000_000;

    /** '' = ok (o arquivo em $caminho foi substituído pela versão recodificada); senão, o motivo. */
    public function recodificar(string $caminho, Formato $formato): string
    {
        if ($formato->tipo() !== TipoArquivo::Imagem) {
            return '';
        }
        $info = @getimagesize($caminho);
        if (!$info || $info[0] < 1 || $info[1] < 1) {
            return 'A imagem não pôde ser lida.';
        }
        if ($info[0] > self::MAX_LADO || $info[1] > self::MAX_LADO || $info[0] * $info[1] > self::MAX_PIXELS) {
            return sprintf('A imagem é grande demais (%d × %d pixels). O limite é %d pixels de lado.', $info[0], $info[1], self::MAX_LADO);
        }
        $soGd = static fn(): array => ['WP_Image_Editor_GD'];
        add_filter('wp_image_editors', $soGd, 999);
        try {
            $editor = wp_get_image_editor($caminho, ['mime_type' => $formato->mime()]);
            if (is_wp_error($editor)) {
                return 'A imagem não pôde ser aberta.';
            }
            $editor->maybe_exif_rotate(); // corrige a orientação antes de descartar os metadados
            $editor->set_quality(90);
            $novo = $caminho . '.novo.' . $formato->extensao();
            $salvo = $editor->save($novo, $formato->mime());
            if (is_wp_error($salvo) || !is_file($salvo['path'])) {
                return 'A imagem não pôde ser preparada.';
            }
            return rename($salvo['path'], $caminho) ? '' : 'A imagem não pôde ser preparada.';
        } finally {
            remove_filter('wp_image_editors', $soGd, 999);
        }
    }
}
