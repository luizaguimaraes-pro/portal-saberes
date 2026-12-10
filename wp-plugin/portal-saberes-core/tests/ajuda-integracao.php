<?php
/**
 * Teste de integração dos vídeos "Como fazer" (precisa de tests/contas-teste.php):
 *   wp eval-file tests/ajuda-integracao.php
 * Salva pela aba Ajuda da rede (mesmo caminho da tela), confere o botão no painel e no site e volta ao que era.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\ConfiguracaoRedePagina;
use PortalSaberes\Apresentacao\BotaoComoFazer;
use PortalSaberes\Domain\Ajuda\ComoFazer;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\RedeRepository;

final class PsDesvioAjuda extends Exception {}
$ok = 0; $nok = 0;
$c = function (string $n, $v, $e) use (&$ok, &$nok): void {
    if ($v === $e) { $ok++; return; }
    $nok++; echo "FALHOU $n: esperado ", var_export($e, true), ' veio ', var_export($v, true), "\n";
};
$antes = RedeRepository::ler();
add_filter('wp_redirect', static function (string $url) { throw new PsDesvioAjuda($url); }, 1);
wp_set_current_user((int) get_user_by('login', 'teste_superadmin')->ID);
$cofre = PortalSaberes\Infrastructure\Segredos\CofreSegredos::padrao();
$pagina = new ConfiguracaoRedePagina(new RedeRepository(), new PortalSaberes\Infrastructure\ServidorEmail($cofre), $cofre, new PortalSaberes\Infrastructure\TenantRepository());
$salvar = function (array $campos) use ($pagina): string {
    $post = ['aba' => 'ajuda', '_ps_rede' => wp_create_nonce('ps_rede_ajuda'), '_wp_http_referer' => '/'];
    foreach (ComoFazer::CHAVES as $t) {
        $n = ComoFazer::campo($t);
        $post += isset($campos[$t]) ? [$n => $campos[$t]] : [$n . Regra::RECUSA => '1'];
    }
    $_POST = $_REQUEST = $post;
    try { $pagina->gravar(); } catch (PsDesvioAjuda $e) { return str_contains($e->getMessage(), 'feito=salvo') ? 'salvo' : 'recusado'; }
    return '?';
};
$c('recusa vídeo de outro site', $salvar(['pessoas' => 'https://vimeo.com/1']), 'recusado');
$c('nada gravado com erro', Config::ajuda(), (array) ($antes['ajuda'] ?? []));
$c('salva vídeos', $salvar(['pessoas' => 'https://www.youtube.com/watch?list=x&v=dQw4w9WgXcQ', 'entrar' => 'https://youtu.be/aaaaaaaaaaa']), 'salvo');
Config::recarregar();
$c('guarda só os IDs', Config::ajuda(), ['pessoas' => 'dQw4w9WgXcQ', 'entrar' => 'aaaaaaaaaaa']);
$c('botão da tela com vídeo', str_contains(BotaoComoFazer::html('pessoas'), 'data-como-fazer="dQw4w9WgXcQ"'), true);
$c('tela sem vídeo não tem botão', BotaoComoFazer::html('pedidos'), '');
$c('site: entrar tem botão', str_contains(PortalSaberes\Portal::comoFazer('entrar'), 'Como fazer'), true);
// Tela Pessoas do povo, com o cabeçalho de verdade
$k = 0; foreach (get_sites() as $s) { if (trim($s->path, '/') === 'kaingang') { $k = (int) $s->blog_id; } }
switch_to_blog($k);
set_current_screen('toplevel_page_ps-pessoas');
wp_set_current_user((int) get_user_by('login', 'teste_kaingang_curador')->ID);
ob_start(); (new PortalSaberes\Admin\PessoasPagina(new PortalSaberes\Infrastructure\PessoasRepository()))->tela(); $html = ob_get_clean();
$c('painel: cabeçalho com o botão', str_contains($html, 'ps-cabecalho-acoes') && str_contains($html, 'data-como-fazer="dQw4w9WgXcQ"'), true);
restore_current_blog();
// Volta como estava
(new RedeRepository())->desfazer(['ajuda']);
if (isset($antes['ajuda'])) { (new RedeRepository())->gravar(['ajuda' => $antes['ajuda']]); }
echo $nok === 0 ? "$ok testes de ajuda passaram\n" : "$nok de " . ($ok + $nok) . " falharam\n";
exit($nok === 0 ? 0 : 1);
