<?php
/**
 * Contas de teste, uma por perfil de acesso (rodar com WP-CLI, de dentro do container):
 *   wp eval-file tests/contas-teste.php           cria ou acerta (pode rodar de novo)
 *   wp eval-file tests/contas-teste.php remover   apaga todas
 * Lista e permissões: docs/CONTAS-TESTE.md. Senha: PS_SENHA_TESTE do ambiente ou "Teste-Acesso-2026".
 * Recusa rodar em produção: estas contas têm senha conhecida.
 */
if (!defined('ABSPATH')) {
    exit;
}
if (wp_get_environment_type() === 'production') {
    WP_CLI::error('Ambiente de produção (PS_AMBIENTE): contas de teste não são criadas aqui.');
}
$remover = in_array('remover', $args ?? [], true);
$senha = getenv('PS_SENHA_TESTE') ?: 'Teste-Acesso-2026';

$sites = [];
foreach (get_sites() as $s) {
    $sites[trim($s->path, '/')] = (int) $s->blog_id;
}
$povos = array_values(array_filter(array_keys($sites), static fn(string $p): bool => $p !== ''));

// login => [nome exibido, [povo => papel], super admin?]
$contas = [];
$papeis = [
    'membro'      => ['Membro', 'subscriber'],
    'professor'   => ['Professor', 'professor_indigena'],
    'colaborador' => ['Colaborador', 'colaborador_aldeia'],
    'curador'     => ['Curador', 'curador_comunidade'],
    'admin'       => ['Admin', 'administrator'],
];
foreach ($povos as $povo) {
    foreach ($papeis as $sufixo => [$rotulo, $papel]) {
        $contas["teste_{$povo}_{$sufixo}"] = [$rotulo . ' ' . ucfirst($povo), [$povo => $papel], false];
    }
}
$contas['teste_dois_povos'] = ['Membro de dois povos', array_fill_keys(array_slice($povos, 0, 2), 'subscriber'), false];
$contas['teste_sem_povo'] = ['Sem povo', [], false];
$contas['teste_superadmin'] = ['Super admin da rede', [], true];

require_once ABSPATH . 'wp-admin/includes/ms.php';
foreach ($contas as $login => [$nome, $vinculos, $super]) {
    $id = (int) username_exists($login);
    if ($remover) {
        if ($id) {
            revoke_super_admin($id);
            wpmu_delete_user($id);
        }
        continue;
    }
    $id = $id ?: (int) wp_create_user($login, $senha, "$login@exemplo.org");
    if (!$id) {
        WP_CLI::warning("Não criou $login");
        continue;
    }
    wp_set_password($senha, $id);
    wp_update_user(['ID' => $id, 'display_name' => $nome . ' (teste)']);
    // Só os vínculos da tabela: sobra de teste manual mudaria o que a conta vê
    foreach (array_keys(get_blogs_of_user($id)) as $blog) {
        if (!in_array((int) $blog, array_map(static fn(string $p): int => $sites[$p], array_keys($vinculos)), true)) {
            remove_user_from_blog($id, (int) $blog);
        }
    }
    foreach ($vinculos as $povo => $papel) {
        add_user_to_blog($sites[$povo], $id, $papel); // também troca o papel se já era membro
    }
    $super ? grant_super_admin($id) : revoke_super_admin($id);
}

if ($remover) {
    WP_CLI::success(count($contas) . ' contas de teste apagadas.');
    return;
}
WP_CLI\Utils\format_items('table', array_map(static fn(string $login, array $c): array => [
    'login' => $login,
    'povos' => $c[2] ? 'todos (super admin)' : (implode(', ', array_map(static fn($p, $r) => "$p:$r", array_keys($c[1]), $c[1])) ?: '—'),
], array_keys($contas), $contas), ['login', 'povos']);
WP_CLI::success(count($contas) . ' contas de teste prontas. Senha: PS_SENHA_TESTE.');
