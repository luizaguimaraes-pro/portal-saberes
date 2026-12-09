<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * Um campo de formulário como dado (vem do painel, fica salvo em JSON). Imutável e sempre válido:
 * só nasce por deArray(), que recusa qualquer coisa fora das regras. Daqui sai a Regra de validação.
 */
final class Campo
{
    /** Campo criado no painel: chave gerada com prefixo, para nunca colidir com variáveis do WordPress. */
    public const CHAVE_LIVRE = '/^c_[a-z0-9_]{1,36}$/';
    public const VALOR_OPCAO = '/^[a-z0-9][a-z0-9_-]{0,49}$/';
    public const MAX_OPCOES = 50;

    /** @param array<string,string> $opcoes valor => rótulo */
    private function __construct(
        public readonly string $chave,
        public readonly TipoCampo $tipo,
        public readonly string $rotulo,
        public readonly string $dica,
        public readonly bool $obrigatorio,
        public readonly int $min,
        public readonly int $max,
        public readonly array $opcoes,
        public readonly ?Trava $trava,
    ) {}

    public function essencial(): bool
    {
        return $this->trava !== null;
    }

    /** Opções que vêm do sistema (áreas, níveis), não do painel. */
    public function fonte(): string
    {
        return $this->trava?->fonte ?? '';
    }

    /**
     * @return array{0:?self,1:list<string>} campo ou a lista de problemas
     */
    public static function deArray(array $d, ?Trava $trava): array
    {
        $erros = [];
        $chave = is_string($d['chave'] ?? null) ? $d['chave'] : '';
        $nome = $chave !== '' ? $chave : 'sem chave';
        $tipo = TipoCampo::tryFrom(is_string($d['tipo'] ?? null) ? $d['tipo'] : '');
        $rotulo = self::textoLimpo($d['rotulo'] ?? '');
        $dica = self::textoLimpo($d['dica'] ?? '');
        $rotuloMax = $tipo === TipoCampo::Aceite ? 300 : 160;

        if ($trava === null && !preg_match(self::CHAVE_LIVRE, $chave)) {
            $erros[] = "O campo \"$nome\" tem uma chave inválida.";
        }
        if ($tipo === null || ($trava === null && !$tipo->criavel())) {
            return [null, [...$erros, "O campo \"$nome\" tem um tipo que não existe."]];
        }
        if ($trava !== null && $tipo !== $trava->tipo) {
            $erros[] = "O tipo do campo \"$rotulo\" não pode mudar: o portal depende dele.";
        }
        if ($rotulo === '' || mb_strlen($rotulo) > $rotuloMax) {
            $erros[] = "Todo campo precisa de um nome com até $rotuloMax caracteres.";
        }
        if (mb_strlen($dica) > 300) {
            $erros[] = "A dica do campo \"$rotulo\" pode ter até 300 caracteres.";
        }

        $obrigatorio = $trava?->obrigatorio ?? false ? true : !empty($d['obrigatorio']);
        $min = self::inteiro($d['min'] ?? 0);
        $max = self::inteiro($d['max'] ?? 0);
        if ($tipo->temTamanho() || $tipo === TipoCampo::Multipla) {
            $teto = $trava?->teto ?: $tipo->teto();
            $max = $max === 0 ? $teto : $max;
            if ($min < 0 || $max > $teto || ($tipo->temTamanho() && $min > $max)) {
                $erros[] = "O tamanho do campo \"$rotulo\" deve ficar entre 0 e $teto, com o mínimo menor que o máximo.";
            }
            if ($trava !== null && $min < $trava->piso) {
                $erros[] = "O campo \"$rotulo\" precisa pedir pelo menos {$trava->piso} caracteres.";
            }
        } elseif ($tipo->temFaixa()) {
            if ($min !== 0 && $max !== 0 && $min > $max) {
                $erros[] = "No campo \"$rotulo\", o menor valor passa do maior.";
            }
        } else {
            [$min, $max] = [0, 0];
        }

        $opcoes = [];
        if ($tipo->temOpcoes() && ($trava?->fonte ?? '') === '') {
            [$opcoes, $errosOpcoes] = self::opcoes($d['opcoes'] ?? [], $rotulo);
            $erros = [...$erros, ...$errosOpcoes];
        }

        if ($erros) {
            return [null, $erros];
        }
        return [new self($chave, $tipo, $rotulo, $dica, $obrigatorio, $min, $max, $opcoes, $trava), []];
    }

    /** @return array{0:array<string,string>,1:list<string>} */
    private static function opcoes(mixed $brutas, string $rotulo): array
    {
        $opcoes = [];
        $erros = [];
        foreach (is_array($brutas) ? $brutas : [] as $o) {
            $valor = is_array($o) && is_string($o['valor'] ?? null) ? $o['valor'] : '';
            $texto = self::textoLimpo(is_array($o) ? ($o['rotulo'] ?? '') : '');
            if (!preg_match(self::VALOR_OPCAO, $valor) || $texto === '' || mb_strlen($texto) > 120) {
                $erros[] = "Uma opção do campo \"$rotulo\" está vazia ou longa demais (até 120 caracteres).";
                continue;
            }
            if (isset($opcoes[$valor])) {
                $erros[] = "O campo \"$rotulo\" tem duas opções iguais.";
                continue;
            }
            $opcoes[$valor] = $texto;
        }
        if ($opcoes === [] || count($opcoes) > self::MAX_OPCOES) {
            $erros[] = "O campo \"$rotulo\" precisa de 1 a " . self::MAX_OPCOES . ' opções.';
        }
        return [$opcoes, $erros];
    }

    /** Mesmo campo com as opções que vêm do sistema (áreas do povo, níveis de acesso). */
    public function comOpcoes(array $opcoes): self
    {
        return new self($this->chave, $this->tipo, $this->rotulo, $this->dica, $this->obrigatorio, $this->min, $this->max, $opcoes, $this->trava);
    }

    public function regra(): Regra
    {
        $msg = $this->trava?->msg ?? [];
        $vazio = match ($this->tipo) {
            TipoCampo::Aceite => 'Marque para continuar.',
            TipoCampo::Lista, TipoCampo::Escolha => "Escolha uma opção em \"{$this->rotulo}\".",
            TipoCampo::Multipla => "Marque pelo menos uma opção em \"{$this->rotulo}\".",
            default => "Preencha \"{$this->rotulo}\".",
        };
        $msg += ['vazio' => $vazio];
        $opcoes = array_map('strval', array_keys($this->opcoes));
        $regra = match ($this->tipo) {
            TipoCampo::Email => new Regra(obrigatorio: $this->obrigatorio, max: TipoCampo::Email->teto(), email: true, msg: $msg),
            TipoCampo::Telefone => new Regra(obrigatorio: $this->obrigatorio, max: 20, padrao: Regra::TELEFONE, msg: $msg + ['invalido' => 'Use só números, espaço, parênteses, + e hífen.']),
            TipoCampo::Numero => new Regra(obrigatorio: $this->obrigatorio, min: $this->min, max: $this->max, valor: 'numero', msg: $msg),
            TipoCampo::Data => new Regra(obrigatorio: $this->obrigatorio, valor: 'data', msg: $msg),
            TipoCampo::Lista, TipoCampo::Escolha => new Regra(obrigatorio: $this->obrigatorio, opcoes: $opcoes, msg: $msg),
            TipoCampo::Multipla => new Regra(obrigatorio: $this->obrigatorio, max: $this->max < count($opcoes) ? $this->max : 0, opcoes: $opcoes, msg: $msg, multipla: true),
            TipoCampo::Aceite => new Regra(marcado: true, msg: $msg),
            default => new Regra(obrigatorio: $this->obrigatorio, min: $this->min, max: $this->max, padrao: $this->trava?->padrao ?? '', msg: $msg),
        };
        // Opcional (menos aceite e arquivos): preencher ou marcar "Não informar"
        return !$this->obrigatorio && !in_array($this->tipo, [TipoCampo::Aceite, TipoCampo::Arquivos], true) ? $regra->comNaoInformar() : $regra;
    }

    /** Formato salvo (e lido pelo editor do painel). */
    public function paraArray(): array
    {
        return array_filter([
            'chave' => $this->chave,
            'tipo' => $this->tipo->value,
            'rotulo' => $this->rotulo,
            'dica' => $this->dica,
            'obrigatorio' => $this->obrigatorio,
            'min' => $this->min,
            'max' => $this->max,
            'opcoes' => $this->fonte() === '' && $this->opcoes
                ? array_map(static fn($v, $r) => ['valor' => (string) $v, 'rotulo' => $r], array_keys($this->opcoes), $this->opcoes)
                : null,
        ], static fn($v) => $v !== null && $v !== '' && $v !== 0 && $v !== false);
    }

    /** Texto de painel: sem tags, sem caracteres de controle, espaços normalizados. */
    private static function textoLimpo(mixed $v): string
    {
        if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags($v)) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
    }

    private static function inteiro(mixed $v): int
    {
        return is_int($v) ? $v : (is_string($v) && preg_match('/^-?\d{1,9}$/', $v) ? (int) $v : 0);
    }
}
