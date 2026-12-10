<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;

/**
 * As versões já prontas de uma mídia (valor imutável, guardado nos metadados do anexo).
 * ESQUEMA muda quando o jeito de processar muda: mídia de esquema antigo volta a ser processada.
 */
final class VersoesMidia
{
    public const ESQUEMA = 2; // 2: vídeo sem trilha de horário (timecode)

    /** @param array<string, array{arquivo:string,bytes:int}> $arquivos por VersaoMidia->value */
    private function __construct(
        public readonly TipoArquivo $tipo,
        private readonly array $arquivos,
        public readonly int $esquema,
    ) {}

    /** @param array<string, array{arquivo:string,bytes:int}> $arquivos */
    public static function novas(TipoArquivo $tipo, array $arquivos): self
    {
        return new self($tipo, $arquivos, self::ESQUEMA);
    }

    public static function daMeta(mixed $m): ?self
    {
        if (!is_array($m) || !($tipo = TipoArquivo::tryFrom((string) ($m['tipo'] ?? '')))) {
            return null;
        }
        $arquivos = array_filter((array) ($m['arquivos'] ?? []), static fn($a): bool => is_array($a) && is_string($a['arquivo'] ?? null));
        return new self($tipo, $arquivos, (int) ($m['esquema'] ?? 0));
    }

    public function paraMeta(): array
    {
        return ['tipo' => $this->tipo->value, 'esquema' => $this->esquema, 'arquivos' => $this->arquivos];
    }

    public function arquivo(VersaoMidia $v): ?string
    {
        return $this->arquivos[$v->value]['arquivo'] ?? null;
    }

    /** Nomes de todos os arquivos das versões (para o armazenamento e a limpeza). */
    public function nomes(): array
    {
        return array_values(array_column($this->arquivos, 'arquivo'));
    }

    /** Tem todas as versões do tipo, no esquema atual. */
    public function prontas(): bool
    {
        return $this->esquema === self::ESQUEMA
            && !array_diff(array_map(static fn(VersaoMidia $v): string => $v->value, VersaoMidia::de($this->tipo)), array_keys($this->arquivos));
    }
}
