<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Registro;

/**
 * Filtros do registro de alterações, lidos da URL. Sem WordPress.
 * Cada filtro só aceita valores da lista que a tela oferece: o que vier fora dela é ignorado
 * (o filtro volta para "todos") e invalidos() diz quais foram, para a tela avisar.
 */
final class FiltroRegistro
{
    /** Períodos oferecidos: chave da URL => dias para trás (0 = só hoje). */
    public const PERIODOS = ['hoje' => 0, '7' => 7, '30' => 30, '90' => 90];

    /** @param list<string> $invalidos */
    private function __construct(
        public readonly string $onde,    // '' | 'rede' | 'site:<id>'
        public readonly string $acao,    // '' | ação conhecida
        public readonly int $quem,       // 0 | id de quem aparece no registro
        public readonly string $periodo, // '' | chave de PERIODOS
        private array $invalidos,
    ) {}

    /**
     * @param array<string,mixed> $url $_GET já sem barras
     * @param list<int> $sites sites que podem aparecer em "Onde"
     * @param list<string> $acoes ações conhecidas
     * @param list<int> $pessoas ids de quem aparece no registro
     */
    public static function daUrl(array $url, array $sites, array $acoes, array $pessoas): self
    {
        $invalidos = [];
        $texto = static fn(string $k): string => is_scalar($url[$k] ?? null) ? trim((string) $url[$k]) : '';

        $onde = $texto('onde');
        if ($onde !== '' && $onde !== 'rede' && !(preg_match('/^site:([1-9]\d{0,9})$/', $onde, $m) && in_array((int) $m[1], $sites, true))) {
            $invalidos[] = 'onde';
            $onde = '';
        }
        $acao = $texto('acao');
        if ($acao !== '' && !in_array($acao, $acoes, true)) {
            $invalidos[] = 'acao';
            $acao = '';
        }
        $quemTexto = $texto('quem');
        $quem = preg_match('/^[1-9]\d{0,19}$/', $quemTexto) ? (int) $quemTexto : 0;
        if ($quemTexto !== '' && !in_array($quem, $pessoas, true)) {
            $invalidos[] = 'quem';
            $quem = 0;
        }
        $periodo = $texto('periodo');
        if ($periodo !== '' && !array_key_exists($periodo, self::PERIODOS)) {
            $invalidos[] = 'periodo';
            $periodo = '';
        }
        return new self($onde, $acao, $quem, $periodo, $invalidos);
    }

    public static function vazio(): self
    {
        return new self('', '', 0, '', []);
    }

    public function ativo(): bool
    {
        return $this->onde !== '' || $this->acao !== '' || $this->quem > 0 || $this->periodo !== '';
    }

    /** Quantos filtros estão ligados (para o "Limpar filtros (2)"). */
    public function quantos(): int
    {
        return count(array_filter([$this->onde !== '', $this->acao !== '', $this->quem > 0, $this->periodo !== '']));
    }

    /** @return list<string> filtros que vieram com valor desconhecido na URL */
    public function invalidos(): array
    {
        return $this->invalidos;
    }

    /** null = rede e sites; 0 = só a rede; >0 = só aquele site. */
    public function site(): ?int
    {
        return $this->onde === '' ? null : ($this->onde === 'rede' ? 0 : (int) substr($this->onde, 5));
    }

    /** Dias para trás do período (0 = desde o início de hoje); null = sem período. */
    public function dias(): ?int
    {
        return $this->periodo === '' ? null : self::PERIODOS[$this->periodo];
    }

    /** Parâmetros para a URL (só os ligados), para a paginação e os links manterem os filtros. @return array<string,string> */
    public function query(): array
    {
        return array_filter(['onde' => $this->onde, 'acao' => $this->acao, 'quem' => $this->quem ? (string) $this->quem : '', 'periodo' => $this->periodo],
            static fn(string $v): bool => $v !== '');
    }
}
