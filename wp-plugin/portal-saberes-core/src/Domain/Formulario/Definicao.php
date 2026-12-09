<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * Um formulário inteiro como dado: etapas com campos, na ordem da tela. Sempre conferido contra o
 * Esqueleto do formulário (os essenciais precisam estar lá, do tipo certo e dentro das travas).
 * Daqui saem as regras do servidor e do navegador e o que o tema desenha.
 */
final class Definicao
{
    public const MAX_ETAPAS = 8;
    public const MAX_CAMPOS = 40;

    /** @param list<array{titulo:string,campos:list<Campo>}> $etapas */
    private function __construct(public readonly string $id, public readonly array $etapas) {}

    /**
     * @return array{0:?self,1:list<string>} definição ou a lista de problemas
     */
    public static function deArray(array $dados, Esqueleto $esqueleto): array
    {
        $erros = [];
        $travas = $esqueleto->essenciais();
        $etapasBrutas = is_array($dados['etapas'] ?? null) ? array_values($dados['etapas']) : [];
        if ($etapasBrutas === [] || count($etapasBrutas) > self::MAX_ETAPAS) {
            return [null, ['O formulário precisa de 1 a ' . self::MAX_ETAPAS . ' etapas.']];
        }
        $etapas = [];
        $vistos = [];
        foreach ($etapasBrutas as $i => $e) {
            $titulo = is_array($e) && is_string($e['titulo'] ?? null) ? trim(strip_tags($e['titulo'])) : '';
            if ($titulo === '' || mb_strlen($titulo) > 80) {
                $erros[] = 'A etapa ' . ($i + 1) . ' precisa de um título com até 80 caracteres.';
            }
            $campos = [];
            foreach (is_array($e['campos'] ?? null) ? $e['campos'] : [] as $bruto) {
                $chave = is_array($bruto) && is_string($bruto['chave'] ?? null) ? $bruto['chave'] : '';
                if (isset($vistos[$chave])) {
                    $erros[] = "O campo \"$chave\" aparece duas vezes.";
                    continue;
                }
                [$campo, $errosCampo] = Campo::deArray(is_array($bruto) ? $bruto : [], $travas[$chave] ?? null);
                $erros = [...$erros, ...$errosCampo];
                if ($campo) {
                    $vistos[$chave] = true;
                    $campos[] = $campo;
                }
            }
            $etapas[] = ['titulo' => $titulo, 'campos' => $campos];
        }
        if (count($vistos) > self::MAX_CAMPOS) {
            $erros[] = 'O formulário pode ter até ' . self::MAX_CAMPOS . ' campos.';
        }
        foreach ($travas as $chave => $t) {
            if (!isset($vistos[$chave])) {
                $erros[] = "Falta o campo essencial \"$chave\": ele não pode ser removido.";
            }
        }
        return $erros ? [null, array_values(array_unique($erros))] : [new self($esqueleto->id(), $etapas), []];
    }

    /** @return array<string,Campo> chave => campo, na ordem da tela */
    public function campos(): array
    {
        $saida = [];
        foreach ($this->etapas as $e) {
            foreach ($e['campos'] as $c) {
                $saida[$c->chave] = $c;
            }
        }
        return $saida;
    }

    /** Preenche as opções que vêm do sistema. @param array<string,array<string,string>> $fontes fonte => [valor => rótulo] */
    public function comFontes(array $fontes): self
    {
        $etapas = array_map(static fn(array $e): array => [
            'titulo' => $e['titulo'],
            'campos' => array_map(static fn(Campo $c): Campo => $c->fonte() !== '' ? $c->comOpcoes($fontes[$c->fonte()] ?? []) : $c, $e['campos']),
        ], $this->etapas);
        return new self($this->id, $etapas);
    }

    /** @return array<string,Regra> (arquivos têm validação própria) */
    public function regras(): array
    {
        $saida = [];
        foreach ($this->campos() as $k => $c) {
            if ($c->tipo !== TipoCampo::Arquivos) {
                $saida[$k] = $c->regra();
            }
        }
        return $saida;
    }

    /** Regras no formato do formulario.js. Várias escolhas vão com o nome do campo no HTML (chave[]). */
    public function regrasNavegador(): array
    {
        $saida = [];
        foreach ($this->regras() as $k => $r) {
            $saida[$r->multipla ? $k . '[]' : $k] = $r->paraNavegador();
        }
        return $saida;
    }

    /** Formato salvo. */
    public function paraArray(): array
    {
        return ['etapas' => array_map(static fn(array $e): array => [
            'titulo' => $e['titulo'],
            'campos' => array_map(static fn(Campo $c): array => $c->paraArray(), $e['campos']),
        ], $this->etapas)];
    }

    /** O que o tema desenha: etapas e campos com as opções já resolvidas. */
    public function paraTela(): array
    {
        return array_map(static fn(array $e): array => [
            'titulo' => $e['titulo'],
            'campos' => array_map(static fn(Campo $c): array => [
                'chave' => $c->chave, 'tipo' => $c->tipo->value, 'rotulo' => $c->rotulo, 'dica' => $c->dica,
                'obrigatorio' => $c->obrigatorio, 'opcoes' => $c->opcoes, 'min' => $c->min, 'max' => $c->max,
            ], $e['campos']),
        ], $this->etapas);
    }
}
