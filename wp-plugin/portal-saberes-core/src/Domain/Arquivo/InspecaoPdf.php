<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * PDF é o formato mais usado para levar malware em documento. Recusa:
 *  - JavaScript e ações que abrem programas, enviam dados ou buscam outros arquivos;
 *  - arquivos embutidos, mídia ativa (Flash/RichMedia) e formulários XFA;
 *  - PDF criptografado (não dá para inspecionar o que está dentro).
 * Técnicas de disfarce cobertas: nomes com escape hexadecimal (/J#61vaScript = /JavaScript)
 * e objetos guardados em fluxos comprimidos (FlateDecode), que são descomprimidos e lidos também,
 * com teto de tamanho (um "PDF bomba" que descomprime para gigabytes é recusado).
 * Links comuns (/URI) e destino ao abrir (/OpenAction com página) continuam permitidos.
 */
final class InspecaoPdf
{
    private const PROIBIDOS = '~/(JavaScript|JS|Launch|EmbeddedFiles?|RichMedia|XFA|SubmitForm|ImportData|GoToR|GoToE|Encrypt)(?![A-Za-z0-9])~';
    private const TETO_FLUXO = 20 * 1024 * 1024;
    private const TETO_TOTAL = 200 * 1024 * 1024;

    public static function verificar(string $caminho): string
    {
        $pdf = (string) file_get_contents($caminho);
        if (!preg_match('/^%PDF-(1\.[0-7]|2\.0)/', $pdf) || !str_contains(substr(rtrim($pdf), -1024), '%%EOF')) {
            return 'O PDF está incompleto ou corrompido.';
        }
        if ($motivo = self::procurar($pdf)) {
            return $motivo;
        }
        $total = 0;
        $pos = 0;
        while (($ini = strpos($pdf, 'stream', $pos)) !== false) {
            $pos = $ini + 6;
            if (substr($pdf, $ini - 3, 3) === 'end') {
                continue; // é o "endstream" de um fluxo anterior
            }
            $dados = self::fluxo($pdf, $pos);
            $dicionario = self::normalizar(substr($pdf, max(0, $ini - 512), 512));
            if ($dados === null || !str_contains($dicionario, '/FlateDecode')) {
                continue;
            }
            [$aberto, $inteiro] = self::descomprimir($dados, min(self::TETO_FLUXO, self::TETO_TOTAL - $total));
            if ($aberto === null) {
                return 'O PDF tem conteúdo comprimido de tamanho exagerado (técnica de "PDF bomba").';
            }
            // Fluxo de objetos que não abre por inteiro: é onde se esconde script; sem ler, não aceita
            if (!$inteiro && str_contains($dicionario, '/ObjStm')) {
                return 'O PDF tem objetos comprimidos que não puderam ser examinados. Gere o PDF de novo.';
            }
            $total += strlen($aberto);
            if ($motivo = self::procurar($aberto)) {
                return $motivo;
            }
        }
        return '';
    }

    /**
     * Descomprime aos poucos, contando o tamanho a cada pedaço (o teto vale durante, não depois).
     * @return array{0:?string,1:bool} [conteúdo (null = passou do teto), abriu por inteiro?]
     */
    private static function descomprimir(string $dados, int $teto): array
    {
        $ctx = @inflate_init(ZLIB_ENCODING_DEFLATE);
        if ($ctx === false) {
            return ['', false];
        }
        $saida = '';
        foreach (str_split($dados, 8192) ?: [] as $pedaco) {
            $parte = @inflate_add($ctx, $pedaco, ZLIB_SYNC_FLUSH);
            if ($parte === false) {
                return [$saida, false]; // fluxo danificado: examina o que abriu
            }
            $saida .= $parte;
            if (strlen($saida) > $teto) {
                return [null, false];
            }
            if (inflate_get_status($ctx) === ZLIB_STREAM_END) {
                return [$saida, true];
            }
        }
        return [$saida, false];
    }

    private static function procurar(string $texto): string
    {
        if (!preg_match(self::PROIBIDOS, self::normalizar($texto), $m)) {
            return '';
        }
        return $m[1] === 'Encrypt'
            ? 'O PDF está protegido por senha ou criptografado e não pode ser examinado. Envie uma cópia sem proteção.'
            : 'O PDF contém conteúdo ativo (' . $m[1] . '), que pode executar ações no computador de quem abre. Gere o PDF de novo sem scripts nem anexos.';
    }

    /** Desfaz o escape hexadecimal dentro de nomes PDF: /J#61vaScript vira /JavaScript. */
    private static function normalizar(string $texto): string
    {
        if (!str_contains($texto, '#')) {
            return $texto;
        }
        return (string) preg_replace_callback(
            '~/[^\s/<>\[\]()\{\}%]+~',
            static fn(array $m): string => (string) preg_replace_callback('/#([0-9A-Fa-f]{2})/', static fn(array $h): string => chr((int) hexdec($h[1])), $m[0]),
            $texto,
        );
    }

    /** Bytes entre "stream" e "endstream". */
    private static function fluxo(string $pdf, int &$pos): ?string
    {
        $inicio = $pos + ((substr($pdf, $pos, 2) === "\r\n") ? 2 : 1);
        $fim = strpos($pdf, 'endstream', $inicio);
        if ($fim === false) {
            return null;
        }
        $pos = $fim + 9;
        // Sem aparar o fim: num binário comprimido, \r e \n finais podem ser dados (o descompressor para sozinho no fim)
        return substr($pdf, $inicio, $fim - $inicio);
    }
}
