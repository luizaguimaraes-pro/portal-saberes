<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * Configuração "Povo deste site": valores limpos e validação, sem WordPress.
 * As mesmas regras vão ao navegador (regrasNavegador). Nome, resumo e links são opcionais:
 * preencher ou marcar "Não informar", que guarda vazio e faz o site usar o valor padrão do povo.
 */
final class ConfiguracaoPovo
{
    /** Barras escapadas: a Regra usa / como delimitador no PHP e o mesmo texto vira RegExp no navegador. */
    public const LINK = '^https?:\\/\\/[^\s<>"]+$';
    private const PREFIXO_LINK = 'link_';
    /** Saberes por página no acervo: [mínimo, máximo, padrão]. */
    public const POR_PAGINA = [3, 48, 9];
    public const MAX_EMAILS_AVISO = 5;

    /**
     * @param array<string,string> $links tipo => endereço
     * @param list<string> $recusados campos com "Não informar"
     * @param list<string> $emailsAviso
     */
    private function __construct(
        public readonly string $povo,
        public readonly string $nome,
        public readonly string $resumo,
        public readonly array $links,
        public readonly array $recusados,
        public readonly string $porPagina = '',
        public readonly string $contato = '',
        public readonly bool $avisarPedido = true,
        public readonly bool $avisarEnvio = true,
        public readonly string $emailsTexto = '',
    ) {}

    /** E-mails extras de aviso, um por linha ou separados por vírgula. @return list<string> */
    public static function listaEmails(string $texto): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', strtolower($texto)) ?: []))));
    }

    /** @return list<string> */
    public function emailsAviso(): array
    {
        return self::listaEmails($this->emailsTexto);
    }

    /** Nome do campo do formulário de um tipo de link. */
    public static function campoLink(string $tipo): string
    {
        return self::PREFIXO_LINK . $tipo;
    }

    /**
     * @param list<string> $povos slugs válidos ('' = portal comum)
     * @param list<string> $tiposLink
     * @return array<string,Regra>
     */
    public static function regras(array $povos, array $tiposLink): array
    {
        $regras = [
            'povo' => new Regra(opcoes: $povos, msg: ['invalido' => 'Escolha um povo da lista.']),
            'nome' => new Regra(max: 80, naoInformar: true, msg: ['longo' => 'Use no máximo 80 caracteres.']),
            'resumo' => new Regra(max: 300, naoInformar: true, msg: ['longo' => 'Use no máximo 300 caracteres.']),
            'por_pagina' => new Regra(obrigatorio: true, min: self::POR_PAGINA[0], max: self::POR_PAGINA[1], valor: 'numero', msg: self::foraDoIntervalo('Informe quantos saberes por página.')),
            'contato' => new Regra(max: 190, email: true, naoInformar: true, msg: ['longo' => 'Use no máximo 190 caracteres.', 'email' => 'Este e-mail parece incompleto. Ele deve ser como curadoria@provedor.com']),
            'emails_aviso' => new Regra(max: 1000, naoInformar: true, msg: ['longo' => 'Use no máximo 1000 caracteres.']),
        ];
        foreach ($tiposLink as $tipo) {
            $regras[self::campoLink($tipo)] = new Regra(max: 500, padrao: self::LINK, naoInformar: true,
                msg: ['invalido' => 'Informe o endereço completo, começando por https://', 'longo' => 'Use no máximo 500 caracteres.']);
        }
        return $regras;
    }

    private static function foraDoIntervalo(string $vazio): array
    {
        $fora = 'Use um número de ' . self::POR_PAGINA[0] . ' a ' . self::POR_PAGINA[1] . '.';
        return ['vazio' => $vazio, 'invalido' => $fora, 'curto' => $fora, 'longo' => $fora];
    }

    public static function regrasNavegador(array $povos, array $tiposLink): array
    {
        return array_map(static fn(Regra $r): array => $r->paraNavegador(), self::regras($povos, $tiposLink));
    }

    /** @param list<string> $tiposLink */
    public static function de(array $e, array $tiposLink): self
    {
        $campos = ['nome', 'resumo', 'contato', 'emails_aviso', ...array_map([self::class, 'campoLink'], $tiposLink)];
        $recusados = array_values(array_filter($campos, static fn(string $c): bool => Regra::recusado($e, $c)));
        $valor = static fn(string $c): string => in_array($c, $recusados, true) ? '' : Regra::texto($e[$c] ?? '');
        $links = [];
        foreach ($tiposLink as $tipo) {
            $links[$tipo] = $valor(self::campoLink($tipo));
        }
        return new self(Regra::texto($e['povo'] ?? ''), $valor('nome'), $valor('resumo'), $links, $recusados,
            Regra::texto($e['por_pagina'] ?? ''), strtolower($valor('contato')),
            ($e['avisar_pedido'] ?? '') === '1', ($e['avisar_envio'] ?? '') === '1', $valor('emails_aviso'));
    }

    /**
     * @param list<string> $povos
     * @param array<string,string> $ocupados povos que já têm site em outro lugar da rede (slug => endereço)
     * @return array<string,string> campo => mensagem
     */
    public function validar(array $povos, array $ocupados = []): array
    {
        $valores = ['povo' => $this->povo, 'nome' => $this->nome, 'resumo' => $this->resumo,
            'por_pagina' => $this->porPagina, 'contato' => $this->contato, 'emails_aviso' => $this->emailsTexto];
        foreach ($this->links as $tipo => $url) {
            $valores[self::campoLink($tipo)] = $url;
        }
        $erros = [];
        foreach (self::regras($povos, array_keys($this->links)) as $campo => $regra) {
            if ($m = $regra->validar($valores[$campo] ?? '', in_array($campo, $this->recusados, true))) {
                $erros[$campo] = $m;
            }
        }
        if (!isset($erros['emails_aviso'])) {
            $lista = $this->emailsAviso();
            $invalidos = array_filter($lista, static fn(string $e): bool => !preg_match('/' . Regra::EMAIL . '/u', $e));
            $erros['emails_aviso'] = match (true) {
                $invalidos !== [] => 'Confira estes e-mails: ' . implode(', ', $invalidos) . '.',
                count($lista) > self::MAX_EMAILS_AVISO => 'Informe no máximo ' . self::MAX_EMAILS_AVISO . ' e-mails.',
                default => '',
            };
            $erros = array_filter($erros);
        }
        if (!isset($erros['povo']) && $this->povo !== '' && isset($ocupados[$this->povo])) {
            $erros['povo'] = 'Este povo já tem um site na rede (' . $ocupados[$this->povo] . '). Cada povo tem um site só.';
        }
        return $erros;
    }
}
