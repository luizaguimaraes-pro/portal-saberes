<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\PaineisPadrao;
use PortalSaberes\Infrastructure\PainelRepository;
use PortalSaberes\Registrable;

/** Controller: formulário único do painel (subtítulo, texto, chamada e itens com imagem). */
final class PainelMetaBox implements Registrable
{
    private const NONCE = 'ps_painel_nonce';
    private const MODOS = ['area', 'retrato', 'propria'];

    public function register(): void
    {
        add_action('add_meta_boxes_painel_cena', [$this, 'adicionar']);
        add_action('save_post_painel_cena', [$this, 'salvar']);
        add_action('admin_enqueue_scripts', [$this, 'midia']);
    }

    public function midia(string $hook): void
    {
        if (in_array($hook, ['post.php', 'post-new.php'], true) && get_post_type() === 'painel_cena') {
            wp_enqueue_media();
        }
    }

    public function adicionar(): void
    {
        add_meta_box('ps_painel', 'Conteúdo do painel', [$this, 'renderizar'], 'painel_cena', 'normal', 'high');
    }

    public function renderizar(\WP_Post $post): void
    {
        $chave = (string) get_post_meta($post->ID, PainelRepository::CHAVE, true);
        $padrao = PaineisPadrao::todos()[$chave] ?? ['subtitulo' => '', 'texto' => '', 'chamada' => '', 'itens' => []];
        $meta = get_post_meta($post->ID, PainelRepository::META, true);
        $dados = is_array($meta) ? array_merge($padrao, $meta) : $padrao;
        $ponto = PaineisPadrao::PONTOS[$chave] ?? '—';
        $nonce = self::NONCE;
        $max = PaineisPadrao::MAX_ITENS;
        require PS_CORE_DIR . 'views/admin/painel-campos.php';
    }

    public function salvar(int $postId): void
    {
        $nonce = isset($_POST[self::NONCE]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE)
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || !current_user_can('edit_post', $postId)) {
            return;
        }

        $itens = [];
        foreach ((array) ($_POST['ps_itens'] ?? []) as $it) {
            $it = wp_unslash((array) $it);
            $nome = sanitize_text_field($it['nome'] ?? '');
            if ($nome === '') {
                continue;
            }
            $modo = in_array($it['modo'] ?? '', self::MODOS, true) ? $it['modo'] : 'area';
            $itens[] = [
                'nome'   => $nome,
                'link'   => sanitize_text_field($it['link'] ?? ''),
                'modo'   => $modo,
                'imagem' => esc_url_raw($it['imagem'] ?? ''),
            ];
        }

        update_post_meta($postId, PainelRepository::META, [
            'subtitulo' => sanitize_text_field(wp_unslash($_POST['ps_subtitulo'] ?? '')),
            'texto'     => sanitize_textarea_field(wp_unslash($_POST['ps_texto'] ?? '')),
            'chamada'   => sanitize_text_field(wp_unslash($_POST['ps_chamada'] ?? '')),
            'itens'     => array_slice($itens, 0, PaineisPadrao::MAX_ITENS),
        ]);
    }
}
