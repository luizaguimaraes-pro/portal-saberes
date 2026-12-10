<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\AreasSaber;
use PortalSaberes\Domain\ChaveObjeto;
use PortalSaberes\Infrastructure\AcervoRepository;
use PortalSaberes\Infrastructure\TenantRepository;

/**
 * Traz para a Biblioteca de Mídia as imagens do acervo-base: capas das áreas (data/midia/) e imagens
 * que estavam só no site antigo (links externos). Depois disso elas são editáveis no painel e moram no
 * armazenamento (acervo/<área>/...). O mapa origem → anexo fica na opção do site; resolver() usa o mapa.
 */
final class AcervoMidia
{
    public const OPCAO = 'ps_midia_acervo';
    public const META_ORIGEM = '_ps_origem';
    private const CAMPOS_IMAGEM = ['slides', 'mapaImagem', 'imagem', 'thumb'];

    /** URL do anexo importado para esta origem, ou null se ainda não foi importada. */
    public static function resolver(string $origem): ?string
    {
        $mapa = (array) get_option(self::OPCAO, []);
        $id = (int) ($mapa[$origem] ?? 0);
        $url = $id ? wp_get_attachment_url($id) : false;
        return $url ?: null;
    }

    /**
     * @param callable(string):void $log
     * @return array{importadas:int,existentes:int,falhas:int}
     */
    public function importar(callable $log): array
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $povo = (new TenantRepository())->atual();
        if (!$povo) {
            return ['importadas' => 0, 'existentes' => 0, 'falhas' => 0];
        }
        $mapa = (array) get_option(self::OPCAO, []);
        $r = ['importadas' => 0, 'existentes' => 0, 'falhas' => 0];
        foreach ($this->origens($povo) as $origem => [$area, $titulo]) {
            if (!empty($mapa[$origem]) && get_post((int) $mapa[$origem])) {
                $r['existentes']++;
                continue;
            }
            $id = $this->importarUma($origem, $area, $titulo);
            if (is_wp_error($id)) {
                $r['falhas']++;
                $log("falhou: $origem — " . $id->get_error_message());
                continue;
            }
            $mapa[$origem] = $id;
            update_option(self::OPCAO, $mapa, false); // grava a cada item: interromper não perde o feito
            $r['importadas']++;
            $log("ok: $area/" . basename((string) get_attached_file($id)));
        }
        return $r;
    }

    /** @return array<string,array{0:string,1:string}> origem => [área, título] */
    private function origens(\PortalSaberes\Domain\Povo $povo): array
    {
        $saida = [];
        foreach (AreasSaber::para($povo) as $slug => $a) {
            if (($a['foto'] ?? '') !== '') {
                $saida[$a['foto']] = [$slug, 'Capa · ' . $a['nome']];
            }
        }
        foreach ((new AcervoRepository($povo->slug))->bruto() as $area => $pagina) {
            if (is_array($pagina)) {
                $this->coletar($pagina, (string) $area, (string) ($pagina['titulo'] ?? $area), $saida);
            }
        }
        return $saida;
    }

    private function coletar(array $no, string $area, string $titulo, array &$saida): void
    {
        $titulo = is_string($no['titulo'] ?? null) ? $no['titulo'] : $titulo;
        foreach ($no as $chave => $valor) {
            if (in_array($chave, self::CAMPOS_IMAGEM, true)) {
                foreach ((array) $valor as $origem) {
                    if (is_string($origem) && $origem !== '' && !isset($saida[$origem])) {
                        $saida[$origem] = [$area, $titulo];
                    }
                }
            } elseif (is_array($valor)) {
                $this->coletar($valor, $area, $titulo, $saida);
            }
        }
    }

    private function importarUma(string $origem, string $area, string $titulo): int|\WP_Error
    {
        $area = sanitize_key($area) ?: 'geral';
        $externa = (bool) preg_match('#^https?://#', $origem);
        if ($externa) {
            $tmp = download_url($origem, 60);
        } else {
            $semente = PS_CORE_DIR . 'data/midia/' . basename($origem);
            $tmp = is_readable($semente) ? wp_tempnam($semente) : new \WP_Error('ps_semente', 'Arquivo não encontrado em data/midia/');
            if (is_string($tmp) && !copy($semente, $tmp)) {
                $tmp = new \WP_Error('ps_copia', 'Não foi possível copiar a semente.');
            }
        }
        if (is_wp_error($tmp)) {
            return $tmp;
        }
        $caminho = (string) parse_url($origem, PHP_URL_PATH);
        $ext = strtolower(pathinfo($caminho, PATHINFO_EXTENSION)) ?: 'jpg';
        $base = sanitize_title(mb_substr(pathinfo($caminho, PATHINFO_FILENAME), 0, 40)) ?: 'imagem';
        $nome = $base . '-' . substr(sha1($origem), 0, 8) . '.' . $ext;

        // Arquivo cai em uploads/<site>/acervo/<área>/ → chave .../acervo/<área>/<nome> (Domain/ChaveObjeto)
        $pasta = static function (array $d) use ($area): array {
            $d['subdir'] = '/' . ChaveObjeto::PASTA_ACERVO . '/' . $area;
            $d['path'] = $d['basedir'] . $d['subdir'];
            $d['url'] = $d['baseurl'] . $d['subdir'];
            return $d;
        };
        add_filter('upload_dir', $pasta);
        $id = media_handle_sideload(['name' => $nome, 'tmp_name' => $tmp], 0, $titulo);
        remove_filter('upload_dir', $pasta);
        if (is_wp_error($id)) {
            @unlink($tmp);
            return $id;
        }
        update_post_meta($id, self::META_ORIGEM, $origem);
        update_post_meta($id, '_wp_attachment_image_alt', $titulo);
        return (int) $id;
    }
}
