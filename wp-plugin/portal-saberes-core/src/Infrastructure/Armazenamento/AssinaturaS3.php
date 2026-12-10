<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Armazenamento;

/**
 * AWS Signature Version 4 para S3 (cabeçalho Authorization e URL pré-assinada). Puro PHP, sem SDK.
 * Endereçamento por caminho (endpoint/bucket/chave), o padrão do MinIO e aceito pela AWS.
 */
final class AssinaturaS3
{
    public const SEM_CORPO = 'UNSIGNED-PAYLOAD';

    public function __construct(private string $chave, private string $segredo, private string $regiao) {}

    /**
     * Cabeçalhos assinados para uma requisição.
     * @param array<string,string> $cabecalhos extras a assinar (minúsculos)
     * @return array<string,string>
     */
    public function cabecalhos(string $metodo, string $url, string $hashCorpo, array $cabecalhos = [], ?int $agora = null): array
    {
        $t = $agora ?? time();
        $data = gmdate('Ymd\THis\Z', $t);
        $p = parse_url($url);
        $cab = array_change_key_case($cabecalhos) + [
            'host' => $this->host($p),
            'x-amz-content-sha256' => $hashCorpo,
            'x-amz-date' => $data,
        ];
        ksort($cab);
        $assinados = implode(';', array_keys($cab));
        $canonica = implode("\n", [
            strtoupper($metodo),
            $this->caminho($p['path'] ?? '/'),
            $this->consulta($p['query'] ?? ''),
            implode('', array_map(static fn($k, $v) => $k . ':' . trim((string) $v) . "\n", array_keys($cab), $cab)),
            $assinados,
            $hashCorpo,
        ]);
        $escopo = substr($data, 0, 8) . "/{$this->regiao}/s3/aws4_request";
        $assinatura = hash_hmac('sha256', $this->paraAssinar($data, $escopo, $canonica), $this->chaveDeAssinatura(substr($data, 0, 8)));
        $cab['authorization'] = "AWS4-HMAC-SHA256 Credential={$this->chave}/{$escopo}, SignedHeaders={$assinados}, Signature={$assinatura}";
        return $cab;
    }

    /** URL de leitura temporária (GET), válida por $segundos. */
    /** @param array<string,string> $extra parâmetros a mais, assinados junto (ex.: response-content-disposition) */
    public function preAssinar(string $url, int $segundos, ?int $agora = null, array $extra = []): string
    {
        $t = $agora ?? time();
        $data = gmdate('Ymd\THis\Z', $t);
        $escopo = substr($data, 0, 8) . "/{$this->regiao}/s3/aws4_request";
        $p = parse_url($url);
        $q = [
            'X-Amz-Algorithm' => 'AWS4-HMAC-SHA256',
            'X-Amz-Credential' => "{$this->chave}/{$escopo}",
            'X-Amz-Date' => $data,
            'X-Amz-Expires' => (string) min(604800, max(1, $segundos)),
            'X-Amz-SignedHeaders' => 'host',
        ] + $extra;
        $consulta = $this->consulta(http_build_query($q, '', '&', PHP_QUERY_RFC3986));
        $canonica = implode("\n", ['GET', $this->caminho($p['path'] ?? '/'), $consulta, 'host:' . $this->host($p) . "\n", 'host', self::SEM_CORPO]);
        $assinatura = hash_hmac('sha256', $this->paraAssinar($data, $escopo, $canonica), $this->chaveDeAssinatura(substr($data, 0, 8)));
        return strtok($url, '?') . '?' . $consulta . '&X-Amz-Signature=' . $assinatura;
    }

    /** Codifica cada segmento do caminho (RFC 3986), mantendo as barras. */
    public static function codificarCaminho(string $caminho): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $caminho)));
    }

    private function paraAssinar(string $data, string $escopo, string $canonica): string
    {
        return "AWS4-HMAC-SHA256\n{$data}\n{$escopo}\n" . hash('sha256', $canonica);
    }

    private function chaveDeAssinatura(string $dia): string
    {
        $k = hash_hmac('sha256', $dia, 'AWS4' . $this->segredo, true);
        $k = hash_hmac('sha256', $this->regiao, $k, true);
        $k = hash_hmac('sha256', 's3', $k, true);
        return hash_hmac('sha256', 'aws4_request', $k, true);
    }

    private function host(array $p): string
    {
        $porta = $p['port'] ?? null;
        $padrao = ($p['scheme'] ?? 'https') === 'https' ? 443 : 80;
        return strtolower($p['host'] ?? '') . ($porta && $porta !== $padrao ? ':' . $porta : '');
    }

    /** O caminho já chega codificado (codificarCaminho); S3 não recodifica. */
    private function caminho(string $caminho): string
    {
        return $caminho === '' ? '/' : $caminho;
    }

    private function consulta(string $q): string
    {
        if ($q === '') {
            return '';
        }
        $pares = [];
        foreach (explode('&', $q) as $par) {
            [$k, $v] = array_pad(explode('=', $par, 2), 2, '');
            $pares[rawurlencode(rawurldecode($k))] = rawurlencode(rawurldecode($v));
        }
        ksort($pares, SORT_STRING);
        return implode('&', array_map(static fn($k, $v) => "$k=$v", array_keys($pares), $pares));
    }
}
