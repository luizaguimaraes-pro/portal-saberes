<?php
/**
 * Teste de integração da tela "Povo deste site" num site temporário (criado e apagado aqui):
 *   wp eval-file tests/povo-integracao.php
 * Site novo: o Povo é escolhível (não sai desabilitado) e povos com site ficam travados na lista.
 * Povo travado que saiu da lista da rede: o resto da tela continua salvando.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\TenantSettings;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\TenantRepository;

final class PsPovoDesvio extends Exception {}
$ok = 0; $nok = 0;
$c = function (string $n, $v, $e) use (&$ok, &$nok): void {
    if ($v === $e) { $ok++; return; }
    $nok++; echo "FALHOU $n: esperado ", var_export($e, true), ' veio ', var_export($v, true), "\n";
};
add_filter('wp_redirect', static function (string $url) { throw new PsPovoDesvio($url); }, 1);
wp_set_current_user((int) get_user_by('login', get_super_admins()[0])->ID);

$rede = get_network();
$site = wp_insert_site(['domain' => $rede->domain, 'path' => $rede->path . 'teste-povo-' . wp_generate_password(5, false, false) . '/', 'title' => 'Teste povo']);
if (is_wp_error($site)) { echo 'Não criou o site: ', $site->get_error_message(), "\n"; exit(1); }
$tela = new TenantSettings(new TenantRepository());
try {
    switch_to_blog($site);
    ob_start(); $tela->renderizar(); $html = ob_get_clean();
    $c('site novo: Povo é uma lista', (bool) preg_match('/<select[^>]*id="povo"/', $html), true);
    $c('site novo: lista do Povo não sai desabilitada', (bool) preg_match('/<select[^>]*id="povo"[^>]*\sdisabled/', $html), false);
    $ocupado = array_key_first(array_filter((new TenantRepository())->ocupados()));
    if ($ocupado !== null) {
        $c('site novo: povo que já tem site vem travado', (bool) preg_match('/<option value="' . preg_quote((string) $ocupado, '/') . '"[^>]*disabled/', $html), true);
    }

    // Povo que saiu da lista da rede: o site guarda o antigo e ainda assim salva o resto
    update_option(TenantRepository::OPCAO_POVO, 'povo-que-saiu');
    $c('povo antigo reservado', get_option(TenantRepository::OPCAO_POVO), 'povo-que-saiu');
    $c('povo antigo não está na lista', isset(Config::povos()['povo-que-saiu']), false);
    $_POST = $_REQUEST = ['_ps_povo' => wp_create_nonce('ps_povo_salvar'), '_wp_http_referer' => '/', 'povo' => '', 'nome__nao' => '1', 'resumo__nao' => '1',
        'contato' => 'curadoria@exemplo.org', 'por_pagina' => '9', 'emails_aviso__nao' => '1'];
    foreach (array_keys(Config::tiposLink()) as $tipo) { $_POST['link_' . $tipo . '__nao'] = $_REQUEST['link_' . $tipo . '__nao'] = '1'; }
    $destino = '';
    try { $tela->gravar(); } catch (PsPovoDesvio $e) { $destino = $e->getMessage(); }
    $c('salva o resto com o povo travado', str_contains($destino, 'feito=1'), true);
    $c('contato gravado', get_option(TenantRepository::OPCAO_CONTATO), 'curadoria@exemplo.org');
    $c('povo continua o mesmo', get_option(TenantRepository::OPCAO_POVO), 'povo-que-saiu');
    ob_start(); $tela->renderizar(); $html = ob_get_clean();
    $c('povo travado é só leitura', (bool) preg_match('/<input[^>]*id="povo"[^>]*readonly/', $html), true);
} finally {
    restore_current_blog();
    $_POST = $_REQUEST = [];
    wp_delete_site($site);
}
global $wpdb;
$c('site apagado solta o povo', (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . PortalSaberes\Infrastructure\Esquema::povosSites() . ' WHERE blog_id = %d', $site)), 0);
echo $nok === 0 ? "$ok testes do povo passaram\n" : "$nok de " . ($ok + $nok) . " falharam\n";
