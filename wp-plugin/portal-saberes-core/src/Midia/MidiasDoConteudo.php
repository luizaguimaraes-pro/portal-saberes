<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\Midia\VersaoMidia;
use PortalSaberes\Registrable;

/**
 * Mídias anexadas a um conteúdo, prontas para o visor (assets/js/visor.js): capa primeiro, depois as
 * outras na ordem do envio. O endereço passa pelo filtro de mídia (link assinado do armazenamento e
 * guarda de acesso): mídia que a pessoa não pode ver não entra na lista.
 *
 * Também responde ps_midia_links: links novos para o visor, porque os assinados vencem e a página
 * pode ficar aberta mais que isso. Só leitura; conteúdo não publicado só para quem pode editá-lo.
 */
final class MidiasDoConteudo implements Registrable
{
    public const ACAO = 'ps_midia_links';
    /** Campos do item que são links assinados (vencem): a rota de links novos devolve só estes. */
    private const LINKS = ['url', 'download', 'capa', 'miniatura'];

    public function register(): void
    {
        add_action('wp_ajax_' . self::ACAO, [$this, 'links']);
        add_action('wp_ajax_nopriv_' . self::ACAO, [$this, 'links']);
    }

    /** @return list<array<string,mixed>> mídias que a pessoa pode ver, capa primeiro (ver item()) */
    public static function listar(int $postId): array
    {
        $capa = (int) get_post_thumbnail_id($postId);
        $anexos = get_children(['post_parent' => $postId, 'post_type' => 'attachment', 'orderby' => 'menu_order date ID', 'order' => 'ASC']);
        uasort($anexos, static fn(\WP_Post $a, \WP_Post $b): int => ((int) ($b->ID === $capa)) <=> ((int) ($a->ID === $capa)));
        return array_values(array_filter(array_map([self::class, 'item'], $anexos), static fn(array $m): bool => $m['url'] !== ''));
    }

    /**
     * Uma mídia para o visor: url = o que se vê (versão web, quando pronta), download = o original,
     * capa = quadro do vídeo, miniatura = imagem pequena, pronta = já processada.
     * @return array{id:int,tipo:string,url:string,download:string,capa:string,miniatura:string,titulo:string,extensao:string,tamanho:string,pronta:bool}
     */
    public static function item(\WP_Post $a): array
    {
        $id = (int) $a->ID;
        $tipo = VersoesDoAnexo::tipo($id);
        $pronta = VersoesDoAnexo::prontas($id);
        $arquivo = (string) get_attached_file($id);
        $meta = wp_get_attachment_metadata($id);
        $bytes = is_file($arquivo) ? (int) filesize($arquivo) : (int) (is_array($meta) ? ($meta['filesize'] ?? 0) : 0);
        $miniatura = $pronta ? VersoesDoAnexo::url($id, VersaoMidia::Miniatura) : '';
        return [
            'id' => $id,
            'tipo' => $tipo?->value ?? 'documento',
            'url' => (string) wp_get_attachment_url($id),
            'download' => VersoesDoAnexo::url($id, VersaoMidia::Original, true),
            'capa' => $pronta ? VersoesDoAnexo::url($id, VersaoMidia::Capa) : '',
            'miniatura' => $miniatura ?: ($tipo === TipoArquivo::Imagem ? (string) wp_get_attachment_image_url($id, 'medium_large') : ''),
            'titulo' => (string) $a->post_title,
            'extensao' => strtoupper((string) pathinfo($arquivo, PATHINFO_EXTENSION)),
            'tamanho' => $bytes ? (string) size_format($bytes, 1) : '',
            'pronta' => $pronta || !VersoesDoAnexo::processavel($id),
        ];
    }

    public static function urlLinks(int $postId): string
    {
        return add_query_arg(['action' => self::ACAO, 'id' => $postId], admin_url('admin-ajax.php'));
    }

    public function links(): void
    {
        $post = get_post(absint($_GET['id'] ?? 0));
        if (!$post || (!current_user_can('edit_post', $post->ID) && ($post->post_status !== 'publish' || post_password_required($post)))) {
            wp_send_json_error(null, 403);
        }
        nocache_headers();
        $links = [];
        foreach (self::listar($post->ID) as $m) {
            $links[$m['id']] = array_intersect_key($m, array_flip(self::LINKS));
        }
        wp_send_json_success($links);
    }
}
