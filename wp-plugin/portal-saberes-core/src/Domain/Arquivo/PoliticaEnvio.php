<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/**
 * O que a rede aceita no envio ao acervo: tipos ligados, tamanho máximo de cada um e cota diária por pessoa.
 * Vem da configuração da rede, mas nunca passa dos tetos do código (TipoArquivo::maxBytes e as constantes abaixo),
 * que são o que o banco e o servidor suportam.
 */
final class PoliticaEnvio
{
    private const MB = 1024 * 1024;
    private const GB = 1024 * self::MB;
    public const TETO_ARQUIVOS_DIA = 200;
    public const TETO_GB_DIA = 4;
    public const PADRAO_ARQUIVOS_DIA = 40;
    /** Sempre ligado: capas de áreas e painéis são imagens. */
    public const SEMPRE = TipoArquivo::Imagem;

    /**
     * @param list<string> $ativos valores de TipoArquivo
     * @param array<string,int> $limitesMb tipo => MB
     */
    private function __construct(
        private readonly array $ativos,
        private readonly array $limitesMb,
        public readonly int $arquivosDia,
        public readonly int $gbDia,
    ) {}

    /** Tudo ligado, no teto. */
    public static function padrao(): self
    {
        return self::de([]);
    }

    /** @param array{ativos?:list<string>,limites_mb?:array<string,int>,arquivos_dia?:int,gb_dia?:int} $cfg */
    public static function de(array $cfg): self
    {
        $tipos = array_map(static fn(TipoArquivo $t): string => $t->value, TipoArquivo::cases());
        $ativos = isset($cfg['ativos']) && is_array($cfg['ativos']) ? array_values(array_intersect($tipos, [...$cfg['ativos'], self::SEMPRE->value])) : $tipos;
        $limites = [];
        foreach (TipoArquivo::cases() as $t) {
            $teto = intdiv($t->maxBytes(), self::MB);
            $limites[$t->value] = self::entre((int) ($cfg['limites_mb'][$t->value] ?? $teto), 1, $teto);
        }
        return new self(
            $ativos,
            $limites,
            self::entre((int) ($cfg['arquivos_dia'] ?? self::PADRAO_ARQUIVOS_DIA), 1, self::TETO_ARQUIVOS_DIA),
            self::entre((int) ($cfg['gb_dia'] ?? self::TETO_GB_DIA), 1, self::TETO_GB_DIA),
        );
    }

    public function aceita(TipoArquivo $t): bool
    {
        return in_array($t->value, $this->ativos, true);
    }

    public function limiteBytes(TipoArquivo $t): int
    {
        return $this->limitesMb[$t->value] * self::MB;
    }

    public function limiteMb(TipoArquivo $t): int
    {
        return $this->limitesMb[$t->value];
    }

    /** O maior limite entre os tipos ligados: teto no início do envio, quando o tipo ainda não é conhecido. */
    public function maiorLimite(): int
    {
        $ligados = array_filter(TipoArquivo::cases(), [$this, 'aceita']);
        return $ligados ? max(array_map([$this, 'limiteBytes'], $ligados)) : 0;
    }

    public function bytesDia(): int
    {
        return $this->gbDia * self::GB;
    }

    /** @return list<TipoArquivo> */
    public function tiposAceitos(): array
    {
        return array_values(array_filter(TipoArquivo::cases(), [$this, 'aceita']));
    }

    /** Frase para quem envia: "imagem (JPG, PNG, WEBP), vídeo (MP4, WEBM)". */
    public function listaParaPessoas(): string
    {
        $partes = [];
        foreach ($this->tiposAceitos() as $t) {
            $ext = [];
            foreach (Formato::cases() as $f) {
                if ($f->tipo() === $t) {
                    $ext[] = strtoupper($f->extensao());
                }
            }
            $partes[] = $t->rotulo() . ' (' . implode(', ', $ext) . ')';
        }
        return implode(', ', $partes);
    }

    private static function entre(int $v, int $min, int $max): int
    {
        return max($min, min($max, $v));
    }
}
