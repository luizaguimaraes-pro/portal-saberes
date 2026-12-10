<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Registrable;

/**
 * Ouve as alterações de configuração (ação "portal_saberes/alterou") e grava no registro quem, quando e onde.
 * As telas só avisam o que mudou; não sabem do registro. Junto da limpeza diária, apaga o que passou do prazo.
 */
final class RegistroAlteracoes implements Registrable
{
    public const ACAO = 'portal_saberes/alterou';
    /** Por quanto tempo o registro fica guardado. */
    public const DIAS = 365;

    public function __construct(private RegistroRepository $registro) {}

    /**
     * Para as telas: avisar uma alteração. Área com letras, números, : _ e -; campos só com os nomes.
     * @param list<string> $campos
     */
    public static function avisar(string $area, string $acao, array $campos = []): void
    {
        do_action(self::ACAO, $area, $acao, $campos);
    }

    public function register(): void
    {
        add_action(self::ACAO, [$this, 'gravar'], 10, 3);
        add_action(LimpezaPedidos::GANCHO, fn(): int => $this->registro->apagarAntigos(self::DIAS));
    }

    public function gravar(string $area, string $acao, array $campos = []): void
    {
        $u = wp_get_current_user();
        if (!$u->exists() || !preg_match('/^[a-z0-9:_-]{1,60}$/', $area) || !preg_match('/^[a-z_]{1,20}$/', $acao)) {
            return;
        }
        $this->registro->registrar($u->ID, (string) ($u->display_name ?: $u->user_login), str_starts_with($area, 'rede') ? 0 : get_current_blog_id(), $area, $acao, $campos);
    }
}
