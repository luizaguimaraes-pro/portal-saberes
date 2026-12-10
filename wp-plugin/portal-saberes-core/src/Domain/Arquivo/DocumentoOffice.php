<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * Documentos de texto (DOCX, ODT, DOC): reconhecimento e inspeção. Puro PHP (ext-zip), sem WordPress.
 * Documento de escritório pode carregar programa (macro), objeto embutido, modelo remoto ou campo DDE:
 * tudo isso é recusado, com a dica de salvar como PDF. O antivírus ainda examina depois.
 *
 *  - DOCX/ODT são ZIP: o pacote precisa ser íntegro, sem senha, sem caminho que saia da pasta e sem
 *    "bomba" de compressão; o tipo vem do conteúdo ([Content_Types].xml + word/document.xml, ou mimetype).
 *  - DOC é um arquivo OLE: precisa ter o fluxo WordDocument e não pode ter macros nem objetos embutidos.
 */
final class DocumentoOffice
{
    public const OLE = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
    private const ZIP = "PK\x03\x04";
    private const MIME_ODT = 'application/vnd.oasis.opendocument.text';
    private const MAX_ENTRADAS = 3000;
    private const MAX_DESCOMPACTADO = 300 * 1024 * 1024;
    /** Taxa de compressão acima disso, em parte grande, é bomba (texto comum fica abaixo de 20). */
    private const MAX_TAXA = 150;
    /** Parte de texto (XML) lida por inteiro para procurar DDE/script; maior que isso é recusada. */
    private const MAX_LIDO = 16 * 1024 * 1024;

    /** DOCX ou ODT pelo conteúdo do pacote; null = não é documento de texto. */
    public static function identificar(string $caminho, string $cabeca): ?Formato
    {
        if (!str_starts_with($cabeca, self::ZIP) || !class_exists(\ZipArchive::class)) {
            return null;
        }
        $z = new \ZipArchive();
        if ($z->open($caminho, \ZipArchive::RDONLY) !== true) {
            return null;
        }
        try {
            if ($z->getFromName('mimetype', 100) === self::MIME_ODT) {
                return Formato::Odt;
            }
            return $z->locateName('[Content_Types].xml') !== false && $z->locateName('word/document.xml') !== false ? Formato::Docx : null;
        } finally {
            $z->close();
        }
    }

    /** '' = aprovado; senão, o motivo para quem enviou. */
    public static function verificar(string $caminho, Formato $formato): string
    {
        return match ($formato) {
            Formato::Doc => self::ole($caminho),
            Formato::Docx, Formato::Odt => self::pacote($caminho, $formato),
            default => '',
        };
    }

    private static function pacote(string $caminho, Formato $formato): string
    {
        $z = new \ZipArchive();
        if ($z->open($caminho, \ZipArchive::RDONLY | \ZipArchive::CHECKCONS) !== true) {
            return __('O documento chegou com defeito ou incompleto. Salve de novo e tente enviar.', 'portal-saberes-core');
        }
        try {
            $n = $z->numFiles;
            if ($n < 1 || $n > self::MAX_ENTRADAS) {
                return __('Este documento está com defeito por dentro e não pode ser conferido com segurança.', 'portal-saberes-core');
            }
            $total = 0;
            $nomes = [];
            for ($i = 0; $i < $n; $i++) {
                $e = $z->statIndex($i, \ZipArchive::FL_UNCHANGED);
                if ($e === false) {
                    return __('O documento chegou com defeito ou incompleto. Salve de novo e tente enviar.', 'portal-saberes-core');
                }
                $nome = (string) $e['name'];
                if ($nome === '' || str_contains($nome, "\0") || str_contains($nome, '\\') || str_starts_with($nome, '/')
                    || in_array('..', explode('/', $nome), true)) {
                    return __('Este documento está com defeito por dentro e não pode ser conferido com segurança.', 'portal-saberes-core');
                }
                if ((int) ($e['encryption_method'] ?? 0) !== 0) {
                    return __('O documento está protegido por senha. Tire a senha e envie de novo.', 'portal-saberes-core');
                }
                $total += (int) $e['size'];
                if ($total > self::MAX_DESCOMPACTADO
                    || ((int) $e['size'] > 10 * 1024 * 1024 && (int) $e['size'] > self::MAX_TAXA * max(1, (int) $e['comp_size']))) {
                    return __('Este documento fica grande demais quando é aberto e não pode ser conferido.', 'portal-saberes-core');
                }
                $nomes[] = $nome;
            }
            return $formato === Formato::Docx ? self::docx($z, $nomes) : self::odt($z, $nomes);
        } finally {
            $z->close();
        }
    }

    /** @param list<string> $nomes */
    private static function docx(\ZipArchive $z, array $nomes): string
    {
        foreach ($nomes as $nome) {
            // .bin = projeto de macro (vbaProject.bin), controle ActiveX ou objeto OLE embutido
            // Também RTF/HTML/MHT dentro do pacote: o Word os importa ao abrir (altChunk) e RTF pode levar objeto OLE
            if (preg_match('~\.bin$|(^|/)vbaData\.xml$|^word/activeX/|^word/embeddings/|\.(rtf|mht|mhtml|html?|docm|dotm|xlsm|pptm)$~i', $nome)) {
                return __('Este documento tem partes que podem esconder programas, como macros ou objetos embutidos.', 'portal-saberes-core') . self::dica();
            }
        }
        $tipos = self::ler($z, '[Content_Types].xml');
        if ($tipos === null) {
            return self::grande();
        }
        if (preg_match('~macroEnabled|vbaProject|ms-office\.activeX|oleObject~i', $tipos)) {
            return __('Este documento tem partes que podem esconder programas, como macros ou objetos embutidos.', 'portal-saberes-core') . self::dica();
        }
        foreach ($nomes as $nome) {
            if (!str_ends_with($nome, '.rels')) {
                continue;
            }
            $rels = self::ler($z, $nome);
            if ($rels === null) {
                return self::grande();
            }
            // Documento inteiro importado ao abrir (altChunk), mesmo de dentro do pacote
            if (preg_match('~<Relationship\b[^>]*Type="[^"]*/aFChunk"~i', $rels)) {
                return __('Este documento tem partes que podem esconder programas, como macros ou objetos embutidos.', 'portal-saberes-core') . self::dica();
            }
            // Modelo, quadro, subdocumento ou objeto buscados fora do arquivo ao abrir (link externo comum pode)
            if (preg_match('~<Relationship\b(?=[^>]*TargetMode="External")(?=[^>]*Type="[^"]*/(attachedTemplate|frame|subDocument|oleObject|control)")[^>]*>~i', $rels)) {
                return __('Este documento busca conteúdo na internet quando é aberto, e isso não é aceito.', 'portal-saberes-core') . self::dica();
            }
        }
        foreach (array_filter($nomes, static fn(string $n): bool => (bool) preg_match('~^word/[^/]+\.xml$~', $n)) as $nome) {
            $xml = self::ler($z, $nome);
            if ($xml === null) {
                return self::grande();
            }
            if (self::temCampoPerigoso($xml)) {
                return __('Este documento tem um comando escondido (DDE) que roda quando ele é aberto.', 'portal-saberes-core') . self::dica();
            }
        }
        return '';
    }

    /**
     * Campo do Word que roda comando (DDE, DDEAUTO) ou puxa outro arquivo (INCLUDETEXT). O código do campo pode vir
     * picado em vários pedaços (<w:instrText>DD</w:instrText>…<w:instrText>EAUTO …): junta os pedaços de cada campo,
     * do fldChar "begin" até o "separate"/"end", antes de conferir. Campos simples (w:fldSimple) vêm inteiros.
     */
    public static function temCampoPerigoso(string $xml): bool
    {
        $perigo = '~^\s*(DDE|DDEAUTO|INCLUDETEXT)\b~i';
        if (preg_match_all('~w:instr="([^"]*)"~i', $xml, $m)) {
            foreach ($m[1] as $codigo) {
                if (preg_match($perigo, html_entity_decode($codigo, ENT_QUOTES | ENT_XML1))) {
                    return true;
                }
            }
        }
        $partes = preg_split('~w:fldCharType="begin"~i', $xml) ?: [];
        array_shift($partes); // antes do primeiro campo
        foreach ($partes as $parte) {
            $parte = preg_split('~w:fldCharType="(separate|end)"~i', $parte, 2)[0];
            preg_match_all('~<w:instrText\b[^>]*>(.*?)</w:instrText>~is', $parte, $m);
            if (preg_match($perigo, html_entity_decode(implode('', $m[1]), ENT_QUOTES | ENT_XML1))) {
                return true;
            }
        }
        // Código solto sem fldChar (montado à mão): confere cada pedaço também
        return (bool) preg_match('~<w:instrText\b[^>]*>\s*(DDE|DDEAUTO|INCLUDETEXT)\b~i', $xml);
    }

    /** @param list<string> $nomes */
    private static function odt(\ZipArchive $z, array $nomes): string
    {
        foreach ($nomes as $nome) {
            if (preg_match('~^(Basic|Scripts)/|^Object \d|\.(bin|class|jar)$~i', $nome)) {
                return __('Este documento tem partes que podem esconder programas, como macros ou objetos embutidos.', 'portal-saberes-core') . self::dica();
            }
        }
        foreach (['content.xml', 'styles.xml'] as $parte) {
            $xml = self::ler($z, $parte);
            if ($xml === null) {
                return self::grande();
            }
            if (preg_match('~<script:|<office:event-listeners|xlink:href="(vnd\.sun\.star\.script|macro):~i', $xml)) {
                return __('Este documento tem um programa (macro) que roda sozinho quando ele é aberto.', 'portal-saberes-core') . self::dica();
            }
        }
        return '';
    }

    /**
     * Parte do pacote pelo tamanho real (getFromName com tamanho reserva a memória toda de uma vez).
     * '' = parte não existe; null = grande demais para conferir.
     */
    private static function ler(\ZipArchive $z, string $nome): ?string
    {
        $e = $z->statName($nome);
        if ($e === false) {
            return '';
        }
        if ((int) $e['size'] > self::MAX_LIDO) {
            return null;
        }
        return (int) $e['size'] === 0 ? '' : (string) $z->getFromName($nome);
    }

    private static function dica(): string
    {
        return ' ' . __('Para enviar, salve como PDF (no Word: Arquivo › Salvar como › PDF) e tente de novo.', 'portal-saberes-core');
    }

    private static function grande(): string
    {
        return __('O texto deste documento é grande demais para ser conferido. Divida em documentos menores ou envie como PDF.', 'portal-saberes-core');
    }

    /**
     * DOC (OLE): lê os nomes do diretório do arquivo composto (não o texto, que também é UTF-16LE e
     * poderia ter a palavra "Macros"). Exige WordDocument (não é planilha nem instalador)
     * e recusa macros (Macros/_VBA_PROJECT) e objetos embutidos (ObjectPool).
     */
    private static function ole(string $caminho): string
    {
        $nomes = self::nomesOle($caminho);
        if ($nomes === null) {
            return __('Não foi possível ler o arquivo.', 'portal-saberes-core');
        }
        $tem = static fn(string $n): bool => in_array(strtolower($n), $nomes, true);
        return match (true) {
            !$tem('WordDocument') => __('Este arquivo termina em .doc, mas não é um documento do Word. Confira se escolheu o arquivo certo.', 'portal-saberes-core'),
            $tem('Macros') || $tem('_VBA_PROJECT') || $tem('ObjectPool') || $tem('_VBA_PROJECT_CUR')
                => __('Este documento tem partes que podem esconder programas, como macros ou objetos embutidos.', 'portal-saberes-core') . self::dica(),
            default => '',
        };
    }

    /**
     * Nomes (minúsculos) das entradas do diretório OLE, seguindo a FAT. null = arquivo quebrado ou ilegível.
     * Limites contra arquivo montado para travar: setores contados, cadeia sem volta, até 50 mil entradas.
     * @return list<string>|null
     */
    public static function nomesOle(string $caminho): ?array
    {
        $f = @fopen($caminho, 'rb');
        if ($f === false) {
            return null;
        }
        try {
            $cab = (string) fread($f, 512);
            if (strlen($cab) < 512 || !str_starts_with($cab, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
                return null;
            }
            $u16 = static fn(string $b, int $o): int => unpack('v', $b, $o)[1];
            $u32 = static fn(string $b, int $o): int => unpack('V', $b, $o)[1];
            $tam = 1 << $u16($cab, 0x1E);
            if ($tam !== 512 && $tam !== 4096) {
                return null;
            }
            $tamArq = (int) fstat($f)['size'];
            $setores = intdiv(max(0, $tamArq - $tam), $tam) + 1;
            $ler = static function (int $sid) use ($f, $tam, $setores): ?string {
                if ($sid < 0 || $sid >= $setores || fseek($f, ($sid + 1) * $tam) !== 0) {
                    return null;
                }
                $b = (string) fread($f, $tam);
                return strlen($b) === $tam ? $b : null;
            };
            $fim = 0xFFFFFFFA; // de FFFFFFFA para cima: fim de cadeia, setor livre ou especial

            // DIFAT: 109 no cabeçalho e o resto em setores encadeados
            $difat = [];
            for ($i = 0; $i < 109; $i++) {
                $difat[] = $u32($cab, 0x4C + $i * 4);
            }
            $prox = $u32($cab, 0x44);
            $vistos = [];
            while ($prox < $fim && !isset($vistos[$prox]) && count($vistos) < $setores) {
                $vistos[$prox] = true;
                $b = $ler($prox);
                if ($b === null) {
                    return null;
                }
                $n = intdiv($tam, 4) - 1;
                for ($i = 0; $i < $n; $i++) {
                    $difat[] = $u32($b, $i * 4);
                }
                $prox = $u32($b, $n * 4);
            }
            $fat = [];
            foreach (array_slice(array_filter($difat, static fn(int $s): bool => $s < $fim), 0, $u32($cab, 0x2C)) as $sid) {
                $b = $ler($sid);
                if ($b === null) {
                    return null;
                }
                array_push($fat, ...array_values(unpack('V*', $b)));
            }

            // Diretório: cadeia de setores a partir do cabeçalho; 128 bytes por entrada
            $nomes = [];
            $sid = $u32($cab, 0x30);
            $vistos = [];
            while ($sid < $fim && !isset($vistos[$sid]) && count($nomes) < 50000) {
                $vistos[$sid] = true;
                $b = $ler($sid);
                if ($b === null) {
                    return null;
                }
                for ($o = 0; $o + 128 <= $tam; $o += 128) {
                    $bytes = $u16($b, $o + 0x40);
                    if (ord($b[$o + 0x42]) === 0 || $bytes < 2 || $bytes > 64) {
                        continue; // entrada vazia
                    }
                    $nomes[] = strtolower((string) mb_convert_encoding(substr($b, $o, $bytes - 2), 'UTF-8', 'UTF-16LE'));
                }
                $sid = $fat[$sid] ?? $fim;
            }
            return $nomes;
        } finally {
            fclose($f);
        }
    }
}
