<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Armazenamento;
use PortalSaberes\Domain\ChaveObjeto;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Domain\Visibilidade;
use PortalSaberes\Http\AccessGuard;
use PortalSaberes\Infrastructure\NivelRepository;
use PortalSaberes\Registrable;

/**
 * Biblioteca de Mídia no armazenamento S3 (estrutura em Domain/ChaveObjeto).
 *  - Ao salvar os metadados de um anexo (envio, edição, novos tamanhos), envia original e tamanhos.
 *  - URLs passam a apontar para o bucket: diretas em publico/, assinadas e temporárias em restrito/
 *    (e só para quem a AccessPolicy deixa ver o conteúdo dono do anexo).
 *  - Conteúdo muda de nível → arquivos mudam de pasta. Anexo apagado → objetos apagados.
 * A cópia local fica como cópia de trabalho do WordPress (editor de imagem, novos tamanhos, reclassificação).
 * Falha no envio não quebra o site: o anexo continua servido do disco e "wp portal midia sincronizar" reenvia.
 */
final class OffloadMidia implements Registrable
{
    public const META = '_ps_armazenamento';

    public function __construct(
        private Armazenamento $arm,
        private int $linkSegundos,
        private NivelRepository $niveis,
        private AccessGuard $guarda,
    ) {}

    public function register(): void
    {
        add_filter('portal_saberes/url_arquivo', [$this, 'urlArquivo'], 10, 4);
        add_filter('portal_saberes/enviar_anexo', fn(bool $ok, int $id): bool => $ok && $this->enviar($id), 10, 2);
        add_filter('wp_update_attachment_metadata', [$this, 'aoSalvarMetadados'], 99, 2);
        add_filter('wp_get_attachment_url', [$this, 'url'], 99, 2);
        add_filter('wp_get_attachment_image_src', [$this, 'imagemSrc'], 99, 2);
        add_filter('wp_calculate_image_srcset', [$this, 'srcset'], 99, 5);
        add_action('delete_attachment', [$this, 'apagar']);
        add_action('portal_saberes/nivel_alterado', [$this, 'reclassificar']);
    }

    public function aoSalvarMetadados(mixed $meta, int $id): mixed
    {
        $this->enviar($id, is_array($meta) ? $meta : []);
        return $meta;
    }

    /** Envia (ou reenvia) os arquivos do anexo. Retorna true se o anexo ficou no armazenamento. */
    public function enviar(int $id, ?array $meta = null): bool
    {
        $arquivo = (string) get_attached_file($id, true);
        $base = wp_get_upload_dir()['basedir'];
        if ($arquivo === '' || !is_file($arquivo) || !str_starts_with($arquivo, $base . '/')) {
            return false;
        }
        $meta ??= (array) wp_get_attachment_metadata($id, true);
        $pasta = dirname($arquivo);
        $nomes = array_values(array_unique(array_filter([
            basename($arquivo),
            $meta['original_image'] ?? null,
            ...array_column((array) ($meta['sizes'] ?? []), 'file'),
            ...(VersoesDoAnexo::ler($id)?->nomes() ?? []), // original limpo, web, miniatura, capa
        ], static fn($n) => is_string($n) && $n !== '' && is_file($pasta . '/' . $n))));

        try {
            $chave = ChaveObjeto::deUpload($this->visibilidade($id), $this->escopo(), substr($arquivo, strlen($base) + 1));
        } catch (\InvalidArgumentException $e) {
            error_log('[portal-saberes] Anexo ' . $id . ' com nome fora do padrão do armazenamento: ' . $e->getMessage());
            return false;
        }
        $assinatura = md5((string) $chave . '|' . implode('|', array_map(static fn($n) => $n . ':' . filesize($pasta . '/' . $n), $nomes)));
        $antes = get_post_meta($id, self::META, true);
        if (is_array($antes) && ($antes['assinatura'] ?? '') === $assinatura) {
            return true; // nada mudou
        }

        try {
            foreach ($nomes as $n) {
                $this->arm->enviar($chave->irmao($n), $pasta . '/' . $n, (string) (wp_check_filetype($n)['type'] ?: 'application/octet-stream'));
            }
        } catch (\RuntimeException $e) {
            error_log('[portal-saberes] Envio ao armazenamento falhou (anexo ' . $id . '): ' . $e->getMessage());
            return false;
        }

        // O que existia antes e não existe mais (outra pasta/visibilidade, tamanhos removidos) sai do bucket
        if (is_array($antes) && !empty($antes['chave'])) {
            $novos = array_map(static fn($n) => (string) $chave->irmao($n), $nomes);
            foreach ((array) ($antes['arquivos'] ?? []) as $n) {
                $velha = ChaveObjeto::de($antes['chave'])->irmao($n);
                if (!in_array((string) $velha, $novos, true)) {
                    $this->apagarSemFalhar($velha);
                }
            }
        }
        update_post_meta($id, self::META, ['chave' => (string) $chave, 'arquivos' => $nomes, 'assinatura' => $assinatura]);
        return true;
    }

    /** Endereço de um arquivo do anexo (versão ou tamanho) pelo armazenamento; filtro portal_saberes/url_arquivo. */
    public function urlArquivo(string $url, int $id, string $nome, ?string $baixarComo = null): string
    {
        $chave = $this->chave($id);
        return $chave ? $this->urlPara($id, $chave->irmao($nome), $baixarComo) : $url;
    }

    public function url(string $url, int $id): string
    {
        $chave = $this->chave($id);
        return $chave ? $this->urlPara($id, $chave) : $url;
    }

    /** Tamanhos de imagem: o WordPress monta trocando o nome do arquivo; refaz (a assinatura muda por arquivo). */
    public function imagemSrc(mixed $imagem, int $id): mixed
    {
        $chave = $this->chave($id);
        if (!$chave || !is_array($imagem) || empty($imagem[0])) {
            return $imagem;
        }
        $imagem[0] = $this->urlPara($id, $chave->irmao(basename((string) parse_url($imagem[0], PHP_URL_PATH))));
        return $imagem;
    }

    public function srcset(mixed $fontes, mixed $tamanho, mixed $src, mixed $meta, int $id): mixed
    {
        $chave = $this->chave($id);
        if (!$chave || !is_array($fontes)) {
            return $fontes;
        }
        foreach ($fontes as $largura => $f) {
            $fontes[$largura]['url'] = $this->urlPara($id, $chave->irmao(basename((string) parse_url($f['url'], PHP_URL_PATH))));
        }
        return $fontes;
    }

    public function apagar(int $id): void
    {
        $m = get_post_meta($id, self::META, true);
        if (is_array($m) && !empty($m['chave'])) {
            foreach ((array) ($m['arquivos'] ?? []) as $n) {
                $this->apagarSemFalhar(ChaveObjeto::de($m['chave'])->irmao($n));
            }
        }
    }

    /** Conteúdo mudou de nível de acesso: anexos dele mudam de pasta (publico ↔ restrito). */
    public function reclassificar(int $postId): void
    {
        foreach (get_children(['post_parent' => $postId, 'post_type' => 'attachment', 'fields' => 'ids']) as $anexo) {
            $this->enviar((int) $anexo);
        }
    }

    private function urlPara(int $id, ChaveObjeto $chave, ?string $baixarComo = null): string
    {
        if ($chave->visibilidade() === Visibilidade::Publico && $baixarComo === null) {
            return $this->arm->urlPublica($chave);
        }
        $dono = get_post(wp_get_post_parent_id($id));
        $pode = $chave->visibilidade() === Visibilidade::Publico
            || ($dono instanceof \WP_Post ? $this->guarda->podeVer($dono) : current_user_can('upload_files'));
        return $pode ? $this->arm->urlAssinada($chave, $this->linkSegundos, $baixarComo) : '';
    }

    private function chave(int $id): ?ChaveObjeto
    {
        $m = get_post_meta($id, self::META, true);
        try {
            return is_array($m) && !empty($m['chave']) ? ChaveObjeto::de($m['chave']) : null;
        } catch (\InvalidArgumentException | \ValueError) {
            return null;
        }
    }

    private function visibilidade(int $id): Visibilidade
    {
        $dono = get_post(wp_get_post_parent_id($id));
        if ($dono instanceof \WP_Post && $this->niveis->protegido($dono->post_type)) {
            return Visibilidade::deNivel($this->niveis->de($dono));
        }
        return Visibilidade::Publico; // anexo solto ou de conteúdo não protegido
    }

    private function escopo(): string
    {
        $povo = (string) get_option('ps_povo', '');
        return ChaveObjeto::escopo($povo !== '' ? sanitize_key($povo) : null);
    }

    private function apagarSemFalhar(ChaveObjeto $chave): void
    {
        try {
            $this->arm->apagar($chave);
        } catch (\RuntimeException $e) {
            error_log('[portal-saberes] Não foi possível apagar ' . $chave . ': ' . $e->getMessage());
        }
    }
}
