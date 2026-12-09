<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

/**
 * Diz de quem é um arquivo de estilo/script ou uma função ligada a um gancho: do núcleo do
 * WordPress, do nosso tema, do nosso plugin, de um plugin permitido, ou de fora.
 * Sem chamadas ao WordPress: recebe os caminhos prontos (testável isolado).
 */
final class Origem
{
    /**
     * @param string       $dirPlugins   caminho absoluto de wp-content/plugins
     * @param list<string> $permitidos   pastas de plugin aceitas (a nossa sempre entra)
     * @param string       $tema         pasta do nosso tema
     * @param string       $conteudo     nome da pasta de conteúdo na URL (normalmente wp-content)
     */
    public function __construct(
        private string $dirPlugins,
        private array $permitidos,
        private string $tema,
        private string $conteudo = 'wp-content',
    ) {
        $this->dirPlugins = rtrim(str_replace('\\', '/', $dirPlugins), '/') . '/';
    }

    /** Endereço de um arquivo enfileirado (estilo ou script). */
    public function urlPermitida(string $src): bool
    {
        $caminho = (string) parse_url($src, PHP_URL_PATH);
        $host = parse_url($src, PHP_URL_HOST);
        if ($caminho === '' || ($host !== null && !$this->mesmoSite($src))) {
            return false; // CDN e domínios de terceiros: só se vierem do nosso código (que não enfileira nada externo)
        }
        if (preg_match('#/(wp-includes|wp-admin)/#', $caminho)) {
            return true;
        }
        $c = preg_quote($this->conteudo, '#');
        if (preg_match("#/$c/plugins/([^/]+)/#", $caminho, $m)) {
            return in_array($m[1], $this->permitidos, true);
        }
        if (preg_match("#/$c/themes/([^/]+)/#", $caminho, $m)) {
            return $m[1] === $this->tema;
        }
        return false;
    }

    /** Arquivo onde uma função foi escrita. Só plugins de fora são barrados (núcleo, tema e mu-plugins passam). */
    public function arquivoPermitido(string $arquivo): bool
    {
        $arquivo = str_replace('\\', '/', $arquivo);
        if (!str_starts_with($arquivo, $this->dirPlugins)) {
            return true;
        }
        $pasta = explode('/', substr($arquivo, strlen($this->dirPlugins)))[0];
        return in_array($pasta, $this->permitidos, true);
    }

    /** Onde uma função de gancho foi escrita ('' se não der para saber, e então ela fica). */
    public static function arquivoDe(mixed $funcao): string
    {
        try {
            $r = match (true) {
                $funcao instanceof \Closure, is_string($funcao) && !str_contains($funcao, '::') => new \ReflectionFunction($funcao),
                is_string($funcao) => new \ReflectionMethod($funcao),
                is_array($funcao) && count($funcao) === 2 => new \ReflectionMethod($funcao[0], (string) $funcao[1]),
                is_object($funcao) && method_exists($funcao, '__invoke') => new \ReflectionMethod($funcao, '__invoke'),
                default => null,
            };
            return $r ? (string) $r->getFileName() : '';
        } catch (\ReflectionException) {
            return '';
        }
    }

    private ?string $host = null;

    public function comHost(string $host): self
    {
        $novo = clone $this;
        $novo->host = strtolower($host);
        return $novo;
    }

    private function mesmoSite(string $src): bool
    {
        return $this->host !== null && strtolower((string) parse_url($src, PHP_URL_HOST)) === $this->host;
    }
}
