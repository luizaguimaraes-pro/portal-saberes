<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\AreaMeta;
use PortalSaberes\Registrable;

/** Controller: campos extras da área (rótulo, imagem de capa, card claro) em Saberes → Áreas de Saberes. */
final class AreaSaberFields implements Registrable
{
    private const TAX = 'area_saber';
    private const NONCE = 'ps_area_nonce';

    public function register(): void
    {
        add_action(self::TAX . '_add_form_fields', [$this, 'formNovo']);
        add_action(self::TAX . '_edit_form_fields', [$this, 'formEditar']);
        add_action('created_' . self::TAX, [$this, 'salvar']);
        add_action('edited_' . self::TAX, [$this, 'salvar']);
        add_action('admin_enqueue_scripts', [$this, 'midia']);
    }

    public function midia(string $hook): void
    {
        if (in_array($hook, ['edit-tags.php', 'term.php'], true) && ($_GET['taxonomy'] ?? '') === self::TAX) {
            wp_enqueue_media();
        }
    }

    public function formNovo(): void
    {
        $this->render(['rotulo' => '', 'capa' => '', 'claro' => false], false);
    }

    public function formEditar(\WP_Term $termo): void
    {
        $this->render([
            'rotulo' => (string) get_term_meta($termo->term_id, AreaMeta::ROTULO, true),
            'capa'   => (string) get_term_meta($termo->term_id, AreaMeta::CAPA, true),
            'claro'  => (bool) get_term_meta($termo->term_id, AreaMeta::CLARO, true),
        ], true);
    }

    public function salvar(int $termId): void
    {
        $nonce = isset($_POST[self::NONCE]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE) || !current_user_can('manage_categories')) {
            return;
        }
        update_term_meta($termId, AreaMeta::ROTULO, sanitize_text_field(wp_unslash($_POST['ps_rotulo'] ?? '')));
        update_term_meta($termId, AreaMeta::CAPA, esc_url_raw(wp_unslash($_POST['ps_capa'] ?? '')));
        update_term_meta($termId, AreaMeta::CLARO, empty($_POST['ps_claro']) ? '' : '1');
    }

    private function render(array $valores, bool $edicao): void
    {
        $nonceAction = self::NONCE;
        require PS_CORE_DIR . 'views/admin/area-saber-campos.php';
    }
}
