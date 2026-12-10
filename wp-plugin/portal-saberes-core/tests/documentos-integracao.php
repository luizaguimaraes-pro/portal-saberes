<?php
/**
 * Teste de integração dos documentos de texto (precisa do ClamAV no ar):
 *   wp eval-file tests/documentos-integracao.php --url=<site de um povo>
 * Monta DOCX, ODT e DOC, passa pela inspeção com o antivírus real e anexa como o AnexoSeguro anexa
 * (o WordPress confere o tipo do arquivo por conta própria). Apaga o que criou. Sai com código 1 se algo falhar.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Domain\Arquivo\InspetorArquivo;
use PortalSaberes\Infrastructure\ClamAv;
use PortalSaberes\Infrastructure\Config;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$ok = 0; $nok = 0;
$c = function (string $n, $v, $e) use (&$ok, &$nok): void {
    if ($v === $e) { $ok++; return; }
    $nok++; echo "FALHOU $n: esperado ", var_export($e, true), ' veio ', var_export($v, true), "\n";
};
$zip = static function (array $partes): string {
    $f = wp_tempnam('ps-doc');
    $z = new ZipArchive();
    $z->open($f, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($partes as $n => $v) { $z->addFromString($n, $v); }
    $z->close();
    $b = (string) file_get_contents($f);
    unlink($f);
    return $b;
};
$docs = [
    'docx' => $zip([
        '[Content_Types].xml' => '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
        '_rels/.rels' => '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
        'word/document.xml' => '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Saber</w:t></w:r></w:p></w:body></w:document>',
    ]),
    'odt' => $zip(['mimetype' => 'application/vnd.oasis.opendocument.text', 'content.xml' => '<office:document-content/>', 'META-INF/manifest.xml' => '<manifest:manifest/>']),
    'doc' => (string) file_get_contents(__DIR__ . '/fixtures/documento.doc'), // DOC real (LibreOffice): a conferência lê o diretório OLE
];
// Os gerados aqui conferem a inspeção; os reais (LibreOffice) conferem também o tipo que o WordPress detecta
foreach (['doc', 'docx', 'odt'] as $ext) {
    $docs["real-$ext"] = (string) file_get_contents(__DIR__ . "/fixtures/documento.$ext");
}
$insp = new InspetorArquivo(ClamAv::doAmbiente(), Config::envio());
foreach ($docs as $chave => $bytes) {
    $ext = str_replace('real-', '', $chave);
    $f = wp_tempnam('ps-doc');
    file_put_contents($f, $bytes);
    $r = $insp->inspecionar($f, "teste.$ext", strlen($bytes));
    $c("inspeção $chave", [$r->aprovado, $r->formato?->value, $r->motivo], [true, $ext, '']);
    if (!$r->aprovado || $chave === 'doc') { unlink($f); continue; } // DOC montado aqui não é OLE completo: só a inspeção
    // Igual ao AnexoSeguro: libera só o formato inspecionado durante a operação
    $formato = Formato::from($ext);
    $mimes = static fn(array $m): array => $m + [implode('|', $formato->extensoes()) => $formato->mime()];
    add_filter('upload_mimes', $mimes, 999);
    $id = media_handle_sideload(['name' => "teste-integracao.$ext", 'tmp_name' => $f], 0, 'teste');
    remove_filter('upload_mimes', $mimes, 999);
    $c("anexo $chave", is_wp_error($id) ? $id->get_error_message() : get_post_mime_type($id), $formato->mime());
    if (!is_wp_error($id)) { wp_delete_attachment($id, true); }
    if (is_file($f)) { unlink($f); }
}
echo $nok === 0 ? "$ok testes de documentos passaram\n" : "$nok de " . ($ok + $nok) . " falharam\n";
exit($nok === 0 ? 0 : 1);
