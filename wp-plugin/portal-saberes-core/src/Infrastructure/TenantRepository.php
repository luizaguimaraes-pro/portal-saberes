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
    public const OPCAO_POR_PAGINA = 'ps_por_pagina';
    public const OPCAO_CONTATO = 'ps_contato';
    public const OPCAO_AVISOS = 'ps_avisos';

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
     * Grava a configuração deste site. Vazio = o site usa o valor padrão do povo (config/portal.php).
     * Trocar o povo dispara SiteSetup (áreas e perguntas iniciais).
     * @param array<string,string> $links tipo => endereço
     */
    /** @return bool false = o banco recusou o povo (outro site acabou de ficar com ele); o resto foi salvo */
    public function salvar(\PortalSaberes\Domain\ConfiguracaoPovo $c): bool
    {
        [$min, $max] = \PortalSaberes\Domain\ConfiguracaoPovo::POR_PAGINA;
        // O povo que o site já tem fica, mesmo que tenha saído da lista da rede: salvar o resto não apaga o povo
        $atual = (string) get_option(self::OPCAO_POVO, '');
        $povo = $c->povo === $atual || self::slugValido($c->povo) ? $c->povo : '';
        update_option(self::OPCAO_POVO, $povo); // passa pela reserva na tabela (PovoPorSite)
        update_option(self::OPCAO_NOME, sanitize_text_field($c->nome));
        update_option(self::OPCAO_RESUMO, sanitize_textarea_field($c->resumo));
        update_option(self::OPCAO_LINKS, array_map(static fn(string $u): string => esc_url_raw($u), $c->links));
        update_option(self::OPCAO_POR_PAGINA, max($min, min($max, (int) $c->porPagina)));
        update_option(self::OPCAO_CONTATO, (string) sanitize_email($c->contato));
        update_option(self::OPCAO_AVISOS, [
            'pedido' => $c->avisarPedido,
            'envio' => $c->avisarEnvio,
            'emails' => array_values(array_filter(array_map('sanitize_email', $c->emailsAviso()))),
        ]);
        return (string) get_option(self::OPCAO_POVO, '') === $povo;
    }

    /**
     * Reserva o povo para o site na tabela da rede, numa transação: solta o povo anterior do site e
     * fica com o novo. Se o banco recusar (o povo já tem site), nada muda. '' = o site deixa de ter povo.
     */
    public function reivindicar(int $blogId, string $povo): bool
    {
        global $wpdb;
        $tabela = Esquema::povosSites();
        $wpdb->query('START TRANSACTION');
        $ok = $wpdb->delete($tabela, ['blog_id' => $blogId], ['%d']) !== false;
        if ($ok && $povo !== '') {
            $antes = $wpdb->suppress_errors(true); // chave duplicada é resposta esperada, não erro de código
            $ok = $wpdb->insert($tabela, ['povo' => $povo, 'blog_id' => $blogId], ['%s', '%d']) === 1;
            $wpdb->suppress_errors($antes);
        }
        $wpdb->query($ok ? 'COMMIT' : 'ROLLBACK');
        return $ok;
    }

    /** Solta o povo de um site apagado da rede. */
    public function soltar(int $blogId): void
    {
        global $wpdb;
        $wpdb->delete(Esquema::povosSites(), ['blog_id' => $blogId], ['%d']);
    }

    /** Saberes por página no acervo deste site, sempre dentro do intervalo permitido. */
    public static function porPagina(): int
    {
        [$min, $max, $padrao] = \PortalSaberes\Domain\ConfiguracaoPovo::POR_PAGINA;
        return max($min, min($max, (int) get_option(self::OPCAO_POR_PAGINA, $padrao)));
    }

    /** E-mail público da curadoria ('' = não mostrar). */
    public static function contato(): string
    {
        return (string) get_option(self::OPCAO_CONTATO, '');
    }

    /** @return array{pedido:bool,envio:bool,emails:list<string>} avisos por e-mail deste site (padrão: ambos ligados) */
    public static function avisos(): array
    {
        $a = (array) get_option(self::OPCAO_AVISOS, []);
        return ['pedido' => (bool) ($a['pedido'] ?? true), 'envio' => (bool) ($a['envio'] ?? true), 'emails' => array_values(array_filter((array) ($a['emails'] ?? []), 'is_email'))];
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

    /**
     * Povos que já têm site em outro lugar da rede (cada povo tem um site só), com o endereço desse site.
     * @return array<string,string> slug => endereço do site
     */
    public function ocupados(): array
    {
        global $wpdb;
        $lista = [];
        $linhas = (array) $wpdb->get_results($wpdb->prepare('SELECT povo, blog_id FROM ' . Esquema::povosSites() . ' WHERE blog_id <> %d', get_current_blog_id()));
        foreach ($linhas as $l) {
            $lista[(string) $l->povo] = get_home_url((int) $l->blog_id, '/');
        }
        return $lista;
    }

    /**
     * Site de cada povo e o que ele trocou dos padrões da rede, para a aba Povos da rede.
     * @return array<string,array{id:int,url:string,painel:string,proprios:list<string>}> slug => site
     */
    public function sitesPorPovo(): array
    {
        if (!is_multisite()) {
            return [];
        }
        $lista = [];
        foreach (get_sites(['number' => 200, 'deleted' => 0, 'fields' => 'ids']) as $id) {
            $id = (int) $id;
            $slug = (string) get_blog_option($id, self::OPCAO_POVO, '');
            if ($slug === '') {
                continue;
            }
            $proprios = [];
            if ((string) get_blog_option($id, self::OPCAO_NOME, '') !== '') {
                $proprios[] = 'nome';
            }
            if ((string) get_blog_option($id, self::OPCAO_RESUMO, '') !== '') {
                $proprios[] = 'resumo';
            }
            foreach ((array) get_blog_option($id, self::OPCAO_LINKS, []) as $tipo => $url) {
                if ((string) $url !== '') {
                    $proprios[] = 'link:' . $tipo;
                }
            }
            $lista[$slug] = ['id' => $id, 'url' => get_home_url($id, '/'),
                'painel' => get_admin_url($id, 'options-general.php?page=ps-povo'), 'proprios' => $proprios];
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
