<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * Campo de várias entradas (ex.: e-mails): configuração e primeiro desenho do componente assets/js/entradas.js.
 * O controle continua sendo um <textarea> com uma entrada por linha: é ele que vai ao servidor e que a
 * validação (formulario.js e o Domain) confere. Sem JS, a pessoa digita no próprio textarea.
 * Com JS, o textarea fica escondido e a pessoa adiciona, edita e remove entradas uma a uma;
 * passando de "visiveis", a lista mostra "Ver mais".
 *
 * Sem piscar ao carregar: previa() desenha no servidor o mesmo HTML que o script monta. O CSS mostra a prévia
 * só com JS ligado (body.js, posto pelo WordPress no início da página) e o script a troca pela versão viva.
 */
final class Entradas
{
    /** @return array{max:int,visiveis:int,maxItem:int,singular:string,plural:string,placeholder:string,tipo:string,padrao:string} */
    public static function config(int $max, string $singular, string $plural, string $placeholder,
        bool $email = false, int $visiveis = 3, int $maxItem = 190): array
    {
        return ['max' => $max, 'visiveis' => $visiveis, 'maxItem' => $maxItem, 'singular' => $singular, 'plural' => $plural,
            'placeholder' => $placeholder, 'tipo' => $email ? 'email' : 'text', 'padrao' => $email ? Regra::EMAIL : ''];
    }

    /** Atributo data-entradas para o <textarea>. */
    public static function atributo(array $config): string
    {
        return sprintf(' data-entradas="%s"', esc_attr((string) wp_json_encode($config, JSON_UNESCAPED_UNICODE)));
    }

    /**
     * As entradas como o script as lê do textarea: separadas por espaço, vírgula ou ponto e vírgula, sem repetir.
     * @return list<string>
     */
    public static function itens(string $valor, bool $email): array
    {
        $partes = preg_split('/[\s,;]+/u', $valor) ?: [];
        $partes = array_map(static fn(string $v): string => $email ? mb_strtolower(trim($v)) : trim($v), $partes);
        return array_values(array_unique(array_filter($partes, static fn(string $v): bool => $v !== '')));
    }

    /** Desenho inicial (igual ao de entradas.js), inerte: só ocupa o lugar até o script montar o componente. */
    public static function previa(array $config, string $valor, bool $desligado = false): string
    {
        $email = $config['tipo'] === 'email';
        $itens = self::itens($valor, $email);
        $max = (int) $config['max'];
        $visiveis = (int) $config['visiveis'];
        $qtd = static fn(int $n): string => $n . ' ' . ($n === 1 ? $config['singular'] : $config['plural']);
        $cheio = count($itens) >= $max;
        $off = $desligado || $cheio ? ' disabled' : '';
        $placeholder = $cheio ? sprintf('Você já colocou %s, o máximo', $qtd($max)) : $config['placeholder'];

        $lista = '';
        foreach ($itens as $i => $v) {
            $valido = $config['padrao'] === '' || preg_match('/' . str_replace('/', '\/', $config['padrao']) . '/u', $v);
            $lista .= sprintf('<li class="entrada%s"%s><span class="entrada-marca">%s</span><span class="entrada-texto">%s%s</span>'
                . '<button type="button" class="entrada-acao" tabindex="-1"%6$s>%7$s</button><button type="button" class="entrada-acao remover" tabindex="-1"%6$s>%8$s</button></li>',
                $valido ? '' : ' invalida', $i >= $visiveis ? ' hidden' : '', esc_html(mb_strtoupper(mb_substr($v, 0, 1))), esc_html($v),
                $valido ? '' : '<span class="entrada-erro">' . esc_html($email ? 'E-mail incompleto' : 'Confira') . '</span>',
                $desligado ? ' disabled' : '', self::ICONE['editar'], self::ICONE['remover']);
        }
        $escondidos = max(0, count($itens) - $visiveis);
        return sprintf('<div class="entradas entradas-previa%s%s" aria-hidden="true" inert>'
            . '<div class="entradas-novo"><input type="%s" tabindex="-1" placeholder="%s"%s><button type="button" class="entradas-adicionar" tabindex="-1"%s>%s<span>Adicionar</span></button></div>'
            . '<p class="entradas-aviso"></p><ul class="entradas-lista">%s</ul>'
            . '<div class="entradas-rodape"%s><button type="button" class="entradas-mais" tabindex="-1"%s><span>Ver mais %s</span>%s</button><span class="entradas-conta">%s</span></div>'
            . '<p class="entradas-anuncio"></p></div>',
            $itens === [] ? ' vazia' : '', $desligado ? ' desabilitada' : '', $email ? 'email' : 'text', esc_attr($placeholder), $off, $off, self::ICONE['mais'],
            $lista, $itens === [] ? ' hidden' : '', $escondidos === 0 ? ' hidden' : '', esc_html($qtd($escondidos)), self::ICONE['seta'],
            esc_html(sprintf('%d de %d %s', count($itens), $max, $config['plural'])));
    }

    /** Os mesmos ícones de entradas.js. */
    private const ICONE = [
        'mais' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>',
        'editar' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M12.5 4.5l3 3L7 16H4v-3z"/><path d="M11 6l3 3"/></svg>',
        'remover' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>',
        'seta' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 8l5 5 5-5"/></svg>',
    ];
}
