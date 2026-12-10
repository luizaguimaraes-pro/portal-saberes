<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Registrable;

/**
 * Cabeçalho igual em todas as telas do portal no painel, para quem gerencia achar tudo no mesmo lugar:
 *   1. título à esquerda e a ação principal (ex.: "Adicionar novo saber") à direita;
 *   2. uma frase dizendo para que serve a tela;
 *   3. linha de ferramentas: filtros à esquerda, busca à direita (painel.css);
 *   4. a tabela ou o formulário.
 * Telas próprias (Pedidos, Formulários) montam o cabeçalho com html(). Nas listas do WordPress,
 * a frase sai aqui e assets/admin/cabecalho.js monta a mesma estrutura em volta do título nativo.
 * Textos ajustáveis pelo filtro ps_descricao_tela (id da tela => frase).
 */
final class Cabecalho implements Registrable
{
    /** Tela do painel => vídeo "Como fazer" (Domain\Ajuda\ComoFazer::CHAVES). */
    private const AJUDA = ['edit-saber' => 'acervo', 'toplevel_page_ps-pedidos' => 'pedidos', 'toplevel_page_ps-pessoas' => 'pessoas',
        'toplevel_page_ps-formularios' => 'formularios', 'settings_page_ps-povo' => 'povo'];
    private const DESCRICOES = [
        'edit-saber' => 'Fotos, vídeos, textos e áudios que o povo compartilha no site. Em cada saber, você escolhe quem pode ver.',
        'edit-memoria_raiz' => 'Memórias guardadas só para a comunidade. Visitantes do site não veem estas memórias.',
        'edit-area_saber' => 'Temas que organizam o acervo, como Arte ou Cura. Cada área tem um cartão na página inicial.',
        'edit-painel_cena' => 'Cada desenho da pintura da página inicial abre um painel. Aqui você muda o texto e as imagens de cada um.',
        'edit-pergunta' => 'Perguntas e respostas que aparecem na página inicial, para quem visita o site pela primeira vez.',
    ];

    public function register(): void
    {
        add_action('current_screen', function (\WP_Screen $tela): void {
            $frase = (string) (apply_filters('ps_descricao_tela', self::DESCRICOES)[$tela->id] ?? '');
            if ($frase === '') {
                return;
            }
            $acao = $this->acao($tela->id);
            // Sai antes do conteúdo da tela; cabecalho.js (no <head>) põe no lugar enquanto a página carrega
            add_action('admin_notices', static function () use ($frase, $acao): void {
                printf('<div class="ps-cab-dados" data-ps-cabecalho><p class="ps-descricao">%s</p>%s</div>', esc_html($frase), $acao);
            }, 0);
            add_action('admin_enqueue_scripts', static function (): void {
                $base = dirname(__DIR__, 2);
                wp_enqueue_script('ps-cabecalho', plugins_url('assets/admin/cabecalho.js', $base . '/portal-saberes-core.php'), [], (string) filemtime($base . '/assets/admin/cabecalho.js'), false);
            });
        });
    }

    /** Botão "Como fazer" da tela, se a rede escolheu um vídeo para ela. */
    private static function ajuda(string $tela): string
    {
        return isset(self::AJUDA[$tela]) ? \PortalSaberes\Apresentacao\BotaoComoFazer::html(self::AJUDA[$tela]) : '';
    }

    /** Ação principal das telas cujo título nativo não tem botão (o das listas de conteúdo já vem do WordPress). */
    private function acao(string $tela): string
    {
        // Nas listas nativas, cabecalho.js leva para as ações o que tem data-ps-acao-titulo
        $ajuda = str_replace('<button ', '<button data-ps-acao-titulo ', self::ajuda($tela));
        if ($ajuda !== '') {
            return $ajuda . $this->acaoPrincipal($tela);
        }
        return $this->acaoPrincipal($tela);
    }

    private function acaoPrincipal(string $tela): string
    {
        if ($tela === 'edit-area_saber' && current_user_can(get_taxonomy('area_saber')->cap->edit_terms)) {
            return sprintf('<a class="page-title-action" data-ps-acao-titulo href="%s">Adicionar área</a>', esc_url(AreasDoAcervo::url(['acao' => 'nova'])));
        }
        return '';
    }

    /** Cabeçalho pronto para as telas próprias. $acoes já vem escapado (links/botões). */
    public static function html(string $titulo, string $descricao, string $acoes = ''): string
    {
        $acoes .= self::ajuda(function_exists('get_current_screen') ? (string) get_current_screen()?->id : '');
        return sprintf('<div class="ps-cabecalho"><div class="ps-cabecalho-texto"><h1>%s</h1><p class="ps-descricao">%s</p></div>%s</div><hr class="wp-header-end">',
            esc_html($titulo), esc_html($descricao), $acoes === '' ? '' : '<div class="ps-cabecalho-acoes">' . $acoes . '</div>');
    }
}
