<?php
declare(strict_types=1);

namespace PortalSaberes\Fila;

use PortalSaberes\Domain\Fila\FalhaTemporaria;
use PortalSaberes\Domain\Fila\Tarefa;
use PortalSaberes\Domain\Fila\TarefaInvalida;
use PortalSaberes\Domain\Fila\TipoTarefa;
use PortalSaberes\Envio\AnexosNaFila;
use PortalSaberes\Envio\RecebimentoArquivos;
use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Midia\ProcessadorMidia;

/**
 * Tira tarefas da fila e executa, uma de cada vez, no site de cada uma.
 * Falha temporária volta para a fila com espera crescente; dado inválido falha na hora; erro inesperado
 * conta como temporário (com registro no log). Esgotadas as tentativas, quem enviou fica sabendo (desistir).
 * Usado pelo trabalhador dedicado (bin/fila.php) e, se ele estiver parado, pelo WP-Cron (FilaDoPortal).
 */
final class Trabalhador
{
    /** Opção da rede com a hora do último sinal do trabalhador dedicado. */
    public const BATIMENTO = 'ps_fila_batimento';
    /** Sem sinal há mais que isso, o trabalhador dedicado é tido como parado. */
    public const SEM_SINAL = 90;

    private string $id;

    public function __construct(
        private FilaRepository $fila,
        private RecebimentoArquivos $recebimento,
        private AnexosNaFila $anexos,
        ?string $id = null,
        private ?ProcessadorMidia $midia = null,
    ) {
        $this->id = $id ?? (gethostname() ?: 'php') . ':' . getmypid();
    }

    /**
     * Processa até $max tarefas ou até passar $segundos (o que vier primeiro).
     * @param callable(array):void|null $relatar recebe um resumo de cada tarefa (para o log)
     * @return array{feitas:int,repetir:int,falhas:int}
     */
    /** @param list<TipoTarefa>|null $tipos o que este trabalhador pega (null = os comuns, sem mídia) */
    public function processar(int $max, float $segundos, ?callable $relatar = null, ?array $tipos = null): array
    {
        $fim = microtime(true) + $segundos;
        $placar = ['feitas' => 0, 'repetir' => 0, 'falhas' => 0];
        foreach ($this->fila->recuperarTravadas() as $r) {
            $relatar && $relatar(['evento' => 'recuperada', 'id' => $r['id'], 'chave' => $r['chave'], 'falhou' => $r['falhou']]);
            if ($r['falhou']) {
                $this->desistirPelaChave($r['chave'], 'O trabalho parou no meio várias vezes.');
            }
        }
        for ($n = 0; $n < $max && microtime(true) < $fim; $n++) {
            $dono = $this->id . ':' . bin2hex(random_bytes(4)); // um dono por tarefa pega: só quem pegou conclui
            $linha = $this->fila->pegar($dono, $tipos);
            if ($linha === null) {
                break;
            }
            $inicio = microtime(true);
            $resultado = $this->executar($linha, $dono);
            $placar[$resultado[0]]++;
            $relatar && $relatar(['evento' => $resultado[0], 'id' => $linha['id'], 'tipo' => $linha['tipo'], 'tentativa' => $linha['tentativas'],
                'detalhe' => $resultado[1], 'ms' => (int) round((microtime(true) - $inicio) * 1000)]);
            wp_cache_flush_runtime(); // trabalhador longo: cache da memória não cresce sem parar
        }
        return $placar;
    }

    /** @return array{0:'feitas'|'repetir'|'falhas',1:string} */
    private function executar(array $linha, string $dono): array
    {
        try {
            $t = Tarefa::daFila($linha['tipo'], $linha['blog_id'], $linha['dados']);
        } catch (TarefaInvalida $e) {
            $this->fila->falhar($linha['id'], $dono, $e->getMessage(), true);
            return ['falhas', $e->getMessage()];
        }
        if (!get_site($t->blogId)) {
            $this->fila->falhar($linha['id'], $dono, 'O site da tarefa não existe mais.', true);
            return ['falhas', 'site inexistente'];
        }
        switch_to_blog($t->blogId);
        try {
            $detalhe = match ($t->tipo) {
                TipoTarefa::Inspecionar => $this->recebimento->inspecionar($t->codigo()),
                TipoTarefa::Anexar => $this->anexos->executar($t),
                TipoTarefa::Midia => ($this->midia ?? throw new FalhaTemporaria('Este trabalhador não processa mídia.'))
                    ->processar($t->anexo(), fn(): bool => $this->fila->renovar($linha['id'], $dono)),
            };
            $this->fila->concluir($linha['id'], $dono);
            return ['feitas', $detalhe];
        } catch (FalhaTemporaria $e) {
            return $this->falhou($t, $linha, $dono, $e->getMessage());
        } catch (\Throwable $e) {
            error_log(sprintf('[portal-saberes fila] tarefa %d (%s): %s em %s:%d', $linha['id'], $linha['tipo'], $e->getMessage(), $e->getFile(), $e->getLine()));
            return $this->falhou($t, $linha, $dono, 'Erro inesperado ao processar.');
        } finally {
            restore_current_blog();
        }
    }

    /** @return array{0:'repetir'|'falhas',1:string} */
    private function falhou(Tarefa $t, array $linha, string $dono, string $erro): array
    {
        if ($this->fila->falhar($linha['id'], $dono, $erro)) {
            return ['repetir', $erro];
        }
        $this->desistir($t, $erro);
        return ['falhas', $erro];
    }

    private function desistir(Tarefa $t, string $erro): void
    {
        switch_to_blog($t->blogId);
        try {
            match ($t->tipo) {
                TipoTarefa::Inspecionar => $this->recebimento->desistir($t->codigo(), $erro),
                TipoTarefa::Anexar => $this->anexos->desistir($t, $erro),
                TipoTarefa::Midia => $this->midia?->desistir($t->anexo(), $erro),
            };
        } finally {
            restore_current_blog();
        }
    }

    private function desistirPelaChave(string $chave, string $erro): void
    {
        global $wpdb;
        $l = $wpdb->get_row($wpdb->prepare('SELECT tipo, blog_id, dados FROM ' . \PortalSaberes\Infrastructure\Esquema::fila() . ' WHERE chave = %s', $chave), ARRAY_A);
        if (!$l) {
            return;
        }
        try {
            $this->desistir(Tarefa::daFila((string) $l['tipo'], (int) $l['blog_id'], (string) $l['dados']), $erro);
        } catch (TarefaInvalida) {
            // dado ilegível: não há a quem avisar
        }
    }

    /** O trabalhador dedicado ('fila', ou 'midia' para o isolado de mídia) deu sinal há pouco? */
    public static function dedicadoAtivo(string $papel = 'fila'): bool
    {
        return time() - (int) get_site_option(self::batimento($papel), 0) <= self::SEM_SINAL;
    }

    public static function sinal(string $papel = 'fila'): void
    {
        update_site_option(self::batimento($papel), time());
    }

    private static function batimento(string $papel): string
    {
        return $papel === 'fila' ? self::BATIMENTO : self::BATIMENTO . '_' . sanitize_key($papel);
    }
}
