<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Envio\PublicacaoEnvio;
use PortalSaberes\Registrable;

/** No editor do saber: o que a pessoa informou ao enviar (para a curadoria revisar antes de publicar). */
final class EnvioMetaBox implements Registrable
{
    public function register(): void
    {
        add_action('add_meta_boxes_saber', function (\WP_Post $post): void {
            if (metadata_exists('post', $post->ID, PublicacaoEnvio::META_CONSENTIMENTO)) {
                add_meta_box('ps-envio', 'Enviado pela comunidade', [$this, 'mostrar'], 'saber', 'side', 'high');
            }
        });
    }

    public function mostrar(\WP_Post $post): void
    {
        $c = (array) get_post_meta($post->ID, PublicacaoEnvio::META_CONSENTIMENTO, true);
        $u = get_userdata((int) ($c['usuario'] ?? 0));
        $sugerido = NivelAcesso::tryFrom((string) get_post_meta($post->ID, PublicacaoEnvio::META_SUGESTAO, true));
        $linhas = [
            'Enviado por' => $u ? $u->display_name : '?',
            'Quem guarda o saber' => (string) get_post_meta($post->ID, PublicacaoEnvio::META_AUTORIA, true),
            'Local' => (string) get_post_meta($post->ID, PublicacaoEnvio::META_LOCAL, true) ?: '—',
            'Quem pode ver (sugerido)' => $sugerido ? $sugerido->rotulo() : '—',
            'Autorização confirmada em' => isset($c['em']) ? mysql2date('d/m/Y H:i', get_date_from_gmt((string) $c['em'])) : '—',
        ];
        foreach ((array) get_post_meta($post->ID, PublicacaoEnvio::META_RESPOSTAS, true) as $r) {
            if (is_array($r) && isset($r['rotulo'], $r['valor'])) {
                $linhas[(string) $r['rotulo']] = (string) $r['valor'];
            }
        }
        echo '<dl>';
        foreach ($linhas as $k => $v) {
            printf('<dt><strong>%s</strong></dt><dd style="margin:0 0 8px">%s</dd>', esc_html($k), esc_html($v));
        }
        echo '</dl><p class="description">Ao publicar, confira o nível de acesso no quadro "Quem pode ver". Até lá, o material fica visível só para o povo.</p>';
    }
}
