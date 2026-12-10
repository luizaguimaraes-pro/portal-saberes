<?php
declare(strict_types=1);

namespace PortalSaberes\Midia;

use PortalSaberes\Domain\Fila\FalhaTemporaria;
use PortalSaberes\Domain\Midia\PreparoMidia;
use PortalSaberes\Domain\Midia\VersaoMidia;
use PortalSaberes\Domain\Midia\VersoesMidia;

/**
 * Processa a mídia de um anexo (tarefa "midia" da fila, só no trabalhador isolado):
 * escolhe a estratégia pelo tipo, troca o original pelo limpo e guarda as versões ao lado dele.
 *
 * Sem chance de perda: o original anterior fica como "<nome>.ps-anterior" até o armazenamento confirmar
 * o envio de tudo; se algo falha no meio, a tarefa repete e parte do que já está no disco.
 * Idempotente: mídia com versões prontas no esquema atual não é refeita.
 */
final class ProcessadorMidia
{
    private const RESERVA = '.ps-anterior';

    /** @var array<string, PreparoMidia> por TipoArquivo->value */
    private array $preparos = [];

    /** @param list<PreparoMidia> $preparos */
    public function __construct(array $preparos)
    {
        foreach ($preparos as $p) {
            $this->preparos[$p->tipo()->value] = $p;
        }
    }

    /** @param callable():mixed $vivo */
    public function processar(int $id, callable $vivo): string
    {
        $tipo = get_post_type($id) === 'attachment' ? VersoesDoAnexo::tipo($id) : null;
        $preparo = $tipo ? ($this->preparos[$tipo->value] ?? null) : null;
        if (!$preparo) {
            return 'nada a processar';
        }
        $arquivo = (string) get_attached_file($id, true);
        $pasta = dirname($arquivo);
        if (VersoesDoAnexo::ler($id)?->prontas() && $this->existem(VersoesDoAnexo::ler($id), $pasta)) {
            return 'já processada';
        }
        $meta = (array) wp_get_attachment_metadata($id, true);
        // Anexo antigo: o WordPress guardou uma cópia reduzida ("-scaled") como principal; o original é original_image
        $fonte = !empty($meta['original_image']) && is_file("$pasta/{$meta['original_image']}") ? "$pasta/{$meta['original_image']}" : $arquivo;
        $reserva = $fonte . self::RESERVA;
        if (!is_file($fonte) && is_file($reserva)) {
            copy($reserva, $fonte); // a tentativa anterior parou entre as duas trocas
        }
        if (!is_file($fonte)) {
            throw new \RuntimeException('O arquivo do anexo não está no disco.');
        }

        $temporaria = $pasta . '/.ps-preparo-' . $id;
        $this->apagarPasta($temporaria);
        if (!wp_mkdir_p($temporaria)) {
            throw new FalhaTemporaria('Sem espaço para preparar a mídia.');
        }
        try {
            $feitos = $preparo->preparar($fonte, $temporaria, $vivo);
            $nome = basename($fonte);
            if (!is_file($reserva) && !rename($fonte, $reserva)) {
                throw new FalhaTemporaria('O original não pôde ser reservado.');
            }
            if (!rename($feitos[VersaoMidia::Original->value], $fonte)) {
                copy($reserva, $fonte);
                throw new FalhaTemporaria('O original limpo não pôde ser gravado.');
            }
            $arquivos = [];
            foreach (VersaoMidia::de($tipo) as $v) {
                $destino = $pasta . '/' . $v->nome($nome, $tipo);
                if ($v !== VersaoMidia::Original && !rename($feitos[$v->value], $destino)) {
                    throw new FalhaTemporaria('A versão ' . $v->value . ' não pôde ser gravada.');
                }
                $arquivos[$v->value] = ['arquivo' => basename($destino), 'bytes' => (int) filesize($destino)];
            }
            VersoesDoAnexo::gravar($id, VersoesMidia::novas($tipo, $arquivos));
            if ($fonte !== $arquivo) {
                update_attached_file($id, $fonte);
            }
            wp_update_attachment_metadata($id, $this->metadados($id, $fonte, $meta));
            $vivo();
            if (!apply_filters('portal_saberes/enviar_anexo', true, $id)) {
                throw new FalhaTemporaria('O armazenamento não recebeu os arquivos.');
            }
            // Tudo guardado: só agora sai o que sobrou
            @unlink($reserva);
            if ($fonte !== $arquivo) {
                @unlink($arquivo);
            }
            return sprintf('versões de %s prontas: %s', $tipo->rotulo(), implode(', ', array_keys($arquivos)));
        } finally {
            $this->apagarPasta($temporaria);
        }
    }

    public function desistir(int $id, string $erro): void
    {
        update_post_meta($id, VersoesDoAnexo::ERRO, $erro);
    }

    /** Imagem: refaz os tamanhos do WordPress a partir do original limpo. Vídeo: só o novo tamanho do arquivo. */
    private function metadados(int $id, string $fonte, array $meta): array
    {
        if (wp_attachment_is_image($id)) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            return (array) wp_generate_attachment_metadata($id, $fonte);
        }
        $meta['filesize'] = (int) filesize($fonte);
        return $meta;
    }

    private function existem(VersoesMidia $v, string $pasta): bool
    {
        foreach ($v->nomes() as $n) {
            if (!is_file("$pasta/$n")) {
                return false;
            }
        }
        return true;
    }

    private function apagarPasta(string $pasta): void
    {
        if (!is_dir($pasta)) {
            return;
        }
        foreach ((array) glob($pasta . '/{,.}[!.]*', GLOB_BRACE) as $f) {
            @unlink((string) $f);
        }
        @rmdir($pasta);
    }
}
