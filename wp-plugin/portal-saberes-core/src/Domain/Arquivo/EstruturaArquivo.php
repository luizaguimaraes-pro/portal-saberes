<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * Percorre a estrutura interna do formato até o último byte.
 * Técnica comum do atacante: um arquivo válido no começo (passa na assinatura) com outra coisa
 * colada no fim ou entre blocos ("poliglota": imagem que também é PHP, vídeo que também é ZIP).
 * Aqui cada bloco precisa ter tamanho coerente e o último precisa terminar exatamente no fim do arquivo.
 * JPEG não é percorrido: imagens são recodificadas depois (ImagemSegura), o que descarta o que sobrar.
 * Retorna '' se a estrutura está íntegra, ou o motivo da recusa.
 */
final class EstruturaArquivo
{
    private const LIMITE_BLOCOS = 2_000_000; // proteção contra laço infinito em arquivo forjado

    public static function verificar(string $caminho, Formato $formato): string
    {
        $tamanho = filesize($caminho);
        $f = fopen($caminho, 'rb');
        if ($f === false || $tamanho === false) {
            return 'Não foi possível ler o arquivo.';
        }
        try {
            return match ($formato) {
                Formato::Png  => self::png($f, $tamanho),
                Formato::Webp, Formato::Wav => self::riff($f, $tamanho),
                Formato::Mp4, Formato::M4a => self::mp4($f, $tamanho),
                Formato::Ogg  => self::ogg($f, $tamanho),
                Formato::Webm => self::webm($f, $tamanho),
                Formato::Mp3  => self::mp3($f, $tamanho),
                Formato::Jpeg, Formato::Pdf => '', // JPEG: recodificado; PDF: InspecaoPdf
                Formato::Docx, Formato::Odt, Formato::Doc => DocumentoOffice::verificar($caminho, $formato),
            };
        } finally {
            fclose($f);
        }
    }

    /** PNG: blocos [tamanho][tipo][dados][CRC]; CRC conferido; nada depois do IEND. */
    private static function png($f, int $tamanho): string
    {
        $pos = 8;
        for ($n = 0; $n < self::LIMITE_BLOCOS && $pos < $tamanho; $n++) {
            fseek($f, $pos);
            $cab = fread($f, 8);
            if (strlen($cab) < 8) {
                return self::corrompido();
            }
            $len = unpack('N', substr($cab, 0, 4))[1];
            $tipo = substr($cab, 4, 4);
            if (!preg_match('/^[A-Za-z]{4}$/', $tipo) || $len > 0x7FFFFFFF || $pos + 12 + $len > $tamanho) {
                return self::corrompido();
            }
            $dados = $len > 0 ? fread($f, $len) : '';
            $crc = unpack('N', (string) fread($f, 4))[1];
            if (crc32($tipo . $dados) !== $crc) {
                return self::corrompido();
            }
            $pos += 12 + $len;
            if ($tipo === 'IEND') {
                return $pos === $tamanho ? '' : self::sobra();
            }
        }
        return self::corrompido();
    }

    /** RIFF (WebP, WAV): o tamanho declarado no cabeçalho cobre o arquivo inteiro (WAV aceita 1 byte de alinhamento). */
    private static function riff($f, int $tamanho): string
    {
        $declarado = unpack('V', substr((string) fread($f, 8), 4, 4))[1] + 8;
        return ($declarado === $tamanho || $declarado + 1 === $tamanho) ? '' : self::sobra();
    }

    /** MP4/M4A: caixas de primeiro nível somam exatamente o arquivo; começa por ftyp e tem moov. */
    private static function mp4($f, int $tamanho): string
    {
        $pos = 0;
        $tipos = [];
        for ($n = 0; $n < self::LIMITE_BLOCOS && $pos < $tamanho; $n++) {
            fseek($f, $pos);
            $cab = fread($f, 16);
            if (strlen($cab) < 8) {
                return self::corrompido();
            }
            $len = unpack('N', substr($cab, 0, 4))[1];
            $tipo = substr($cab, 4, 4);
            // Depois de um vídeo completo (ftyp + moov), lixo no lugar da próxima caixa é dado colado
            $completo = ($tipos[0] ?? '') === 'ftyp' && in_array('moov', $tipos, true);
            if (!preg_match('/^[\x20-\x7E\xA9]{4}$/', $tipo)) {
                return $completo ? self::sobra() : self::corrompido();
            }
            if ($len === 1) { // tamanho em 64 bits
                if (strlen($cab) < 16) {
                    return self::corrompido();
                }
                $len = unpack('J', substr($cab, 8, 8))[1];
            } elseif ($len === 0) { // vai até o fim: só pode ser a última
                $len = $tamanho - $pos;
            }
            if ($len < 8 || $pos + $len > $tamanho) {
                return $completo ? self::sobra() : self::corrompido();
            }
            $tipos[] = $tipo;
            $pos += $len;
        }
        if ($pos !== $tamanho || ($tipos[0] ?? '') !== 'ftyp' || !in_array('moov', $tipos, true)) {
            return $pos !== $tamanho ? self::sobra() : self::corrompido();
        }
        return '';
    }

    /** OGG: páginas "OggS" encadeadas até o último byte. */
    private static function ogg($f, int $tamanho): string
    {
        $pos = 0;
        for ($n = 0; $n < self::LIMITE_BLOCOS && $pos < $tamanho; $n++) {
            fseek($f, $pos);
            $cab = fread($f, 27);
            if (strlen($cab) < 27 || !str_starts_with($cab, 'OggS') || $cab[4] !== "\0") {
                return $n > 0 ? self::sobra() : self::corrompido();
            }
            $segmentos = ord($cab[26]);
            $tabela = $segmentos > 0 ? (string) fread($f, $segmentos) : '';
            if (strlen($tabela) < $segmentos) {
                return self::corrompido();
            }
            $pos += 27 + $segmentos + array_sum(array_map('ord', str_split($tabela) ?: []));
        }
        return $pos === $tamanho ? '' : self::corrompido();
    }

    /** WebM: cabeçalho EBML seguido do Segment, que vai até o fim (ou tem tamanho "desconhecido", de transmissão). */
    private static function webm($f, int $tamanho): string
    {
        $dados = (string) fread($f, 4096);
        $p = 0;
        $id = self::ebmlId($dados, $p);
        $tam = self::ebmlTamanho($dados, $p);
        if ($id !== 0x1A45DFA3 || $tam === null || $tam[0] === -1) {
            return self::corrompido();
        }
        $p += $tam[0];
        $seg = self::ebmlId($dados, $p);
        $segTam = self::ebmlTamanho($dados, $p);
        if ($seg !== 0x18538067 || $segTam === null) {
            return self::corrompido();
        }
        if ($segTam[0] === -1) {
            return ''; // tamanho desconhecido: permitido pelo formato
        }
        return $p + $segTam[0] === $tamanho ? '' : self::sobra();
    }

    /** MP3: depois da etiqueta ID3v2 (se houver) precisa vir um quadro de áudio. */
    private static function mp3($f, int $tamanho): string
    {
        $cab = (string) fread($f, 10);
        $inicio = 0;
        if (str_starts_with($cab, 'ID3')) {
            $t = array_map('ord', str_split(substr($cab, 6, 4)));
            if (max($t) > 0x7F) {
                return self::corrompido();
            }
            $inicio = 10 + (($t[0] << 21) | ($t[1] << 14) | ($t[2] << 7) | $t[3]) + ((ord($cab[5]) & 0x10) ? 10 : 0);
        }
        if ($inicio >= $tamanho) {
            return self::corrompido();
        }
        fseek($f, $inicio);
        $trecho = (string) fread($f, 65536);
        $pulo = strspn($trecho, "\0"); // algumas ferramentas deixam zeros depois da etiqueta
        $q = substr($trecho, $pulo, 2);
        return strlen($q) === 2 && ord($q[0]) === 0xFF && (ord($q[1]) & 0xE0) === 0xE0 ? '' : self::corrompido();
    }

    private static function ebmlId(string $d, int &$p): ?int
    {
        $b = isset($d[$p]) ? ord($d[$p]) : 0;
        $n = match (true) { ($b & 0x80) > 0 => 1, ($b & 0x40) > 0 => 2, ($b & 0x20) > 0 => 3, ($b & 0x10) > 0 => 4, default => 0 };
        if ($n === 0 || $p + $n > strlen($d)) {
            return null;
        }
        $v = 0;
        for ($i = 0; $i < $n; $i++) {
            $v = ($v << 8) | ord($d[$p + $i]);
        }
        $p += $n;
        return $v;
    }

    /** @return array{0:int}|null tamanho; -1 = desconhecido */
    private static function ebmlTamanho(string $d, int &$p): ?array
    {
        $b = isset($d[$p]) ? ord($d[$p]) : 0;
        $n = 0;
        for ($m = 0x80; $m > 0 && ($b & $m) === 0; $m >>= 1) {
            $n++;
        }
        $n++;
        if ($b === 0 || $p + $n > strlen($d)) {
            return null;
        }
        $v = $b & ((0x80 >> ($n - 1)) - 1);
        $tudoUm = $v === ((0x80 >> ($n - 1)) - 1);
        for ($i = 1; $i < $n; $i++) {
            $byte = ord($d[$p + $i]);
            $tudoUm = $tudoUm && $byte === 0xFF;
            $v = ($v << 8) | $byte;
        }
        $p += $n;
        return [$tudoUm ? -1 : $v];
    }

    private static function corrompido(): string
    {
        return 'O arquivo está corrompido ou foi montado de forma irregular.';
    }

    private static function sobra(): string
    {
        return 'O arquivo tem dados escondidos depois do fim do conteúdo.';
    }
}
