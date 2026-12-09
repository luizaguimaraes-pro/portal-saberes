<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\CredenciaisLogin;
use PortalSaberes\Infrastructure\LimiteTentativas;

/** /entrar/: valida (nonce, armadilha, limite, regras do domínio) e autentica. */
final class LoginController extends ControladorConta
{
    public const NONCE = 'ps_entrar';

    public function __construct(EstadoConta $estado, private LimiteTentativas $limite)
    {
        parent::__construct($estado);
    }

    public static function rota(): string
    {
        return 'entrar';
    }

    protected function registrarExtras(): void
    {
        // Todo link "entrar" do WordPress (auth_redirect, wp_login_url) aponta para cá
        add_filter('login_url', static function (string $url, string $redirect = '', bool $forcar = false): string {
            $args = $redirect !== '' ? ['redirect_to' => $redirect] : [];
            return self::url($forcar ? $args + ['reauth' => '1'] : $args);
        }, 10, 3);
    }

    protected function atender(): void
    {
        $this->tela(EstadoConta::ENTRAR);
        $this->formulario(self::NONCE, CredenciaisLogin::regras());
        $this->estado->destino = $this->destino(wp_unslash($_REQUEST['redirect_to'] ?? ''));

        if (!$this->ehPost()) {
            if (is_user_logged_in() && empty($_GET['reauth'])) {
                $this->irPara($this->estado->destino);
            }
            return;
        }
        $post = $this->post();
        $cred = CredenciaisLogin::de($post);
        $this->estado->valores['identificador'] = mb_substr($cred->identificador, 0, CredenciaisLogin::IDENTIFICADOR_MAX);
        $this->estado->lembrar = $cred->lembrar;
        if (!$this->postConfiavel($post, self::NONCE)) {
            return;
        }
        $espera = $this->limite->espera($cred->identificador);
        if ($espera > 0) {
            header('Retry-After: ' . $espera);
            $this->falha(429, LimiteTentativas::mensagem($espera));
            return;
        }
        if ($erros = $cred->validar()) {
            $this->estado->erros = $erros;
            $this->falha(422, count($erros) > 1 ? 'Preencha os campos marcados.' : 'Confira o campo marcado.');
            return;
        }
        $usuario = wp_signon([
            'user_login' => $cred->identificador, 'user_password' => $cred->senha, 'remember' => $cred->lembrar,
        ], is_ssl());
        if (is_wp_error($usuario)) {
            $this->limite->falhou($cred->identificador);
            $this->falha(401, 'Usuário ou senha não conferem. Confira os dois e tente de novo.'); // não revela se a conta existe
            return;
        }
        $this->limite->limpar($cred->identificador);
        wp_set_current_user($usuario->ID);
        $this->irPara($this->estado->destino);
    }
}
