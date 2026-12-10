<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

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

    /** @return list<array{id:int,criado:string,usuario_id:int,usuario_nome:string,blog_id:int,area:string,acao:string,campos:list<string>}> */
    public function listar(int $quantos, int $deslocamento): array
    {
        global $wpdb;
        $linhas = (array) $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . Esquema::registro() . ' ORDER BY id DESC LIMIT %d OFFSET %d', $quantos, $deslocamento), ARRAY_A);
        return array_map(static fn(array $l): array => ['id' => (int) $l['id'], 'criado' => (string) $l['criado'], 'usuario_id' => (int) $l['usuario_id'],
            'usuario_nome' => (string) $l['usuario_nome'], 'blog_id' => (int) $l['blog_id'], 'area' => (string) $l['area'], 'acao' => (string) $l['acao'],
            'campos' => $l['campos'] === '' ? [] : explode(',', (string) $l['campos'])], $linhas);
    }

    public function total(): int
    {
        global $wpdb;
        return (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . Esquema::registro());
    }

    public function apagarAntigos(int $dias): int
    {
        global $wpdb;
        return (int) $wpdb->query($wpdb->prepare('DELETE FROM ' . Esquema::registro() . ' WHERE criado < (NOW() - INTERVAL %d DAY)', $dias));
    }
}
