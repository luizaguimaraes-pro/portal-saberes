<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Tenant do portal: um povo por site da rede. Value object imutável e puro:
 * recebe os dados (da configuração + opções do site) e não sabe de onde vieram.
 */
final class Povo
{
    /** @param array<string,string> $links tipo => URL (só os preenchidos) */
    private function __construct(
        public readonly string $slug,
        public readonly string $nome,
        public readonly string $lingua,
        public readonly bool $temPintura,
        public readonly array $links,
        public readonly string $linguaNome = '',
        public readonly string $resumo = '',
    ) {}

    /**
     * @param array $dados  ['nome','lingua','pintura','links'] vindos da configuração
     * @param string|null $nome  nome exibido definido no site (vazio = nome da configuração)
     * @param array $links  links definidos no site (vazios caem no padrão da configuração)
     * @param string|null $resumo  resumo definido no site (vazio = resumo da configuração)
     */
    public static function de(string $slug, array $dados, ?string $nome = null, array $links = [], ?string $resumo = null): self
    {
        $nome = trim((string) $nome);
        $resumo = trim((string) $resumo);
        $finais = array_filter(
            array_merge((array) ($dados['links'] ?? []), array_filter($links, static fn($v) => trim((string) $v) !== '')),
            static fn($v) => trim((string) $v) !== ''
        );
        return new self(
            $slug,
            $nome !== '' ? $nome : (string) ($dados['nome'] ?? $slug),
            (string) ($dados['lingua'] ?? ''),
            (bool) ($dados['pintura'] ?? false),
            $finais,
            (string) ($dados['lingua_nome'] ?? ''),
            $resumo !== '' ? $resumo : (string) ($dados['resumo'] ?? ''),
        );
    }

    public function link(string $tipo): string
    {
        return $this->links[$tipo] ?? '';
    }

    public function paraArray(): array
    {
        return ['slug' => $this->slug, 'nome' => $this->nome, 'lingua' => $this->lingua, 'temPintura' => $this->temPintura,
            'links' => $this->links, 'linguaNome' => $this->linguaNome, 'resumo' => $this->resumo];
    }
}
