<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Armazenamento;

use PortalSaberes\Infrastructure\Segredos\CofreSegredos;

/**
 * Configuração do S3: bucket, região e endereços vêm do ambiente (.env → PS_S3_*); chave e segredo vêm do cofre
 * (cifrados pela tela, ou PS_S3_CHAVE e PS_S3_SEGREDO). Sem bucket ou sem credenciais, o armazenamento fica desligado.
 */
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

    public static function doAmbiente(CofreSegredos $cofre): ?self
    {
        $base = self::semCredenciais();
        $chave = $cofre->valor('s3_chave');
        $segredo = $cofre->valor('s3_segredo');
        return $base && $chave !== '' && $segredo !== '' ? $base->comCredenciais($chave, $segredo) : null;
    }

    /** Bucket e endereços do ambiente, ainda sem chave e segredo; null = armazenamento não configurado. */
    public static function semCredenciais(): ?self
    {
        $e = static fn(string $n, string $p = ''): string => trim((string) (getenv($n) ?: $p));
        $bucket = $e('PS_S3_BUCKET');
        if ($bucket === '' || $e('PS_S3_ENDPOINT') === '') {
            return null;
        }
        return new self(
            $bucket,
            $e('PS_S3_REGIAO', 'us-east-1'),
            rtrim($e('PS_S3_ENDPOINT'), '/'),
            rtrim($e('PS_S3_ENDPOINT_PUBLICO') ?: $e('PS_S3_ENDPOINT'), '/'),
            rtrim($e('PS_S3_CDN'), '/'),
            '',
            '',
            max(60, (int) $e('PS_S3_LINK_MINUTOS', '15') * 60),
        );
    }

    public function comCredenciais(string $chave, string $segredo): self
    {
        return new self($this->bucket, $this->regiao, $this->endpoint, $this->endpointPublico, $this->cdn, $chave, $segredo, $this->linkSegundos);
    }

    /** O segredo nunca aparece em var_dump, print_r ou registro de erro. */
    public function __debugInfo(): array
    {
        return ['bucket' => $this->bucket, 'endpoint' => $this->endpoint, 'chave' => '[oculta]', 'segredo' => '[oculto]'];
    }
}
