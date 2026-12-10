<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Registrable;

/**
 * Um site por povo, garantido no banco: toda troca da opção ps_povo (tela, wp-cli ou código) passa pela
 * reserva na tabela ps_povos_sites (chave primária no povo, chave única no site). Se o banco recusar,
 * a opção fica com o valor anterior. A tela já confere antes; aqui fica a última barreira, contra corrida
 * entre duas pessoas salvando ao mesmo tempo e contra gravação que não passa pela tela.
 */
final class PovoPorSite implements Registrable
{
    public function __construct(private TenantRepository $povos) {}

    public function register(): void
    {
        add_filter('pre_update_option_' . TenantRepository::OPCAO_POVO, [$this, 'reservar'], 10, 2);
        add_action('wp_delete_site', fn(\WP_Site $site) => $this->povos->soltar((int) $site->blog_id));
    }

    public function reservar(mixed $novo, mixed $antigo): mixed
    {
        $novo = is_string($novo) ? $novo : '';
        $antigo = is_string($antigo) ? $antigo : '';
        if ($novo === $antigo) {
            return $novo;
        }
        if ($this->povos->reivindicar(get_current_blog_id(), $novo)) {
            return $novo;
        }
        error_log(sprintf('[portal-saberes] povo "%s" recusado para o site %d: já tem site na rede', $novo, get_current_blog_id()));
        return $antigo; // update_option não grava quando o valor não muda
    }
}
