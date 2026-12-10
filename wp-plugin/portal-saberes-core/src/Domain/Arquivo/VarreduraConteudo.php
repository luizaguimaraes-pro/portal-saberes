<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * Procura, no arquivo inteiro, código que não tem por que estar numa mídia:
 * PHP e HTML ativo (o servidor ou o navegador executariam se o arquivo fosse servido como página)
 * e um ZIP colado no fim (o "poliglota" que vira .jar/.zip quando renomeado).
 * Lê em blocos com sobreposição, para não perder um trecho cortado entre dois blocos.
 * Padrões longos o bastante para não aparecerem por acaso no binário de um vídeo de 1 GB.
 */
final class VarreduraConteudo
{
    private const BLOCO = 1024 * 1024;
    private const SOBREPOSICAO = 64;

    /** Em qualquer formato. */
    private const CODIGO = '~<\?php[\s]|<script[\s>/]|<\?=\s*\$_|\beval\s*\(\s*(base64_decode|gzinflate|str_rot13)\s*\(~i';
    /** Também em documento e imagem (curtos e raros o bastante nesses formatos). */
    private const MARCACAO = '~<(html|iframe|object|embed|svg)[\s>]|javascript:~i';

    public static function verificar(string $caminho, Formato $formato): string
    {
        $f = fopen($caminho, 'rb');
        if ($f === false) {
            return 'Não foi possível ler o arquivo.';
        }
        $padroes = [self::CODIGO];
        if (in_array($formato->tipo(), [TipoArquivo::Pdf, TipoArquivo::Imagem], true)) {
            $padroes[] = self::MARCACAO;
        }
        try {
            $resto = '';
            while (!feof($f)) {
                $bloco = $resto . (string) fread($f, self::BLOCO);
                foreach ($padroes as $p) {
                    if (preg_match($p, $bloco)) {
                        return 'O arquivo contém código de programa escondido no conteúdo.';
                    }
                }
                $resto = substr($bloco, -self::SOBREPOSICAO);
            }
            // DOCX e ODT são ZIP por natureza: o pacote inteiro já foi conferido em DocumentoOffice
            if (in_array($formato, [Formato::Docx, Formato::Odt], true)) {
                return '';
            }
            // Fim de diretório ZIP nos últimos 64 KB: um ZIP colado depois da mídia
            $tamanho = (int) fstat($f)['size'];
            fseek($f, max(0, $tamanho - 65558));
            if (str_contains((string) fread($f, 65558), "PK\x05\x06")) {
                return 'O arquivo tem outro arquivo (ZIP) escondido dentro dele.';
            }
            return '';
        } finally {
            fclose($f);
        }
    }
}
