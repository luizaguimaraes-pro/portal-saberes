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

    public function aprovar(string $codigo, Formato $formato, string $sha256, int $tamanho): bool
    {
        return $this->atualizar($codigo, ['estado' => 'aprovado', 'formato' => $formato->value, 'sha256' => $sha256, 'tamanho' => $tamanho], 'recebendo');
    }

    public function recusar(string $codigo, string $motivo, bool $suspeito): bool
    {
        return $this->atualizar($codigo, ['estado' => 'recusado', 'motivo' => mb_substr($motivo, 0, 300), 'suspeito' => $suspeito ? 1 : 0]);
    }

    public function vincular(string $codigo, int $postId, int $anexoId): bool
    {
        return $this->atualizar($codigo, ['estado' => 'vinculado', 'post_id' => $postId, 'anexo_id' => $anexoId], 'aprovado');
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
            'SELECT COUNT(*) FROM ' . Esquema::arquivos() . " WHERE usuario_id = %d AND estado = 'recebendo'",
            $usuarioId,
        ));
    }

    /** @return list<string> códigos parados há mais de $horas (envio abandonado ou aprovado e nunca usado) */
    public function abandonados(int $horas): array
    {
        global $wpdb;
        return $wpdb->get_col($wpdb->prepare(
            'SELECT codigo FROM ' . Esquema::arquivos() . " WHERE estado IN ('recebendo','aprovado') AND atualizado < (NOW() - INTERVAL %d HOUR)",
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
