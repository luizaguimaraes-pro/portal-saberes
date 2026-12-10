<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\TelasDoAcervo;
use PortalSaberes\Domain\Fila\TipoTarefa;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Registrable;

/**
 * Alerta no topo de todas as páginas do painel enquanto há arquivos sendo processados em segundo plano: mostra as etapas da
 * fila (TipoTarefa::etapa) com quantos arquivos há em cada uma e quais estão em processamento agora.
 * O navegador consulta ACAO (assets/admin/processamento.js); só quem pode enviar arquivos vê.
 */
final class ProcessamentoEmAndamento implements Registrable
{
    public const ACAO = 'ps_processamento';
    private const NOMES = 3; // arquivos citados pelo nome; o resto vira "e mais N"

    public function __construct(private FilaRepository $fila, private ArquivoRepository $arquivos, private TelasDoAcervo $telas) {}

    public function register(): void
    {
        add_action('wp_ajax_' . self::ACAO, [$this, 'situacao']);
        add_action('admin_enqueue_scripts', [$this, 'recursos'], 110);
    }

    /** Em todas as páginas do painel (Painel inicial, acervo, mídia…) para quem envia arquivos. */
    public function recursos(): void
    {
        if (!current_user_can('upload_files')) {
            return;
        }
        $base = dirname(__DIR__, 2);
        if (!$this->telas->atual()) {
            add_action('admin_head', static function (): void { echo \PortalSaberes\Portal::fontes(); }, 0); // nas telas do acervo o PainelVisual já põe
        }
        wp_enqueue_style('ps-processamento', plugins_url('assets/admin/processamento.css', $base . '/portal-saberes-core.php'), [], (string) filemtime($base . '/assets/admin/processamento.css'));
        wp_enqueue_script('ps-processamento', plugins_url('assets/admin/processamento.js', $base . '/portal-saberes-core.php'), [], (string) filemtime($base . '/assets/admin/processamento.js'), true);
        wp_add_inline_script('ps-processamento', 'window.psProcessamento = ' . wp_json_encode([
            'url' => add_query_arg(['action' => self::ACAO, 'nonce' => wp_create_nonce(self::ACAO)], admin_url('admin-ajax.php')),
            'ativo' => $this->fila->quantasEmAndamento(get_current_blog_id()) > 0, // sem nada na fila, o navegador quase não consulta
        ]) . ';', 'before');
    }

    /** {total, concluidas, falhas, etapas: [{etapa, descricao, total, agora, feitas}], agora: [{nome, etapa}]} */
    public function situacao(): void
    {
        if (!check_ajax_referer(self::ACAO, 'nonce', false) || !current_user_can('upload_files')) {
            wp_send_json_error(null, 403);
        }
        nocache_headers();
        $blog = get_current_blog_id();
        $lote = $this->fila->lote($blog);
        $etapas = [];
        $restam = $concluidas = $falhas = 0;
        foreach (TipoTarefa::cases() as $t) {
            $c = $lote[$t->value] ?? ['pendente' => 0, 'processando' => 0, 'feita' => 0, 'falhou' => 0];
            $etapas[] = ['etapa' => $t->etapa(), 'descricao' => $t->descricao(), 'total' => $c['pendente'] + $c['processando'],
                'agora' => $c['processando'], 'feitas' => $c['feita'] + $c['falhou']];
            $restam += $c['pendente'] + $c['processando'];
            $concluidas += $c['feita'];
            $falhas += $c['falhou'];
        }
        $agora = [];
        foreach ($restam ? $this->fila->processandoAgora($blog, self::NOMES) : [] as $l) {
            $tipo = TipoTarefa::tryFrom((string) $l['tipo']);
            if ($tipo) {
                $agora[] = ['nome' => $this->nome($tipo, (array) json_decode((string) $l['dados'], true)), 'etapa' => $tipo->etapa()];
            }
        }
        wp_send_json_success(['total' => $restam, 'concluidas' => $concluidas, 'falhas' => $falhas, 'etapas' => $etapas, 'agora' => $agora]);
    }

    private function nome(TipoTarefa $tipo, array $dados): string
    {
        $nome = $tipo === TipoTarefa::Midia
            ? (string) get_the_title((int) ($dados['anexo'] ?? 0))
            : (string) ($this->arquivos->buscar((string) ($dados['codigo'] ?? ''))['nome_original'] ?? '');
        return $nome !== '' ? $nome : 'Arquivo sem nome';
    }
}
