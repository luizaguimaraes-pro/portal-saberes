<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Formulario\EnvioMaterial;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Infrastructure\NivelRepository;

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
        private AnexoSeguro $anexos,
        private NivelRepository $niveis,
    ) {}

    /** @return array{post?:int,erros?:array<string,string>} */
    public function publicar(EnvioMaterial $envio, int $usuarioId): array
    {
        $registros = [];
        foreach ($envio->codigos() as $codigo) {
            $r = $this->anexos->conferir($codigo, $usuarioId);
            if ($r === null) {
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
            $anexo = $this->anexos->anexar($codigo, $r, $postId);
            if ($anexo === 0) {
                wp_delete_post($postId, true); // tudo ou nada: sem saber pela metade
                return ['erros' => ['arquivos' => 'Um arquivo não pôde ser guardado. Tente de novo.']];
            }
            if (!$capa && AnexoSeguro::ehImagem($r)) {
                $capa = $anexo;
                set_post_thumbnail($postId, $anexo);
            }
        }
        do_action('portal_saberes/envio_recebido', $postId, $usuarioId);
        return ['post' => $postId];
    }
}
