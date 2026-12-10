<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Formulario\PedidoMaterial;

/** Pedidos de material em alta resolução (tabela ps_pedidos). */
final class PedidoRepository
{
    public const ESTADOS = ['novo' => 'Novo', 'em_analise' => 'Em análise', 'atendido' => 'Atendido', 'recusado' => 'Recusado'];

    public function inserir(PedidoMaterial $p, int $blogId, ?int $saberId, string $ipHash): int
    {
        global $wpdb;
        $ok = $wpdb->insert(Esquema::pedidos(), [
            'blog_id' => $blogId,
            'nome' => $p->valor('nome'),
            'email' => strtolower($p->valor('email')),
            'instituicao' => $p->valor('instituicao'),
            'finalidade' => $p->finalidade(),
            'material' => $p->valor('material'),
            'saber_id' => $saberId,
            'mensagem' => $p->valor('mensagem'),
            'ip_hash' => $ipHash,
            // Retrato com os rótulos de agora: o formulário pode mudar depois sem apagar o sentido do pedido
            'respostas' => wp_json_encode($p->respostas(), JSON_UNESCAPED_UNICODE),
        ], ['%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s']); // saber_id null vira NULL
        return $ok ? (int) $wpdb->insert_id : 0;
    }

    /** Pedidos da mesma origem na última hora (freio contra envio em massa). */
    public function recentesDaOrigem(string $ipHash): int
    {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM ' . Esquema::pedidos() . ' WHERE ip_hash = %s AND criado > (NOW() - INTERVAL 1 HOUR)',
            $ipHash,
        ));
    }

    /** @return list<array<string,mixed>> */
    public function doSite(int $blogId, string $estado = '', int $limite = 200, string $busca = ''): array
    {
        global $wpdb;
        $sql = 'SELECT * FROM ' . Esquema::pedidos() . ' WHERE blog_id = %d';
        $args = [$blogId];
        if (isset(self::ESTADOS[$estado])) {
            $sql .= ' AND estado = %s';
            $args[] = $estado;
        }
        if ($busca !== '') {
            $termo = '%' . $wpdb->esc_like($busca) . '%';
            $sql .= ' AND (nome LIKE %s OR email LIKE %s OR material LIKE %s OR instituicao LIKE %s)';
            array_push($args, $termo, $termo, $termo, $termo);
        }
        $args[] = $limite;
        return $wpdb->get_results($wpdb->prepare($sql . ' ORDER BY criado DESC LIMIT %d', ...$args), ARRAY_A) ?: [];
    }

    /** Quantos pedidos em cada situação neste site, para os filtros. @return array<string,int> */
    public function contagem(int $blogId): array
    {
        global $wpdb;
        $linhas = $wpdb->get_results($wpdb->prepare('SELECT estado, COUNT(*) AS n FROM ' . Esquema::pedidos() . ' WHERE blog_id = %d GROUP BY estado', $blogId), ARRAY_A) ?: [];
        $por = array_fill_keys(array_keys(self::ESTADOS), 0);
        foreach ($linhas as $l) {
            if (isset($por[$l['estado']])) {
                $por[$l['estado']] = (int) $l['n'];
            }
        }
        return $por;
    }

        public function mudarEstado(int $id, int $blogId, string $estado): bool
    {
        global $wpdb;
        if (!isset(self::ESTADOS[$estado])) {
            return false;
        }
        return $wpdb->update(Esquema::pedidos(), ['estado' => $estado], ['id' => $id, 'blog_id' => $blogId]) !== false;
    }

    /** IP nunca vai para o banco em claro (LGPD): só um resumo com o sal da instalação. */
    /**
     * Apaga pedidos nas situações dadas, criados há mais de $dias dias (em toda a rede).
     * @param list<string> $situacoes
     * @return int quantos foram apagados
     */
    public function apagarConcluidosAntigos(int $dias, array $situacoes): int
    {
        global $wpdb;
        $situacoes = array_values(array_intersect($situacoes, array_keys(self::ESTADOS)));
        if ($dias < 1 || $situacoes === []) {
            return 0;
        }
        $lista = implode(',', array_fill(0, count($situacoes), '%s'));
        return (int) $wpdb->query($wpdb->prepare(
            'DELETE FROM ' . Esquema::pedidos() . " WHERE estado IN ($lista) AND criado < (NOW() - INTERVAL %d DAY)",
            ...[...$situacoes, $dias]
        ));
    }

    public static function resumoIp(): string
    {
        return hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), wp_salt('auth'));
    }
}
