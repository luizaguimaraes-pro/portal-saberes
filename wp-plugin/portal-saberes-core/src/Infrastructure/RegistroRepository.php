<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Registro\FiltroRegistro;

/** Tabela ps_registro: alterações de configuração (quem, quando, onde e quais campos). */
final class RegistroRepository
{
    /** @param list<string> $campos nomes de campo (letras, números, _ e :) */
    public function registrar(int $usuarioId, string $usuarioNome, int $blogId, string $area, string $acao, array $campos): bool
    {
        global $wpdb;
        $campos = array_values(array_filter($campos, static fn(string $c): bool => (bool) preg_match('/^[a-z0-9_:]{1,80}$/', $c)));
        return (bool) $wpdb->insert(Esquema::registro(), [
            'usuario_id' => $usuarioId,
            'usuario_nome' => mb_substr($usuarioNome, 0, 120),
            'blog_id' => $blogId,
            'area' => $area,
            'acao' => $acao,
            'campos' => mb_substr(implode(',', $campos), 0, 1000),
        ], ['%d', '%s', '%d', '%s', '%s', '%s']);
    }

    /**
     * Página do registro com os filtros. $desde: data UTC (Y-m-d H:i:s) do começo do período, ou null.
     * @return list<array{id:int,criado:string,usuario_id:int,usuario_nome:string,blog_id:int,area:string,acao:string,campos:list<string>}>
     */
    public function listar(int $quantos, int $deslocamento, ?FiltroRegistro $filtro = null, ?string $desde = null): array
    {
        global $wpdb;
        [$onde, $args] = $this->onde($filtro ?? FiltroRegistro::vazio(), $desde);
        $sql = 'SELECT * FROM ' . Esquema::registro() . " WHERE $onde ORDER BY id DESC LIMIT %d OFFSET %d";
        $linhas = (array) $wpdb->get_results($wpdb->prepare($sql, ...[...$args, $quantos, $deslocamento]), ARRAY_A);
        return array_map(static fn(array $l): array => ['id' => (int) $l['id'], 'criado' => (string) $l['criado'], 'usuario_id' => (int) $l['usuario_id'],
            'usuario_nome' => (string) $l['usuario_nome'], 'blog_id' => (int) $l['blog_id'], 'area' => (string) $l['area'], 'acao' => (string) $l['acao'],
            'campos' => $l['campos'] === '' ? [] : explode(',', (string) $l['campos'])], $linhas);
    }

    public function total(?FiltroRegistro $filtro = null, ?string $desde = null): int
    {
        global $wpdb;
        [$onde, $args] = $this->onde($filtro ?? FiltroRegistro::vazio(), $desde);
        $sql = 'SELECT COUNT(*) FROM ' . Esquema::registro() . " WHERE $onde";
        return (int) $wpdb->get_var($args ? $wpdb->prepare($sql, ...$args) : $sql);
    }

    /**
     * Quem aparece no registro, com o nome mais recente gravado (a conta pode ter sido apagada).
     * @return array<int,string> id => nome, em ordem alfabética
     */
    public function pessoas(): array
    {
        global $wpdb;
        $t = Esquema::registro();
        $linhas = (array) $wpdb->get_results("SELECT r.usuario_id, r.usuario_nome FROM $t r JOIN (SELECT usuario_id, MAX(id) AS ultimo FROM $t GROUP BY usuario_id) u ON u.ultimo = r.id", ARRAY_A);
        $saida = [];
        foreach ($linhas as $l) {
            $saida[(int) $l['usuario_id']] = (string) $l['usuario_nome'];
        }
        asort($saida, SORT_NATURAL | SORT_FLAG_CASE);
        return $saida;
    }

    /** Sites que aparecem no registro (inclusive os que já saíram da rede). @return list<int> */
    public function sites(): array
    {
        global $wpdb;
        return array_map('intval', (array) $wpdb->get_col('SELECT DISTINCT blog_id FROM ' . Esquema::registro() . ' WHERE blog_id > 0 ORDER BY blog_id'));
    }

    /** Cláusula WHERE com marcadores do prepare e os valores, na ordem. @return array{0:string,1:list<int|string>} */
    private function onde(FiltroRegistro $f, ?string $desde): array
    {
        $partes = ['1=1'];
        $args = [];
        $site = $f->site();
        if ($site !== null) {
            $partes[] = 'blog_id = %d';
            $args[] = $site;
        }
        if ($f->acao !== '') {
            $partes[] = 'acao = %s';
            $args[] = $f->acao;
        }
        if ($f->quem > 0) {
            $partes[] = 'usuario_id = %d';
            $args[] = $f->quem;
        }
        if ($desde !== null && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $desde)) {
            $partes[] = 'criado >= %s';
            $args[] = $desde;
        }
        return [implode(' AND ', $partes), $args];
    }

    public function apagarAntigos(int $dias): int
    {
        global $wpdb;
        return (int) $wpdb->query($wpdb->prepare('DELETE FROM ' . Esquema::registro() . ' WHERE criado < (NOW() - INTERVAL %d DAY)', $dias));
    }
}
