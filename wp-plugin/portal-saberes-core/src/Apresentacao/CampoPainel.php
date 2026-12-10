<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

/**
 * Campos de um formulário do painel no padrão do portal: rótulo, "Não informar" nos opcionais,
 * controle, bloco de ajuda com exemplo e mensagem de erro. Usado por Áreas e Povo deste site.
 * Aparência em editor.css e componentes.css; validação no navegador em assets/js/formulario.js.
 */
final class CampoPainel
{
    /**
     * @param array<string,string> $erros campo => mensagem (vinda do servidor)
     * @param array<string,mixed> $valores valores mostrados na tela
     * @param \Closure(string):bool $recusado o campo está com "Não informar" marcado?
     */
    public function __construct(private array $erros, private array $valores, private \Closure $recusado) {}

    public function val(string $n): string
    {
        return is_scalar($this->valores[$n] ?? null) ? (string) $this->valores[$n] : '';
    }

    public function erro(string $n): string
    {
        return (string) ($this->erros[$n] ?? '');
    }

    public function recusado(string $n): bool
    {
        return ($this->recusado)($n);
    }

    /**
     * id, name e ligação com a ajuda e o erro, para o leitor de tela ler junto do campo.
     * Com "Não informar" marcado o campo já sai desabilitado (como formulario.js deixaria): nada pisca ao carregar.
     */
    public function attrs(string $n): string
    {
        return sprintf(' id="%1$s" name="%1$s" aria-describedby="%2$s erro-%1$s"%3$s%4$s', esc_attr($n), esc_attr(Ajuda::id($n)),
            isset($this->erros[$n]) ? ' aria-invalid="true"' : '', $this->recusado($n) ? ' disabled' : '');
    }

    /**
     * Campo de número inteiro com a unidade dentro da mesma borda (ex.: "25 MB").
     * O filtro de algarismos fica em formulario.js (regra com valor "numero").
     */
    public function numero(string $n, int $digitos, string $unidade, string $placeholder): string
    {
        return sprintf('<div class="ps-unidade"><input type="text"%s value="%s" inputmode="numeric" maxlength="%d" autocomplete="off" placeholder="%s"><span aria-hidden="true">%s</span></div>',
            $this->attrs($n), esc_attr($this->val($n)), $digitos, esc_attr($placeholder), esc_html($unidade));
    }

    /**
     * Campo de senha que nunca mostra o valor guardado: botão Mostrar e aviso de Caps Lock (formulario.js),
     * e "new-password" para o navegador não preencher sozinho com a senha de quem está no painel.
     */
    public function senha(string $n, string $placeholder, int $max): string
    {
        return sprintf('<div class="senha-caixa"><input type="password"%1$s value="" maxlength="%2$d" autocomplete="new-password" autocapitalize="none" spellcheck="false" placeholder="%3$s">'
            . '<button class="ver-senha" type="button" aria-controls="%4$s" aria-pressed="false" data-ver-senha hidden>Mostrar</button></div>'
            . '<p class="campo-aviso" id="caps-%4$s" data-caps aria-live="polite" hidden>A tecla de letras maiúsculas está ligada.</p>',
            $this->attrs($n), $max, esc_attr($placeholder), esc_attr($n));
    }

    /** $controle já vem escapado e usa attrs($n). */
    public function campo(string $n, string $rotulo, string $controle, string $ajuda, string $exemplo, bool $opcional, string $classe = ''): void
    {
        $erro = $this->erro($n);
        printf('<div class="campo%s%s"><div class="campo-linha"><label for="%s">%s</label>%s</div>%s%s%s<p class="campo-erro" id="erro-%s">%s</p></div>',
            ($classe !== '' ? ' ' . esc_attr($classe) : '') . ($opcional && $this->recusado($n) ? ' recusado' : ''), $erro !== '' ? ' com-erro' : '', esc_attr($n), esc_html($rotulo),
            $opcional ? NaoInformar::html($n, $this->recusado($n)) : '', $controle, Ajuda::html($n, $ajuda, $exemplo), $this->extras($n, $controle), esc_attr($n), esc_html($erro));
    }

    /**
     * Contador de caracteres (texto longo com máximo) já desenhado aqui: formulario.js só o atualiza, então a página não pula quando o script carrega.
     */
    private function extras(string $n, string $controle): string
    {
        if (preg_match('/^<textarea\b(?![^>]*data-entradas)[^>]*\bmaxlength="(\d+)"/', $controle, $m)) {
            return sprintf('<p class="campo-contador" aria-hidden="true">%d de %d</p>', mb_strlen($this->val($n)), (int) $m[1]);
        }
        return '';
    }

    /** Aviso geral do formulário (topo), vazio e escondido até haver erro. */
    public function avisoGeral(): string
    {
        $geral = (string) ($this->erros['geral'] ?? '');
        return sprintf('<div class="aviso-erro ps-alerta" id="erro-geral" role="alert" tabindex="-1"%s>%s</div>', $geral === '' ? ' hidden' : '',
            $geral === '' ? '' : '<div class="alerta-corpo"><strong class="alerta-titulo">' . esc_html($geral) . '</strong></div>');
    }
}
