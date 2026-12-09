<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Conteudo;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * Criar ou editar uma área do acervo: valores limpos e validação, sem WordPress.
 * As mesmas regras vão ao navegador (regrasNavegador). Opcionais pedem preencher ou "Não informar".
 */
final class EdicaoArea
{
    /** Imagem de capa: endereço completo ou nome de arquivo da carga inicial (sem ":"; javascript: não passa). */
    public const CAPA = '^(https?:\\/\\/[^\\s<>"]+|[A-Za-z0-9][A-Za-z0-9_.\\/-]{0,199})$';
    public const ENDERECO = '^[a-z0-9]+(-[a-z0-9]+)*$';
    private const OPCIONAIS = ['endereco', 'descricao', 'rotulo', 'capa'];

    /** @param list<string> $recusados */
    private function __construct(
        public readonly string $nome,
        public readonly string $endereco,
        public readonly int $pai,
        public readonly string $descricao,
        public readonly string $rotulo,
        public readonly string $capa,
        public readonly bool $claro,
        public readonly array $recusados,
        private readonly bool $paiInvalido,
    ) {}

    /** @return array<string,Regra> */
    public static function regras(): array
    {
        return [
            'nome' => new Regra(obrigatorio: true, min: 2, max: 60, padrao: "^[\\p{L}\\p{N}][\\p{L}\\p{N} ,.'()\\-]*$",
                msg: ['vazio' => 'Escreva o nome da área.', 'curto' => 'Use pelo menos 2 caracteres.', 'longo' => 'Use no máximo 60 caracteres.',
                    'invalido' => 'Use letras, números, espaços e pontuação simples.']),
            'endereco' => new Regra(max: 60, padrao: self::ENDERECO, naoInformar: true,
                msg: ['invalido' => 'Use letras minúsculas sem acento, números e hífen, como cantos-e-dancas.', 'longo' => 'Use no máximo 60 caracteres.']),
            'descricao' => new Regra(max: 600, naoInformar: true, msg: ['longo' => 'Use no máximo 600 caracteres.']),
            'rotulo' => new Regra(max: 40, naoInformar: true, msg: ['longo' => 'Use no máximo 40 caracteres.']),
            'capa' => new Regra(max: 500, padrao: self::CAPA, naoInformar: true,
                msg: ['invalido' => 'Escolha uma imagem da biblioteca ou cole um link completo, começando com https://', 'longo' => 'Link longo demais.']),
        ];
    }

    public static function regrasNavegador(): array
    {
        return array_map(static fn(Regra $r): array => $r->paraNavegador(), self::regras());
    }

    /** @param list<int> $paisValidos áreas que podem ser mãe desta (já sem ela mesma e suas filhas) */
    public static function de(array $e, array $paisValidos): self
    {
        $recusados = array_values(array_filter(self::OPCIONAIS, static fn(string $c): bool => Regra::recusado($e, $c)));
        $valor = static fn(string $c): string => in_array($c, $recusados, true) ? '' : Regra::texto($e[$c] ?? '');
        $pai = is_scalar($e['pai'] ?? null) && preg_match('/^\d{1,18}$/', (string) $e['pai']) ? (int) $e['pai'] : -1;
        return new self(
            $valor('nome'), strtolower($valor('endereco')), max(0, $pai), $valor('descricao'), $valor('rotulo'), $valor('capa'),
            ($e['claro'] ?? '') === '1', $recusados, $pai < 0 || ($pai > 0 && !in_array($pai, $paisValidos, true)),
        );
    }

    /** @return array<string,string> campo => mensagem */
    public function validar(): array
    {
        $erros = [];
        foreach (self::regras() as $campo => $regra) {
            if ($m = $regra->validar($this->{$campo}, in_array($campo, $this->recusados, true))) {
                $erros[$campo] = $m;
            }
        }
        if ($this->paiInvalido) {
            $erros['pai'] = 'Escolha uma área da lista.';
        }
        return $erros;
    }
}
