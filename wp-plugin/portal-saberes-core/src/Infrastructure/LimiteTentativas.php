<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/**
 * Freio contra adivinhação de senha: N erros por (usuário + IP) dentro da janela bloqueiam até ela passar.
 * Usa transients (funcionam com ou sem cache de objetos). Valores em config/portal.php → acesso.
 */
final class LimiteTentativas
{
    /** @param string $espaco separa contadores (ex.: "login" e "senha" não se somam) */
    public function __construct(private int $maximo, private int $janelaSegundos, private string $espaco = 'login') {}

    public static function daConfig(string $espaco = 'login'): self
    {
        $c = Config::acesso();
        return new self(max(1, (int) $c['tentativas']), max(60, (int) $c['janela_minutos'] * 60), $espaco);
    }

    /** Mensagem para quem foi freado, com plural certo. */
    public static function mensagem(int $segundos): string
    {
        $min = max(1, (int) ceil($segundos / 60));
        return sprintf('Foram muitas tentativas. Por segurança, espere %d %s e tente de novo.', $min, $min === 1 ? 'minuto' : 'minutos');
    }

    /** Segundos até poder tentar de novo; 0 = liberado. */
    public function espera(string $identificador): int
    {
        $d = get_site_transient($this->chave($identificador));
        if (!is_array($d) || ($d['n'] ?? 0) < $this->maximo) {
            return 0;
        }
        return max(0, (int) $d['ate'] - time());
    }

    public function falhou(string $identificador): void
    {
        $chave = $this->chave($identificador);
        $d = get_site_transient($chave);
        $d = is_array($d) ? $d : ['n' => 0, 'ate' => time() + $this->janelaSegundos];
        $d['n']++;
        set_site_transient($chave, $d, max(1, (int) $d['ate'] - time()));
    }

    public function limpar(string $identificador): void
    {
        delete_site_transient($this->chave($identificador));
    }

    private function chave(string $identificador): string
    {
        // IP do servidor web, nunca de cabeçalho (X-Forwarded-For é falsificável)
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        return 'ps_limite_' . $this->espaco . '_' . md5(strtolower(trim($identificador)) . '|' . $ip);
    }
}
