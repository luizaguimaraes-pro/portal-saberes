<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\AccessPolicy;
use PortalSaberes\Domain\CredenciaisLogin;
use PortalSaberes\Infrastructure\LimiteTentativas;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Infrastructure\VisitanteAtual;
use PortalSaberes\Seguranca\FreioLogin;

/**
 * /entrar/: valida (nonce, armadilha, limite, regras do domínio) e autentica.
 * O login vale para a rede inteira; quem entra num povo do qual não faz parte
 * vê logo o aviso "fora do povo" (com o caminho para os seus), em vez de bater no bloqueio depois.
 */
final class LoginController extends ControladorConta
{
    public const NONCE = 'ps_entrar';

    public function __construct(
        EstadoConta $estado,
        private LimiteTentativas $limite,
        private AccessPolicy $politica,
        private VisitanteAtual $visitantes,
        private TenantRepository $povos,
    ) {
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
                if ($this->foraDoPovo()) {
                    $this->avisarForaDoPovo();
                    return;
                }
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
        // Contar o erro e zerar ao acertar é do FreioLogin (vale para toda autenticação, não só esta tela)
        if (is_wp_error($usuario)) {
            if ($usuario->get_error_code() === FreioLogin::CODIGO) {
                $this->falha(429, $usuario->get_error_message());
                return;
            }
            $this->falha(401, 'Usuário ou senha não conferem. Confira os dois e tente de novo.'); // não revela se a conta existe
            return;
        }
        wp_set_current_user($usuario->ID);
        if ($this->foraDoPovo()) {
            // POST → redirect → GET: o aviso aparece no GET acima, e recarregar não reenvia a senha
            $this->irPara(self::url(['redirect_to' => $this->estado->destino]));
        }
        $this->irPara($this->estado->destino);
    }

    /** Só no site de um povo: o portal comum é de todos e não tem "membros". */
    private function foraDoPovo(): bool
    {
        return $this->povos->atual() !== null && $this->politica->foraDoPovo($this->visitantes->obter());
    }

    private function avisarForaDoPovo(): void
    {
        $this->tela(EstadoConta::FORA_DO_POVO);
        $this->estado->povos = array_values(array_filter(
            $this->povos->daPessoa(get_current_user_id()),
            static fn(array $p): bool => !$p['atual'],
        ));
    }
}
