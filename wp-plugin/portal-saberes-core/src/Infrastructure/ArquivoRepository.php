<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Arquivo\Formato;

/** Arquivos recebidos no envio em partes (tabela ps_envio_arquivos). Sempre com consultas preparadas. */
final class ArquivoRepository
{
    /** @return array<string,mixed>|null */
    public function buscar(string $codigo): ?array
    {
        global $wpdb;
        $linha = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . Esquema::arquivos() . ' WHERE codigo = %s', $codigo), ARRAY_A);
        return $linha ?: null;
    }

    public function criar(string $codigo, int $blogId, int $usuarioId, string $nome, int $tamanho): bool
    {
        global $wpdb;
        return (bool) $wpdb->insert(Esquema::arquivos(), [
            'codigo' => $codigo, 'blog_id' => $blogId, 'usuario_id' => $usuarioId,
            'nome_original' => $nome, 'tamanho' => $tamanho,
        ], ['%s', '%d', '%d', '%s', '%d']);
    }

    /** Terminou de subir: vai para a fila da inspeção. Só sai de "recebendo". */
    public function examinar(string $codigo): bool
    {
        return $this->atualizar($codigo, ['estado' => 'examinando'], 'recebendo');
    }

    /** Inspeção aprovou. Só sai de "examinando" (cancelado no meio da fila não volta). */
    public function aprovar(string $codigo, Formato $formato, string $sha256, int $tamanho): bool
    {
        return $this->atualizar($codigo, ['estado' => 'aprovado', 'formato' => $formato->value, 'sha256' => $sha256, 'tamanho' => $tamanho], 'examinando');
    }

    /** Arquivo aprovado reservado para virar anexo de $postId (fila do anexo). Só sai de "aprovado". */
    public function reservarAnexo(string $codigo, int $postId): bool
    {
        return $this->atualizar($codigo, ['estado' => 'anexando', 'post_id' => $postId], 'aprovado');
    }

    /** Desfaz a reserva (o conteúdo não chegou a ser criado): o arquivo volta a ficar disponível. */
    public function liberarAnexo(string $codigo): bool
    {
        return $this->atualizar($codigo, ['estado' => 'aprovado', 'post_id' => null], 'anexando');
    }

    /**
     * Arquivos ainda na fila do anexo para este conteúdo (o editor mostra "processando").
     * @return list<array{codigo:string,nome_original:string,formato:?string,tamanho:int}>
     */
    public function anexandoDoPost(int $blogId, int $postId): array
    {
        global $wpdb;
        return array_map(static fn(array $l): array => ['codigo' => (string) $l['codigo'], 'nome_original' => (string) $l['nome_original'],
            'formato' => $l['formato'] !== null ? (string) $l['formato'] : null, 'tamanho' => (int) $l['tamanho']],
            (array) $wpdb->get_results($wpdb->prepare(
                'SELECT codigo, nome_original, formato, tamanho FROM ' . Esquema::arquivos() . " WHERE blog_id = %d AND post_id = %d AND estado = 'anexando' ORDER BY id",
                $blogId, $postId,
            ), ARRAY_A));
    }

    /** Arquivos deste conteúdo que não conseguiram virar anexo (o editor avisa). @return list<array{nome_original:string,motivo:string}> */
    public function falhasDoPost(int $blogId, int $postId): array
    {
        global $wpdb;
        return (array) $wpdb->get_results($wpdb->prepare(
            'SELECT nome_original, motivo FROM ' . Esquema::arquivos() . " WHERE blog_id = %d AND post_id = %d AND estado = 'recusado' AND anexo_id IS NULL AND atualizado > (NOW() - INTERVAL 7 DAY) ORDER BY id",
            $blogId, $postId,
        ), ARRAY_A);
    }

    public function recusar(string $codigo, string $motivo, bool $suspeito): bool
    {
        return $this->atualizar($codigo, ['estado' => 'recusado', 'motivo' => mb_substr($motivo, 0, 300), 'suspeito' => $suspeito ? 1 : 0]);
    }

    public function vincular(string $codigo, int $postId, int $anexoId): bool
    {
        // Vem da fila do anexo ("anexando") ou de um anexo direto (capa de área: "aprovado")
        global $wpdb;
        return (int) $wpdb->query($wpdb->prepare(
            'UPDATE ' . Esquema::arquivos() . " SET estado = 'vinculado', post_id = %d, anexo_id = %d WHERE codigo = %s AND estado IN ('aprovado','anexando')",
            $postId, $anexoId, $codigo,
        )) === 1;
    }

    /** Envios da pessoa nas últimas 24 h: [quantidade, bytes] (recusados também contam: freiam quem insiste). */
    public function cota(int $usuarioId): array
    {
        global $wpdb;
        $r = $wpdb->get_row($wpdb->prepare(
            'SELECT COUNT(*) AS n, COALESCE(SUM(tamanho), 0) AS bytes FROM ' . Esquema::arquivos() . ' WHERE usuario_id = %d AND criado > (NOW() - INTERVAL 1 DAY)',
            $usuarioId,
        ), ARRAY_A);
        return [(int) ($r['n'] ?? 0), (int) ($r['bytes'] ?? 0)];
    }

    public function recebendo(int $usuarioId): int
    {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM ' . Esquema::arquivos() . " WHERE usuario_id = %d AND estado IN ('recebendo','examinando')",
            $usuarioId,
        ));
    }

    /** @return list<string> códigos parados há mais de $horas (envio abandonado, inspeção sem fim ou aprovado e nunca usado) */
    public function abandonados(int $horas): array
    {
        global $wpdb;
        return $wpdb->get_col($wpdb->prepare(
            'SELECT codigo FROM ' . Esquema::arquivos() . " WHERE estado IN ('recebendo','examinando','aprovado') AND atualizado < (NOW() - INTERVAL %d HOUR)",
            $horas,
        ));
    }

    private function atualizar(string $codigo, array $dados, ?string $estadoAtual = null): bool
    {
        global $wpdb;
        $onde = ['codigo' => $codigo] + ($estadoAtual ? ['estado' => $estadoAtual] : []);
        return (int) $wpdb->update(Esquema::arquivos(), $dados, $onde) === 1;
    }
}
