<?php
/**
 * Dados de teste do controle de acesso (rodar com WP-CLI, de dentro do container):
 *   wp eval-file tests/fixtures-acesso.php           cria
 *   wp eval-file tests/fixtures-acesso.php remover   apaga
 * Cria no site "xokleng": ps_membro (assinante), ps_prof (professor) e, no "kaingang", ps_kaingang;
 * e três saberes na área "cura", um por nível. Senha: PS_SENHA_TESTE do ambiente ou "Teste-Acesso-2026".
 * Só para ambiente local: nunca rode em produção.
 */
if (!defined('ABSPATH')) {
    exit;
}
$remover = in_array('remover', $args ?? [], true);
$senha = getenv('PS_SENHA_TESTE') ?: 'Teste-Acesso-2026';
$sites = [];
foreach (get_sites() as $s) {
    $sites[trim($s->path, '/')] = (int) $s->blog_id;
}
$usuarios = ['ps_membro' => ['xokleng', 'subscriber'], 'ps_prof' => ['xokleng', 'professor_indigena'], 'ps_kaingang' => ['kaingang', 'subscriber']];

switch_to_blog($sites['xokleng']);
foreach (['publico', 'povo', 'professores'] as $nivel) {
    $existente = get_posts(['post_type' => 'saber', 'name' => "teste-acesso-$nivel", 'post_status' => 'any', 'numberposts' => 1, 'ps_sem_filtro_acesso' => true]);
    if ($remover) {
        foreach ($existente as $p) {
            wp_delete_post($p->ID, true);
        }
        continue;
    }
    $id = $existente ? $existente[0]->ID : wp_insert_post(['post_type' => 'saber', 'post_status' => 'publish', 'post_name' => "teste-acesso-$nivel", 'post_title' => "Teste acesso $nivel", 'post_content' => "Conteúdo de teste, nível $nivel."]);
    wp_set_object_terms($id, 'cura', 'area_saber');
    update_post_meta($id, PortalSaberes\Domain\NivelAcesso::META, $nivel);
}
restore_current_blog();

require_once ABSPATH . 'wp-admin/includes/ms.php';
foreach ($usuarios as $login => [$site, $papel]) {
    $id = (int) username_exists($login);
    if ($remover) {
        if ($id) {
            wpmu_delete_user($id);
        }
        continue;
    }
    $id = $id ?: (int) wp_create_user($login, $senha, "$login@exemplo.org");
    wp_set_password($senha, $id);
    wp_update_user(['ID' => $id, 'display_name' => ucfirst(substr($login, 3))]);
    // Só o povo dela: sobra de teste manual em outro site faria a conta "ver" o que não devia
    foreach (array_keys(get_blogs_of_user($id)) as $blog) {
        if ((int) $blog !== $sites[$site]) {
            remove_user_from_blog($id, (int) $blog);
        }
    }
    add_user_to_blog($sites[$site], $id, $papel);
}
WP_CLI::success($remover ? 'Dados de teste removidos.' : 'Dados de teste criados.');
