<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Arquivo\Antivirus;
use PortalSaberes\Domain\Arquivo\AntivirusIndisponivel;

/**
 * Antivírus ClamAV pela rede (clamd, comando INSTREAM): o arquivo vai em pedaços pelo socket,
 * sem precisar de pasta compartilhada entre os contêineres. Qualquer falha = AntivirusIndisponivel
 * (o envio é recusado: nunca aceita sem exame). Configuração: PS_CLAMAV_HOST, PS_CLAMAV_PORTA.
 */
final class ClamAv implements Antivirus
{
    private const PEDACO = 1024 * 1024;

    public function __construct(private string $host, private int $porta, private int $segundos = 300) {}

    /** @param int $segundos quanto esperar a resposta: longo para examinar arquivos grandes, curto para só perguntar se está no ar */
    public static function doAmbiente(int $segundos = 300): self
    {
        return new self((string) (getenv('PS_CLAMAV_HOST') ?: 'clamav'), (int) (getenv('PS_CLAMAV_PORTA') ?: 3310), $segundos);
    }

    public function examinar(string $caminho): string
    {
        $resposta = $this->conversar(function ($sock) use ($caminho): void {
            $f = fopen($caminho, 'rb');
            if ($f === false) {
                throw new AntivirusIndisponivel('Arquivo ilegível.');
            }
            try {
                $this->escrever($sock, "zINSTREAM\0");
                while (!feof($f)) {
                    $pedaco = (string) fread($f, self::PEDACO);
                    if ($pedaco !== '') {
                        $this->escrever($sock, pack('N', strlen($pedaco)) . $pedaco);
                    }
                }
                $this->escrever($sock, pack('N', 0));
            } finally {
                fclose($f);
            }
        });
        // "stream: OK" | "stream: <ameaça> FOUND" | "INSTREAM size limit exceeded. ERROR" | "... ERROR"
        if (preg_match('/^stream: OK$/', $resposta)) {
            return '';
        }
        if (preg_match('/^stream: (.+) FOUND$/', $resposta, $m)) {
            return mb_substr(trim($m[1]), 0, 120);
        }
        throw new AntivirusIndisponivel('Resposta do antivírus: ' . $resposta);
    }

    /** Para o painel de saúde e os testes: o clamd responde? */
    public function responde(): bool
    {
        try {
            return $this->conversar(fn($s) => $this->escrever($s, "zPING\0")) === 'PONG';
        } catch (AntivirusIndisponivel) {
            return false;
        }
    }

    private function conversar(callable $enviar): string
    {
        $sock = @stream_socket_client("tcp://{$this->host}:{$this->porta}", $erro, $msg, 5);
        if ($sock === false) {
            throw new AntivirusIndisponivel("Sem conexão com o antivírus ($msg).");
        }
        stream_set_timeout($sock, $this->segundos);
        try {
            $enviar($sock);
            $resposta = (string) stream_get_contents($sock, 4096);
            if (stream_get_meta_data($sock)['timed_out']) {
                throw new AntivirusIndisponivel('O antivírus demorou demais para responder.');
            }
            return trim($resposta, "\0\n ");
        } finally {
            fclose($sock);
        }
    }

    private function escrever($sock, string $dados): void
    {
        for ($feito = 0, $total = strlen($dados); $feito < $total; $feito += $n) {
            $n = @fwrite($sock, substr($dados, $feito));
            if ($n === false || $n === 0) {
                throw new AntivirusIndisponivel('A conexão com o antivírus caiu durante o exame.');
            }
        }
    }
}
