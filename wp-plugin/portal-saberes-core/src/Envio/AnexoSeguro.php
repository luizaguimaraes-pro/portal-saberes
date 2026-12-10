<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\Quarentena;

/**
 * Único caminho de um arquivo enviado até a Biblioteca de Mídia: confere de novo (dono, site,
 * aprovado, tamanho e sha256 do que está na quarentena) e só então anexa, com nome gerado e a
 * extensão do formato real. Usado pelo envio público e pelo editor do acervo.
 */
final class AnexoSeguro
{
    public function __construct(private ArquivoRepository $arquivos, private Quarentena $quarentena) {}

    /** Registro do arquivo se ainda está íntegro e é desta pessoa neste site; null se não. */
    public function conferir(string $codigo, int $usuarioId): ?array
    {
        $r = $this->arquivos->buscar($codigo);
        if (!$r || (int) $r['usuario_id'] !== $usuarioId || (int) $r['blog_id'] !== get_current_blog_id() || $r['estado'] !== 'aprovado' || !$this->integro($r)) {
            return null;
        }
        return $r;
    }

    /** O arquivo na quarentena é exatamente o que a inspeção aprovou (mesmo tamanho e mesmo SHA-256). */
    public function integro(array $r): bool
    {
        $codigo = (string) $r['codigo'];
        return $r['sha256'] !== null && $this->quarentena->tamanho($codigo) === (int) $r['tamanho']
            && hash_equals((string) $r['sha256'], (string) hash_file('sha256', $this->quarentena->caminho($codigo)));
    }

    /** Anexa ao conteúdo e marca o arquivo como usado. Devolve o id do anexo (0 = falhou). */
    public function anexar(string $codigo, array $r, int $postId): int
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
        $this->arquivos->vincular($codigo, $postId, (int) $id);
        return (int) $id;
    }

    /** Por que conferir() recusou, em palavras de quem enviou: ainda em exame é diferente de perdido. */
    public function motivoIndisponivel(string $codigo, int $usuarioId, string $padrao): string
    {
        $r = $this->arquivos->buscar($codigo);
        if ($r && (int) $r['usuario_id'] === $usuarioId && in_array($r['estado'], ['recebendo', 'examinando'], true)) {
            return __('Um arquivo ainda está sendo examinado. Espere aparecer “Pronto” e tente de novo.', 'portal-saberes');
        }
        return $padrao;
    }

    public static function ehImagem(array $r): bool
    {
        return Formato::from($r['formato'])->tipo()->value === 'imagem';
    }
}
