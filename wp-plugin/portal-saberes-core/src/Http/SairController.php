<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

/**
 * /sair/: link com nonce sai direto; sem nonce válido (link velho, aba antiga) pede confirmação
 * na nossa tela em vez da tela crua do WordPress. Depois mostra "Você saiu".
 */
final class SairController extends ControladorConta
{
    public const NONCE = 'ps_sair';

    public static function rota(): string
    {
        return 'sair';
    }

    protected function registrarExtras(): void
    {
        // Substitui wp_logout_url() em todo o site (topo, barra do WordPress, painel).
        // O core entrega a URL já escapada; aqui devolvemos a URL crua (quem imprime escapa).
        add_filter('logout_url', static function (string $url, string $redirect = ''): string {
            $args = ['_wpnonce' => wp_create_nonce(self::NONCE)];
            return self::url($redirect !== '' ? $args + ['redirect_to' => $redirect] : $args);
        }, 10, 2);
    }

    protected function atender(): void
    {
        if (!empty($_GET['feito']) || !is_user_logged_in()) {
            $this->tela(EstadoConta::SAIU);
            return;
        }
        $origem = $this->ehPost() ? $this->post() : wp_unslash($_GET);
        $nonce = $origem['_wpnonce'] ?? $origem[self::NONCE_CAMPO] ?? '';
        if (is_string($nonce) && wp_verify_nonce($nonce, self::NONCE)) {
            $temDestino = !empty($origem['redirect_to']);
            $destino = $this->destino($origem['redirect_to'] ?? '');
            wp_logout();
            $this->irPara($temDestino ? $destino : self::url(['feito' => '1']));
        }
        $this->tela(EstadoConta::SAIR);
        $this->formulario(self::NONCE, []);
        $this->estado->destino = $this->destino($origem['redirect_to'] ?? '');
    }
}
