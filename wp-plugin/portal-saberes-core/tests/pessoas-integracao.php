<?php

if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\PessoasPagina;
use PortalSaberes\Infrastructure\PessoasRepository;

final class PsDesvio extends Exception {}
$ok = 0; $nok = 0;
$c = function (string $n, $v, $e) use (&$ok, &$nok): void {
    if ($v === $e) { $ok++; return; }
    $nok++; echo "FALHOU $n: esperado ", var_export($e, true), ' veio ', var_export($v, true), "\n";
};
$sites = [];
foreach (get_sites() as $s) { $sites[trim($s->path, '/')] = (int) $s->blog_id; }
$k = $sites['kaingang'] ?? 0; $x = $sites['xokleng'] ?? 0;
$id = static fn(string $login): int => (int) (get_user_by('login', $login)->ID ?? 0);
if (!$k || !$id('teste_kaingang_curador')) { echo "Rode antes tests/contas-teste.php\n"; exit(1); }

$emails = [];
add_filter('pre_wp_mail', function ($nada, array $m) use (&$emails) { $emails[] = $m; return true; }, 10, 2);
add_filter('wp_redirect', static function (string $url) { throw new PsDesvio($url); }, 1);
// wp_die (nonce ou permissão recusados) vira exceção, para o teste continuar
add_filter('wp_die_handler', static fn() => static function ($msg) { throw new RuntimeException('wp_die: ' . (is_string($msg) ? $msg : 'erro')); }, PHP_INT_MAX);
$tela = new PessoasPagina(new PessoasRepository());
$repo = new PessoasRepository();
/** Chama uma ação da tela como $login e devolve [aviso de sucesso, erros devolvidos]. */
$agir = function (string $login, string $acao, array $post) use ($tela, $id): array {
    wp_set_current_user($id($login));
    $nonce = $acao === 'convidar' ? 'ps_pessoa_convidar' : 'ps_pessoa_' . (int) ($post['id'] ?? 0);
    $_POST = $_REQUEST = $post + ['_ps_pessoas' => wp_create_nonce($nonce), '_wp_http_referer' => '/'];
    $feito = '';
    try { $tela->$acao(); } catch (PsDesvio $e) { parse_str((string) parse_url($e->getMessage(), PHP_URL_QUERY), $q); $feito = (string) ($q['feito'] ?? ''); }
    $chave = 'ps_pessoas_' . get_current_user_id();
    $erros = (array) (get_transient($chave)['erros'] ?? []);
    delete_transient($chave);
    return [$feito, array_keys($erros)];
};

switch_to_blog($k);
wp_set_current_user($id('teste_kaingang_curador'));
$c('curadoria abre a tela', current_user_can(PessoasPagina::CAP), true);
wp_set_current_user($id('teste_kaingang_membro'));
$c('membro não abre', current_user_can(PessoasPagina::CAP), false);
wp_set_current_user($id('teste_kaingang_colaborador'));
$c('colaborador não abre', current_user_can(PessoasPagina::CAP), false);

// Convite de conta nova
$novo = strtolower('convite-' . wp_generate_password(6, false) . '@exemplo.org');
$emails = [];
$c('convida conta nova', $agir('teste_kaingang_curador', 'convidar', ['nome' => 'Pessoa Convidada', 'email' => strtoupper($novo), 'papel' => 'professor']), ['convite', []]);
$u = get_user_by('email', $novo);
$c('conta criada com o e-mail', (bool) $u, true);
$c('faz parte do povo', $u && is_user_member_of_blog($u->ID, $k), true);
$c('papel de professor', $u ? $repo->papel($k, $u->ID)?->value : null, 'professor');
$c('e-mail com link de criar senha', array_map(static fn($m) => [$m['to'], str_contains((string) $m['message'], 'key=')], $emails), [[$novo, true]]);

// Conta que já existe em outro povo: só ganha o vínculo
$xm = $id('teste_xokleng_membro');
$emails = [];
$c('inclui conta de outro povo', $agir('teste_kaingang_curador', 'convidar', ['nome' => 'Qualquer', 'email' => get_userdata($xm)->user_email, 'papel' => 'membro']), ['incluida', []]);
$c('continua no outro povo', is_user_member_of_blog($xm, $x), true);
$c('aviso sem link de senha', count($emails) === 1 && !str_contains((string) $emails[0]['message'], 'key='), true);
$c('convidar de novo é recusado', $agir('teste_kaingang_curador', 'convidar', ['nome' => 'Qualquer', 'email' => get_userdata($xm)->user_email, 'papel' => 'membro']), ['', ['email']]);
$c('curadoria não convida curador', $agir('teste_kaingang_curador', 'convidar', ['nome' => 'Outra', 'email' => 'outra@exemplo.org', 'papel' => 'curador']), ['', ['papel']]);
$c('convite inválido não cria conta', (bool) get_user_by('email', 'outra@exemplo.org'), false);

// Papel
$c('troca para colaborador', $agir('teste_kaingang_curador', 'mudarPapel', ['id' => $u->ID, 'papel' => 'colaborador']), ['papel', []]);
$c('papel trocado', $repo->papel($k, $u->ID)?->value, 'colaborador');
$c('curadoria não promove a curador', $agir('teste_kaingang_curador', 'mudarPapel', ['id' => $u->ID, 'papel' => 'curador']), ['', ['geral']]);
$c('papel continua', $repo->papel($k, $u->ID)?->value, 'colaborador');
$c('administração promove a curador', $agir('teste_kaingang_admin', 'mudarPapel', ['id' => $u->ID, 'papel' => 'curador']), ['papel', []]);
$c('curadoria não mexe em curador', $agir('teste_kaingang_curador', 'mudarPapel', ['id' => $u->ID, 'papel' => 'membro']), ['', ['geral']]);
$c('ninguém mexe na administração', $agir('teste_kaingang_curador', 'mudarPapel', ['id' => $id('teste_kaingang_admin'), 'papel' => 'membro']), ['', ['geral']]);
$c('administração continua', user_can($id('teste_kaingang_admin'), 'manage_options'), true);
$c('papel inventado é recusado', $agir('teste_kaingang_admin', 'mudarPapel', ['id' => $u->ID, 'papel' => 'administrator']), ['', ['geral']]);
$c('nonce de outra pessoa é recusado', (function () use ($tela, $id, $u) {
    wp_set_current_user($id('teste_kaingang_admin'));
    $_POST = $_REQUEST = ['id' => $u->ID, 'papel' => 'membro', '_ps_pessoas' => wp_create_nonce('ps_pessoa_1')];
    try { $tela->mudarPapel(); } catch (Throwable) { return 'recusado'; }
    return 'aceito';
})(), 'recusado');

// Tirar do povo
$c('ninguém tira a si mesmo', $agir('teste_kaingang_curador', 'tirar', ['id' => $id('teste_kaingang_curador')]), ['', ['geral']]);
$c('quem não é do povo não sai', $agir('teste_kaingang_curador', 'tirar', ['id' => $id('teste_guarani_membro')]), ['', ['geral']]);
$c('tira do povo', $agir('teste_kaingang_curador', 'tirar', ['id' => $xm]), ['tirada', []]);
$c('saiu do povo', is_user_member_of_blog($xm, $k), false);
$c('continua no povo dele', is_user_member_of_blog($xm, $x), true);
$c('administração tira o convidado', $agir('teste_kaingang_admin', 'tirar', ['id' => $u->ID]), ['tirada', []]);

// Tela e registro
wp_set_current_user($id('teste_kaingang_curador'));
ob_start(); $tela->tela(); $html = ob_get_clean();
$c('tela mostra o convite', str_contains($html, 'Convidar pessoa'), true);
$c('tela não oferece curador à curadoria', str_contains($html, '<option value="curador">'), false);
$c('administração aparece travada', str_contains($html, 'ps-selo-papel-admin'), true);
global $wpdb;
$acoes = $wpdb->get_col($wpdb->prepare('SELECT acao FROM ' . PortalSaberes\Infrastructure\Esquema::registro() . " WHERE area = 'pessoas' AND blog_id = %d AND criado > (NOW() - INTERVAL 5 MINUTE)", $k));
$c('registro das ações', count(array_intersect(['convidou', 'incluiu', 'mudou_papel', 'tirou'], $acoes)), 4);

// Papel do WordPress que não é do povo (editor): aparece travado e as ações são recusadas
$editor = wp_insert_user(['user_login' => 'teste_editor_' . wp_generate_password(4, false), 'user_email' => strtolower('editor-' . wp_generate_password(6, false) . '@exemplo.org'), 'user_pass' => wp_generate_password(20)]);
add_user_to_blog($k, $editor, 'editor');
$pe = $repo->pessoa($k, $editor);
$c('editor aparece sem papel do povo e marcado como outro acesso', [$pe ? $pe['papel'] : 'sem pessoa', $pe['outro'] ?? null], [null, true]);
$c('curadoria não troca o papel do editor', $agir('teste_kaingang_curador', 'mudarPapel', ['id' => $editor, 'papel' => 'membro']), ['', ['geral']]);
$c('curadoria não tira o editor do povo', $agir('teste_kaingang_curador', 'tirar', ['id' => $editor]), ['', ['geral']]);
$c('editor continua editor', (new WP_User($editor, '', $k))->roles, ['editor']);
wp_set_current_user($id('teste_kaingang_curador'));
ob_start(); $tela->tela(); $html = ob_get_clean();
$c('tela mostra "Outro acesso"', str_contains($html, 'ps-selo-papel-outro'), true);
restore_current_blog();

require_once ABSPATH . 'wp-admin/includes/ms.php';
wpmu_delete_user($u->ID);
wpmu_delete_user($editor);
echo $nok === 0 ? "$ok testes de pessoas passaram\n" : "$nok de " . ($ok + $nok) . " falharam\n";
exit($nok === 0 ? 0 : 1);
