<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/**
 * Onde o arquivo fica enquanto chega em partes e é examinado: FORA da pasta pública do site
 * (nada aqui tem URL), com nome = código aleatório (nunca o nome enviado), sem permissão de execução.
 * Pasta em PS_QUARENTENA (no Docker, um volume próprio); padrão: pasta temporária do sistema.
 */
final class Quarentena
{
    public function __construct(private string $pasta) {}

    public static function doAmbiente(): self
    {
        return new self(rtrim((string) (getenv('PS_QUARENTENA') ?: sys_get_temp_dir() . '/ps-quarentena'), '/'));
    }

    public function caminho(string $codigo): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $codigo)) {
            throw new \InvalidArgumentException('Código inválido.'); // nunca monta caminho com entrada livre
        }
        return $this->pasta . '/' . $codigo . '.bin';
    }

    public function tamanho(string $codigo): int
    {
        $c = $this->caminho($codigo);
        clearstatcache(true, $c);
        return is_file($c) ? (int) filesize($c) : 0;
    }

    /**
     * Acrescenta uma parte. Só aceita a parte que começa exatamente onde o arquivo termina:
     * partes fora de ordem, repetidas ou sobrepostas são recusadas (sem reescrever o que já chegou).
     */
    public function acrescentar(string $codigo, int $inicio, string $dados, int $limite): bool
    {
        $this->prepararPasta();
        $c = $this->caminho($codigo);
        $f = fopen($c, 'ab');
        if ($f === false || !flock($f, LOCK_EX)) {
            return false;
        }
        try {
            clearstatcache(true, $c);
            $atual = (int) filesize($c);
            if ($inicio !== $atual || $atual + strlen($dados) > $limite) {
                return false;
            }
            return fwrite($f, $dados) === strlen($dados);
        } finally {
            flock($f, LOCK_UN);
            fclose($f);
        }
    }

    public function remover(string $codigo): void
    {
        $c = $this->caminho($codigo);
        if (is_file($c)) {
            unlink($c);
        }
    }

    private function prepararPasta(): void
    {
        if (!is_dir($this->pasta)) {
            mkdir($this->pasta, 0700, true);
        }
    }
}
