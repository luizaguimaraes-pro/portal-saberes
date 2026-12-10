<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Domain\Arquivo\TipoArquivo;

/**
 * Confere a imagem antes de aprovar: o cabeçalho é legível e ela não é gigante (imagem feita para estourar
 * a memória, "bomba de descompressão"). Não regrava mais o arquivo: o original é guardado sem perder
 * qualidade e sem metadados (GPS, câmera) pelo trabalhador isolado de mídia (PreparoImagem), e o que
 * aparece na tela é sempre a versão web recodificada lá.
 */
final class ImagemSegura
{
    public const MAX_LADO = 12000;
    public const MAX_PIXELS = 60_000_000;

    /** '' = ok; senão, o motivo da recusa. */
    public function conferir(string $caminho, Formato $formato): string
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
        return '';
    }
}
