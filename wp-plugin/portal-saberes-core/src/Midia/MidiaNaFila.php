<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Fila\Tarefa;
use PortalSaberes\Domain\Midia\VersaoMidia;
use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Registrable;

/**
 * Liga o processamento de mídia ao WordPress:
 * - todo anexo novo de imagem ou vídeo entra na fila de mídia (trabalhador isolado);
 * - fora do trabalhador de mídia o WordPress não decodifica imagens de terceiros para gerar tamanhos
 *   nem reduz o original ("-scaled"): isso é feito lá, a partir do original limpo;
 * - o endereço de exibição é a versão web; envio novo, antes de ficar pronto, só quem edita o conteúdo vê;
 * - apagar o anexo apaga as versões.
 */
final class MidiaNaFila implements Registrable
{
    public function __construct(private FilaRepository $fila) {}

    public function register(): void
    {
        add_action('add_attachment', [$this, 'enfileirar']);
        add_filter('big_image_size_threshold', '__return_false');
        add_filter('intermediate_image_sizes_advanced', [$this, 'tamanhos'], 10, 3);
        add_filter('wp_get_attachment_url', [$this, 'url'], 100, 2); // depois do armazenamento (99)
        add_action('delete_attachment', [$this, 'apagarVersoes']);
    }

    public function enfileirar(int $id): void
    {
        if (VersoesDoAnexo::processavel($id)) {
            update_post_meta($id, VersoesDoAnexo::AGUARDANDO, 1);
            $this->fila->enfileirar(Tarefa::midia(get_current_blog_id(), $id));
        }
    }

    public function tamanhos(array $tamanhos, mixed $meta = null, int $id = 0): array
    {
        return defined('PS_TRABALHADOR_MIDIA') || !$id || !VersoesDoAnexo::processavel($id) ? $tamanhos : [];
    }

    public function url(string $url, int $id): string
    {
        if ($url === '' || !VersoesDoAnexo::processavel($id)) {
            return $url;
        }
        if (VersoesDoAnexo::prontas($id)) {
            return VersoesDoAnexo::url($id, VersaoMidia::Web) ?: $url;
        }
        if (!get_post_meta($id, VersoesDoAnexo::AGUARDANDO, true)) {
            return $url; // acervo antigo na fila: segue como estava até ganhar as versões (sem sumir do site)
        }
        $dono = wp_get_post_parent_id($id);
        return current_user_can('edit_post', $dono ?: $id) ? $url : ''; // envio novo ainda com metadados: só quem edita
    }

    public function apagarVersoes(int $id): void
    {
        $v = VersoesDoAnexo::ler($id);
        $pasta = dirname((string) get_attached_file($id, true));
        foreach ($v?->nomes() ?? [] as $n) {
            if ($n !== basename((string) get_attached_file($id, true))) {
                @unlink("$pasta/$n");
            }
        }
    }
}
