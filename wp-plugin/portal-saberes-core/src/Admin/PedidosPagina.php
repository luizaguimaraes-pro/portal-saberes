<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Infrastructure\PedidoRepository;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Painel → Pedidos recebidos: a curadoria do povo vê os pedidos deste site e muda a situação.
 * Mesma tabela das listas do acervo (wp-list-table + painel.css); no celular, cada pedido abre em detalhes.
 */
final class PedidosPagina implements Registrable
{
    private const CAP = 'edit_others_posts';
    private const NONCE = 'ps_pedido_estado';
    private const PAGINA = 'ps-pedidos';
    private const LIMITE_MENSAGEM = 220;

    public function __construct(private PedidoRepository $pedidos) {}

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            $hook = add_menu_page('Pedidos recebidos', 'Pedidos recebidos', self::CAP, self::PAGINA, [$this, 'tela'], 'dashicons-email-alt', 26);
            add_action('admin_enqueue_scripts', static function (string $atual) use ($hook): void {
                if ($atual === $hook) {
                    wp_enqueue_script('ps-seletor', Portal::componente('seletor'), [], null, true);
                }
            }, 110);
        });
        add_action('admin_post_ps_pedido_estado', [$this, 'mudar']);
    }

    public function mudar(): void
    {
        if (!current_user_can(self::CAP) || !check_admin_referer(self::NONCE)) {
            wp_die('Sem permissão.', 403);
        }
        $id = absint($_POST['id'] ?? 0);
        $estado = sanitize_key(wp_unslash($_POST['estado'] ?? ''));
        $ok = $id > 0 && $this->pedidos->mudarEstado($id, get_current_blog_id(), $estado); // só pedidos deste povo
        $filtro = sanitize_key(wp_unslash($_POST['filtro'] ?? ''));
        wp_safe_redirect(add_query_arg(array_filter(['page' => self::PAGINA, 'estado' => $filtro, 'feito' => $ok ? '1' : '0']), admin_url('admin.php')));
        exit;
    }

    public function tela(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }
        $filtro = sanitize_key(wp_unslash($_GET['estado'] ?? ''));
        $filtro = isset(PedidoRepository::ESTADOS[$filtro]) ? $filtro : '';
        $blog = get_current_blog_id();
        $busca = trim(sanitize_text_field(wp_unslash($_GET['s'] ?? '')));
        $lista = $this->pedidos->doSite($blog, $filtro, 200, $busca);
        $contagem = $this->pedidos->contagem($blog);

        echo '<div class="wrap ps-pedidos">' . Cabecalho::html('Pedidos recebidos', 'Pedidos de fotos e vídeos em alta resolução. Responda pelo e-mail da pessoa e depois marque a situação do pedido.');
        $this->aviso();
        $this->filtros($filtro, $contagem);
        $this->busca($filtro, $busca);

        echo '<table class="wp-list-table widefat fixed striped table-view-list ps-pedidos-tabela"><thead><tr>';
        echo '<th scope="col" class="column-primary">Material pedido</th><th scope="col">Quem pediu</th><th scope="col">Para que vai usar</th><th scope="col" class="ps-col-situacao">Situação</th>';
        echo '</tr></thead><tbody>';
        if (!$lista) {
            printf('<tr class="no-items"><td colspan="4"><div class="ps-vazio"><strong>%s</strong><span>%s</span></div></td></tr>',
                $busca !== '' ? 'Nenhum pedido encontrado' : ($filtro === '' ? 'Nenhum pedido ainda' : 'Nenhum pedido nesta situação'),
                $busca !== '' ? 'Confira a palavra buscada ou procure pelo nome, e-mail ou material.' : ($filtro === '' ? 'Quando alguém pedir um material pelo site, o pedido aparece aqui.' : 'Escolha “Todos” para ver os outros pedidos.'));
        }
        foreach ($lista as $p) {
            $this->linha($p, $filtro);
        }
        echo '</tbody></table></div>';
    }

    private function aviso(): void
    {
        if (!isset($_GET['feito'])) {
            return;
        }
        $ok = $_GET['feito'] === '1';
        printf('<div class="ps-alerta%s" role="%s"><div class="alerta-corpo"><strong class="alerta-titulo">%s</strong></div></div>',
            $ok ? ' ps-alerta-ok' : '', $ok ? 'status' : 'alert', $ok ? 'Situação salva.' : 'Não deu para salvar a situação. Tente de novo.');
    }

    /** Busca no mesmo lugar e com o mesmo formato das listas do acervo. */
    private function busca(string $filtro, string $busca): void
    {
        echo '<form class="search-form" method="get"><input type="hidden" name="page" value="' . self::PAGINA . '">';
        if ($filtro !== '') {
            printf('<input type="hidden" name="estado" value="%s">', esc_attr($filtro));
        }
        printf('<p class="search-box"><label class="screen-reader-text" for="ps-busca-pedidos">Buscar pedidos</label>'
            . '<input type="search" id="ps-busca-pedidos" name="s" value="%s" placeholder="Nome, e-mail ou material"><button type="submit" class="button">Buscar pedidos</button></p></form>', esc_attr($busca));
    }

    /** @param array<string,int> $contagem */
    private function filtros(string $filtro, array $contagem): void
    {
        $itens = ['' => ['Todos', array_sum($contagem)]];
        foreach (PedidoRepository::ESTADOS as $k => $rotulo) {
            $itens[$k] = [$rotulo, $contagem[$k] ?? 0];
        }
        echo '<ul class="subsubsub">';
        foreach ($itens as $k => [$rotulo, $n]) {
            printf('<li><a href="%s"%s>%s <span class="count">%d</span></a></li>',
                esc_url(add_query_arg(array_filter(['page' => self::PAGINA, 'estado' => $k]), admin_url('admin.php'))),
                $filtro === $k ? ' class="current" aria-current="page"' : '', esc_html($rotulo), $n);
        }
        echo '</ul>';
    }

    /** @param array<string,mixed> $p */
    private function linha(array $p, string $filtro): void
    {
        $data = mysql2date('d/m/Y \à\s H:i', (string) $p['criado']);
        $link = $p['saber_id'] ? EditorConteudo::url(['id' => (int) $p['saber_id']]) : '';
        $material = esc_html((string) $p['material']);
        // Rótulos do momento do pedido (o formulário pode ter mudado depois)
        $resp = array_column((array) json_decode((string) ($p['respostas'] ?? ''), true), null, 'chave');
        $extras = array_filter($resp, static fn(array $r): bool => str_starts_with((string) $r['chave'], 'c_'));
        $estado = isset(PedidoRepository::ESTADOS[$p['estado']]) ? (string) $p['estado'] : 'novo';

        echo '<tr>';
        printf('<td class="column-primary">%s<div class="ps-pedido-data">Recebido em %s</div>%s'
            . '<button type="button" class="toggle-row"><span class="screen-reader-text">Mostrar detalhes</span></button></td>',
            $link ? '<a class="row-title" href="' . esc_url($link) . '">' . $material . '</a>' : '<strong class="row-title">' . $material . '</strong>',
            esc_html($data), $this->selo($estado, ' ps-selo-celular'));

        printf('<td data-colname="Quem pediu"><span class="ps-pedido-nome">%s</span><a class="ps-pedido-email" href="mailto:%s">%s</a>%s</td>',
            esc_html((string) $p['nome']), esc_attr((string) $p['email']), esc_html((string) $p['email']),
            $p['instituicao'] ? '<span class="ps-pedido-instituicao">' . esc_html((string) $p['instituicao']) . '</span>' : '');

        printf('<td data-colname="Para que vai usar"><span class="ps-pedido-finalidade">%s</span>%s%s</td>',
            esc_html((string) ($resp['finalidade']['valor'] ?? $p['finalidade'])),
            $this->mensagem((string) $p['mensagem']),
            $extras ? '<dl class="ps-pedido-extras">' . implode('', array_map(static fn(array $r): string => '<dt>' . esc_html($r['rotulo']) . '</dt><dd>' . esc_html($r['valor']) . '</dd>', $extras)) . '</dl>' : '');

        echo '<td class="ps-col-situacao" data-colname="Situação">' . $this->selo($estado);
        echo '<form class="ps-pedido-situacao" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field(self::NONCE);
        printf('<input type="hidden" name="action" value="ps_pedido_estado"><input type="hidden" name="id" value="%d"><input type="hidden" name="filtro" value="%s">', (int) $p['id'], esc_attr($filtro));
        printf('<label class="screen-reader-text" for="ps-estado-%1$d">Mudar a situação do pedido</label><select id="ps-estado-%1$d" name="estado" data-lista="compacta">', (int) $p['id']);
        foreach (PedidoRepository::ESTADOS as $k => $rotulo) {
            printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($estado, $k, false), esc_html($rotulo));
        }
        echo '</select><button type="submit" class="button">Salvar</button></form></td></tr>';
    }

    /** Mensagem curta inteira; longa mostra o começo e abre o resto sem sair da tabela. */
    private function mensagem(string $texto): string
    {
        $texto = trim($texto);
        if ($texto === '') {
            return '';
        }
        if (mb_strlen($texto) <= self::LIMITE_MENSAGEM) {
            return '<p class="ps-pedido-mensagem">' . esc_html($texto) . '</p>';
        }
        $corte = mb_substr($texto, 0, self::LIMITE_MENSAGEM);
        $corte = mb_substr($corte, 0, (int) (mb_strrpos($corte, ' ') ?: self::LIMITE_MENSAGEM));
        return '<p class="ps-pedido-mensagem">' . esc_html($corte) . '…</p><details class="ps-pedido-mais"><summary>Ler a mensagem inteira</summary>'
            . '<p class="ps-pedido-mensagem">' . esc_html($texto) . '</p></details>';
    }

        private function selo(string $estado, string $extra = ''): string
    {
        return sprintf('<span class="ps-selo ps-selo-%s%s">%s</span>', esc_attr(str_replace('_', '-', $estado)), $extra, esc_html(PedidoRepository::ESTADOS[$estado]));
    }
}
