<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * Uma resposta a um formulário definido no painel: os valores já limpos e a validação de todos,
 * sempre contra a Definicao (nunca contra o que o navegador diz que o formulário tem).
 */
class Formulario
{
    /** @param array<string,string|list<string>> $valores chave => valor limpo (lista nas várias escolhas) */
    final protected function __construct(
        public readonly Definicao $definicao,
        public readonly array $valores,
        /** @var list<string> campos em que a pessoa marcou "Não informar" (o valor fica vazio) */
        public readonly array $recusados = [],
    ) {}

    /** Monta a partir da entrada externa (POST). Só as chaves da definição entram. */
    public static function de(Definicao $definicao, array $entrada): static
    {
        $valores = [];
        $recusados = [];
        foreach ($definicao->campos() as $chave => $campo) {
            if ($campo->tipo === TipoCampo::Arquivos) {
                continue;
            }
            if ($campo->regra()->naoInformar && Regra::recusado($entrada, $chave)) {
                $valores[$chave] = $campo->tipo === TipoCampo::Multipla ? [] : '';
                $recusados[] = $chave;
                continue;
            }
            $bruto = $entrada[$chave] ?? '';
            $valores[$chave] = $campo->tipo === TipoCampo::Multipla
                ? array_values(array_unique(array_map([Regra::class, 'texto'], is_array($bruto) ? array_slice($bruto, 0, Campo::MAX_OPCOES) : [])))
                : Regra::texto($bruto);
        }
        return new static($definicao, $valores, $recusados);
    }

    /** @return array<string,string> chave => mensagem; vazio = válido */
    public function validar(): array
    {
        $erros = [];
        foreach ($this->definicao->regras() as $chave => $regra) {
            if ($m = $regra->validar($this->valores[preg_replace('/\[\]$/', '', $chave)] ?? '', in_array(preg_replace('/\[\]$/', '', $chave), $this->recusados, true))) {
                $erros[$chave] = $m;
            }
        }
        return $erros;
    }

    public function valor(string $chave): string
    {
        $v = $this->valores[$chave] ?? '';
        return is_array($v) ? implode(', ', $v) : $v;
    }

    /**
     * Retrato legível da resposta, com os rótulos de agora (a definição pode mudar depois).
     * Guardado junto do pedido/envio e mostrado à curadoria.
     * @return list<array{chave:string,rotulo:string,valor:string}>
     */
    public function respostas(bool $soLivres = false): array
    {
        $saida = [];
        foreach ($this->definicao->campos() as $chave => $c) {
            if (in_array($c->tipo, [TipoCampo::Arquivos, TipoCampo::Aceite], true) || ($soLivres && $c->essencial())) {
                continue;
            }
            $v = $this->valores[$chave] ?? '';
            $texto = match (true) {
                in_array($chave, $this->recusados, true) => 'Não informado',
                is_array($v) => implode(', ', array_map(static fn($x) => $c->opcoes[$x] ?? $x, $v)),
                $c->opcoes !== [] => $c->opcoes[$v] ?? $v,
                default => $v,
            };
            if ($texto !== '') {
                $saida[] = ['chave' => $chave, 'rotulo' => $c->rotulo, 'valor' => $texto];
            }
        }
        return $saida;
    }

    /** Rótulo da opção escolhida (lista/escolha). */
    public function rotuloDe(string $chave): string
    {
        $c = $this->definicao->campos()[$chave] ?? null;
        return $c ? ($c->opcoes[$this->valor($chave)] ?? $this->valor($chave)) : '';
    }
}
