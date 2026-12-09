<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\Ajuda;
use PortalSaberes\Apresentacao\NaoInformar;
use PortalSaberes\Domain\AreaMeta;
use PortalSaberes\Domain\Conteudo\EdicaoArea;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Áreas do acervo no painel, com os componentes e a validação do portal:
 * - criar: formulário nosso no lugar do formulário do WordPress (que grava por AJAX, sem nossas regras);
 * - editar: tela própria (term.php leva para ela);
 * - excluir: confirmação que explica o que acontece;
 * - sem edição rápida (gravaria sem validação).
 * Rótulo, capa e cartão claro (AreaMeta) ficam no mesmo formulário.
 */
final class AreasDoAcervo implements Registrable
{
    public const TAX = 'area_saber';
    public const PAGINA = 'ps-area';
    private const NONCE = 'ps_area_';

    public function register(): void
    {
        add_action('admin_menu', fn() => add_submenu_page('', 'Área do acervo', '', 'manage_categories', self::PAGINA, [$this, 'tela']));
        add_action('load-admin_page_' . self::PAGINA, static function (): void {
            if (!get_term((int) ($_GET['id'] ?? 0), self::TAX) instanceof \WP_Term) {
                wp_die('Área não encontrada.', 'Área não encontrada', ['response' => 404, 'back_link' => true]);
            }
        });
        add_filter('parent_file', fn(?string $p): ?string => $this->nossaTela() ? 'edit.php?post_type=saber' : $p);
        add_filter('submenu_file', fn(?string $s): ?string => $this->nossaTela() ? 'edit-tags.php?taxonomy=' . self::TAX . '&amp;post_type=saber' : $s);
        add_action('load-term.php', static function (): void {
            if (($_GET['taxonomy'] ?? '') === self::TAX && !empty($_GET['tag_ID'])) {
                wp_safe_redirect(self::url(['id' => (int) $_GET['tag_ID']]));
                exit;
            }
        });
        add_filter('get_edit_term_link', static fn(string $l, int $id, string $tax): string => $tax === self::TAX ? self::url(['id' => $id]) : $l, 10, 3);
        add_action(self::TAX . '_pre_add_form', [$this, 'formularioNovo']);
        add_filter(self::TAX . '_row_actions', [$this, 'acoes'], 20, 2);
        add_action('wp_ajax_inline-save-tax', static function (): void {
            if (($_POST['taxonomy'] ?? '') === self::TAX) {
                wp_die('Edite pela tela da área.', 403);
            }
        }, 0);
        add_action('admin_post_ps_area_salvar', [$this, 'gravar']);
        add_action('admin_post_ps_area_excluir', [$this, 'excluir']);
        add_action('admin_enqueue_scripts', [$this, 'recursos'], 120);
    }

    public static function url(array $args): string
    {
        return add_query_arg(['page' => self::PAGINA] + $args, admin_url('admin.php'));
    }

    private function lista(): string
    {
        return admin_url('edit-tags.php?taxonomy=' . self::TAX . '&post_type=saber');
    }

    private function nossaTela(): bool
    {
        return ($_GET['page'] ?? '') === self::PAGINA;
    }

    public function recursos(string $hook): void
    {
        $lista = $hook === 'edit-tags.php' && ($_GET['taxonomy'] ?? '') === self::TAX;
        if (!$lista && !$this->nossaTela()) {
            return;
        }
        $raiz = dirname(__DIR__, 2);
        wp_enqueue_style('ps-editor', plugins_url('assets/admin/editor.css', $raiz . '/portal-saberes-core.php'), ['ps-painel'], (string) filemtime($raiz . '/assets/admin/editor.css'));
        wp_enqueue_style('ps-areas', plugins_url('assets/admin/areas.css', $raiz . '/portal-saberes-core.php'), ['ps-editor'], (string) filemtime($raiz . '/assets/admin/areas.css'));
        wp_enqueue_media();
        foreach (['formulario', 'seletor'] as $c) {
            wp_enqueue_script("ps-$c", Portal::componente($c), [], null, true);
        }
        wp_enqueue_script('ps-areas', plugins_url('assets/admin/areas.js', $raiz . '/portal-saberes-core.php'), ['ps-formulario'], (string) filemtime($raiz . '/assets/admin/areas.js'), true);
    }

    // ---- telas ----

    /** Lista de áreas: o nosso formulário de criar (o do WordPress fica escondido por areas.css). */
    public function formularioNovo(): void
    {
        if (!current_user_can(get_taxonomy(self::TAX)->cap->edit_terms)) {
            return;
        }
        [$erros, $v] = $this->devolucao(0);
        $feito = isset($_GET['ps_criada']) ? 'Área criada.' : (isset($_GET['ps_excluida']) ? 'Área excluída.' : '');
        if ($feito !== '' && !$erros) {
            echo '<div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo">' . $feito . '</strong></div></div>';
        }
        $this->formulario(null, $erros, $v);
    }

    public function tela(): void
    {
        $termo = get_term((int) ($_GET['id'] ?? 0), self::TAX);
        if (!$termo instanceof \WP_Term) {
            wp_die('Área não encontrada.', 404);
        }
        $cap = get_taxonomy(self::TAX)->cap;
        if (($_GET['acao'] ?? '') === 'excluir') {
            if (!current_user_can($cap->delete_terms)) {
                wp_die('Você não pode excluir áreas.', 403);
            }
            $this->telaExcluir($termo);
            return;
        }
        if (!current_user_can($cap->edit_terms)) {
            wp_die('Você não pode editar áreas.', 403);
        }
        [$erros, $v] = $this->devolucao($termo->term_id);
        echo '<div class="wrap ps-editor ps-area">';
        $this->trilha([$termo->name]);
        if (isset($_GET['feito']) && !$erros) {
            echo '<div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo">Área salva.</strong></div></div>';
        }
        $this->formulario($termo, $erros, $v);
        echo '</div>';
    }

    private function telaExcluir(\WP_Term $termo): void
    {
        $filhas = count(get_term_children($termo->term_id, self::TAX) ?: []);
        echo '<div class="wrap ps-editor ps-excluir">';
        $this->trilha([[$termo->name, self::url(['id' => $termo->term_id])], 'Excluir']);
        echo '<section class="ps-cartao ps-excluir-cartao"><span class="ps-excluir-icone" aria-hidden="true">!</span>';
        printf('<h1>Excluir a área “%s”?</h1><ul class="ps-excluir-lista">', esc_html($termo->name));
        echo '<li>A área sai do site e dos filtros do acervo. Não dá para desfazer.</li>';
        if ($termo->count) {
            printf('<li>%s ficam sem esta área, mas continuam no acervo.</li>', esc_html(sprintf(_n('%d conteúdo', '%d conteúdos', (int) $termo->count), (int) $termo->count)));
        }
        if ($filhas) {
            printf('<li>%s passam para a área de cima.</li>', esc_html(sprintf(_n('%d subárea', '%d subáreas', $filhas), $filhas)));
        }
        echo '</ul>';
        printf('<form method="post" action="%s">', esc_url(admin_url('admin-post.php')));
        wp_nonce_field(self::NONCE . 'excluir_' . $termo->term_id, '_ps_area');
        printf('<input type="hidden" name="action" value="ps_area_excluir"><input type="hidden" name="id" value="%d">', $termo->term_id);
        $voltar = ($_GET['de'] ?? '') === 'lista' ? $this->lista() : self::url(['id' => $termo->term_id]);
        printf('<div class="ps-acoes"><button class="button ps-botao-perigo" type="submit">Excluir área</button><a class="button" href="%s">Cancelar</a></div></form></section></div>', esc_url($voltar));
    }

    /** @param list<string|array{0:string,1:string}> $itens */
    private function trilha(array $itens): void
    {
        $todos = [['Painel', admin_url()], [(string) get_taxonomy(self::TAX)->labels->name, $this->lista()], ...$itens];
        echo '<nav class="ps-trilha" aria-label="Você está em"><ol>';
        foreach ($todos as $i => $item) {
            [$texto, $url] = is_array($item) ? $item : [$item, ''];
            echo $i === count($todos) - 1 || $url === ''
                ? '<li><span aria-current="page">' . esc_html(wp_html_excerpt($texto, 60, '…')) . '</span></li>'
                : '<li><a href="' . esc_url($url) . '">' . esc_html($texto) . '</a></li>';
        }
        echo '</ol></nav>';
    }

    /** Formulário de criar (termo null) ou editar, com os componentes do portal. */
    private function formulario(?\WP_Term $t, array $erros, array $v): void
    {
        $id = $t?->term_id ?? 0;
        $voltou = $v !== [];
        $atual = [
            'nome' => $t?->name ?? '', 'endereco' => $t?->slug ?? '', 'pai' => (string) ($t?->parent ?? 0), 'descricao' => $t?->description ?? '',
            'rotulo' => $t ? (string) get_term_meta($id, AreaMeta::ROTULO, true) : '', 'capa' => $t ? (string) get_term_meta($id, AreaMeta::CAPA, true) : '',
            'claro' => $t && get_term_meta($id, AreaMeta::CLARO, true) ? '1' : '',
        ];
        $val = static fn(string $c): string => (string) ($voltou ? ($v[$c] ?? '') : $atual[$c]);
        // "Não informar": volta como estava no envio; ao editar, campo já vazio vem marcado
        $recusado = static fn(string $c): bool => $voltou ? Regra::recusado($v, $c) : ($t !== null && $atual[$c] === '');

        printf('<form method="post" action="%s" class="ps-cartao ps-area-form form-conta" data-form-conta data-regras="%s" novalidate>',
            esc_url(admin_url('admin-post.php')), esc_attr(wp_json_encode((object) EdicaoArea::regrasNavegador(), JSON_UNESCAPED_UNICODE)));
        printf('<h2>%s</h2>', $t ? 'Dados da área' : 'Nova área');
        wp_nonce_field(self::NONCE . $id, '_ps_area');
        printf('<input type="hidden" name="action" value="ps_area_salvar"><input type="hidden" name="id" value="%d">', $id);
        $geral = (string) ($erros['geral'] ?? '');
        printf('<div class="aviso-erro ps-alerta" id="erro-geral" role="alert" tabindex="-1"%s>%s</div>', $geral === '' ? ' hidden' : '',
            $geral === '' ? '' : '<div class="alerta-corpo"><strong class="alerta-titulo">' . esc_html($geral) . '</strong></div>');
        echo '<div class="ps-campos">';

        $campo = function (string $nome, string $rotulo, string $controle, string $ajuda, string $exemplo, bool $opcional) use ($erros, $recusado): void {
            $erro = (string) ($erros[$nome] ?? '');
            printf('<div class="campo%s"><div class="campo-linha"><label for="%s">%s</label>%s</div>%s%s<p class="campo-erro" id="erro-%s">%s</p></div>',
                $erro !== '' ? ' com-erro' : '', esc_attr($nome), esc_html($rotulo), $opcional ? NaoInformar::html($nome, $recusado($nome)) : '',
                $controle, Ajuda::html($nome, $ajuda, $exemplo), esc_attr($nome), esc_html($erro));
        };
        $attrs = static fn(string $nome) => sprintf(' id="%1$s" name="%1$s" aria-describedby="%2$s erro-%1$s"%3$s', esc_attr($nome), esc_attr(Ajuda::id($nome)), isset($erros[$nome]) ? ' aria-invalid="true"' : '');

        $campo('nome', 'Nome', sprintf('<input type="text"%s value="%s" maxlength="60" required autocomplete="off" placeholder="Informe o nome da área">', $attrs('nome'), esc_attr($val('nome'))),
            'Como a área aparece no site: no cartão da página inicial, no título da página da área e nos filtros do acervo.', 'Cantos e danças', false);
        $campo('endereco', 'Endereço da página', sprintf('<input type="text"%s value="%s" maxlength="60" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o endereço">', $attrs('endereco'), esc_attr($val('endereco'))),
            'Parte final do link da página da área. Se não informar, ele é criado a partir do nome.', 'cantos-e-dancas, que vira /saberes/cantos-e-dancas/', true);

        $opcoes = '<option value="0">Nenhuma (área principal)</option>';
        $excluir = $t ? [$t->term_id, ...array_map('intval', get_term_children($t->term_id, self::TAX) ?: [])] : [];
        foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'exclude' => $excluir, 'orderby' => 'name']) ?: [] as $p) {
            $opcoes .= sprintf('<option value="%d"%s>%s</option>', $p->term_id, selected($val('pai'), (string) $p->term_id, false), esc_html($p->name));
        }
        $campo('pai', 'Área-mãe', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $attrs('pai'), $opcoes),
            'Use para organizar um subtema dentro de uma área maior. Para uma área principal, deixe “Nenhuma”.', 'Artesanato dentro de Arte', false);
        $campo('descricao', 'Descrição', sprintf('<textarea%s rows="3" maxlength="600" placeholder="Informe a descrição">%s</textarea>', $attrs('descricao'), esc_textarea($val('descricao'))),
            'Texto de apresentação mostrado na página da área, abaixo do título.', 'Acampamentos antigos no Vale do Itajaí, contados pelos anciãos e por pesquisas arqueológicas.', true);
        $campo('rotulo', 'Rótulo do cartão', sprintf('<input type="text"%s value="%s" maxlength="40" autocomplete="off" placeholder="Informe o rótulo">', $attrs('rotulo'), esc_attr($val('rotulo'))),
            'Palavra curta que aparece no topo do cartão da área, na página inicial.', 'Alimentação tradicional', true);
        $campo('capa', 'Imagem de capa', sprintf('<div class="ps-capa"><input type="text" inputmode="url"%s value="%s" maxlength="500" autocomplete="off" spellcheck="false" placeholder="Escolha ou cole o link da imagem"><button type="button" class="button" data-ps-escolher="capa">Escolher da biblioteca</button></div>', $attrs('capa'), esc_attr($val('capa'))),
            'Foto de fundo do cartão da área na página inicial. Prefira imagens horizontais e nítidas.', 'https://www.exemplo.org/fotos/aldeia.jpg', true);
        printf('<div class="campo"><label class="ps-claro"><input type="checkbox" name="claro" value="1"%s><span><strong>Cartão claro</strong><small>Para imagens claras, como mapas: o texto do cartão fica escuro.</small></span></label></div>',
            checked($val('claro'), '1', false));

        echo '</div><div class="ps-acoes">';
        printf('<button class="button button-primary" type="submit" data-rotulo-enviando="Salvando…">%s</button>', $t ? 'Salvar área' : 'Criar área');
        if ($t && current_user_can(get_taxonomy(self::TAX)->cap->delete_terms)) {
            printf('<a class="ps-lixeira" href="%s">Excluir área</a>', esc_url(self::url(['id' => $id, 'acao' => 'excluir', 'de' => 'editor'])));
        }
        echo '</div></form>';
    }

    /** Ações de cada linha da lista: Editar, Ver no site, Excluir (com confirmação). */
    public function acoes(array $acoes, \WP_Term $t): array
    {
        $nome = esc_html($t->name);
        $saida = ['editar' => sprintf('<a class="ps-acao" href="%s">Editar<span class="screen-reader-text"> %s</span></a>', esc_url(self::url(['id' => $t->term_id])), $nome),
            'ver' => sprintf('<a class="ps-acao" href="%s" target="_blank" rel="noopener">Ver no site<span class="screen-reader-text"> %s (abre em nova aba)</span></a>', esc_url(home_url('/saberes/' . $t->slug . '/')), $nome)];
        if (current_user_can(get_taxonomy(self::TAX)->cap->delete_terms)) {
            $saida['excluir'] = sprintf('<a class="ps-acao ps-acao-perigo" href="%s">Excluir<span class="screen-reader-text"> %s</span></a>', esc_url(self::url(['id' => $t->term_id, 'acao' => 'excluir', 'de' => 'lista'])), $nome);
        }
        return $saida;
    }

    // ---- gravar ----

    public function gravar(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $cap = get_taxonomy(self::TAX)->cap;
        if (!current_user_can($cap->edit_terms) || ($id && !get_term($id, self::TAX) instanceof \WP_Term)) {
            wp_die('Sem permissão.', 403);
        }
        check_admin_referer(self::NONCE . $id, '_ps_area');
        $entrada = wp_unslash($_POST);
        $excluir = $id ? [$id, ...array_map('intval', get_term_children($id, self::TAX) ?: [])] : [];
        $pais = array_values(array_diff(array_map('intval', get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'fields' => 'ids']) ?: []), $excluir));
        $area = EdicaoArea::de($entrada, $pais);
        $erros = $area->validar();
        if (!$erros) {
            $erros = $this->conferirRepetidos($area, $id);
        }
        if (!$erros) {
            $dados = ['description' => $area->descricao, 'parent' => $area->pai] + ($area->endereco !== '' ? ['slug' => $area->endereco] : []);
            $r = $id ? wp_update_term($id, self::TAX, ['name' => $area->nome] + $dados) : wp_insert_term($area->nome, self::TAX, $dados);
            if (is_wp_error($r)) {
                $erros = ['geral' => 'Não foi possível salvar agora. Tente de novo.'];
            } else {
                $id = (int) $r['term_id'];
                update_term_meta($id, AreaMeta::ROTULO, sanitize_text_field($area->rotulo));
                update_term_meta($id, AreaMeta::CAPA, preg_match('#^https?://#', $area->capa) ? esc_url_raw($area->capa) : $area->capa);
                update_term_meta($id, AreaMeta::CLARO, $area->claro ? '1' : '');
            }
        }
        $novo = (int) ($_POST['id'] ?? 0) === 0;
        if ($erros) {
            $chaves = ['nome', 'endereco', 'pai', 'descricao', 'rotulo', 'capa', 'claro', 'endereco__nao', 'descricao__nao', 'rotulo__nao', 'capa__nao'];
            set_transient($this->chave($novo ? 0 : $id), ['erros' => $erros, 'valores' => array_intersect_key($entrada, array_flip($chaves))], 300);
            wp_safe_redirect($novo ? $this->lista() : self::url(['id' => $id]));
            exit;
        }
        wp_safe_redirect($novo ? add_query_arg('ps_criada', 1, $this->lista()) : self::url(['id' => $id, 'feito' => 1]));
        exit;
    }

    public function excluir(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if (!$id || !current_user_can(get_taxonomy(self::TAX)->cap->delete_terms)) {
            wp_die('Sem permissão.', 403);
        }
        check_admin_referer(self::NONCE . 'excluir_' . $id, '_ps_area');
        $r = wp_delete_term($id, self::TAX);
        if (!$r || is_wp_error($r)) {
            wp_die('Não foi possível excluir a área.', 400);
        }
        wp_safe_redirect(add_query_arg('ps_excluida', 1, $this->lista()));
        exit;
    }

    /** Nome repetido na mesma área-mãe ou endereço já usado: erro no campo, não falha genérica. */
    private function conferirRepetidos(EdicaoArea $a, int $id): array
    {
        $erros = [];
        $mesmoNome = get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'name' => $a->nome, 'parent' => $a->pai, 'exclude' => $id ? [$id] : [], 'fields' => 'ids']);
        if ($mesmoNome) {
            $erros['nome'] = 'Já existe uma área com este nome aqui. Use outro nome.';
        }
        $outro = $a->endereco !== '' ? get_term_by('slug', $a->endereco, self::TAX) : false;
        if ($outro instanceof \WP_Term && $outro->term_id !== $id) {
            $erros['endereco'] = 'Este endereço já é de outra área. Use outro.';
        }
        return $erros;
    }

    /** @return array{0:array<string,string>,1:array<string,mixed>} erros e valores devolvidos à tela (uma vez) */
    private function devolucao(int $id): array
    {
        $d = get_transient($this->chave($id));
        delete_transient($this->chave($id));
        return is_array($d) ? [(array) $d['erros'], (array) $d['valores']] : [[], []];
    }

    private function chave(int $id): string
    {
        return 'ps_area_' . get_current_user_id() . '_' . $id;
    }
}
