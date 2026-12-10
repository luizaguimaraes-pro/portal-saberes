<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Content-Security-Policy das páginas públicas: só scripts do próprio site, nada de objetos ou molduras de fora
 * além dos vídeos do YouTube sem rastreio, mídia só do site e do armazenamento. "relatar" só avisa (o navegador
 * manda o relatório); "bloquear" aplica de verdade. Scripts embutidos do próprio WordPress (ex.: barra de quem
 * está conectado) só rodam com o nonce desta página, sorteado a cada requisição. Estilos embutidos ficam liberados: o tema usa style="" em
 * cores e posições vindas do painel, e estilo não executa código.
 */
final class PoliticaConteudo
{
    public const RELATAR = 'relatar';
    public const BLOQUEAR = 'bloquear';
    public const MODOS = [self::RELATAR => 'Só relatar', self::BLOQUEAR => 'Bloquear'];
    public const VIDEOS = ['https://www.youtube-nocookie.com'];

    /** @param list<string> $origensMidia endereços do armazenamento e da CDN (só esquema://host[:porta]) */
    public function __construct(private string $modo, private array $origensMidia, private bool $https, private string $relatorio = '', private string $nonce = '') {}

    public function cabecalho(): string
    {
        return $this->modo === self::BLOQUEAR ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';
    }

    public function valor(): string
    {
        $midia = implode(' ', array_unique(array_filter(array_map([self::class, 'origem'], $this->origensMidia))));
        $d = [
            "default-src 'self'",
            trim("script-src 'self' 'inline-speculation-rules'" . (preg_match('/^[A-Za-z0-9+\/=]{16,64}$/', $this->nonce) ? " 'nonce-{$this->nonce}'" : '')),
            "style-src 'self' 'unsafe-inline'",
            trim("img-src 'self' data: blob: $midia"),
            trim("media-src 'self' blob: $midia"),
            "font-src 'self' data:",
            trim("connect-src 'self' $midia"),
            'frame-src ' . implode(' ', self::VIDEOS),
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ];
        if ($this->https) {
            $d[] = 'upgrade-insecure-requests';
        }
        if ($this->relatorio !== '') {
            $d[] = 'report-uri ' . $this->relatorio;
        }
        return implode('; ', $d);
    }

    /** Reduz um endereço a esquema://host[:porta]; '' se não for http(s) válido (nada de curinga ou caminho). */
    public static function origem(string $url): string
    {
        $p = parse_url(trim($url));
        if (!is_array($p) || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || !preg_match('/^[a-z0-9.-]+$/i', (string) ($p['host'] ?? ''))) {
            return '';
        }
        return strtolower($p['scheme'] . '://' . $p['host']) . (isset($p['port']) ? ':' . (int) $p['port'] : '');
    }
}
