<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Pessoas;

/**
 * Papéis que a equipe de um povo dá às pessoas do próprio site. Puro PHP.
 * Administração do site e da rede não entram aqui: ninguém dá nem tira esse papel por esta tela.
 */
enum PapelPovo: string
{
    case Membro      = 'membro';
    case Professor   = 'professor';
    case Colaborador = 'colaborador';
    case Curador     = 'curador';

    /** Papel do WordPress. O do professor vem da configuração (acesso.papel_professor). */
    public function papelWp(string $papelProfessor): string
    {
        return match ($this) {
            self::Membro      => 'subscriber',
            self::Professor   => $papelProfessor,
            self::Colaborador => 'colaborador_aldeia',
            self::Curador     => 'curador_comunidade',
        };
    }

    public static function deWp(string $papel, string $papelProfessor): ?self
    {
        foreach (self::cases() as $p) {
            if ($p->papelWp($papelProfessor) === $papel) {
                return $p;
            }
        }
        return null;
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Membro      => __('Membro do povo', 'portal-saberes-core'),
            self::Professor   => __('Professor indígena', 'portal-saberes-core'),
            self::Colaborador => __('Colaborador', 'portal-saberes-core'),
            self::Curador     => __('Curador', 'portal-saberes-core'),
        };
    }

    /** O que a pessoa pode fazer, em palavras simples. */
    public function descricao(): string
    {
        return match ($this) {
            self::Membro      => __('Vê os saberes do povo e pode enviar material para a curadoria.', 'portal-saberes-core'),
            self::Professor   => __('Vê também os materiais para professores.', 'portal-saberes-core'),
            self::Colaborador => __('Escreve saberes no painel. A curadoria revisa antes de publicar.', 'portal-saberes-core'),
            self::Curador     => __('Revisa, publica e cuida das pessoas do povo.', 'portal-saberes-core'),
        };
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_map(static fn(self $p): string => $p->value, self::cases());
    }
}
