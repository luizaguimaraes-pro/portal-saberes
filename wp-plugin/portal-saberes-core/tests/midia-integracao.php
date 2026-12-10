<?php
/**
 * Teste de integração do armazenamento de mídia (precisa de S3/MinIO no ar e de tests/fixtures-acesso.php):
 *   wp eval-file tests/midia-integracao.php --url=<site do xokleng>
 * Envia, lê, reclassifica e apaga anexos de verdade. Sai com código 1 se algo falhar.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\ChaveObjeto;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Infrastructure\Armazenamento\S3Armazenamento;
use PortalSaberes\Infrastructure\Armazenamento\S3Config;
use PortalSaberes\Infrastructure\NivelRepository;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$ok = 0; $nok = 0;
$c = function (string $n, $v, $e) use (&$ok, &$nok): void {
    if ($v === $e) { $ok++; return; }
    $nok++; echo "FALHOU $n: esperado ", var_export($e, true), ' veio ', var_export($v, true), "\n";
};
// GET (não HEAD): o link assinado vale para o método assinado
$status = fn($u): int => !$u ? 0 : (int) wp_remote_retrieve_response_code(wp_remote_get($u, ['timeout' => 10, 'limit_response_size' => 1024]));
$sobe = function (string $arq, int $pai, string $nome): int {
    $t = wp_tempnam($nome); copy($arq, $t);
    $id = media_handle_sideload(['name' => $nome, 'tmp_name' => $t], $pai);
    if (is_wp_error($id)) { WP_CLI::error($id->get_error_message()); }
    return (int) $id;
};
$post = fn(string $s): int => (int) get_page_by_path($s, OBJECT, 'saber')->ID;
$meta = fn(int $id) => get_post_meta($id, PortalSaberes\Midia\OffloadMidia::META, true);
$s3 = new S3Armazenamento(S3Config::doAmbiente(PortalSaberes\Infrastructure\Segredos\CofreSegredos::padrao()) ?? WP_CLI::error('PS_S3_* não configurado.'));
$niveis = new NivelRepository();
$img = PS_CORE_DIR . 'data/midia/capa-cura.jpg';
$pdf = wp_tempnam('teste.pdf'); file_put_contents($pdf, "%PDF-1.4\n%teste\n");
$admin = (int) get_users(['role' => 'administrator', 'blog_id' => 0, 'number' => 1, 'fields' => 'ids'])[0] ?: 1;
wp_set_current_user($admin);

// 1. Público: original, tamanhos e srcset no bucket
$id = $sobe($img, $post('teste-acesso-publico'), 'teste-publico.jpg');
$m = $meta($id);
$c('chave publico/povos/<povo>/midia/<ano>/<mes>', (bool) preg_match('#^publico/povos/xokleng/midia/\d{4}/\d{2}/teste-publico#', (string) ($m['chave'] ?? '')), true);
$c('original + tamanhos enviados', count($m['arquivos'] ?? []) > 1, true);
$url = wp_get_attachment_url($id);
$c('url aponta ao bucket público', str_contains($url, '/publico/'), true);
$c('baixa anônimo', $status($url), 200);
$c('tamanho médio no bucket', $status(wp_get_attachment_image_src($id, 'medium')[0]), 200);
$c('srcset no bucket', substr_count(wp_get_attachment_image($id, 'large'), '/publico/povos/') >= 2, true);

// 2. Restrito: só link assinado, só para quem pode ver
$idr = $sobe($img, $post('teste-acesso-povo'), 'teste-restrito.jpg');
$mr = $meta($idr);
$c('chave em restrito/', str_starts_with((string) $mr['chave'], 'restrito/povos/xokleng/midia/'), true);
wp_set_current_user(0);
$c('anônimo não recebe URL', wp_get_attachment_url($idr), false);
$c('URL direta sem assinatura bloqueada', $status($s3->urlPublica(ChaveObjeto::de($mr['chave']))), 403);
wp_set_current_user(get_user_by('login', 'ps_membro')->ID);
$ass = wp_get_attachment_url($idr);
$c('membro recebe link assinado', str_contains($ass, 'X-Amz-Signature='), true);
$c('link assinado baixa', $status($ass), 200);
$c('assinatura adulterada falha', $status(substr($ass, 0, -4) . 'ffff'), 403);
$c('tamanho restrito assinado', $status(wp_get_attachment_image_src($idr, 'thumbnail')[0]), 200);
wp_set_current_user(get_user_by('login', 'ps_kaingang')->ID);
$c('outro povo não recebe URL', wp_get_attachment_url($idr), false);
wp_set_current_user($admin);

// 3. Conteúdo muda de nível → arquivo muda de pasta (e o antigo sai)
$niveis->gravar($post('teste-acesso-povo'), NivelAcesso::Publico);
$c('reclassificado para publico/', str_starts_with((string) $meta($idr)['chave'], 'publico/'), true);
$c('antigo em restrito/ apagado', $status($s3->urlAssinada(ChaveObjeto::de($mr['chave']), 60)), 404);
wp_set_current_user(0);
$c('agora anônimo baixa', $status(wp_get_attachment_url($idr)), 200);
wp_set_current_user($admin);
$niveis->gravar($post('teste-acesso-povo'), NivelAcesso::Povo);
$c('voltou para restrito/', str_starts_with((string) $meta($idr)['chave'], 'restrito/'), true);

// 4. Documento (não imagem)
$idp = $sobe($pdf, 0, 'teste-doc.pdf');
$c('pdf no bucket', $status(wp_get_attachment_url($idp)), 200);

// 5. Apagar remove do bucket
$antes = wp_get_attachment_url($id);
foreach ([$id, $idr, $idp] as $x) { wp_delete_attachment($x, true); }
$c('apagado some do bucket', $status($antes), 404);

echo "$ok ok, $nok falhas\n";
exit($nok ? 1 : 0);
