<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Infrastructure\NivelRepository;
use PortalSaberes\Registrable;

/** Controller do campo "Quem pode ver" nos conteúdos protegidos + coluna na listagem. */
final class AcessoMetaBox implements Registrable
{
    private const NONCE_ACAO = 'ps_acesso_nonce';
    private const NONCE_CAMPO = 'ps_acesso_nonce_campo';
    private const CAMPO = 'ps_nivel_acesso';
    private const ERRO = 'ps_acesso_erro';

    public function __construct(private NivelRepository $niveis) {}

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'adicionar']);
        add_action('save_post', [$this, 'salvar'], 10, 2);
        add_action('admin_notices', [$this, 'avisoErro']);
        add_action('init', function (): void {
            foreach (array_keys($this->niveis->tipos()) as $tipo) {
                add_filter("manage_{$tipo}_posts_columns", [$this, 'colunas']);
                add_action("manage_{$tipo}_posts_custom_column", [$this, 'coluna'], 10, 2);
            }
        }, 20);
    }

    public function adicionar(): void
    {
        add_meta_box('ps_acesso', 'Quem pode ver', [$this, 'renderizar'], array_keys($this->niveis->tipos()), 'side', 'high');
    }

    public function renderizar(\WP_Post $post): void
    {
        $nonceAcao = self::NONCE_ACAO;
        $nonceCampo = self::NONCE_CAMPO;
        $campo = self::CAMPO;
        $atual = $this->niveis->de($post)->value;
        $opcoes = NivelAcesso::opcoes();
        require PS_CORE_DIR . 'views/admin/acesso-meta-box.php';
    }

    public function salvar(int $postId, \WP_Post $post): void
    {
        $nonce = isset($_POST[self::NONCE_CAMPO]) ? sanitize_text_field(wp_unslash($_POST[self::NONCE_CAMPO])) : '';
        if (!wp_verify_nonce($nonce, self::NONCE_ACAO)
            || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || wp_is_post_revision($postId)
            || !$this->niveis->protegido($post->post_type)
            || !current_user_can('edit_post', $postId)) {
            return;
        }
        $bruto = isset($_POST[self::CAMPO]) ? sanitize_key(wp_unslash($_POST[self::CAMPO])) : '';
        $nivel = NivelAcesso::tryFrom($bruto);
        if ($nivel === null) {
            // Valor fora da lista: mantém o que já estava (nunca abre por engano) e avisa
            set_transient(self::ERRO . get_current_user_id(), 1, 60);
            return;
        }
        $this->niveis->gravar($postId, $nivel);
    }

    public function avisoErro(): void
    {
        $chave = self::ERRO . get_current_user_id();
        if (get_transient($chave)) {
            delete_transient($chave);
            echo '<div class="notice notice-error is-dismissible"><p>Nível de acesso inválido. O conteúdo manteve o nível anterior.</p></div>';
        }
    }

    public function colunas(array $colunas): array
    {
        $colunas['ps_acesso'] = 'Quem pode ver';
        return $colunas;
    }

    public function coluna(string $coluna, int $postId): void
    {
        $post = get_post($postId);
        if ($coluna === 'ps_acesso' && $post) {
            $nivel = $this->niveis->de($post);
            printf('<span class="ps-nivel ps-nivel-%s">%s</span>', esc_attr($nivel->value), esc_html($nivel->rotulo()));
        }
    }
}
