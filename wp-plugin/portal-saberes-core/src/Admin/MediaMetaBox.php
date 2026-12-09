<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\MidiaSaber;
use PortalSaberes\Registrable;

/** Controller do meta box "Mídia do Saber": exibe a view e persiste os campos. */
final class MediaMetaBox implements Registrable
{
    private const NONCE_ACTION = 'ps_midia_nonce';
    private const NONCE_FIELD  = 'ps_midia_nonce_field';
    private const POST_TYPES   = ['saber', 'memoria_raiz'];

    /** campo do formulário => [meta key, sanitizador] */
    private const CAMPOS = [
        'ps_youtube_url' => [MidiaSaber::YOUTUBE, 'sanitize_text_field'],
        'ps_pdf_url'     => [MidiaSaber::PDF, 'esc_url_raw'],
        'ps_tipo_midia'  => [MidiaSaber::TIPO, 'sanitize_text_field'],
    ];

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'adicionar']);
        add_action('save_post', [$this, 'salvar']);
    }

    public function adicionar(): void
    {
        add_meta_box('ps_midia_saber', 'Mídia do Saber (Áudio/Vídeo, PDF e Fotos)', [$this, 'renderizar'], self::POST_TYPES, 'normal', 'high');
    }

    public function renderizar(\WP_Post $post): void
    {
        $nonceAction = self::NONCE_ACTION;
        $nonceField  = self::NONCE_FIELD;
        $youtube = get_post_meta($post->ID, MidiaSaber::YOUTUBE, true);
        $pdf     = get_post_meta($post->ID, MidiaSaber::PDF, true);
        $tipo    = get_post_meta($post->ID, MidiaSaber::TIPO, true);
        require PS_CORE_DIR . 'views/admin/midia-meta-box.php';
    }

    public function salvar(int $postId): void
    {
        $nonce = isset($_POST[self::NONCE_FIELD]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACTION)
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || !current_user_can('edit_post', $postId)) {
            return;
        }
        foreach (self::CAMPOS as $campo => [$meta, $sanitizar]) {
            if (isset($_POST[$campo])) {
                update_post_meta($postId, $meta, $sanitizar(wp_unslash($_POST[$campo])));
            }
        }
    }
}
