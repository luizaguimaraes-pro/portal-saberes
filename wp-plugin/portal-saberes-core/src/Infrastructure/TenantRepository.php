<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Povo;

/**
 * Monta o povo (tenant) de um site: configuração central (config/portal.php)
 * + o que foi definido no próprio site (nome exibido e links). null = portal comum.
 */
final class TenantRepository
{
    public const OPCAO_POVO = 'ps_povo';
    public const OPCAO_NOME = 'ps_povo_nome';
    public const OPCAO_LINKS = 'ps_links';
    public const OPCAO_RESUMO = 'ps_povo_resumo';

    public function atual(): ?Povo
    {
        return $this->montar(
            (string) get_option(self::OPCAO_POVO, ''),
            (string) get_option(self::OPCAO_NOME, ''),
            (array) get_option(self::OPCAO_LINKS, []),
            (string) get_option(self::OPCAO_RESUMO, '')
        );
    }

    /**
     * Povos da rede, para o portal comum.
     * @return list<array{slug:string,nome:string,url:string,lingua:string,linguaNome:string,resumo:string,areas:int}>
     */
    public function rede(): array
    {
        if (!is_multisite()) {
            $povo = $this->atual();
            return $povo ? [$this->item($povo, home_url('/'), $this->contarAreas())] : [];
        }
        $lista = [];
        foreach (get_sites(['number' => 50, 'archived' => 0, 'deleted' => 0, 'public' => 1]) as $site) {
            $id = (int) $site->blog_id;
            $povo = $this->montar(
                (string) get_blog_option($id, self::OPCAO_POVO, ''),
                (string) get_blog_option($id, self::OPCAO_NOME, ''),
                [],
                (string) get_blog_option($id, self::OPCAO_RESUMO, '')
            );
            if ($povo) {
                switch_to_blog($id);
                $areas = $this->contarAreas();
                restore_current_blog();
                $lista[] = $this->item($povo, get_home_url($id, '/'), $areas);
            }
        }
        return $lista;
    }

    /**
     * Povos dos quais a pessoa faz parte (menu da conta, aviso "fora do povo"). `atual` marca o site aberto.
     * @return list<array{nome:string,url:string,atual:bool}>
     */
    public function daPessoa(int $usuarioId): array
    {
        if (!is_multisite() || $usuarioId <= 0) {
            return [];
        }
        $lista = [];
        foreach (get_blogs_of_user($usuarioId) as $site) {
            $id = (int) $site->userblog_id;
            if (!empty($site->archived) || !empty($site->deleted)) {
                continue;
            }
            $povo = $this->montar((string) get_blog_option($id, self::OPCAO_POVO, ''), (string) get_blog_option($id, self::OPCAO_NOME, ''), []);
            if ($povo) {
                $lista[] = ['nome' => $povo->nome, 'url' => get_home_url($id, '/'), 'atual' => $id === get_current_blog_id()];
            }
        }
        return $lista;
    }

    public static function slugValido(string $slug): bool
    {
        return isset(Config::povos()[$slug]);
    }

    private function montar(string $slug, string $nome, array $links, string $resumo = ''): ?Povo
    {
        $dados = Config::povos()[$slug] ?? null;
        return $dados === null ? null : Povo::de($slug, $dados, $nome, $links, $resumo);
    }

    private function item(Povo $povo, string $url, int $areas): array
    {
        return ['slug' => $povo->slug, 'nome' => $povo->nome, 'url' => $url, 'lingua' => $povo->lingua,
            'linguaNome' => $povo->linguaNome, 'resumo' => $povo->resumo, 'areas' => $areas];
    }

    private function contarAreas(): int
    {
        $total = wp_count_terms(['taxonomy' => ContentTypes::TAX_AREA, 'hide_empty' => false, 'parent' => 0]);
        return is_wp_error($total) ? 0 : (int) $total;
    }
}
