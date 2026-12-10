<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Fila\Repeticao;
use PortalSaberes\Domain\Fila\Tarefa;
use PortalSaberes\Domain\Fila\TipoTarefa;

/**
 * Tabela ps_fila: tarefas pesadas fora da requisição (um único lugar para toda a rede).
 * Pegar uma tarefa é um UPDATE só (marca o dono): dois trabalhadores nunca ficam com a mesma.
 * Tarefa travada (o processo morreu no meio) volta para a fila depois do tempo limite do tipo.
 */
final class FilaRepository
{
    /** Põe na fila. Idempotente: a mesma tarefa (mesma chave) não entra duas vezes. */
    public function enfileirar(Tarefa $t): bool
    {
        global $wpdb;
        $tabela = Esquema::fila();
        $n = $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO $tabela (tipo, chave, blog_id, dados, prioridade, max_tentativas) VALUES (%s, %s, %d, %s, %d, %d)",
            $t->tipo->value, $t->chave(), $t->blogId, $t->json(), $t->tipo->prioridade(), $t->tipo->maxTentativas(),
        ));
        if ($n === 1) {
            do_action('portal_saberes/fila_nova', $t);
            return true;
        }
        // Já existia (o mesmo arquivo reservado de novo, ou um exame repetido): a tarefa volta a valer com os dados
        // novos, do zero. Só a que está rodando agora não é tocada (o dono dela termina; quem pediu de novo espera).
        $n = $wpdb->query($wpdb->prepare(
            "UPDATE $tabela SET estado = 'pendente', blog_id = %d, dados = %s, tentativas = 0, erro = '', disponivel_em = NOW()
             WHERE chave = %s AND estado IN ('pendente', 'feita', 'falhou')",
            $t->blogId, $t->json(), $t->chave(),
        ));
        if ($n === 1) {
            do_action('portal_saberes/fila_nova', $t);
            return true;
        }
        // 0 linhas: está rodando agora, ou já pendente com os mesmos dados (o MySQL não conta linha que não mudou)
        return in_array($wpdb->get_var($wpdb->prepare("SELECT estado FROM $tabela WHERE chave = %s", $t->chave())), ['pendente', 'processando'], true);
    }

    /**
     * Pega a próxima tarefa disponível para $dono (prioridade, depois a mais antiga).
     * @return array{id:int,tipo:string,blog_id:int,dados:string,tentativas:int,max_tentativas:int}|null
     */
    public function pegar(string $dono, ?array $tipos = null): ?array
    {
        global $wpdb;
        $tabela = Esquema::fila();
        // Cada trabalhador só pega os tipos dele (o de mídia roda isolado, com ffmpeg; o comum não tem)
        $tipos = array_map(static fn(TipoTarefa $t): string => $t->value, $tipos ?? TipoTarefa::comuns());
        $lista = implode(', ', array_fill(0, count($tipos), '%s'));
        $n = $wpdb->query($wpdb->prepare(
            "UPDATE $tabela SET estado = 'processando', dono = %s, travada_em = NOW(), tentativas = tentativas + 1
             WHERE estado = 'pendente' AND disponivel_em <= NOW() AND tentativas < max_tentativas AND tipo IN ($lista)
             ORDER BY prioridade, disponivel_em, id LIMIT 1",
            $dono, ...$tipos,
        ));
        if ($n !== 1) {
            return null;
        }
        $l = $wpdb->get_row($wpdb->prepare("SELECT id, tipo, blog_id, dados, tentativas, max_tentativas FROM $tabela WHERE dono = %s AND estado = 'processando' ORDER BY travada_em DESC, id DESC LIMIT 1", $dono), ARRAY_A);
        return $l ? ['id' => (int) $l['id'], 'tipo' => (string) $l['tipo'], 'blog_id' => (int) $l['blog_id'], 'dados' => (string) $l['dados'],
            'tentativas' => (int) $l['tentativas'], 'max_tentativas' => (int) $l['max_tentativas']] : null;
    }

    /** Terminou bem. Só o dono atual conclui (se a tarefa foi recuperada por travar, o antigo dono não mexe). */
    /**
     * Lote em andamento de um site, contado no banco (recarregar a página não perde o progresso): começa
     * quando entrou a tarefa ativa mais antiga e inclui as que terminaram desde então.
     * @return array<string, array{pendente:int,processando:int,feita:int,falhou:int}> por tipo
     */
    public function lote(int $blogId): array
    {
        global $wpdb;
        $tabela = Esquema::fila();
        $inicio = $wpdb->get_var($wpdb->prepare("SELECT MIN(disponivel_em) FROM $tabela WHERE blog_id = %d AND estado IN ('pendente', 'processando')", $blogId));
        if (!$inicio) {
            return [];
        }
        $saida = [];
        $linhas = (array) $wpdb->get_results($wpdb->prepare(
            "SELECT tipo, estado, COUNT(*) AS n FROM $tabela WHERE blog_id = %d AND (estado IN ('pendente', 'processando') OR atualizado >= %s) GROUP BY tipo, estado",
            $blogId, $inicio,
        ), ARRAY_A);
        foreach ($linhas as $l) {
            $saida[$l['tipo']] ??= ['pendente' => 0, 'processando' => 0, 'feita' => 0, 'falhou' => 0];
            $saida[$l['tipo']][$l['estado']] = (int) $l['n'];
        }
        return $saida;
    }

    /** As tarefas em processamento agora (para citar os arquivos pelo nome). @return list<array{tipo:string,dados:string}> */
    public function processandoAgora(int $blogId, int $limite): array
    {
        global $wpdb;
        return (array) $wpdb->get_results($wpdb->prepare(
            'SELECT tipo, dados FROM ' . Esquema::fila() . " WHERE blog_id = %d AND estado = 'processando' ORDER BY prioridade, id LIMIT %d",
            $blogId, $limite,
        ), ARRAY_A);
    }

    /** Quantas tarefas de um site ainda estão na fila (consulta barata, para cada página do painel). */
    public function quantasEmAndamento(int $blogId): int
    {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . Esquema::fila() . " WHERE blog_id = %d AND estado IN ('pendente', 'processando')", $blogId));
    }

    /** Sinal de vida de uma tarefa longa: ela continua sendo de $dono e não é tida como travada. */
    public function renovar(int $id, string $dono): bool
    {
        global $wpdb;
        return $wpdb->query($wpdb->prepare('UPDATE ' . Esquema::fila() . " SET travada_em = NOW() WHERE id = %d AND dono = %s AND estado = 'processando'", $id, $dono)) === 1;
    }

    public function concluir(int $id, string $dono): bool
    {
        global $wpdb;
        return $wpdb->query($wpdb->prepare('UPDATE ' . Esquema::fila() . " SET estado = 'feita', dono = NULL, travada_em = NULL, erro = '' WHERE id = %d AND dono = %s AND estado = 'processando'", $id, $dono)) === 1;
    }

    /**
     * Falhou. $definitiva (dado inválido) ou sem tentativas sobrando: fica como falha.
     * Senão volta para a fila com espera crescente (Repeticao).
     * @return bool true = vai tentar de novo
     */
    public function falhar(int $id, string $dono, string $erro, bool $definitiva = false): bool
    {
        global $wpdb;
        $tabela = Esquema::fila();
        $l = $wpdb->get_row($wpdb->prepare("SELECT tipo, tentativas FROM $tabela WHERE id = %d AND dono = %s AND estado = 'processando'", $id, $dono), ARRAY_A);
        if (!$l) {
            return false;
        }
        $tipo = TipoTarefa::from((string) $l['tipo']);
        $erro = mb_substr($erro, 0, 300);
        if ($definitiva || Repeticao::desistir((int) $l['tentativas'], $tipo)) {
            $wpdb->query($wpdb->prepare("UPDATE $tabela SET estado = 'falhou', dono = NULL, travada_em = NULL, erro = %s WHERE id = %d AND dono = %s", $erro, $id, $dono));
            return false;
        }
        $espera = Repeticao::espera((int) $l['tentativas'], random_int(0, 30));
        $wpdb->query($wpdb->prepare("UPDATE $tabela SET estado = 'pendente', dono = NULL, travada_em = NULL, erro = %s, disponivel_em = NOW() + INTERVAL %d SECOND WHERE id = %d AND dono = %s", $erro, $espera, $id, $dono));
        return true;
    }

    /**
     * Tarefas presas em "processando" além do limite (processo morto no meio): voltam para a fila,
     * ou viram falha se já gastaram as tentativas. @return list<array{id:int,chave:string,falhou:bool}>
     */
    public function recuperarTravadas(): array
    {
        global $wpdb;
        $tabela = Esquema::fila();
        $saida = [];
        foreach (TipoTarefa::cases() as $tipo) {
            $linhas = (array) $wpdb->get_results($wpdb->prepare(
                "SELECT id, chave, dono, tentativas, max_tentativas FROM $tabela WHERE tipo = %s AND estado = 'processando' AND travada_em < (NOW() - INTERVAL %d SECOND)",
                $tipo->value, $tipo->limiteSegundos(),
            ), ARRAY_A);
            foreach ($linhas as $l) {
                $falhou = (int) $l['tentativas'] >= (int) $l['max_tentativas'];
                $n = $wpdb->query($wpdb->prepare(
                    "UPDATE $tabela SET estado = %s, dono = NULL, travada_em = NULL, erro = %s WHERE id = %d AND dono = %s AND estado = 'processando'",
                    $falhou ? 'falhou' : 'pendente', 'O trabalho parou no meio (tempo esgotado).', (int) $l['id'], (string) $l['dono'],
                ));
                if ($n === 1) {
                    $saida[] = ['id' => (int) $l['id'], 'chave' => (string) $l['chave'], 'falhou' => $falhou];
                }
            }
        }
        return $saida;
    }

    /** Estado de uma tarefa pela chave (para a tela). @return array{estado:string,tentativas:int,erro:string}|null */
    public function situacao(string $chave): ?array
    {
        global $wpdb;
        $l = $wpdb->get_row($wpdb->prepare('SELECT estado, tentativas, erro FROM ' . Esquema::fila() . ' WHERE chave = %s', $chave), ARRAY_A);
        return $l ? ['estado' => (string) $l['estado'], 'tentativas' => (int) $l['tentativas'], 'erro' => (string) $l['erro']] : null;
    }

    /** Contagem por estado (saúde do portal). @return array<string,int> */
    public function contagem(): array
    {
        global $wpdb;
        $saida = ['pendente' => 0, 'processando' => 0, 'feita' => 0, 'falhou' => 0];
        foreach ((array) $wpdb->get_results('SELECT estado, COUNT(*) AS n FROM ' . Esquema::fila() . ' GROUP BY estado', ARRAY_A) as $l) {
            $saida[(string) $l['estado']] = (int) $l['n'];
        }
        return $saida;
    }

    /** Segundos que a tarefa pendente mais antiga já espera (0 = fila vazia). */
    public function atraso(): int
    {
        global $wpdb;
        return max(0, (int) $wpdb->get_var('SELECT TIMESTAMPDIFF(SECOND, MIN(disponivel_em), NOW()) FROM ' . Esquema::fila() . " WHERE estado = 'pendente' AND disponivel_em <= NOW()"));
    }

    /**
     * Ao subir, o trabalhador devolve à fila o que a vida anterior dele deixou pela metade (reinício, docker stop).
     * Só serve para um processo por máquina: o prefixo é o nome da máquina. @return int tarefas devolvidas
     */
    public function devolverDaMaquina(string $maquina): int
    {
        global $wpdb;
        if ($maquina === '') {
            return 0;
        }
        return (int) $wpdb->query($wpdb->prepare(
            'UPDATE ' . Esquema::fila() . " SET estado = IF(tentativas >= max_tentativas, 'falhou', 'pendente'), dono = NULL, travada_em = NULL,
             erro = 'O trabalho foi interrompido por um reinício.', disponivel_em = NOW() WHERE estado = 'processando' AND dono LIKE %s",
            $wpdb->esc_like($maquina . ':') . '%',
        ));
    }

    /** Tarefas terminadas há mais de $dias saem da tabela (as que falharam ficam o dobro, para conferência). */
    public function limpar(int $dias): int
    {
        global $wpdb;
        return (int) $wpdb->query($wpdb->prepare(
            'DELETE FROM ' . Esquema::fila() . " WHERE (estado = 'feita' AND atualizado < (NOW() - INTERVAL %d DAY)) OR (estado = 'falhou' AND atualizado < (NOW() - INTERVAL %d DAY))",
            $dias, $dias * 2,
        ));
    }
}
