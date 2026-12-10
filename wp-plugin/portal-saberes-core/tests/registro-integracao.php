<?php
/**
 * Teste de integração do registro de alterações (filtros, paginação e restrições do banco):
 *   wp eval-file tests/registro-integracao.php
 * Grava linhas próprias com um usuário de teste que não existe (id alto), confere e apaga o que gravou.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\RegistroPagina;
use PortalSaberes\Domain\Registro\FiltroRegistro;
use PortalSaberes\Infrastructure\Esquema;
use PortalSaberes\Infrastructure\RegistroRepository;

global $wpdb;
$ok = 0; $falhas = 0;
$t = static function (string $nome, bool $cond) use (&$ok, &$falhas): void { $cond ? $ok++ : $falhas++; echo ($cond ? '  ok   ' : '  FALHA ') . "$nome\n"; };
$tabela = Esquema::registro();
$repo = new RegistroRepository();
$u1 = 990001; $u2 = 990002;
$limpar = static fn() => $wpdb->query($wpdb->prepare("DELETE FROM $tabela WHERE usuario_id IN (%d, %d)", $u1, $u2));
$limpar();

try {
    // 3 da rede (u1), 4 do site 3 (u2), 1 antigo do site 3 (u1, 40 dias atrás)
    foreach (range(1, 3) as $i) { $repo->registrar($u1, 'Teste Um', 0, 'rede:email', 'salvou', ['remetente']); }
    foreach (range(1, 4) as $i) { $repo->registrar($u2, 'Teste Dois', 3, 'pessoas', $i % 2 ? 'convidou' : 'tirou', ["pessoa:$i"]); }
    $repo->registrar($u1, 'Teste Um', 3, 'povo', 'salvou', ['nome']);
    $wpdb->query($wpdb->prepare("UPDATE $tabela SET criado = NOW() - INTERVAL 40 DAY WHERE usuario_id = %d AND area = 'povo'", $u1));

    $f = static fn(array $u): FiltroRegistro => FiltroRegistro::daUrl($u, [1, 3], ['salvou', 'convidou', 'tirou'], [$u1, $u2]);
    $t('quem: u1 tem 4 alterações', $repo->total($f(['quem' => (string) $u1])) === 4);
    $t('onde rede + quem u1: 3', $repo->total($f(['quem' => (string) $u1, 'onde' => 'rede'])) === 3);
    $t('onde site 3 + quem u2: 4', $repo->total($f(['quem' => (string) $u2, 'onde' => 'site:3'])) === 4);
    $t('ação tirou + quem u2: 2', $repo->total($f(['quem' => (string) $u2, 'acao' => 'tirou'])) === 2);
    $desde30 = RegistroPagina::desde(30, wp_timezone());
    $t('período 30 dias deixa de fora o antigo', $repo->total($f(['quem' => (string) $u1, 'periodo' => '30']), $desde30) === 3);
    $t('período hoje', $repo->total($f(['quem' => (string) $u2]), RegistroPagina::desde(0, wp_timezone())) === 4);
    $t('data do período em formato errado é ignorada', $repo->total($f(['quem' => (string) $u1]), "2020-01-01' OR 1=1 -- ") === 4);

    $p1 = $repo->listar(2, 0, $f(['quem' => (string) $u2]));
    $p2 = $repo->listar(2, 2, $f(['quem' => (string) $u2]));
    $p3 = $repo->listar(2, 4, $f(['quem' => (string) $u2]));
    $t('paginação: 2 + 2 + 0, do mais novo ao mais antigo', count($p1) === 2 && count($p2) === 2 && $p3 === [] && $p1[0]['id'] > $p1[1]['id'] && $p1[1]['id'] > $p2[0]['id']);
    $t('lista devolve campos separados', $p1[0]['campos'] === ['pessoa:4']);

    $pessoas = $repo->pessoas();
    $t('pessoas do registro com o nome mais recente', ($pessoas[$u1] ?? '') === 'Teste Um' && ($pessoas[$u2] ?? '') === 'Teste Dois');
    $repo->registrar($u2, 'Teste Dois Renomeado', 3, 'pessoas', 'tirou', []);
    $t('nome trocado: vale o último', ($repo->pessoas()[$u2] ?? '') === 'Teste Dois Renomeado');

    // Banco: índices e restrições
    $chaves = array_column((array) $wpdb->get_results("SHOW INDEX FROM $tabela", ARRAY_A), 'Key_name');
    $t('índices de site e de pessoa existem', in_array('site', $chaves, true) && in_array('quem', $chaves, true));
    $wpdb->suppress_errors(true);
    $t('banco recusa configuração da rede gravada num site', !$wpdb->insert($tabela, ['usuario_id' => $u1, 'usuario_nome' => 'x', 'blog_id' => 3, 'area' => 'rede:email', 'acao' => 'salvou', 'campos' => '']));
    $t('banco recusa alteração de site sem site', !$wpdb->insert($tabela, ['usuario_id' => $u1, 'usuario_nome' => 'x', 'blog_id' => 0, 'area' => 'povo', 'acao' => 'salvou', 'campos' => '']));
    $t('banco recusa campos com caracteres soltos', !$wpdb->insert($tabela, ['usuario_id' => $u1, 'usuario_nome' => 'x', 'blog_id' => 0, 'area' => 'rede:email', 'acao' => 'salvou', 'campos' => "a'b"]));
    $wpdb->suppress_errors(false);

    // Tela: renderiza com filtros e sem avisos do PHP
    wp_set_current_user((int) (get_super_admins() ? get_user_by('login', get_super_admins()[0])->ID : 1));
    $_GET = ['quem' => (string) $u2, 'onde' => 'site:3', 'por' => '20'];
    ob_start(); (new RegistroPagina($repo))->tela(); $html = ob_get_clean();
    $t('tela: resumo com o total filtrado', str_contains($html, 'de <strong>5</strong> alterações'));
    $t('tela: um chip por filtro ligado', substr_count($html, 'class="ps-filtro-ligado"') === 2);
    $t('tela: "Limpar filtros" aparece', str_contains($html, 'Limpar filtros'));
    $_GET = ['quem' => (string) $u2, 'pagina' => '9'];
    ob_start(); (new RegistroPagina($repo))->tela(); $html = ob_get_clean();
    $t('tela: página que não existe avisa e oferece a primeira', str_contains($html, 'Esta página não existe') && str_contains($html, 'Voltar para a primeira página'));
    $_GET = ['onde' => 'site:99999'];
    ob_start(); (new RegistroPagina($repo))->tela(); $html = ob_get_clean();
    $t('tela: filtro do link que não existe é avisado', str_contains($html, 'foi deixado de lado'));
    foreach (['abc', '0', '10000', '-1'] as $ruim) {
        $_GET = ['pagina' => $ruim];
        ob_start(); (new RegistroPagina($repo))->tela(); $html = ob_get_clean();
        $t("tela: página \"$ruim\" avisa sem quebrar", str_contains($html, 'Esta página não existe'));
    }
    // Site que saiu da rede continua no filtro "Onde"
    $repo->registrar($u2, 'Teste Dois', 987654, 'povo', 'salvou', ['nome']);
    $_GET = ['onde' => 'site:987654'];
    ob_start(); (new RegistroPagina($repo))->tela(); $html = ob_get_clean();
    $t('tela: site removido aparece em "Onde" e filtra', str_contains($html, 'Site removido (nº 987654)') && !str_contains($html, 'foi deixado de lado') && str_contains($html, 'de <strong>1</strong> alteração'));
} finally {
    $limpar();
    $_GET = [];
}
$t('limpeza: nada do teste ficou', (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tabela WHERE usuario_id IN (%d, %d)", $u1, $u2)) === 0);
echo "\n$ok testes de registro passaram" . ($falhas ? ", $falhas falharam" : '') . "\n";
