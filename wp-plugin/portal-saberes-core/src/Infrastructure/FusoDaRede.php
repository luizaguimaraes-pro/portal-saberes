<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Registrable;

/** Site novo da rede nasce com o fuso horário do site principal (padrão do setup: horário de Brasília, UTC-3). */
final class FusoDaRede implements Registrable
{
    public function register(): void
    {
        add_action('wp_initialize_site', static function (\WP_Site $site): void {
            $fuso = (string) get_blog_option(get_main_site_id(), 'timezone_string', '');
            if ($fuso !== '' && in_array($fuso, timezone_identifiers_list(), true)) {
                update_blog_option((int) $site->blog_id, 'timezone_string', $fuso);
                update_blog_option((int) $site->blog_id, 'gmt_offset', '');
            }
        }, 20);
    }
}
