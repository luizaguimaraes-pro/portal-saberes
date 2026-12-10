<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\Midia\PreparoMidia;
use PortalSaberes\Domain\Midia\VersaoMidia;
use PortalSaberes\Infrastructure\ImagemSegura;

/**
 * Imagem: o original perde só os metadados (GPS, câmera, datas), sem recodificar: o exiftool reescreve
 * os blocos de metadados e deixa os pixels como vieram (mantém a orientação e o perfil de cor).
 * Web (até 2560 px) e miniatura (480 px) são recodificadas em WebP: o que aparece na tela nunca é o
 * arquivo enviado, então nada escondido nele chega ao navegador.
 */
final class PreparoImagem implements PreparoMidia
{
    private const WEB = [2560, 82];
    private const MINIATURA = [480, 75];

    public function __construct(private ExecucaoSegura $exec) {}

    public function tipo(): TipoArquivo
    {
        return TipoArquivo::Imagem;
    }

    public function preparar(string $original, string $pastaTemporaria, callable $vivo): array
    {
        $limpo = $pastaTemporaria . '/original.' . strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $this->exec->rodar(['exiftool', '-q', '-q', '-all=', '--icc_profile:all', '-tagsfromfile', '@', '-Orientation', '-o', $limpo, $original], 180, $vivo);
        $saida = [VersaoMidia::Original->value => $limpo];
        foreach ([[VersaoMidia::Web, self::WEB], [VersaoMidia::Miniatura, self::MINIATURA]] as [$versao, [$lado, $qualidade]]) {
            $destino = $pastaTemporaria . '/' . $versao->value . '.webp';
            $this->reduzir($limpo, $destino, $lado, $qualidade);
            $saida[$versao->value] = $destino;
            $vivo();
        }
        return $saida;
    }

    private function reduzir(string $origem, string $destino, int $lado, int $qualidade): void
    {
        $im = new \Imagick();
        try {
            // Limites contra imagem feita para estourar memória ou travar a decodificação
            $im->setResourceLimit(\Imagick::RESOURCETYPE_MEMORY, 1024 * 1048576);
            $im->setResourceLimit(\Imagick::RESOURCETYPE_AREA, ImagemSegura::MAX_PIXELS);
            $im->setResourceLimit(\Imagick::RESOURCETYPE_TIME, 120);
            $im->pingImage($origem);
            if ($im->getImageWidth() > ImagemSegura::MAX_LADO || $im->getImageHeight() > ImagemSegura::MAX_LADO) {
                throw new \RuntimeException('Imagem grande demais.');
            }
            $im->clear();
            $im->readImage($origem . '[0]'); // só o primeiro quadro (GIF animado vira imagem parada)
            $this->endireitar($im);
            if ($im->getImageColorspace() === \Imagick::COLORSPACE_CMYK) {
                $im->transformImageColorspace(\Imagick::COLORSPACE_SRGB);
            }
            if (max($im->getImageWidth(), $im->getImageHeight()) > $lado) {
                $im->resizeImage($lado, $lado, \Imagick::FILTER_LANCZOS, 1, true);
            }
            $im->stripImage();
            $im->setImageFormat('webp');
            $im->setImageCompressionQuality($qualidade);
            if (!$im->writeImage($destino) || !is_file($destino)) {
                throw new \RuntimeException('A versão da imagem não foi gravada.');
            }
        } catch (\ImagickException $e) {
            throw new \RuntimeException('A imagem não pôde ser lida: ' . $e->getMessage(), 0, $e);
        } finally {
            $im->clear();
        }
    }

    /** Aplica a orientação da câmera nos pixels (a versão web vai sem metadados). */
    private function endireitar(\Imagick $im): void
    {
        match ($im->getImageOrientation()) {
            \Imagick::ORIENTATION_TOPRIGHT => $im->flopImage(),
            \Imagick::ORIENTATION_BOTTOMRIGHT => $im->rotateImage('none', 180),
            \Imagick::ORIENTATION_BOTTOMLEFT => $im->flipImage(),
            \Imagick::ORIENTATION_LEFTTOP => $im->transposeImage(),
            \Imagick::ORIENTATION_RIGHTTOP => $im->rotateImage('none', 90),
            \Imagick::ORIENTATION_RIGHTBOTTOM => $im->transverseImage(),
            \Imagick::ORIENTATION_LEFTBOTTOM => $im->rotateImage('none', -90),
            default => null,
        };
        $im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
    }
}
