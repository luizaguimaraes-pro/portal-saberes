<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Armazenamento;

/**
 * Comandos de mídia (WP-CLI). Em multisite, rode por site com --url=<site> (ou --rede).
 *
 *   wp portal midia status       armazenamento responde? quantos anexos estão nele?
 *   wp portal midia sincronizar  envia anexos que ainda estão só no disco
 *   wp portal midia importar     traz o acervo-base (capas e imagens externas) para a Biblioteca de Mídia
 */
final class MidiaComando
{
    public function __construct(private ?Armazenamento $arm, private ?OffloadMidia $offload) {}

    /**
     * Mostra se o armazenamento responde e quantos anexos já estão nele.
     *
     * [--rede]
     * : Percorre todos os sites da rede.
     */
    public function status(array $args, array $assoc): void
    {
        if (!$this->arm) {
            \WP_CLI::warning('Armazenamento desligado (defina PS_S3_* no .env).');
            return;
        }
        $erro = $this->arm->diagnosticar();
        $erro === '' ? \WP_CLI::log('Armazenamento: respondendo') : \WP_CLI::error('Armazenamento: ' . $erro);
        $this->porSite($assoc, function (): void {
            $total = (int) (new \WP_Query(['post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids']))->found_posts;
            $nele = count(get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => OffloadMidia::META]));
            \WP_CLI::log(sprintf('%-28s %d de %d anexos no armazenamento', home_url('/'), $nele, $total));
        });
    }

    /**
     * Envia ao armazenamento os anexos que ainda estão só no disco.
     *
     * [--rede]
     * : Percorre todos os sites da rede.
     */
    public function sincronizar(array $args, array $assoc): void
    {
        $this->exigir();
        $this->porSite($assoc, function (): void {
            $ok = $falha = 0;
            foreach (get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids']) as $id) {
                $this->offload->enviar((int) $id) ? $ok++ : $falha++;
            }
            \WP_CLI::log(sprintf('%-28s %d enviados/conferidos, %d com falha', home_url('/'), $ok, $falha));
        });
    }

    /**
     * Importa o acervo-base do povo do site para a Biblioteca de Mídia (idempotente).
     *
     * [--rede]
     * : Percorre todos os sites da rede.
     */
    public function importar(array $args, array $assoc): void
    {
        $this->porSite($assoc, function (): void {
            $r = (new AcervoMidia())->importar(static fn(string $m) => \WP_CLI::debug($m, 'portal'));
            \WP_CLI::log(sprintf('%-28s %d importadas, %d já existiam, %d falhas', home_url('/'), $r['importadas'], $r['existentes'], $r['falhas']));
        });
    }

    private function exigir(): void
    {
        if (!$this->arm || !$this->offload) {
            \WP_CLI::error('Armazenamento desligado (defina PS_S3_* no .env).');
        }
    }

    private function porSite(array $assoc, callable $fazer): void
    {
        if (empty($assoc['rede']) || !is_multisite()) {
            $fazer();
            return;
        }
        foreach (get_sites(['number' => 500, 'fields' => 'ids']) as $id) {
            switch_to_blog((int) $id);
            $fazer();
            restore_current_blog();
        }
    }
}
