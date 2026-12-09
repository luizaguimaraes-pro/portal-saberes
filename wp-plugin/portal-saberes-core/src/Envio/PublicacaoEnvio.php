<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Domain\Formulario\EnvioMaterial;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\NivelRepository;
use PortalSaberes\Infrastructure\Quarentena;

/**
 * Caso de uso: transformar um envio validado num saber PENDENTE, com os arquivos aprovados anexados.
 * Nada fica público antes da curadoria: o saber nasce "pendente" e com nível "só o povo"
 * (o nível que a pessoa sugeriu fica guardado para a curadoria decidir ao publicar).
 * Só aceita arquivos aprovados, da própria pessoa, deste povo e ainda não usados.
 */
final class PublicacaoEnvio
{
    public const META_SUGESTAO = '_ps_nivel_sugerido';
    public const META_AUTORIA = '_ps_envio_autoria';
    public const META_LOCAL = '_ps_envio_local';
    public const META_CONSENTIMENTO = '_ps_envio_consentimento';
    /** Campos criados no painel: [{chave, rotulo, valor}], com os rótulos do momento do envio. */
    public const META_RESPOSTAS = '_ps_envio_respostas';

    public function __construct(
        private ArquivoRepository $arquivos,
        private Quarentena $quarentena,
        private NivelRepository $niveis,
    ) {}

    /** @return array{post?:int,erros?:array<string,string>} */
    public function publicar(EnvioMaterial $envio, int $usuarioId): array
    {
        $registros = [];
        foreach ($envio->codigos() as $codigo) {
            $r = $this->arquivos->buscar($codigo);
            if (!$r || (int) $r['usuario_id'] !== $usuarioId || (int) $r['blog_id'] !== get_current_blog_id() || $r['estado'] !== 'aprovado'
                || $this->quarentena->tamanho($codigo) !== (int) $r['tamanho']
                || !hash_equals((string) $r['sha256'], (string) hash_file('sha256', $this->quarentena->caminho($codigo)))) {
                return ['erros' => ['arquivos' => 'Um dos arquivos não está mais disponível. Remova e anexe de novo.']];
            }
            $registros[$codigo] = $r;
        }

        $postId = wp_insert_post([
            'post_type' => 'saber',
            'post_status' => 'pending',
            'post_author' => $usuarioId,
            'post_title' => $envio->valor('titulo'),
            'post_content' => esc_html($envio->valor('descricao')), // texto puro: nada de HTML vindo do formulário
            'comment_status' => 'closed',
            'ping_status' => 'closed',
        ], true);
        if (is_wp_error($postId)) {
            return ['erros' => ['geral' => 'Não foi possível guardar o envio. Tente de novo.']];
        }
        wp_set_object_terms($postId, $envio->valor('area'), 'area_saber');
        $this->niveis->gravar($postId, NivelAcesso::Povo);
        update_post_meta($postId, self::META_SUGESTAO, $envio->nivel()->value);
        update_post_meta($postId, self::META_AUTORIA, $envio->valor('autoria'));
        update_post_meta($postId, self::META_LOCAL, $envio->valor('local'));
        update_post_meta($postId, self::META_RESPOSTAS, $envio->respostas(true));
        update_post_meta($postId, self::META_CONSENTIMENTO, ['usuario' => $usuarioId, 'em' => gmdate('c')]);

        $capa = 0;
        foreach ($registros as $codigo => $r) {
            $anexo = $this->anexar($codigo, $r, $postId);
            if ($anexo === 0) {
                wp_delete_post($postId, true); // tudo ou nada: sem saber pela metade
                return ['erros' => ['arquivos' => 'Um arquivo não pôde ser guardado. Tente de novo.']];
            }
            $this->arquivos->vincular($codigo, $postId, $anexo);
            if (!$capa && Formato::from($r['formato'])->tipo()->value === 'imagem') {
                $capa = $anexo;
                set_post_thumbnail($postId, $anexo);
            }
        }
        do_action('portal_saberes/envio_recebido', $postId, $usuarioId);
        return ['post' => $postId];
    }

    /** Move da quarentena para a Biblioteca de Mídia com nome gerado (nunca o enviado) e a extensão do formato real. */
    private function anexar(string $codigo, array $r, int $postId): int
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $formato = Formato::from($r['formato']);
        $tmp = wp_tempnam('ps-envio');
        if (!$tmp || !copy($this->quarentena->caminho($codigo), $tmp)) {
            return 0;
        }
        // Só durante esta operação: libera exatamente o formato já inspecionado (a rede tem lista própria de tipos)
        $mimes = static fn(array $m): array => $m + [implode('|', $formato->extensoes()) => $formato->mime()];
        add_filter('upload_mimes', $mimes, 999);
        $titulo = pathinfo((string) $r['nome_original'], PATHINFO_FILENAME);
        $id = media_handle_sideload(
            ['name' => 'envio-' . substr($codigo, 0, 12) . '.' . $formato->extensao(), 'tmp_name' => $tmp],
            $postId,
            sanitize_text_field($titulo) ?: null,
        );
        remove_filter('upload_mimes', $mimes, 999);
        if (is_file($tmp)) {
            @unlink($tmp);
        }
        if (is_wp_error($id)) {
            return 0;
        }
        $this->quarentena->remover($codigo);
        return (int) $id;
    }
}
