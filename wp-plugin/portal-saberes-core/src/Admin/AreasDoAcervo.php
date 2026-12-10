<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\CampoPainel;
use PortalSaberes\Apresentacao\Visao;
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
 * Rótulo, capa e cartão claro (AreaMeta) ficam no mesmo formulário. HTML em views/admin/areas/ e views/admin/_excluir.php.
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
        PaginaOculta::registrar(self::PAGINA, static fn(): string => ($_GET['acao'] ?? '') === 'nova' ? 'Nova área' : 'Editar área', 'manage_categories', [$this, 'tela']);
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
        // O botão "Adicionar área" fica no cabeçalho da tela (Cabecalho::acao)
    }

    public function tela(): void
    {
        $cap = get_taxonomy(self::TAX)->cap;
        if (($_GET['acao'] ?? '') === 'nova') {
            if (!current_user_can($cap->edit_terms)) {
                wp_die('Você não pode criar áreas.', 403);
            }
            $this->telaFormulario(null);
            return;
        }
        $termo = get_term((int) ($_GET['id'] ?? 0), self::TAX);
        if (!$termo instanceof \WP_Term) {
            wp_die('Área não encontrada.', 404);
        }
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
        $this->telaFormulario($termo);
    }

    private function telaExcluir(\WP_Term $termo): void
    {
        $filhas = count(get_term_children($termo->term_id, self::TAX) ?: []);
        $itens = ['A área sai do site e dos filtros do acervo. Não dá para desfazer.'];
        if ($termo->count) {
            $itens[] = sprintf(_n('%d conteúdo', '%d conteúdos', (int) $termo->count), (int) $termo->count) . ' ficam sem esta área, mas continuam no acervo.';
        }
        if ($filhas) {
            $itens[] = sprintf(_n('%d subárea', '%d subáreas', $filhas), $filhas) . ' passam para a área de cima.';
        }
        Visao::mostrar('_excluir', [
            'trilha' => $this->trilha([[$termo->name, self::url(['id' => $termo->term_id])], ['Excluir', '']]),
            'titulo' => sprintf('Excluir a área “%s”?', $termo->name),
            'itens' => $itens,
            'acao' => 'ps_area_excluir',
            'nonce' => self::NONCE . 'excluir_' . $termo->term_id,
            'campoNonce' => '_ps_area',
            'ocultos' => ['id' => $termo->term_id],
            'botao' => 'Excluir área',
            'voltar' => ($_GET['de'] ?? '') === 'lista' ? $this->lista() : self::url(['id' => $termo->term_id]),
        ]);
    }

    /**
     * Painel › Áreas › ... O último item é a página atual (sem link).
     * @param list<array{0:string,1:string}> $itens [texto, endereço]
     * @return list<array{0:string,1:string}>
     */
    private function trilha(array $itens): array
    {
        return [['Painel', admin_url()], [(string) get_taxonomy(self::TAX)->labels->name, $this->lista()], ...$itens];
    }

    /** Prepara criar (termo null) ou editar; o HTML fica em views/admin/areas/formulario.php. */
    private function telaFormulario(?\WP_Term $t): void
    {
        $id = $t?->term_id ?? 0;
        [$erros, $v] = $this->devolucao($id);
        $voltou = $v !== [];
        $atual = [
            'nome' => $t?->name ?? '', 'endereco' => $t?->slug ?? '', 'pai' => (string) ($t?->parent ?? 0), 'descricao' => $t?->description ?? '',
            'rotulo' => $t ? (string) get_term_meta($id, AreaMeta::ROTULO, true) : '', 'capa' => $t ? (string) get_term_meta($id, AreaMeta::CAPA, true) : '',
            'claro' => $t && get_term_meta($id, AreaMeta::CLARO, true) ? '1' : '',
        ];
        // Já salvo sem o campo opcional = "Não informar" marcado; na volta com erro, vale o que a pessoa marcou
        $recusado = $voltou ? static fn(string $n): bool => Regra::recusado($v, $n) : static fn(string $n): bool => $t !== null && $atual[$n] === '';
        // A área-mãe não pode ser a própria área nem uma de suas subáreas
        $fora = $t ? [$t->term_id, ...array_map('intval', get_term_children($t->term_id, self::TAX) ?: [])] : [];
        $podeExcluir = $t && current_user_can(get_taxonomy(self::TAX)->cap->delete_terms);

        Visao::mostrar('areas/formulario', [
            'trilha' => $this->trilha([[$t ? $t->name : 'Nova área', '']]),
            'c' => new CampoPainel($erros, $voltou ? $v : $atual, $recusado),
            'editando' => $t !== null,
            'id' => $id,
            'nonce' => self::NONCE . $id,
            'regras' => (string) wp_json_encode((object) EdicaoArea::regrasNavegador(), JSON_UNESCAPED_UNICODE),
            'sucesso' => $t && isset($_GET['feito']) && !$erros ? 'Área salva.' : '',
            'pais' => get_terms(['taxonomy' => self::TAX, 'hide_empty' => false, 'exclude' => $fora, 'orderby' => 'name']) ?: [],
            'urlVer' => $t ? home_url('/saberes/' . $t->slug . '/') : '',
            'urlExcluir' => $podeExcluir ? self::url(['id' => $id, 'acao' => 'excluir', 'de' => 'editor']) : '',
            'urlCancelar' => $t ? '' : $this->lista(),
            'urlCapa' => AreaRepository::url($atual['capa']),
            'envio' => $this->envioCapa(),
        ]);
    }

    /** Envio da capa pela esteira segura, só imagem; null fora de um povo (imagens novas só no painel do povo). */
    private function envioCapa(): ?array
    {
        if ($this->povos->atual() === null) {
            return null;
        }
        $x = EnvioArquivosRest::configNavegador(1);
        $ext = array_keys(array_filter($x['extensoes'], static fn(string $tipo): bool => $tipo === 'imagem'));
        return [
            'config' => ['minimo' => 0, 'max' => 1, 'campo' => 'capa', 'api' => $x['api'], 'nonce' => $x['apiNonce'], 'parte' => $x['parte'],
                'extensoes' => array_fill_keys($ext, 'imagem'), 'limites' => ['imagem' => $x['limites']['imagem']], 'recusaTipo' => 'A capa precisa ser uma imagem JPG, PNG ou WebP.'],
            'aceita' => '.' . implode(',.', $ext),
            'mb' => (int) $x['limites']['imagem']['mb'],
        ];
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
            'ver' => sprintf('<a class="ps-acao" href="%s" target="_blank" rel="noopener">Ver no site<span class="screen-reader-text"> %s, abre em nova aba</span></a>', esc_url(home_url('/saberes/' . $t->slug . '/')), $nome)];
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
                $erros['capa'] = $this->anexos->motivoIndisponivel($area->capa, get_current_user_id(), 'A imagem não está mais disponível. Envie de novo.');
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
