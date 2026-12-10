<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Midia;

use PortalSaberes\Domain\Fila\FalhaTemporaria;

/**
 * Roda ffmpeg, ffprobe e exiftool sobre arquivo enviado por terceiros: sem shell (argumentos em lista),
 * com prioridade baixa, limite de memória, de tamanho de arquivo gravado e de tempo. Enquanto roda, chama
 * $vivo a cada 30 s (sinal de vida da tarefa na fila). O isolamento de verdade é o serviço "midia" do Docker
 * (sem internet, raiz só leitura, sem privilégios); isto é a segunda camada.
 */
final class ExecucaoSegura
{
    public function __construct(
        private int $memoriaMb = 3072,
        private int $arquivoMaxMb = 16384,
    ) {}

    /**
     * @param list<string> $args programa e argumentos
     * @param callable():mixed|null $vivo
     * @param callable(string):void|null $linha cada linha da saída padrão (progresso do ffmpeg)
     * @return string a saída padrão
     */
    public function rodar(array $args, int $segundos, ?callable $vivo = null, ?callable $linha = null): string
    {
        $cmd = ['prlimit', '--as=' . ($this->memoriaMb * 1048576), '--fsize=' . ($this->arquivoMaxMb * 1048576), '--nofile=256', '--core=0', '--',
            'nice', '-n', '10', ...$args];
        $proc = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $canos, null, ['LC_ALL' => 'C', 'PATH' => '/usr/local/bin:/usr/bin:/bin']);
        if (!is_resource($proc)) {
            throw new FalhaTemporaria('Não foi possível iniciar ' . basename($args[0]) . '.');
        }
        stream_set_blocking($canos[1], false);
        stream_set_blocking($canos[2], false);
        $saida = '';
        $erro = '';
        $resto = '';
        $fim = microtime(true) + $segundos;
        $sinal = microtime(true);
        $estourou = false;
        while (true) {
            $ler = [$canos[1], $canos[2]];
            $w = $e = null;
            if (@stream_select($ler, $w, $e, 1) > 0) {
                foreach ($ler as $c) {
                    $pedaco = (string) fread($c, 65536);
                    if ($c === $canos[1]) {
                        $saida .= $pedaco;
                        if ($linha) {
                            $resto .= $pedaco;
                            while (($p = strpos($resto, "\n")) !== false) {
                                $linha(substr($resto, 0, $p));
                                $resto = substr($resto, $p + 1);
                            }
                        }
                        if (strlen($saida) > 8 * 1048576) {
                            $saida = substr($saida, -1048576); // saída enorme não acumula na memória
                        }
                    } else {
                        $erro = substr($erro . $pedaco, -8192);
                    }
                }
            }
            $st = proc_get_status($proc);
            if (!$st['running']) {
                $saida .= (string) stream_get_contents($canos[1]);
                $erro = substr($erro . (string) stream_get_contents($canos[2]), -8192);
                $codigo = $st['exitcode'];
                break;
            }
            if (microtime(true) > $fim) {
                $estourou = true;
                proc_terminate($proc, 9);
                $codigo = -1;
                break;
            }
            if ($vivo && microtime(true) - $sinal >= 30) {
                $vivo();
                $sinal = microtime(true);
            }
        }
        fclose($canos[1]);
        fclose($canos[2]);
        proc_close($proc);
        if ($estourou) {
            throw new \RuntimeException(sprintf('%s passou do tempo (%d s).', basename($args[0]), $segundos));
        }
        if ($codigo !== 0) {
            throw new \RuntimeException(sprintf('%s falhou (código %d): %s', basename($args[0]), $codigo, trim(substr($erro, -600))));
        }
        return $saida;
    }
}
