<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Registrable;

/**
 * Base das telas de conta (/entrar/, /sair/, /recuperar-senha/, /nova-senha/).
 * Cuida do que é comum: rota, cabeçalhos de segurança, nonce, campo-armadilha, destino seguro.
 * Tela nova = uma subclasse com rota() e atender().
 */
abstract class ControladorConta implements Registrable
{
    public const QUERY_VAR = 'ps_rota';
    public const NONCE_CAMPO = '_ps_nonce';
    /** Campo invisível: pessoa não preenche, robô costuma preencher. */
    public const ARMADILHA = 'site_pessoal';
    /** Recibo de uso único na tela de confirmação (só quem acabou de enviar vê "Pedido enviado"). */
    public const RECIBO = 'recibo';
    private const RECIBO_VALIDADE = 15 * MINUTE_IN_SECONDS;

    public function __construct(protected EstadoConta $estado) {}

    abstract public static function rota(): string;

    abstract protected function atender(): void;

    public static function url(array $args = []): string
    {
        $url = home_url('/' . static::rota() . '/');
        return $args ? add_query_arg(array_map('rawurlencode', $args), $url) : $url;
    }

    public function register(): void
    {
        add_action('init', static function (): void {
            add_rewrite_rule('^' . static::rota() . '/?$', 'index.php?' . self::QUERY_VAR . '=' . static::rota(), 'top');
        });
        add_filter('query_vars', static fn(array $v): array => array_values(array_unique([...$v, self::QUERY_VAR])));
        add_action('template_redirect', [$this, 'despachar'], 0);
        $this->registrarExtras();
    }

    /** Filtros próprios da tela (ex.: login_url, logout_url). */
    protected function registrarExtras(): void {}

    public function despachar(): void
    {
        if (get_query_var(self::QUERY_VAR) !== static::rota()) {
            return;
        }
        nocache_headers();
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer'); // links com chave não vazam para fontes externas
        $this->estado->ativo = true;
        $this->estado->acao = static::url();
        $this->atender();
    }

    protected function ehPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Dados do POST já sem as barras do WordPress. */
    protected function post(): array
    {
        return wp_unslash($_POST);
    }

    /** Nonce e armadilha. Em caso de falha, já marca o erro na tela. */
    protected function postConfiavel(array $post, string $acaoNonce): bool
    {
        $nonce = is_string($post[self::NONCE_CAMPO] ?? null) ? $post[self::NONCE_CAMPO] : '';
        if (!wp_verify_nonce($nonce, $acaoNonce)) {
            $this->falha(400, 'A página ficou aberta por muito tempo. Tente de novo.');
            return false;
        }
        if (trim((string) ($post[self::ARMADILHA] ?? '')) !== '') {
            $this->falha(400, 'Não foi possível concluir agora. Tente de novo.');
            return false;
        }
        return true;
    }

    protected function formulario(string $nonceAcao, array $regras): void
    {
        $this->estado->nonceAcao = $nonceAcao;
        $this->estado->regras = $regras;
    }

    protected function tela(string $tela): void
    {
        $this->estado->tela = $tela;
    }

    /** Erro nos campos: cada campo mostra a sua mensagem; não há aviso geral. */
    protected function falhaNosCampos(): void
    {
        status_header(422);
        $this->estado->geral = '';
    }

    protected function falha(int $status, string $mensagem): void
    {
        status_header($status);
        $this->estado->geral = $mensagem;
    }

    /** Redireciona e encerra (padrão POST → redirect → GET: recarregar não reenvia). */
    protected function irPara(string $url): never
    {
        wp_safe_redirect($url);
        exit;
    }

    /** Endereço da confirmação depois de concluir, com recibo novo guardado no servidor (só o resumo dele). */
    protected function urlConfirmacao(): string
    {
        $recibo = bin2hex(random_bytes(16));
        set_transient(self::chaveRecibo($recibo), static::rota(), self::RECIBO_VALIDADE);
        return static::url([self::RECIBO => $recibo]);
    }

    /**
     * Pediu a tela de confirmação? Recibo válido abre uma vez e é gasto (recarregar volta ao formulário).
     * Recibo inventado, vencido ou já usado, ou o antigo ?feito=1: volta ao formulário limpo.
     */
    protected function confirmacaoPedida(): bool
    {
        if (!isset($_GET[self::RECIBO]) && !isset($_GET['feito'])) {
            return false;
        }
        $recibo = preg_replace('/[^a-f0-9]/', '', (string) wp_unslash($_GET[self::RECIBO] ?? ''));
        $chave = self::chaveRecibo((string) $recibo);
        if (strlen((string) $recibo) === 32 && get_transient($chave) === static::rota()) {
            delete_transient($chave);
            return true;
        }
        $this->irPara(static::url());
    }

    private static function chaveRecibo(string $recibo): string
    {
        return 'ps_recibo_' . substr(hash('sha256', $recibo), 0, 40);
    }

    /** Só volta para endereços deste domínio; o resto vai para a capa. */
    protected function destino(mixed $bruto): string
    {
        $casa = home_url('/');
        $url = is_string($bruto) ? trim($bruto) : '';
        if ($url === '' || str_contains($url, '/' . static::rota() . '/')) {
            return $casa;
        }
        return wp_validate_redirect(esc_url_raw($url), $casa);
    }
}
