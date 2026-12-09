<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Armazenamento;

/** Configuração do S3 vinda do ambiente (.env → PS_S3_*). Sem bucket, o armazenamento fica desligado. */
final class S3Config
{
    public function __construct(
        public readonly string $bucket,
        public readonly string $regiao,
        public readonly string $endpoint,        // usado pelo servidor (rede interna)
        public readonly string $endpointPublico, // usado pelos navegadores
        public readonly string $cdn,
        public readonly string $chave,
        public readonly string $segredo,
        public readonly int $linkSegundos,
    ) {}

    public static function doAmbiente(): ?self
    {
        $e = static fn(string $n, string $p = ''): string => trim((string) (getenv($n) ?: $p));
        $bucket = $e('PS_S3_BUCKET');
        if ($bucket === '' || $e('PS_S3_CHAVE') === '' || $e('PS_S3_SEGREDO') === '' || $e('PS_S3_ENDPOINT') === '') {
            return null;
        }
        return new self(
            $bucket,
            $e('PS_S3_REGIAO', 'us-east-1'),
            rtrim($e('PS_S3_ENDPOINT'), '/'),
            rtrim($e('PS_S3_ENDPOINT_PUBLICO') ?: $e('PS_S3_ENDPOINT'), '/'),
            rtrim($e('PS_S3_CDN'), '/'),
            $e('PS_S3_CHAVE'),
            $e('PS_S3_SEGREDO'),
            max(60, (int) $e('PS_S3_LINK_MINUTOS', '15') * 60),
        );
    }
}
