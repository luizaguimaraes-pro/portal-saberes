<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Pessoas;

/**
 * Quem pode mexer em quem, na tela Pessoas do povo. Puro PHP, testado em tests/dominio.php.
 *  - Administração do site: dá qualquer papel do povo.
 *  - Curadoria: dá qualquer papel menos o de curador, e não mexe em outro curador.
 *  - Ninguém mexe em si mesmo nem em quem administra o site ou a rede.
 */
final class PoliticaPessoas
{
    /** @return list<PapelPovo> papéis que quem está no painel pode dar */
    public static function papeisQuePodeDar(bool $administra): array
    {
        return $administra ? PapelPovo::cases() : array_values(array_filter(PapelPovo::cases(), static fn(PapelPovo $p): bool => $p !== PapelPovo::Curador));
    }

    /**
     * Motivo para não mexer na pessoa ('' = pode).
     * @param ?PapelPovo $papelAlvo papel atual da pessoa no povo (null = administra o site ou a rede)
     */
    /** $outroAcesso: a pessoa tem um papel do WordPress que não é do povo (editor, autor…): esta tela não mexe nele. */
    public static function motivoParaNaoMexer(int $quem, int $alvo, bool $administra, ?PapelPovo $papelAlvo, bool $outroAcesso = false): string
    {
        return match (true) {
            $quem === $alvo => __('Você não pode mudar o seu próprio acesso.', 'portal-saberes-core'),
            $outroAcesso => __('Esta pessoa tem outro tipo de acesso ao painel. Ele só muda na tela Usuários, pela administração do site.', 'portal-saberes-core'),
            $papelAlvo === null => __('Esta pessoa cuida da administração do site. Só a administração da rede muda o acesso dela.', 'portal-saberes-core'),
            !$administra && $papelAlvo === PapelPovo::Curador => __('Só a administração do site muda o acesso de quem é da curadoria.', 'portal-saberes-core'),
            default => '',
        };
    }

    /** '' = pode dar o papel. */
    public static function motivoParaNaoDar(bool $administra, PapelPovo $papel): string
    {
        return in_array($papel, self::papeisQuePodeDar($administra), true) ? '' : __('Só a administração do site dá o papel de curador.', 'portal-saberes-core');
    }
}
