<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Armazenamento;

use PortalSaberes\Domain\Armazenamento;
use PortalSaberes\Domain\ChaveObjeto;
use PortalSaberes\Domain\Visibilidade;

/** Armazenamento em S3 (MinIO, AWS S3, Cloudflare R2...). Envio por streaming: vídeos grandes não vão para a memória. */
final class S3Armazenamento implements Armazenamento
{
    private AssinaturaS3 $assinatura;

    public function __construct(private S3Config $c)
    {
        $this->assinatura = new AssinaturaS3($c->chave, $c->segredo, $c->regiao);
    }

    public function enviar(ChaveObjeto $chave, string $caminhoLocal, string $tipoMime): void
    {
        if (!is_readable($caminhoLocal)) {
            throw new \RuntimeException("Arquivo local não encontrado: $caminhoLocal");
        }
        $url = $this->url($this->c->endpoint, $chave);
        $extras = [
            'content-type' => $tipoMime ?: 'application/octet-stream',
            'cache-control' => 'public, max-age=31536000, immutable', // nome muda quando o arquivo muda
        ];
        if ($chave->visibilidade() === Visibilidade::Restrito) {
            $extras['x-amz-server-side-encryption'] = 'AES256';
            $extras['cache-control'] = 'private, max-age=31536000, immutable';
        }
        $cab = $this->assinatura->cabecalhos('PUT', $url, hash_file('sha256', $caminhoLocal), $extras);
        $fp = fopen($caminhoLocal, 'rb');
        try {
            [$status, $corpo] = $this->requisitar('PUT', $url, $cab, [
                CURLOPT_UPLOAD => true, CURLOPT_INFILE => $fp, CURLOPT_INFILESIZE => (int) filesize($caminhoLocal),
                CURLOPT_TIMEOUT => 0, CURLOPT_LOW_SPEED_LIMIT => 1024, CURLOPT_LOW_SPEED_TIME => 60,
            ]);
        } finally {
            fclose($fp);
        }
        if ($status !== 200) {
            throw new \RuntimeException("Falha ao enviar $chave (HTTP $status): " . $this->erro($corpo));
        }
    }

    public function apagar(ChaveObjeto $chave): void
    {
        $url = $this->url($this->c->endpoint, $chave);
        [$status, $corpo] = $this->requisitar('DELETE', $url, $this->assinatura->cabecalhos('DELETE', $url, hash('sha256', '')));
        if ($status !== 204 && $status !== 200 && $status !== 404) {
            throw new \RuntimeException("Falha ao apagar $chave (HTTP $status): " . $this->erro($corpo));
        }
    }

    public function urlPublica(ChaveObjeto $chave): string
    {
        return $this->c->cdn !== ''
            ? $this->c->cdn . '/' . AssinaturaS3::codificarCaminho((string) $chave)
            : $this->url($this->c->endpointPublico, $chave);
    }

    public function urlAssinada(ChaveObjeto $chave, int $segundos, ?string $baixarComo = null): string
    {
        $extra = $baixarComo === null ? [] : ['response-content-disposition' => 'attachment; filename="' . str_replace(['"', '\\'], '', $baixarComo) . '"'];
        return $this->assinatura->preAssinar($this->url($this->c->endpointPublico, $chave), $segundos, null, $extra);
    }

    public function diagnosticar(): string
    {
        $url = $this->c->endpoint . '/' . rawurlencode($this->c->bucket) . '/?list-type=2&max-keys=1&prefix=publico%2F';
        [$status, $corpo] = $this->requisitar('GET', $url, $this->assinatura->cabecalhos('GET', $url, hash('sha256', '')));
        return match (true) {
            $status === 200 => '',
            $status === 0   => 'Sem conexão com ' . $this->c->endpoint . ': ' . $corpo,
            default         => "Bucket {$this->c->bucket} respondeu HTTP $status: " . $this->erro($corpo),
        };
    }

    public function config(): S3Config
    {
        return $this->c;
    }

    private function url(string $base, ChaveObjeto $chave): string
    {
        return $base . '/' . rawurlencode($this->c->bucket) . '/' . AssinaturaS3::codificarCaminho((string) $chave);
    }

    /** @return array{0:int,1:string} status HTTP (0 = sem conexão) e corpo ou erro */
    private function requisitar(string $metodo, string $url, array $cabecalhos, array $opcoes = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, $opcoes + [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => array_map(static fn($k, $v) => "$k: $v", array_keys($cabecalhos), $cabecalhos),
        ]);
        $corpo = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $erro = curl_error($ch);
        return [$status, $corpo === false ? $erro : (string) $corpo];
    }

    private function erro(string $xml): string
    {
        return preg_match('#<Message>(.*?)</Message>#s', $xml, $m) ? $m[1] : mb_substr(strip_tags($xml), 0, 200);
    }
}
