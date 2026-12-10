<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Infrastructure\Segredos\CofreSegredos;
use PortalSaberes\Registrable;

/**
 * Envio de e-mail da rede (Rede → Vozes do Tempo → E-mail): remetente e servidor de envio.
 * Sem servidor configurado, fica o envio padrão do WordPress. A senha vem do cofre (cifrada pela tela, ou
 * PS_SMTP_SENHA no ambiente); usuário e senha só viajam com conexão protegida (regra em Domain\ConfiguracaoRede).
 */
final class ServidorEmail implements Registrable
{
    public const SEGREDO = 'smtp_senha';

    public function __construct(private CofreSegredos $cofre) {}

    public function register(): void
    {
        add_action('phpmailer_init', [$this, 'configurar']);
        add_filter('wp_mail_from', static fn(string $padrao): string => Config::email()['remetente'] ?: $padrao, 20);
        add_filter('wp_mail_from_name', static fn(string $padrao): string => Config::email()['nome'] ?: $padrao, 20);
    }

    /** @param \PHPMailer\PHPMailer\PHPMailer $mailer */
    public function configurar($mailer): void
    {
        $c = Config::email();
        if ($c['servidor'] === '') {
            return;
        }
        $mailer->isSMTP();
        $mailer->Host = $c['servidor'];
        $mailer->Port = (int) $c['porta'];
        $mailer->Timeout = 15;
        $mailer->SMTPSecure = match ($c['seguranca']) { 'ssl' => 'ssl', 'tls' => 'tls', default => '' };
        $mailer->SMTPAutoTLS = $c['seguranca'] !== 'nenhuma';
        if ($c['usuario'] !== '' && $c['seguranca'] !== 'nenhuma') {
            $mailer->SMTPAuth = true;
            $mailer->Username = $c['usuario'];
            $mailer->Password = $this->cofre->valor(self::SEGREDO);
        }
    }

    /**
     * Manda um e-mail de teste e devolve o erro em palavras simples ('' = enviado).
     * O detalhe técnico vai para o registro de erros do servidor, nunca para a tela.
     */
    public function testar(string $para): string
    {
        $falha = '';
        $ouvir = static function (\WP_Error $e) use (&$falha): void {
            $falha = $e->get_error_message();
        };
        add_action('wp_mail_failed', $ouvir);
        $ok = wp_mail($para, 'Teste de e-mail do portal Vozes do Tempo', "Este é um e-mail de teste enviado pela tela Rede → Vozes do Tempo → E-mail.\n\nSe ele chegou, o envio está funcionando.");
        remove_action('wp_mail_failed', $ouvir);
        if ($ok) {
            return '';
        }
        error_log('[portal-saberes] teste de e-mail falhou: ' . $falha);
        return 'O e-mail não foi enviado. Confira o servidor, a porta, a proteção, o usuário e a senha nesta aba.';
    }
}
