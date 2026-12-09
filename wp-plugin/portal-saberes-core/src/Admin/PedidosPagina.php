<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Infrastructure\PedidoRepository;
use PortalSaberes\Registrable;

/** Painel → Pedidos de material: a curadoria do povo vê os pedidos deste site e muda a situação. */
final class PedidosPagina implements Registrable
{
    private const CAP = 'edit_others_posts';
    private const NONCE = 'ps_pedido_estado';

    public function __construct(private PedidoRepository $pedidos) {}

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            add_menu_page('Pedidos de material', 'Pedidos de material', self::CAP, 'ps-pedidos', [$this, 'tela'], 'dashicons-email-alt', 26);
        });
        add_action('admin_post_ps_pedido_estado', [$this, 'mudar']);
    }

    public function mudar(): void
    {
        if (!current_user_can(self::CAP) || !check_admin_referer(self::NONCE)) {
            wp_die('Sem permissão.', 403);
        }
        $id = absint($_POST['id'] ?? 0);
        $estado = sanitize_key(wp_unslash($_POST['estado'] ?? ''));
        $ok = $id > 0 && $this->pedidos->mudarEstado($id, get_current_blog_id(), $estado); // só pedidos deste povo
        wp_safe_redirect(add_query_arg(['page' => 'ps-pedidos', 'feito' => $ok ? '1' : '0'], admin_url('admin.php')));
        exit;
    }

    public function tela(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $filtro = sanitize_key(wp_unslash($_GET['estado'] ?? ''));
        $lista = $this->pedidos->doSite(get_current_blog_id(), $filtro);
        echo '<div class="wrap"><h1>Pedidos de material em alta resolução</h1>';
        if (isset($_GET['feito'])) {
            printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', $_GET['feito'] === '1' ? 'success' : 'error',
                $_GET['feito'] === '1' ? 'Situação atualizada.' : 'Não foi possível atualizar.');
        }
        echo '<ul class="subsubsub">';
        foreach (['' => 'Todos'] + PedidoRepository::ESTADOS as $k => $rotulo) {
            printf('<li><a href="%s"%s>%s</a> | </li>', esc_url(add_query_arg(['page' => 'ps-pedidos', 'estado' => $k], admin_url('admin.php'))),
                $filtro === $k ? ' class="current"' : '', esc_html($rotulo));
        }
        echo '</ul><table class="widefat striped"><thead><tr><th>Quando</th><th>Quem</th><th>Material</th><th>Finalidade e uso</th><th>Situação</th></tr></thead><tbody>';
        if (!$lista) {
            echo '<tr><td colspan="5">Nenhum pedido por aqui.</td></tr>';
        }
        foreach ($lista as $p) {
            echo '<tr>';
            printf('<td>%s</td>', esc_html(mysql2date('d/m/Y H:i', (string) $p['criado'])));
            printf('<td><strong>%s</strong><br><a href="mailto:%s">%s</a><br>%s</td>', esc_html($p['nome']), esc_attr($p['email']), esc_html($p['email']), esc_html($p['instituicao']));
            $link = $p['saber_id'] ? get_edit_post_link((int) $p['saber_id']) : '';
            printf('<td>%s</td>', $link ? '<a href="' . esc_url($link) . '">' . esc_html($p['material']) . '</a>' : esc_html($p['material']));
            // Rótulos do momento do pedido (o formulário pode ter mudado depois)
            $resp = array_column((array) json_decode((string) ($p['respostas'] ?? ''), true), null, 'chave');
            $extras = array_filter($resp, static fn(array $r): bool => str_starts_with((string) $r['chave'], 'c_'));
            printf('<td><em>%s</em><br>%s%s</td>', esc_html($resp['finalidade']['valor'] ?? $p['finalidade']), nl2br(esc_html($p['mensagem'])),
                $extras ? '<ul style="margin:8px 0 0">' . implode('', array_map(static fn(array $r): string => '<li><strong>' . esc_html($r['rotulo']) . ':</strong> ' . esc_html($r['valor']) . '</li>', $extras)) . '</ul>' : '');
            echo '<td><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field(self::NONCE);
            printf('<input type="hidden" name="action" value="ps_pedido_estado"><input type="hidden" name="id" value="%d">', (int) $p['id']);
            echo '<select name="estado">';
            foreach (PedidoRepository::ESTADOS as $k => $rotulo) {
                printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($p['estado'], $k, false), esc_html($rotulo));
            }
            echo '</select> <button class="button">Salvar</button></form></td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
