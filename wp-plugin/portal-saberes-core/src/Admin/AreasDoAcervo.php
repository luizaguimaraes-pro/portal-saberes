<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\Ajuda;
use PortalSaberes\Apresentacao\NaoInformar;
use PortalSaberes\Domain\AreaMeta;
use PortalSaberes\Domain\Conteudo\EdicaoArea;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Envio\AnexoSeguro;
use PortalSaberes\Http\EnvioArquivosRest;
use PortalSaberes\Infrastructure\AreaRepository;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Áreas do acervo no painel, com os componentes e a validação do portal:
 * - criar: formulário nosso no lugar do formulário do WordPress (que grava por AJAX, sem nossas regras);
 * - editar: tela própria (term.php leva para ela);
 * - excluir: confirmação que explica o que acontece;
 * - sem edição rápida (gravaria sem validação).
 * Rótulo, capa e cartão claro (AreaMeta) ficam no mesmo formulário.
 * A capa sobe pela esteira segura (envio.js: quarentena + antivírus) e só aceita imagem.
 */
final class AreasDoAcervo implements Registrable
{
    public const TAX = 'area_saber';
    public const PAGINA = 'ps-area';
    private const NONCE = 'ps_area_';

    public function __construct(private AnexoSeguro $anexos, private TenantRepository $povos) {}

    public function register(): void
    {
        add_action('admin_menu', fn() => add_submenu_page('', 'Área do acervo', '', 'manage_categories', self::PAGINA, [$this, 'tela']));
        add_action('load-admin_page_' . self::PAGINA, static function (): void {
            if (($_GET['acao'] ?? '') !== 'nova' && !get_term((int) ($_GET['id'] ?? 0), self::TAX) instanceof \WP_Term) {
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
        add_filter('manage_edit-' . self::TAX . '_columns', static fn(array $c): array => ['cb' => $c['cb'] ?? '', 'ps_capa' => 'Capa', 'name' => 'Nome',
            'description' => 'Descrição', 'slug' => 'Endereço', 'posts' => 'Conteúdos']);
        add_filter('manage_' . self::TAX . '_custom_column', [$this, 'coluna'], 10, 3);
        // Paginação no servidor: 10 por página, a menos que a pessoa escolha outro número em "Opções da tela"
        add_filter('edit_' . self::TAX . '_per_page', static fn(int $n): int => get_user_option('edit_' . self::TAX . '_per_page') ? $n : 10);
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
        $url = static fn(string $f): string => plugins_url($f, $raiz . '/portal-saberes-core.php');
        $versao = static fn(string $f): string => (string) filemtime($raiz . '/' . $f);
        wp_enqueue_style('ps-editor', $url('assets/admin/editor.css'), ['ps-painel'], $versao('assets/admin/editor.css'));
        wp_enqueue_style('ps-areas', $url('assets/admin/areas.css'), ['ps-editor'], $versao('assets/admin/areas.css'));
        foreach (['formulario', 'seletor', 'envio'] as $c) {
            wp_enqueue_script("ps-$c", Portal::componente($c), [], null, true);
        }
        wp_enqueue_script('ps-areas', $url('assets/admin/areas.js'), ['ps-formulario', 'ps-envio'], $versao('assets/admin/areas.js'), true);
    }

    // ---- telas ----

    /** Lista de áreas: aviso do que acabou de acontecer e o botão de criar (o formulário do WordPress fica escondido). */
    public function formularioNovo(): void
    {
        $feito = isset($_GET['ps_criada']) ? 'Área criada.' : (isset($_GET['ps_excluida']) ? 'Área excluída.' : '');
        if ($feito !== '') {
            echo '<div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo">' . $feito . '</strong></div></div>';
        }
        if (current_user_can(get_taxonomy(self::TAX)->cap->edit_terms)) {
            printf('<p class="ps-area-topo"><a class="button button-primary" href="%s">Adicionar área</a></p>', esc_url(self::url(['acao' => 'nova'])));
        }
    }

    public function tela(): void
    {
        if (($_GET['acao'] ?? '') === 'nova') {
            if (!current_user_can(get_taxonomy(self::TAX)->cap->edit_terms)) {
                wp_die('Você não pode criar áreas.', 403);
            }
            [$erros, $v] = $this->devolucao(0);
            echo '<div class="wrap ps-editor ps-area">';
            $this->trilha(['Nova área']);
            $this->formulario(null, $erros, $v);
            echo '</div>';
            return;
        }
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

    /** Formulário de criar (termo null, na lista) ou editar (duas colunas: dados | cartão e ações). */
    private function formulario(?\WP_Term $t, array $erros, array $v): void
    {
        $id = $t?->term_id ?? 0;
        $voltou = $v !== [];
        $atual = [
            'nome' => $t?->name ?? '', 'endereco' => $t?->slug ?? '', 'pai' => (string) ($t?->parent ?? 0), 'descricao' => $t?->description ?? '',
            'rotulo' => $t ? (string) get_term_meta($id, AreaMeta::ROTULO, true) : '', 'capa' => $t ? (string) get_term_meta($id, AreaMeta::CAPA, true) : '',
            'claro' => $t && get_term_meta($id, AreaMeta::CLARO, true) ? '1' : '',
        ];
        $c = new class($erros, $voltou ? $v : $atual, $voltou ? static fn(string $n): bool => Regra::recusado($v, $n) : static fn(string $n): bool => $t !== null && $atual[$n] === '') {
            public function __construct(public array $erros, public array $val, public \Closure $recusado) {}
            public function val(string $n): string { return is_scalar($this->val[$n] ?? null) ? (string) $this->val[$n] : ''; }
            public function attrs(string $n): string
            {
                return sprintf(' id="%1$s" name="%1$s" aria-describedby="%2$s erro-%1$s"%3$s', esc_attr($n), esc_attr(Ajuda::id($n)), isset($this->erros[$n]) ? ' aria-invalid="true"' : '');
            }
            public function campo(string $n, string $rotulo, string $controle, string $ajuda, string $exemplo, bool $opcional, string $classe = ''): void
            {
                $erro = (string) ($this->erros[$n] ?? '');
                printf('<div class="campo%s%s"><div class="campo-linha"><label for="%s">%s</label>%s</div>%s%s<p class="campo-erro" id="erro-%s">%s</p></div>',
                    $classe !== '' ? ' ' . $classe : '', $erro !== '' ? ' com-erro' : '', esc_attr($n), esc_html($rotulo),
                    $opcional ? NaoInformar::html($n, ($this->recusado)($n)) : '', $controle, Ajuda::html($n, $ajuda, $exemplo), esc_attr($n), esc_html($erro));
            }
        };

        printf('<form method="post" action="%s" class="ps-area-form form-conta%s" data-form-conta data-regras="%s" novalidate>',
            esc_url(admin_url('admin-post.php')), ' ps-area-editar', esc_attr(wp_json_encode((object) EdicaoArea::regrasNavegador(), JSON_UNESCAPED_UNICODE)));
        wp_nonce_field(self::NONCE . $id, '_ps_area');
        printf('<input type="hidden" name="action" value="ps_area_salvar"><input type="hidden" name="id" value="%d">', $id);
        $geral = (string) ($erros['geral'] ?? '');
        printf('<div class="aviso-erro ps-alerta" id="erro-geral" role="alert" tabindex="-1"%s>%s</div>', $geral === '' ? ' hidden' : '',
            $geral === '' ? '' : '<div class="alerta-corpo"><strong class="alerta-titulo">' . esc_html($geral) . '</strong></div>');

        echo '<div class="ps-editor-grade"><div class="ps-editor-principal"><section class="ps-cartao ps-area-dados"><h2>Dados da área</h2>';
        $this->camposDados($c, $t);
        echo '</section></div><aside class="ps-editor-lado">';
        printf('<section class="ps-cartao ps-situacao"><h2>%s</h2>', $t ? 'Salvar' : 'Criar');
        if ($t) {
            printf('<p class="ps-area-link"><a href="%s" target="_blank" rel="noopener">Ver no site<span class="screen-reader-text"> (abre em nova aba)</span></a></p>', esc_url(home_url('/saberes/' . $t->slug . '/')));
        }
        printf('<div class="ps-acoes"><button class="button button-primary" type="submit" data-rotulo-enviando="Salvando…">%s</button></div>', $t ? 'Salvar área' : 'Criar área');
        if ($t && current_user_can(get_taxonomy(self::TAX)->cap->delete_terms)) {
            printf('<p class="ps-lixeira"><a href="%s">Excluir área</a></p>', esc_url(self::url(['id' => $id, 'acao' => 'excluir', 'de' => 'editor'])));
        } elseif (!$t) {
            printf('<p class="ps-lixeira ps-cancelar"><a href="%s">Cancelar</a></p>', esc_url($this->lista()));
        }
        echo '</section><section class="ps-cartao ps-area-cartao"><h2>Cartão na página inicial</h2>';
        $this->camposCartao($c, $atual['capa']);
        echo '</section></aside></div>';
        echo '</form>';
    }

    private function camposDados(object $c, ?\WP_Term $t): void
    {
        $c->campo('nome', 'Nome', sprintf('<input type="text"%s value="%s" maxlength="60" required autocomplete="off" placeholder="Informe o nome da área">', $c->attrs('nome'), esc_attr($c->val('nome'))),
            'Como a área aparece no site: no cartão da página inicial, no título da página da área e nos filtros do acervo.', 'Cantos e danças', false, 'ps-medio');
        $c->campo('endereco', 'Endereço da página', sprintf('<div class="ps-endereco"><span aria-hidden="true">/saberes/</span><input type="text"%s value="%s" maxlength="60" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o endereço"></div>', $c->attrs('endereco'), esc_attr($c->val('endereco'))),
            'Parte final do link da página da área. Se não informar, ele é criado a partir do nome.', 'cantos-e-dancas', true, 'ps-medio');
        $opcoes = '<option value="0">Nenhuma (área principal)</option>';
        $excluir = $t ? [$t->term_id, ...array_map('intval', get_term_children($t->term_id, self::TAX) ?: [])] : [];
        foreach (get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'exclude' => $excluir, 'orderby' => 'name']) ?: [] as $p) {
            $opcoes .= sprintf('<option value="%d"%s>%s</option>', $p->term_id, selected($c->val('pai'), (string) $p->term_id, false), esc_html($p->name));
        }
        $c->campo('pai', 'Área-mãe', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $c->attrs('pai'), $opcoes),
            'Use para organizar um subtema dentro de uma área maior. Para uma área principal, deixe “Nenhuma”.', 'Artesanato dentro de Arte', false, 'ps-medio');
        $c->campo('descricao', 'Descrição', sprintf('<textarea%s rows="4" maxlength="600" placeholder="Informe a descrição">%s</textarea>', $c->attrs('descricao'), esc_textarea($c->val('descricao'))),
            'Texto de apresentação mostrado na página da área, abaixo do título.', 'Acampamentos antigos no Vale do Itajaí, contados pelos anciãos e por pesquisas arqueológicas.', true);
    }

    /** Rótulo, capa (envio seguro, só imagem) e cartão claro, com a prévia do cartão. */
    private function camposCartao(object $c, string $capaAtual): void
    {
        $urlCapa = AreaRepository::url($capaAtual);
        printf('<figure class="ps-previa-cartao%s" data-previa aria-hidden="true"><span class="previa-imagem"%s></span><figcaption><span class="previa-rotulo">%s</span><strong class="previa-nome">%s</strong></figcaption></figure>',
            $c->val('claro') === '1' ? ' claro' : '', $urlCapa !== '' ? ' style="background-image:url(' . esc_url($urlCapa) . ')"' : '',
            esc_html($c->val('rotulo')), esc_html($c->val('nome') ?: 'Nome da área'));
        $c->campo('rotulo', 'Rótulo', sprintf('<input type="text"%s value="%s" maxlength="40" autocomplete="off" placeholder="Informe o rótulo">', $c->attrs('rotulo'), esc_attr($c->val('rotulo'))),
            'Palavra curta que aparece no topo do cartão da área.', 'Alimentação tradicional', true);

        $erro = (string) ($c->erros['capa'] ?? '');
        printf('<div class="campo campo-arquivos ps-capa%s" data-tem-capa="%d"', $erro !== '' ? ' com-erro' : '', $urlCapa !== '' ? 1 : 0);
        $podeEnviar = $this->povos->atual() !== null;
        if ($podeEnviar) {
            $x = EnvioArquivosRest::configNavegador(1);
            $ext = array_keys(array_filter($x['extensoes'], static fn(string $tipo): bool => $tipo === 'imagem'));
            $cfg = ['minimo' => 0, 'max' => 1, 'campo' => 'capa', 'api' => $x['api'], 'nonce' => $x['apiNonce'], 'parte' => $x['parte'],
                'extensoes' => array_fill_keys($ext, 'imagem'), 'limites' => ['imagem' => $x['limites']['imagem']], 'recusaTipo' => 'A capa precisa ser uma imagem JPG, PNG ou WebP.'];
            printf(' data-envio="%s"', esc_attr(wp_json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
        }
        printf('><div class="campo-linha"><label for="capa-arquivo">Imagem de capa</label>%s</div>', NaoInformar::html('capa', ($c->recusado)('capa')));
        if ($podeEnviar) {
            $mb = (int) EnvioArquivosRest::configNavegador(1)['limites']['imagem']['mb'];
            printf('<label class="soltar" for="capa-arquivo"><span class="soltar-texto"><strong>%s</strong> ou arraste para cá</span><span class="soltar-limites"><span>JPG, PNG ou WebP até %d MB</span></span></label>',
                $urlCapa !== '' ? 'Trocar imagem' : 'Escolher imagem', $mb);
            printf('<input class="seletor" id="capa-arquivo" type="file" accept="%s" aria-describedby="%s erro-capa" data-seletor><ul class="fichas" data-fichas aria-live="polite"></ul>',
                esc_attr('.' . implode(',.', array_keys($cfg['extensoes']))), esc_attr(Ajuda::id('capa')));
        } else {
            echo '<p class="campo-dica" id="capa-arquivo">Imagens novas são enviadas no painel do povo.</p>';
        }
        echo Ajuda::html('capa', 'Foto de fundo do cartão. Prefira imagens horizontais e nítidas. Toda imagem passa pelo antivírus antes de ser aceita.', 'foto da aldeia em 1600 × 900 pixels');
        printf('<p class="campo-erro" id="erro-capa" data-erro-arquivos>%s</p></div>', esc_html($erro));

        printf('<div class="campo"><label class="ps-claro"><input type="checkbox" name="claro" value="1"%s><span><strong>Cartão claro</strong><small>Para imagens claras, como mapas: o texto do cartão fica escuro.</small></span></label></div>',
            checked($c->val('claro'), '1', false));
    }

    /** Miniatura da capa na lista (ou a inicial do nome, quando não há capa). */
    public function coluna(string $saida, string $coluna, int $id): string
    {
        if ($coluna !== 'ps_capa') {
            return $saida;
        }
        $url = AreaRepository::url((string) get_term_meta($id, AreaMeta::CAPA, true));
        if ($url !== '') {
            return sprintf('<img class="ps-miniatura" src="%s" alt="" loading="lazy" width="64" height="44">', esc_url($url));
        }
        $nome = (string) get_term_field('name', $id, self::TAX);
        return '<span class="ps-miniatura ps-sem-capa" aria-hidden="true">' . esc_html(mb_strtoupper(mb_substr($nome, 0, 1))) . '</span><span class="screen-reader-text">Sem capa</span>';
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
        $area = EdicaoArea::de($entrada, $pais, $id > 0 && get_term_meta($id, AreaMeta::CAPA, true) !== '');
        $erros = $area->validar();
        if (!$erros) {
            $erros = $this->conferirRepetidos($area, $id);
        }
        // Capa nova: só um envio desta pessoa, aprovado pelo antivírus e íntegro, e só imagem
        $envio = null;
        if (!$erros && $area->capa !== '') {
            $envio = $this->anexos->conferir($area->capa, get_current_user_id());
            if ($envio === null) {
                $erros['capa'] = 'A imagem não está mais disponível. Envie de novo.';
            } elseif (!AnexoSeguro::ehImagem($envio)) {
                $erros['capa'] = 'A capa precisa ser uma imagem JPG, PNG ou WebP.';
            }
        }
        if (!$erros) {
            $dados = ['description' => $area->descricao, 'parent' => $area->pai] + ($area->endereco !== '' ? ['slug' => $area->endereco] : []);
            $r = $id ? wp_update_term($id, self::TAX, ['name' => $area->nome] + $dados) : wp_insert_term($area->nome, self::TAX, $dados);
            if (is_wp_error($r)) {
                $erros = ['geral' => 'Não foi possível salvar agora. Tente de novo.'];
            } else {
                $id = (int) $r['term_id'];
                update_term_meta($id, AreaMeta::ROTULO, sanitize_text_field($area->rotulo));
                if (in_array('capa', $area->recusados, true)) {
                    update_term_meta($id, AreaMeta::CAPA, '');
                } elseif ($envio !== null) {
                    $anexo = $this->anexos->anexar($area->capa, $envio, 0);
                    if ($anexo > 0) {
                        update_term_meta($id, AreaMeta::CAPA, (string) wp_get_attachment_url($anexo));
                    } else {
                        $erros = ['capa' => 'A área foi salva, mas a imagem não pôde ser guardada. Envie de novo.'];
                    }
                }
                update_term_meta($id, AreaMeta::CLARO, $area->claro ? '1' : '');
            }
        }
        $novo = (int) ($_POST['id'] ?? 0) === 0 && !($id > 0 && isset($erros['capa']) && count($erros) === 1 && str_starts_with($erros['capa'], 'A área foi salva'));
        if ($erros) {
            $chaves = ['nome', 'endereco', 'pai', 'descricao', 'rotulo', 'claro', 'endereco__nao', 'descricao__nao', 'rotulo__nao', 'capa__nao'];
            set_transient($this->chave($novo ? 0 : $id), ['erros' => $erros, 'valores' => array_intersect_key($entrada, array_flip($chaves))], 300);
            wp_safe_redirect($novo ? self::url(['acao' => 'nova']) : self::url(['id' => $id]));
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
