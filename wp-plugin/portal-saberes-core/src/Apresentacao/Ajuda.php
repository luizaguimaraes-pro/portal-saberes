<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

/**
 * Bloco de ajuda abaixo de um campo: o que informar e um exemplo. Aparência em assets/css/componentes.css.
 * O id vai no aria-describedby do campo, para o leitor de tela ler junto.
 */
final class Ajuda
{
    public static function id(string $campo): string
    {
        return 'ajuda-' . $campo;
    }

    public static function html(string $campo, string $texto, string $exemplo = ''): string
    {
        return sprintf('<div class="campo-ajuda" id="%s"><p>%s</p>%s</div>', esc_attr(self::id($campo)), esc_html($texto),
            $exemplo !== '' ? '<p class="campo-ajuda-exemplo"><strong>Exemplo:</strong> ' . esc_html($exemplo) . '</p>' : '');
    }
}
