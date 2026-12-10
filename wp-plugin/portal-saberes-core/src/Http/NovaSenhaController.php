<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\NovaSenha;

/**
 * /nova-senha/: chega pelo link do e-mail (?key&login). A chave vai para um cookie HttpOnly e a página
 * recarrega sem ela na URL (não fica no histórico nem vaza por Referer), como faz o próprio WordPress.
 */
final class NovaSenhaController extends ControladorConta
{
    public const NONCE = 'ps_nova_senha';
    private const COOKIE = 'ps_redefinir';

    public static function rota(): string
    {
        return 'nova-senha';
    }

    protected function atender(): void
    {
        if ($this->confirmacaoPedida()) {
            $this->tela(EstadoConta::NOVA_OK);
            return;
        }
        if (isset($_GET['key'], $_GET['login'])) {
            $this->guardarChave(sanitize_user(wp_unslash((string) $_GET['login'])), preg_replace('/[^A-Za-z0-9]/', '', wp_unslash((string) $_GET['key'])));
            $this->irPara(self::url());
        }
        [$login, $chave] = $this->lerChave();
        $usuario = $login !== '' ? check_password_reset_key($chave, $login) : null;
        if (!$usuario instanceof \WP_User) {
            $this->apagarChave();
            status_header($login !== '' ? 410 : 200);
            $this->tela(EstadoConta::LINK_INVALIDO);
            return;
        }
        $this->tela(EstadoConta::NOVA);
        $this->formulario(self::NONCE, NovaSenha::regras(\PortalSaberes\Infrastructure\Config::sessao()->senhaMin));
        $this->estado->usuario = $usuario->user_login;
        if (!$this->ehPost()) {
            return;
        }
        $post = $this->post();
        if (!$this->postConfiavel($post, self::NONCE)) {
            return;
        }
        $nova = NovaSenha::de($post, $usuario->user_login, \PortalSaberes\Infrastructure\Config::sessao()->senhaMin);
        if ($erros = $nova->validar()) {
            $this->estado->erros = $erros;
            $this->falhaNosCampos();
            return;
        }
        reset_password($usuario, $nova->senha); // também invalida a chave usada
        $this->apagarChave();
        $this->irPara($this->urlConfirmacao());
    }

    private function guardarChave(string $login, string $chave): void
    {
        $this->cookie($login . ':' . $chave, 0);
    }

    /** @return array{0:string,1:string} */
    private function lerChave(): array
    {
        $bruto = isset($_COOKIE[self::COOKIE]) ? wp_unslash((string) $_COOKIE[self::COOKIE]) : '';
        $partes = explode(':', $bruto, 2);
        return count($partes) === 2 ? [$partes[0], $partes[1]] : ['', ''];
    }

    private function apagarChave(): void
    {
        if (isset($_COOKIE[self::COOKIE])) {
            $this->cookie('', time() - 3600);
        }
    }

    private function cookie(string $valor, int $expira): void
    {
        setcookie(self::COOKIE, $valor, [
            'expires' => $expira, 'path' => (string) wp_parse_url(self::url(), PHP_URL_PATH),
            'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
}
