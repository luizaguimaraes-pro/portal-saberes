<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\AreaMeta;
use PortalSaberes\Domain\AreasSaber;
use PortalSaberes\Domain\PaineisPadrao;
use PortalSaberes\Domain\PerguntasPadrao;
use PortalSaberes\Domain\Povo;
use PortalSaberes\Registrable;

/**
 * Prepara um site da rede para o seu povo: papéis, áreas, perguntas e (se houver pintura) painéis.
 * Roda ao ativar o plugin e sempre que o povo do site é definido. Idempotente: só cria o que falta.
 */
final class SiteSetup implements Registrable
{
    public function __construct(private TenantRepository $tenants) {}

    public function register(): void
    {
        add_action('add_option_' . TenantRepository::OPCAO_POVO, [$this, 'configurarAtual']);
        add_action('update_option_' . TenantRepository::OPCAO_POVO, [$this, 'configurarAtual']);
    }

    /** Ativação do plugin: em rede, percorre todos os sites. */
    public function aoAtivar(bool $emRede): void
    {
        if (!is_multisite() || !$emRede) {
            $this->configurarAtual();
            return;
        }
        foreach (get_sites(['number' => 200, 'fields' => 'ids']) as $id) {
            switch_to_blog((int) $id);
            $this->configurarAtual();
            restore_current_blog();
        }
    }

    public function configurarAtual(): void
    {
        $this->criarPapeis();
        (new NivelRepository())->preencherFaltantes();
        $povo = $this->tenants->atual();
        if ($povo) {
            $this->popularAreas($povo);
            $this->popularPerguntas($povo);
            if ($povo->temPintura) {
                $this->popularPaineis();
            }
        }
        delete_option('rewrite_rules'); // regras recriadas na próxima requisição (seguro em multisite)
    }

    private function criarPapeis(): void
    {
        add_role('colaborador_aldeia', 'Colaborador da Aldeia', [
            'read' => true, 'edit_posts' => true, 'delete_posts' => true, 'upload_files' => true,
        ]);
        add_role('curador_comunidade', 'Curador da Comunidade', [
            'read' => true, 'edit_posts' => true, 'edit_others_posts' => true, 'publish_posts' => true,
            'delete_posts' => true, 'upload_files' => true, 'read_private_posts' => true,
        ]);
        // Professor indígena: só leitura; o que muda é o que ele vê (AccessPolicy)
        add_role(Config::acesso()['papel_professor'], 'Professor Indígena', ['read' => true]);
    }

    /** Cria termos e preenche campos vazios; nunca sobrescreve o que o editor mudou. */
    private function popularAreas(Povo $povo): void
    {
        foreach (AreasSaber::para($povo) as $slug => $a) {
            $pai = term_exists($slug, 'area_saber') ?: wp_insert_term($a['nome'], 'area_saber', ['slug' => $slug, 'description' => $a['texto']]);
            if (is_wp_error($pai)) {
                continue;
            }
            $paiId = is_array($pai) ? (int) $pai['term_id'] : (int) $pai;
            if ($a['texto'] !== '' && get_term($paiId)->description === '') {
                wp_update_term($paiId, 'area_saber', ['description' => $a['texto']]);
            }
            add_term_meta($paiId, AreaMeta::ROTULO, $a['rotulo'], true);
            add_term_meta($paiId, AreaMeta::CAPA, $a['foto'], true);
            add_term_meta($paiId, AreaMeta::CLARO, empty($a['claro']) ? '' : '1', true);

            foreach ($a['subs'] as $subSlug => $subNome) {
                if (!term_exists($subSlug, 'area_saber')) {
                    wp_insert_term($subNome, 'area_saber', ['slug' => $subSlug, 'parent' => $paiId]);
                }
            }
        }
    }

    private function popularPerguntas(Povo $povo): void
    {
        if (get_posts(['post_type' => 'pergunta', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids'])) {
            return;
        }
        $ordem = 0;
        foreach (PerguntasPadrao::para($povo) as $pergunta => $resposta) {
            wp_insert_post([
                'post_type' => 'pergunta', 'post_status' => 'publish', 'post_title' => $pergunta,
                'post_content' => $resposta, 'menu_order' => $ordem++,
            ]);
        }
    }

    /** Um post por ponto da pintura; cria só os que faltam. */
    private function popularPaineis(): void
    {
        $existentes = [];
        foreach (get_posts(['post_type' => 'painel_cena', 'post_status' => 'any', 'numberposts' => 50]) as $p) {
            $existentes[] = (string) get_post_meta($p->ID, PainelRepository::CHAVE, true);
        }
        $ordem = 0;
        foreach (PaineisPadrao::todos() as $chave => $painel) {
            $ordem++;
            if (in_array($chave, $existentes, true)) {
                continue;
            }
            $id = wp_insert_post([
                'post_type' => 'painel_cena', 'post_status' => 'publish',
                'post_title' => $painel['titulo'], 'menu_order' => $ordem,
            ]);
            if ($id && !is_wp_error($id)) {
                update_post_meta($id, PainelRepository::CHAVE, $chave);
                update_post_meta($id, PainelRepository::META, array_diff_key($painel, ['titulo' => 1]));
            }
        }
    }
}
