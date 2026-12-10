<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/**
 * Quem abre o painel de um site da rede onde não tem papel (ex.: conta do povo Xokleng em /wp-admin/
 * do portal comum) cai no aviso padrão do multisite, um beco sem saída.
 * Se a pessoa é de UM só site, vai direto ao painel dele. De vários, fica o aviso do WordPress,
 * que lista "Seus sites" para ela escolher.
 */
final class PainelDoPovo implements Registrable
{
    public function register(): void
    {
        if (!is_multisite()) {
            return;
        }
        // Antes do aviso padrão (_access_denied_splash, prioridade 99)
        add_action('admin_page_access_denied', [$this, 'redirecionar'], 10);
    }

    public function redirecionar(): void
    {
        $id = get_current_user_id();
        if ($id === 0 || is_user_member_of_blog($id) || is_super_admin($id) || is_network_admin()) {
            return;
        }
        $sites = get_blogs_of_user($id);
        if (count($sites) !== 1) {
            return;
        }
        $site = (int) reset($sites)->userblog_id;
        if ($site === get_current_blog_id()) {
            return;
        }
        wp_safe_redirect(get_admin_url($site));
        exit;
    }
}
