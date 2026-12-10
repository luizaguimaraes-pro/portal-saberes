<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * Formato REAL de um arquivo, descoberto pelos primeiros bytes ("assinatura binária").
 * Nome, extensão e tipo informados pelo navegador não decidem nada: quem envia controla tudo isso.
 * Formatos que carregam código (SVG, HTML, ZIP genérico, executáveis, QuickTime, HEIC) não têm caso aqui
 * e, por isso, nunca são reconhecidos. Documentos de texto (DOCX, ODT, DOC) entram só depois da inspeção
 * própria (DocumentoOffice): DOCX e ODT são ZIP, reconhecidos pelo conteúdo do pacote, não pelos primeiros bytes.
 */
enum Formato: string
{
    case Jpeg = 'jpeg';
    case Png  = 'png';
    case Webp = 'webp';
    case Mp3  = 'mp3';
    case M4a  = 'm4a';
    case Wav  = 'wav';
    case Ogg  = 'ogg';
    case Mp4  = 'mp4';
    case Webm = 'webm';
    case Pdf  = 'pdf';
    case Docx = 'docx';
    case Odt  = 'odt';
    case Doc  = 'doc';

    /** Bytes lidos do início do arquivo para reconhecer o formato. */
    public const CABECA = 64;

    private const MARCAS_M4A = ['M4A ', 'M4B '];
    private const MARCAS_MP4 = ['isom', 'iso2', 'iso4', 'iso5', 'iso6', 'mp41', 'mp42', 'avc1', 'M4V ', 'dash', 'mmp4', 'MSNV'];

    public function tipo(): TipoArquivo
    {
        return match ($this) {
            self::Jpeg, self::Png, self::Webp => TipoArquivo::Imagem,
            self::Mp3, self::M4a, self::Wav, self::Ogg => TipoArquivo::Audio,
            self::Mp4, self::Webm => TipoArquivo::Video,
            self::Pdf => TipoArquivo::Pdf,
            self::Docx, self::Odt, self::Doc => TipoArquivo::Documento,
        };
    }

    public function mime(): string
    {
        return match ($this) {
            self::Jpeg => 'image/jpeg',
            self::Png  => 'image/png',
            self::Webp => 'image/webp',
            self::Mp3  => 'audio/mpeg',
            self::M4a  => 'audio/mp4',
            self::Wav  => 'audio/wav',
            self::Ogg  => 'audio/ogg',
            self::Mp4  => 'video/mp4',
            self::Webm => 'video/webm',
            self::Pdf  => 'application/pdf',
            self::Docx => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            self::Odt  => 'application/vnd.oasis.opendocument.text',
            self::Doc  => 'application/msword',
        };
    }

    /** @return list<string> extensões aceitas; a primeira é a que o arquivo recebe no acervo. */
    public function extensoes(): array
    {
        return match ($this) {
            self::Jpeg => ['jpg', 'jpeg'],
            self::Png  => ['png'],
            self::Webp => ['webp'],
            self::Mp3  => ['mp3'],
            self::M4a  => ['m4a'],
            self::Wav  => ['wav'],
            self::Ogg  => ['ogg', 'oga', 'opus'],
            self::Mp4  => ['mp4', 'm4v'],
            self::Webm => ['webm'],
            self::Pdf  => ['pdf'],
            self::Docx => ['docx'],
            self::Odt  => ['odt'],
            self::Doc  => ['doc'],
        };
    }

    public function extensao(): string
    {
        return $this->extensoes()[0];
    }

    /** @return list<string> todas as extensões aceitas no envio (para o campo de arquivo e a dica). */
    public static function todasExtensoes(): array
    {
        return array_merge(...array_map(static fn(self $f): array => $f->extensoes(), self::cases()));
    }

    public static function detectar(string $cabeca): ?self
    {
        $b = static fn(int $i): int => isset($cabeca[$i]) ? ord($cabeca[$i]) : -1;
        return match (true) {
            str_starts_with($cabeca, "\xFF\xD8\xFF") => self::Jpeg,
            str_starts_with($cabeca, "\x89PNG\r\n\x1A\n") => self::Png,
            str_starts_with($cabeca, 'RIFF') && substr($cabeca, 8, 4) === 'WEBP' => self::Webp,
            str_starts_with($cabeca, 'RIFF') && substr($cabeca, 8, 4) === 'WAVE' => self::Wav,
            str_starts_with($cabeca, 'OggS') && self::oggDeAudio($cabeca) => self::Ogg,
            substr($cabeca, 4, 4) === 'ftyp' && in_array(substr($cabeca, 8, 4), self::MARCAS_M4A, true) => self::M4a,
            substr($cabeca, 4, 4) === 'ftyp' && in_array(substr($cabeca, 8, 4), self::MARCAS_MP4, true) => self::Mp4,
            str_starts_with($cabeca, "\x1A\x45\xDF\xA3") && str_contains($cabeca, 'webm') => self::Webm,
            (bool) preg_match('/^%PDF-(1\.[0-7]|2\.0)/', $cabeca) => self::Pdf,
            str_starts_with($cabeca, 'ID3') => self::Mp3,
            // Documento OLE (Word 97-2003). Outros OLE (planilha, instalador .msi) caem na inspeção, que exige WordDocument
            str_starts_with($cabeca, DocumentoOffice::OLE) => self::Doc,
            // Quadro MP3 sem etiqueta: sincronismo de 11 bits, camada III, versão válida
            $b(0) === 0xFF && ($b(1) & 0xE0) === 0xE0 && (($b(1) >> 1) & 3) === 1 && (($b(1) >> 3) & 3) !== 1 => self::Mp3,
            default => null,
        };
    }

    /** OGG também carrega vídeo (Theora): só aceita os codecs de áudio. */
    private static function oggDeAudio(string $cabeca): bool
    {
        return str_contains($cabeca, "\x01vorbis") || str_contains($cabeca, 'OpusHead') || str_contains($cabeca, "\x7FFLAC");
    }
}
