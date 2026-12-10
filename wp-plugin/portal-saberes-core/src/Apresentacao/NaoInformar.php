<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * Caixa "Não informar" dos campos opcionais. Um único HTML para o site e o painel;
 * o comportamento (desabilitar o campo, não enviar o valor) fica em assets/js/formulario.js
 * e a regra (preencher ou marcar) em Regra::naoInformar.
 */
final class NaoInformar
{
    /** @param string $nome nome do campo (sem []) */
    public static function html(string $nome, bool $marcado): string
    {
        return sprintf(
            '<label class="nao-informar"><input type="checkbox" name="%1$s" value="1" data-nao-informar="%2$s"%3$s><span>Não informar</span></label>',
            esc_attr($nome . Regra::RECUSA), esc_attr($nome), $marcado ? ' checked' : ''
        );
    }

    /** Estado da caixa a partir dos valores devolvidos à tela (erro do servidor). */
    public static function marcado(array $valores, string $nome): bool
    {
        return Regra::recusado($valores, $nome);
    }
}
