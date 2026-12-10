<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/** Famílias de arquivo aceitas no envio ao acervo, com o limite de tamanho de cada uma. */
enum TipoArquivo: string
{
    case Imagem = 'imagem';
    case Audio  = 'audio';
    case Video  = 'video';
    case Pdf    = 'pdf';
    case Documento = 'documento';

    private const MB = 1024 * 1024;

    public function maxBytes(): int
    {
        return match ($this) {
            self::Imagem => 25 * self::MB,
            self::Audio  => 200 * self::MB,
            self::Video  => 1024 * self::MB,
            self::Pdf    => 50 * self::MB,
            self::Documento => 50 * self::MB,
        };
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Imagem => 'imagem',
            self::Audio  => 'áudio',
            self::Video  => 'vídeo',
            self::Pdf    => 'documento PDF',
            self::Documento => 'documento de texto',
        };
    }

    /** O maior limite entre os tipos: teto para quem ainda não sabemos o tipo (início do envio). */
    public static function maiorLimite(): int
    {
        return max(array_map(static fn(self $t): int => $t->maxBytes(), self::cases()));
    }
}
