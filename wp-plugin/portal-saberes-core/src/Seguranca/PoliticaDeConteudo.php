<?php
declare(strict_types=1);

namespace PortalSaberes\Seguranca;

use PortalSaberes\Domain\PoliticaConteudo;
use PortalSaberes\Infrastructure\Armazenamento\S3Config;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Registrable;

/**
 * Manda a política de conteúdo (CSP) nas páginas públicas e recebe os relatórios do navegador.
 * O painel do WordPress fica de fora (usa scripts embutidos do próprio núcleo). Relatório: no máximo 8 KB,
 * 20 por hora por conexão, e só diretiva + endereço bloqueado vão para o registro de erros.
 */
final class PoliticaDeConteudo implements Registrable
{
    private const ROTA = 'portal-saberes/v1';
    private const MAX_BYTES = 8192;
    private const POR_HORA = 20;

    /** Sorteado uma vez por requisição; vai no cabeçalho e nos scripts embutidos do WordPress. */
    private ?string $nonce = null;

    public function register(): void
    {
        add_action('send_headers', [$this, 'enviar']);
        $marcar = fn(array $a): array => is_admin() ? $a : $a + ['nonce' => $this->nonce()];
        add_filter('wp_inline_script_attributes', $marcar);
        add_filter('wp_script_attributes', $marcar);
        add_action('rest_api_init', function (): void {
            register_rest_route(self::ROTA, '/csp', ['methods' => 'POST', 'callback' => [$this, 'relatorio'], 'permission_callback' => '__return_true']);
        });
    }

    public function politica(): PoliticaConteudo
    {
        $s3 = S3Config::semCredenciais();
        return new PoliticaConteudo((string) (Config::acesso()['csp'] ?? PoliticaConteudo::RELATAR),
            $s3 ? [$s3->endpointPublico, $s3->cdn] : [], is_ssl(), rest_url(self::ROTA . '/csp'), $this->nonce());
    }

    private function nonce(): string
    {
        return $this->nonce ??= base64_encode(random_bytes(18));
    }

    public function enviar(): void
    {
        if (is_admin() || headers_sent()) {
            return;
        }
        $p = $this->politica();
        header($p->cabecalho() . ': ' . $p->valor());
    }

    public function relatorio(\WP_REST_Request $pedido): \WP_REST_Response
    {
        $corpo = (string) $pedido->get_body();
        $chave = 'ps_csp_' . hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt('nonce'));
        $vezes = (int) get_transient($chave);
        if (strlen($corpo) > self::MAX_BYTES || $vezes >= self::POR_HORA) {
            return new \WP_REST_Response(null, 204);
        }
        set_transient($chave, $vezes + 1, HOUR_IN_SECONDS);
        $r = json_decode($corpo, true)['csp-report'] ?? null;
        if (is_array($r)) {
            $limpo = static fn(mixed $v): string => mb_substr(preg_replace('/[^\x20-\x7E]/', '', (string) $v), 0, 200);
            $pagina = (string) wp_parse_url((string) ($r['document-uri'] ?? ''), PHP_URL_PATH);
            error_log(sprintf('[portal-saberes] csp: %s bloquearia %s em %s', $limpo($r['effective-directive'] ?? $r['violated-directive'] ?? ''), $limpo($r['blocked-uri'] ?? ''), $limpo($pagina)));
        }
        return new \WP_REST_Response(null, 204);
    }
}
