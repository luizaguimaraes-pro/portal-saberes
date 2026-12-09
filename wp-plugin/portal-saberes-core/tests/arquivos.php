<?php
/**
 * Testes da inspeção de arquivos, sem WordPress:  php tests/arquivos.php
 * Monta na hora arquivos válidos e as técnicas comuns de quem tenta passar malware por mídia.
 * O antivírus aqui é falso (reconhece só a assinatura de teste EICAR); o real é testado em acesso-http.sh.
 */
declare(strict_types=1);

spl_autoload_register(static function (string $c): void {
    $f = __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, strlen('PortalSaberes\\'))) . '.php';
    if (str_starts_with($c, 'PortalSaberes\\') && is_file($f)) {
        require $f;
    }
});

use PortalSaberes\Domain\Arquivo\Antivirus;
use PortalSaberes\Domain\Arquivo\AntivirusIndisponivel;
use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Domain\Arquivo\InspetorArquivo;

$falhas = 0;
$total = 0;
function confere(string $nome, mixed $obtido, mixed $esperado): void
{
    global $falhas, $total;
    $total++;
    if ($obtido !== $esperado) {
        $falhas++;
        echo "FALHOU  $nome: esperado ", var_export($esperado, true), ', veio ', var_export($obtido, true), "\n";
    }
}

final class AntivirusFalso implements Antivirus
{
    public bool $fora = false;
    public function examinar(string $caminho): string
    {
        if ($this->fora) {
            throw new AntivirusIndisponivel('fora');
        }
        return str_contains((string) file_get_contents($caminho), 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE') ? 'Eicar-Test-Signature' : '';
    }
}

$dir = sys_get_temp_dir() . '/ps-teste-arquivos-' . bin2hex(random_bytes(4));
mkdir($dir);
$av = new AntivirusFalso();
$insp = new InspetorArquivo($av);
/** Grava $bytes e inspeciona com o nome $nome. Retorna [aprovado, formato|null, motivo]. */
$testar = static function (string $nome, string $bytes) use ($dir, $insp): array {
    $c = $dir . '/' . bin2hex(random_bytes(6));
    file_put_contents($c, $bytes);
    $r = $insp->inspecionar($c, $nome, strlen($bytes));
    unlink($c);
    return [$r->aprovado, $r->formato?->value, $r->motivo];
};
$caixa = static fn(string $tipo, string $dados): string => pack('N', 8 + strlen($dados)) . $tipo . $dados;

// ---------- Arquivos válidos ----------
$img = imagecreatetruecolor(8, 8);
ob_start(); imagepng($img); $png = (string) ob_get_clean();
ob_start(); imagejpeg($img); $jpg = (string) ob_get_clean();
$webp = '';
if (function_exists('imagewebp')) { ob_start(); imagewebp($img); $webp = (string) ob_get_clean(); }
$mp4 = $caixa('ftyp', 'isom' . "\0\0\2\0" . 'isomiso2') . $caixa('moov', str_repeat("\0", 16)) . $caixa('mdat', random_bytes(256));
$m4a = $caixa('ftyp', 'M4A ' . "\0\0\0\0" . 'M4A isom') . $caixa('moov', '') . $caixa('mdat', random_bytes(64));
$fmt = 'fmt ' . pack('V', 16) . pack('vvVVvv', 1, 1, 8000, 8000, 1, 8);
$dadosWav = 'data' . pack('V', 100) . str_repeat("\x80", 100);
$wav = 'RIFF' . pack('V', 4 + strlen($fmt) + strlen($dadosWav)) . 'WAVE' . $fmt . $dadosWav;
$paginaOgg = static function (string $pacote, int $seq): string {
    $segs = str_split($pacote, 255);
    $tabela = implode('', array_map(static fn($s) => chr(strlen($s)), $segs));
    if (strlen($pacote) % 255 === 0) { $tabela .= "\0"; }
    return 'OggS' . "\0" . ($seq === 0 ? "\x02" : "\0") . str_repeat("\0", 8) . pack('V', 1) . pack('V', $seq) . pack('V', 0) . chr(strlen($tabela)) . $tabela . $pacote;
};
$ogg = $paginaOgg("\x01vorbis" . str_repeat("\0", 23), 0) . $paginaOgg(random_bytes(300), 1);
$mp3 = 'ID3' . "\x03\0\0" . "\0\0\0\x0A" . str_repeat("\0", 10) . "\xFF\xFB\x90\x64" . random_bytes(400);
$ebml = "\x1A\x45\xDF\xA3" . "\x8F" . "\x42\x82\x84webm" . str_repeat("\x42\x87\x81\x02", 2);
$corpoSeg = random_bytes(200);
$webm = $ebml . "\x18\x53\x80\x67" . "\x01\x00\x00\x00\x00\x00\x00" . chr(strlen($corpoSeg)) . $corpoSeg;
$pdf = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R /OpenAction [3 0 R /Fit] >> endobj\n"
    . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
    . "3 0 obj << /Type /Page /Parent 2 0 R /Annots [<< /A << /S /URI /URI (https://exemplo.org) >> >>] >> endobj\n"
    . "trailer << /Root 1 0 R >>\n%%EOF\n";

$validos = ['foto.png' => [$png, 'png'], 'Foto da Aldeia.JPG' => [$jpg, 'jpeg'], 'cantiga.mp4' => [$mp4, 'mp4'],
    'fala.m4a' => [$m4a, 'm4a'], 'som.wav' => [$wav, 'wav'], 'canto.ogg' => [$ogg, 'ogg'], 'conversa.mp3' => [$mp3, 'mp3'],
    'video.webm' => [$webm, 'webm'], 'livro.pdf' => [$pdf, 'pdf']];
if ($webp !== '') { $validos['foto.webp'] = [$webp, 'webp']; }
foreach ($validos as $nome => [$bytes, $formato]) {
    [$ok, $f, $motivo] = $testar($nome, $bytes);
    confere("válido $nome", [$ok, $f, $motivo], [true, $formato, '']);
}

// ---------- Ataques: cada um precisa ser recusado ----------
$recusa = static function (string $nome, string $bytes, string $trecho) use ($testar): void {
    [$ok, , $motivo] = $testar($nome, $bytes);
    confere("recusa $nome ($trecho)", $ok, false);
    if ($trecho !== '' && !str_contains($motivo, $trecho)) {
        confere("motivo $nome", $motivo, "…{$trecho}…");
    }
};
$php = '<?php system($_GET["c"]); ?>';
$recusa('shell.php', $php, 'extensão de programa');
$recusa('foto.php.jpg', $jpg, 'extensão de programa');
$recusa('foto.jpg', "MZ\x90\0" . random_bytes(200), 'não é aceito');                 // executável Windows renomeado
$recusa('foto.jpg', "\x7FELF" . random_bytes(200), 'não é aceito');                  // executável Linux renomeado
$recusa('foto.jpg', "<svg onload=alert(1)>", 'não é aceito');                       // SVG com script
$recusa('foto.jpg', "PK\x03\x04" . random_bytes(100), 'não é aceito');               // ZIP/Office/JAR
$recusa('foto.jpg', $png, 'conteúdo é imagem (.png)');                              // extensão trocada
$recusa('foto.png', $png . $php, 'depois do fim');                                  // PHP colado no fim do PNG
$tEXt = 'tEXt' . "Comment\0" . $php;
$pngComPhp = substr($png, 0, 33) . pack('N', strlen($tEXt) - 4) . $tEXt . pack('N', crc32($tEXt)) . substr($png, 33);
$recusa('foto.png', $pngComPhp, 'código de programa');                              // PHP dentro de um bloco válido
$recusa('foto.jpg', $jpg . $php, 'código de programa');                             // PHP no fim do JPEG
$recusa('foto.jpg', $jpg . '<script>fetch("//x")</script>', 'código de programa');  // script no JPEG
$recusa('foto.png', substr($png, 0, -6) . 'XXXXXX', 'corrompido');                  // CRC/estrutura quebrada
$zip = "PK\x03\x04" . str_repeat('A', 30) . "PK\x05\x06" . str_repeat("\0", 18);
$recusa('cantiga.mp4', $mp4 . $zip, 'depois do fim');                               // ZIP colado no vídeo
$recusa('cantiga.mp4', $caixa('ftyp', 'isom' . "\0\0\0\0") . $caixa('moov', '') . $caixa('mdat', $zip), 'ZIP');  // ZIP dentro do vídeo
$recusa('video.mov', $caixa('ftyp', 'qt  ' . "\0\0\0\0") . $caixa('moov', ''), 'não é aceito'); // QuickTime fora
$recusa('cantiga.mp4', $caixa('ftyp', 'isom' . "\0\0\0\0") . $caixa('mdat', 'x'), 'corrompido'); // sem moov
$recusa('som.wav', $wav . $php, 'depois do fim');
$recusa('canto.ogg', $ogg . 'lixo', 'depois do fim');
$recusa('video.webm', $webm . $php, 'depois do fim');
$recusa('conversa.mp3', $mp3 . "\n" . $php . "\n", 'código de programa');
$recusa('livro.pdf', str_replace('/OpenAction [3 0 R /Fit]', '/OpenAction << /S /JavaScript /JS (app.alert(1)) >>', $pdf), 'JavaScript');
$recusa('livro.pdf', str_replace('/Type /Catalog', '/Type /Catalog /Names << /J#61vaScript 4 0 R >>', $pdf), 'JavaScript'); // nome com escape
$recusa('livro.pdf', str_replace('/Type /Catalog', '/Type /Catalog /OpenAction << /S /Launch /F (cmd.exe) >>', $pdf), 'Launch');
$recusa('livro.pdf', str_replace('/Type /Catalog', '/Type /Catalog /Names << /EmbeddedFiles 5 0 R >>', $pdf), 'EmbeddedFile');
$recusa('livro.pdf', str_replace('trailer <<', 'trailer << /Encrypt 9 0 R', $pdf), 'criptografado');
$oculto = gzcompress('4 0 obj << /S /JavaScript /JS (this.exportDataObject()) >> endobj');
$pdfObjStm = str_replace("trailer", "6 0 obj << /Type /ObjStm /Filter /FlateDecode /Length " . strlen($oculto) . " >>\nstream\n$oculto\nendstream\nendobj\ntrailer", $pdf);
$recusa('livro.pdf', $pdfObjStm, 'JavaScript');                                     // JS escondido em fluxo comprimido
$bomba = gzcompress(str_repeat("\0", 30 * 1024 * 1024), 9);
$recusa('livro.pdf', str_replace("trailer", "7 0 obj << /Filter /FlateDecode /Length " . strlen($bomba) . " >>\nstream\n$bomba\nendstream\nendobj\ntrailer", $pdf), 'bomba');
$recusa('livro.pdf', "%PDF-1.4\n1 0 obj << >> endobj\n", 'incompleto');               // sem %%EOF
$eicar = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';
$recusa('livro.pdf', str_replace('%%EOF', "% $eicar\n%%EOF", $pdf), 'antivírus');
$av->fora = true;
$recusa('livro.pdf', $pdf, 'fora do ar');                                           // antivírus fora: recusa
$av->fora = false;

// Tamanho anunciado diferente do recebido (envio truncado ou forjado)
$c = "$dir/t"; file_put_contents($c, $png);
confere('tamanho diferente', $insp->inspecionar($c, 'foto.png', strlen($png) + 1)->aprovado, false);
unlink($c);

// Assinaturas
confere('detecta heic como nada', Formato::detectar("\0\0\0\x18ftypheic"), null);
confere('detecta ogg de vídeo como nada', Formato::detectar("OggS\0\x02" . str_repeat("\0", 22) . "\x80theora"), null);

rmdir($dir);
echo $falhas === 0 ? "$total testes passaram\n" : "$falhas de $total falharam\n";
exit($falhas === 0 ? 0 : 1);
