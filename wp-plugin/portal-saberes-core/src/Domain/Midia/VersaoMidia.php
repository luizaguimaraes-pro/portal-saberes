<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;

/**
 * Versões de uma mídia do acervo. O original (sem metadados, sem perder qualidade) é o que se baixa;
 * as outras são para ver na tela e podem ser refeitas a qualquer momento a partir dele.
 * Cada versão é um arquivo irmão do original: "<nome><sufixo>.<extensão>".
 */
enum VersaoMidia: string
{
    case Original = 'original';
    case Web = 'web';
    case Miniatura = 'miniatura';
    case Capa = 'capa';

    /** Versões que cada tipo ganha (as que faltam fazem a mídia ficar "não pronta"). */
    public static function de(TipoArquivo $tipo): array
    {
        return match ($tipo) {
            TipoArquivo::Imagem => [self::Original, self::Web, self::Miniatura],
            TipoArquivo::Video => [self::Original, self::Web, self::Capa],
            default => [],
        };
    }

    /** Nome do arquivo da versão a partir do nome do original. */
    public function nome(string $original, TipoArquivo $tipo): string
    {
        if ($this === self::Original) {
            return $original;
        }
        $base = pathinfo($original, PATHINFO_FILENAME);
        return $base . '-' . $this->value . '.' . $this->extensao($tipo);
    }

    public function extensao(TipoArquivo $tipo): string
    {
        return match ([$this, $tipo]) {
            [self::Web, TipoArquivo::Video] => 'mp4',
            [self::Capa, TipoArquivo::Video] => 'jpg',
            default => 'webp',
        };
    }

    public function mime(TipoArquivo $tipo): string
    {
        return match ($this->extensao($tipo)) {
            'mp4' => 'video/mp4',
            'jpg' => 'image/jpeg',
            default => 'image/webp',
        };
    }
}
