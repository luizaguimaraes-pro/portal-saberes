<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Quem pode ver um conteúdo. Puro PHP (sem WordPress), testável isolado.
 * Nível novo (ex.: "grupo") = um case aqui + uma regra em AccessPolicy.
 */
enum NivelAcesso: string
{
    case Publico     = 'publico';
    case Povo        = 'povo';
    case Professores = 'professores';

    /** Meta onde o nível fica gravado em cada conteúdo protegido. */
    public const META = '_ps_nivel_acesso';

    public function rotulo(): string
    {
        return match ($this) {
            self::Publico     => 'Público',
            self::Povo        => 'Só o povo',
            self::Professores => 'Professores indígenas',
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Publico     => 'Qualquer pessoa vê, sem entrar.',
            self::Povo        => 'Só quem tem acesso a este povo e entrou no portal.',
            self::Professores => 'Só professores indígenas deste povo (e a curadoria).',
        };
    }

    /** Entrada externa (formulário, REST, banco): valor desconhecido nunca vira nível mais aberto que o padrão. */
    public static function deEntrada(mixed $valor, self $padrao): self
    {
        return is_string($valor) ? (self::tryFrom(trim($valor)) ?? $padrao) : $padrao;
    }

    /** @return array<string,array{rotulo:string,descricao:string}> */
    public static function opcoes(): array
    {
        $saida = [];
        foreach (self::cases() as $n) {
            $saida[$n->value] = ['rotulo' => $n->rotulo(), 'descricao' => $n->descricao()];
        }
        return $saida;
    }
}
