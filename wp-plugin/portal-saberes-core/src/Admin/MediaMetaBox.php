<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\MidiaSaber;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Registrable;

/** Controller do meta box "Mídia do Saber": exibe a view e persiste os campos. */
final class MediaMetaBox implements Registrable
{
    private const NONCE_ACTION = 'ps_midia_nonce';
    private const NONCE_FIELD  = 'ps_midia_nonce_field';
    private const POST_TYPES   = ['saber', 'memoria_raiz'];

    /** campo do formulário => sanitizador (as regras ficam em MidiaSaber) */
    private const LIMPAR = ['ps_youtube_url' => 'sanitize_text_field', 'ps_pdf_url' => 'esc_url_raw', 'ps_tipo_midia' => 'sanitize_text_field'];

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'adicionar']);
        add_action('save_post', [$this, 'salvar']);
    }

    public function adicionar(): void
    {
        add_meta_box('ps_midia_saber', 'Vídeo, áudio e documento', [$this, 'renderizar'], self::POST_TYPES, 'normal', 'high');
    }

    public function renderizar(\WP_Post $post): void
    {
        $nonceAction = self::NONCE_ACTION;
        $nonceField  = self::NONCE_FIELD;
        $youtube = get_post_meta($post->ID, MidiaSaber::YOUTUBE, true);
        $pdf     = get_post_meta($post->ID, MidiaSaber::PDF, true);
        $tipo    = get_post_meta($post->ID, MidiaSaber::TIPO, true);
        // Tela que devolve o formulário com erro (o editor do acervo) informa os erros e o que foi digitado
        $volta   = apply_filters('portal_saberes/devolucao_editor', ['erros' => [], 'valores' => []], $post->ID);
        $erros   = (array) ($volta['erros'] ?? []);
        $valores = (array) ($volta['valores'] ?? []);
        // Caixa "Não informar": a que voltou do envio com erro, ou marcada se o conteúdo já salvo não tem o campo
        $existente = $post->post_status !== 'auto-draft';
        $recusados = [];
        foreach (['ps_youtube_url' => $youtube, 'ps_pdf_url' => $pdf, 'ps_tipo_midia' => $tipo] as $campo => $atual) {
            $recusados[$campo] = $valores ? Regra::recusado($valores, $campo) : ($existente && (string) $atual === '');
        }
        foreach (['ps_youtube_url' => 'youtube', 'ps_pdf_url' => 'pdf', 'ps_tipo_midia' => 'tipo'] as $campo => $var) {
            if (isset($volta['valores'][$campo]) && is_string($volta['valores'][$campo])) {
                $$var = $volta['valores'][$campo];
            }
        }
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
        $post = wp_unslash($_POST);
        $entrada = array_intersect_key($post, self::LIMPAR);
        $invalidos = MidiaSaber::validar($post);
        foreach (MidiaSaber::CAMPOS as $campo => $meta) {
            if (Regra::recusado($post, $campo)) { // "Não informar": apaga o que havia
                delete_post_meta($postId, $meta);
                continue;
            }
            if (isset($entrada[$campo]) && is_string($entrada[$campo]) && !isset($invalidos[$campo])) { // inválido mantém o valor anterior
                update_post_meta($postId, $meta, (self::LIMPAR[$campo])(trim($entrada[$campo])));
            }
        }
    }
}
