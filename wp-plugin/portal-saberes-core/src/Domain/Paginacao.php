<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Paginação de uma lista: página pedida, itens por página e total. Sem WordPress.
 * Página fora do intervalo não é corrigida em silêncio: existe() diz se ela deve responder 404.
 */
final class Paginacao
{
    public readonly int $pagina;
    public readonly int $porPagina;
    public readonly int $total;

    public function __construct(int $pagina, int $porPagina, int $total)
    {
        $this->pagina = max(1, $pagina);
        $this->porPagina = max(1, $porPagina);
        $this->total = max(0, $total);
    }

    /** Página pedida pela URL: só dígitos, sem zero à esquerda, até 9999; o resto vira 0 (inexistente). */
    public static function lerPagina(mixed $valor): int
    {
        if ($valor === null || $valor === '') {
            return 1;
        }
        return is_scalar($valor) && preg_match('/^[1-9]\d{0,3}$/', (string) $valor) ? (int) $valor : 0;
    }

    public function paginas(): int
    {
        return max(1, (int) ceil($this->total / $this->porPagina));
    }

    public function existe(): bool
    {
        return $this->pagina <= $this->paginas();
    }

    public function deslocamento(): int
    {
        return ($this->pagina - 1) * $this->porPagina;
    }

    public function temVarias(): bool
    {
        return $this->paginas() > 1;
    }

    /** Página em que fica o item de posição $posicao (0 = primeiro). */
    public static function paginaDaPosicao(int $posicao, int $porPagina): int
    {
        return intdiv(max(0, $posicao), max(1, $porPagina)) + 1;
    }

    /**
     * Números a mostrar: primeira, última e vizinhas da atual; null marca o salto (…).
     * @return list<int|null>
     */
    public function numeros(int $vizinhas = 1): array
    {
        $n = $this->paginas();
        $saida = [];
        $anterior = 0;
        for ($i = 1; $i <= $n; $i++) {
            if ($i === 1 || $i === $n || abs($i - $this->pagina) <= $vizinhas) {
                if ($anterior && $i - $anterior > 1) {
                    $saida[] = $i - $anterior === 2 ? $anterior + 1 : null;
                }
                $saida[] = $i;
                $anterior = $i;
            }
        }
        return $saida;
    }
}
