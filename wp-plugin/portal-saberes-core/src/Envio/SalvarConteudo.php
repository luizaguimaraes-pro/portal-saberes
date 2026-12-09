<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Conteudo\EdicaoConteudo;

/**
 * Caso de uso: gravar um conteúdo do acervo vindo do editor do portal.
 * Situação conforme a ação e a permissão (quem não pode publicar manda para revisão), texto limpo
 * com lista fechada de tags, arquivos novos só pela esteira segura (AnexoSeguro), tudo ou nada.
 * Os quadros extras (Quem pode ver, Mídia…) salvam a si mesmos no save_post, como sempre.
 */
final class SalvarConteudo
{
    /** O que o site sabe mostrar. Atributo fora daqui some. */
    public const TAGS = [
        'p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [],
        'a' => ['href' => true, 'title' => true],
        'figure' => [], 'figcaption' => [], 'img' => ['src' => true, 'alt' => true, 'width' => true, 'height' => true],
    ];

    public function __construct(private AnexoSeguro $anexos) {}

    /** @return array{post?:int,erros?:array<string,string>} */
    public function salvar(EdicaoConteudo $e, int $postId, int $usuarioId): array
    {
        $post = get_post($postId);
        if (!$post || !current_user_can('edit_post', $postId)) {
            return ['erros' => ['geral' => 'Sem permissão para editar este conteúdo.']];
        }
        $registros = [];
        foreach ($e->codigos as $codigo) {
            $r = $this->anexos->conferir($codigo, $usuarioId);
            if ($r === null) {
                return ['erros' => ['arquivos' => 'Um dos arquivos não está mais disponível. Remova e anexe de novo.']];
            }
            $registros[$codigo] = $r;
        }

        $tipo = get_post_type_object($post->post_type);
        $podePublicar = current_user_can($tipo->cap->publish_posts);
        $situacao = match ($e->acao) {
            'publicar' => $podePublicar ? 'publish' : 'pending',
            'revisao' => 'pending',
            default => 'draft',
        };
        $id = wp_update_post([
            'ID' => $postId,
            'post_title' => $e->titulo,
            'post_excerpt' => $e->resumo,
            'post_content' => self::limpar($e->texto),
            'post_status' => $situacao,
            'post_name' => $post->post_name ?: '',
        ], true);
        if (is_wp_error($id)) {
            return ['erros' => ['geral' => 'Não foi possível salvar agora. Tente de novo.']];
        }
        foreach ($e->termos as $tax => $ids) {
            if (current_user_can(get_taxonomy($tax)->cap->assign_terms)) {
                wp_set_object_terms($postId, $ids, $tax);
            }
        }

        // Anexos: tirar (só os deste conteúdo; o arquivo continua na biblioteca) e acrescentar
        foreach ($e->remover as $anexo) {
            if ((int) wp_get_post_parent_id($anexo) === $postId) {
                wp_update_post(['ID' => $anexo, 'post_parent' => 0]);
                if ((int) get_post_thumbnail_id($postId) === $anexo) {
                    delete_post_thumbnail($postId);
                }
            }
        }
        $primeiraImagem = 0;
        foreach ($registros as $codigo => $r) {
            $anexo = $this->anexos->anexar($codigo, $r, $postId);
            if ($anexo === 0) {
                return ['erros' => ['arquivos' => 'Um arquivo não pôde ser guardado. Os outros dados foram salvos; anexe de novo.']];
            }
            if (!$primeiraImagem && AnexoSeguro::ehImagem($r)) {
                $primeiraImagem = $anexo;
            }
        }
        $capa = $e->capa && (int) wp_get_post_parent_id($e->capa) === $postId && wp_attachment_is_image($e->capa) ? $e->capa : 0;
        if ($capa) {
            set_post_thumbnail($postId, $capa);
        } elseif (!has_post_thumbnail($postId) && $primeiraImagem) {
            set_post_thumbnail($postId, $primeiraImagem);
        }
        return ['post' => $postId];
    }

    /** Texto do editor: sem marcação de blocos, só as tags da lista e links seguros. */
    public static function limpar(string $html): string
    {
        $html = preg_replace('/<!--\s*\/?wp:[^>]*-->/', '', $html) ?? '';
        $limpo = wp_kses($html, self::TAGS, ['http', 'https', 'mailto']);
        // Link cujo endereço não ficou seguro (ex.: era javascript:) vira texto comum
        $limpo = preg_replace('#<a(?![^>]*\shref="(?:https?://|mailto:)[^"]*")[^>]*>(.*?)</a>#is', '$1', $limpo) ?? '';
        return trim($limpo);
    }

    /** Conteúdo existente pronto para o editor (blocos e texto puro viram HTML simples). */
    public static function paraEditor(string $conteudo): string
    {
        $semBlocos = preg_replace('/<!--\s*\/?wp:[^>]*-->/', '', $conteudo) ?? '';
        $html = preg_match('/<(p|h[2-4]|ul|ol|blockquote|figure)\b/i', $semBlocos) ? $semBlocos : wpautop($semBlocos);
        return self::limpar($html);
    }
}
