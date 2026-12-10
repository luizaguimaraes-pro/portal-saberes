<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\Identificador;
use PortalSaberes\Infrastructure\LimiteTentativas;

/**
 * /recuperar-senha/: pede o link por e-mail. A resposta é sempre a mesma, exista ou não a conta
 * (não revela quem está cadastrado). Limite por usuário + IP evita usar o site para mandar spam.
 */
final class RecuperarSenhaController extends ControladorConta
{
    public const NONCE = 'ps_recuperar';

    public function __construct(EstadoConta $estado, private LimiteTentativas $limite)
    {
        parent::__construct($estado);
    }

    public static function rota(): string
    {
        return 'recuperar-senha';
    }

    protected function registrarExtras(): void
    {
        add_filter('lostpassword_url', static fn(): string => self::url());
        add_filter('retrieve_password_title', static fn(): string => sprintf('Crie uma senha nova · %s', wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES)));
        add_filter('retrieve_password_message', [$this, 'mensagem'], 10, 4);
    }

    /** E-mail em português com o link para a NOSSA página (não o wp-login.php). */
    public function mensagem(string $padrao, string $chave, string $login, \WP_User $usuario): string
    {
        $link = NovaSenhaController::url(['key' => $chave, 'login' => $login]);
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        return implode("\n", [
            sprintf('Olá, %s.', $usuario->display_name ?: $login),
            '',
            sprintf('Alguém pediu uma senha nova para a sua conta no %s.', $site),
            'Para criar a senha nova, abra o link abaixo. Ele vale por 24 horas e só pode ser usado uma vez:',
            '',
            $link,
            '',
            'Não foi você? Ignore este e-mail. Sua senha atual continua valendo.',
            '',
            sprintf('Seu usuário: %s', $login),
            '— ' . $site,
        ]);
    }

    protected function atender(): void
    {
        if (!empty($_GET['enviado'])) {
            $this->tela(EstadoConta::ENVIADO);
            return;
        }
        $this->tela(EstadoConta::RECUPERAR);
        $this->formulario(self::NONCE, ['identificador' => Identificador::regra()]);
        if (!$this->ehPost()) {
            return;
        }
        $post = $this->post();
        $id = Identificador::normalizar($post['identificador'] ?? '');
        $this->estado->valores['identificador'] = mb_substr($id, 0, Identificador::MAX);
        if (!$this->postConfiavel($post, self::NONCE)) {
            return;
        }
        $espera = $this->limite->espera($id);
        if ($espera > 0) {
            header('Retry-After: ' . $espera);
            $this->falha(429, LimiteTentativas::mensagem($espera));
            return;
        }
        if ($erro = Identificador::validar($id)) {
            $this->estado->erros['identificador'] = $erro;
            $this->falha(422, 'Confira o campo marcado.');
            return;
        }
        $this->limite->falhou($id); // conta todo pedido: freia envio em massa
        $usuario = Identificador::ehEmail($id) ? get_user_by('email', $id) : get_user_by('login', $id);
        if ($usuario) {
            $r = retrieve_password($usuario->user_login);
            if (is_wp_error($r)) {
                error_log('[portal-saberes] Falha ao enviar e-mail de senha nova: ' . $r->get_error_message());
            }
        }
        $this->irPara(self::url(['enviado' => '1']));
    }
}
