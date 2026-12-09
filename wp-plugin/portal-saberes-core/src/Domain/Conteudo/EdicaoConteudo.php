<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Conteudo;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * O que a curadoria manda ao salvar um conteúdo do acervo no editor do portal.
 * Puro PHP: valida forma e limites; o HTML do texto é limpo na infraestrutura (lista fechada de tags).
 */
final class EdicaoConteudo
{
    public const ACOES = ['rascunho', 'revisao', 'publicar'];
    public const MAX_TEXTO = 300000;
    public const MAX_ARQUIVOS = 20;
    public const CODIGO = '/^[a-f0-9]{32}$/';

    /**
     * @param array<string,list<int>> $termos taxonomia => ids
     * @param list<string> $codigos arquivos novos (já aprovados na quarentena)
     * @param list<int> $remover anexos a tirar do conteúdo
     */
    private function __construct(
        public readonly string $titulo,
        public readonly string $resumo,
        public readonly string $texto,
        public readonly string $acao,
        public readonly array $termos,
        public readonly array $codigos,
        public readonly int $capa,
        public readonly array $remover,
        private readonly array $invalidos,
    ) {}

    /** @return array<string,Regra> */
    public static function regras(): array
    {
        return [
            'titulo' => new Regra(obrigatorio: true, min: 3, max: 200, msg: ['vazio' => 'Dê um título ao saber.', 'curto' => 'O título precisa ter pelo menos 3 caracteres.']),
            'resumo' => new Regra(max: 600, msg: ['longo' => 'O resumo pode ter até 600 caracteres.']),
        ];
    }

    public static function regrasNavegador(): array
    {
        return array_map(static fn(Regra $r): array => $r->paraNavegador(), self::regras());
    }

    /** @param array<string,list<int>> $termosValidos taxonomia => ids que existem */
    public static function de(array $e, array $termosValidos): self
    {
        $invalidos = [];
        $termos = [];
        foreach ($termosValidos as $tax => $validos) {
            $marcados = self::inteiros($e['termos'][$tax] ?? []);
            if (array_diff($marcados, $validos)) {
                $invalidos['termos'] = 'Escolha só áreas da lista.';
            }
            $termos[$tax] = array_values(array_intersect($marcados, $validos));
        }
        $codigos = array_values(array_unique(array_map('strval', is_array($e['arquivos'] ?? null) ? $e['arquivos'] : [])));
        if (count($codigos) > self::MAX_ARQUIVOS || array_filter($codigos, static fn($c) => !preg_match(self::CODIGO, $c))) {
            $invalidos['arquivos'] = 'Um dos arquivos não foi reconhecido. Remova e anexe de novo.';
        }
        $texto = is_string($e['conteudo'] ?? null) ? $e['conteudo'] : '';
        if (strlen($texto) > self::MAX_TEXTO) {
            $invalidos['conteudo'] = 'O texto passou do tamanho máximo. Divida em mais de um saber.';
        }
        $acao = is_string($e['acao'] ?? null) && in_array($e['acao'], self::ACOES, true) ? $e['acao'] : 'rascunho';
        return new self(
            Regra::texto($e['titulo'] ?? ''), Regra::texto($e['resumo'] ?? ''), $texto, $acao, $termos,
            $codigos, self::inteiros([$e['capa'] ?? 0])[0] ?? 0, self::inteiros($e['remover'] ?? []), $invalidos,
        );
    }

    /** @return array<string,string> campo => mensagem */
    public function validar(): array
    {
        $erros = $this->invalidos;
        foreach (self::regras() as $campo => $regra) {
            if ($m = $regra->validar($this->{$campo})) {
                $erros[$campo] = $m;
            }
        }
        return $erros;
    }

    /** @return list<int> */
    private static function inteiros(mixed $v): array
    {
        return array_values(array_unique(array_map('intval', array_filter(is_array($v) ? $v : [], static fn($x) => is_scalar($x) && preg_match('/^[1-9]\d{0,18}$/', (string) $x)))));
    }
}
