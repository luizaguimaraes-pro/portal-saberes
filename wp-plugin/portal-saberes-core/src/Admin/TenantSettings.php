<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\CampoPainel;
use PortalSaberes\Domain\ConfiguracaoPovo;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Domain\Registro\Diferenca;
use PortalSaberes\Infrastructure\RegistroAlteracoes;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Configurações → Povo deste site (controlador): povo do site, nome exibido, resumo e links do acervo.
 * O povo do site é só de leitura: é escolhido uma vez, pelo administrador da rede, quando o site ainda não tem
 * povo (e cada povo tem um site só, garantido também no banco por PovoPorSite). Depois não muda pela tela.
 * Regras em Domain\ConfiguracaoPovo, gravação em TenantRepository, HTML em views/admin/povo-configuracao.php.
 * Com erro, os valores e as mensagens voltam à tela uma vez (transient), como em Áreas.
 */
final class TenantSettings implements Registrable
{
    private const PAGINA = 'ps-povo';
    private const ACAO = 'ps_povo_salvar';

    public function __construct(private TenantRepository $povos) {}

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_post_' . self::ACAO, [$this, 'gravar']);
    }

    public function menu(): void
    {
        $gancho = add_options_page('Povo deste site', 'Povo deste site', 'manage_options', self::PAGINA, [$this, 'renderizar']);
        if ($gancho) {
            add_action('load-' . $gancho, [$this, 'carregar']);
        }
    }

    /** Estilo dos formulários em cartões, validação no navegador e lista de opções do portal. */
    public function carregar(): void
    {
        add_action('admin_enqueue_scripts', static function (): void {
            $arquivo = 'assets/admin/editor.css';
            wp_enqueue_style('ps-editor', plugins_url($arquivo, PS_CORE_DIR . 'portal-saberes-core.php'), ['ps-painel'], (string) filemtime(PS_CORE_DIR . $arquivo));
            foreach (['entradas', 'formulario', 'seletor'] as $c) { // entradas antes: o validador já encontra o campo montado
                wp_enqueue_script("ps-$c", Portal::componente($c), [], null, true);
            }
        }, 101);
    }

    public function renderizar(): void
    {
        $tipos = Config::tiposLink();
        $povos = Config::povos();
        $atual = $this->atuais();
        $povo = $atual['povo'];
        [$erros, $voltou] = $this->devolucao();
        // Campo opcional guardado vazio = "Não informar" marcado (o site usa o padrão). Só os opcionais:
        // o Povo vazio de um site novo precisa continuar escolhível (CampoPainel desabilita o que vier recusado).
        $todas = ConfiguracaoPovo::regras($this->slugs(), array_keys($tipos));
        $campos = new CampoPainel($erros, $voltou ?: $atual, $voltou
            ? static fn(string $n): bool => Regra::recusado($voltou, $n)
            : static fn(string $n): bool => ($todas[$n]->naoInformar ?? false) && ($atual[$n] ?? '') === '');
        $padrao = (array) ($povos[$povo] ?? []);
        $regras = ConfiguracaoPovo::regrasNavegador($this->slugs(), array_keys($tipos));
        $escolhePovo = self::escolhePovo();
        $ocupados = $escolhePovo ? array_diff_key($this->povos->ocupados(), [$povo => 1]) : [];
        if (!$escolhePovo) {
            unset($regras['povo']);
        }
        $acao = self::ACAO;
        $salvo = !empty($_GET['feito']) && !$erros;
        require PS_CORE_DIR . 'views/admin/povo-configuracao.php';
    }

    public function gravar(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Sem permissão.', 403);
        }
        check_admin_referer(self::ACAO, '_ps_povo');
        $entrada = wp_unslash($_POST);
        if (!self::escolhePovo()) {
            $entrada['povo'] = (string) get_option(TenantRepository::OPCAO_POVO, ''); // o povo do site não muda por aqui
        }
        $tipos = array_keys(Config::tiposLink());
        $config = ConfiguracaoPovo::de($entrada, $tipos);
        // O povo que o site já tem não é recusado, para não travar quem só ajusta o resto
        $ocupados = array_diff_key($this->povos->ocupados(), [(string) get_option(TenantRepository::OPCAO_POVO, '') => 1]);
        $erros = $config->validar($this->slugs(), $ocupados);
        if (!self::escolhePovo()) {
            unset($erros['povo']); // campo só de leitura: um povo que saiu da lista da rede não trava o resto da tela
        }
        if ($erros) {
            $chaves = array_keys(ConfiguracaoPovo::regras($this->slugs(), $tipos));
            $chaves = [...$chaves, ...array_map(static fn(string $c): string => $c . Regra::RECUSA, $chaves), 'avisar_pedido', 'avisar_envio'];
            // Só a marcação em cada campo, sem aviso geral (a tela rola até o primeiro erro)
            set_transient($this->chave(), ['erros' => $erros, 'valores' => array_intersect_key($entrada, array_flip($chaves))], 300);
            wp_safe_redirect(self::url());
            exit;
        }
        $antes = $this->atuais();
        if (!$this->povos->salvar($config)) {
            // Corrida: outro site ficou com o povo entre a conferência e a gravação. O resto já foi salvo
            // e entra no registro, para não ficar alteração sem dono.
            $mudou = Diferenca::campos($antes, $this->atuais());
            if ($mudou) {
                RegistroAlteracoes::avisar('povo', 'salvou', $mudou);
            }
            set_transient($this->chave(), ['erros' => ['povo' => 'Este povo acabou de ganhar um site na rede. Cada povo tem um site só.'], 'valores' => []], 300);
            wp_safe_redirect(self::url());
            exit;
        }
        $mudou = Diferenca::campos($antes, $this->atuais());
        if ($mudou) {
            RegistroAlteracoes::avisar('povo', 'salvou', $mudou);
        }
        wp_safe_redirect(self::url(['feito' => 1]));
        exit;
    }

    /** Valores guardados, com os nomes dos campos do formulário. @return array<string,string> */
    private function atuais(): array
    {
        $tipos = Config::tiposLink();
        $povo = (string) get_option(TenantRepository::OPCAO_POVO, '');
        $links = (array) get_option(TenantRepository::OPCAO_LINKS, []);
        $atual = ['povo' => $povo, 'nome' => (string) get_option(TenantRepository::OPCAO_NOME, ''), 'resumo' => (string) get_option(TenantRepository::OPCAO_RESUMO, '')];
        foreach (array_keys($tipos) as $tipo) {
            $atual[ConfiguracaoPovo::campoLink($tipo)] = (string) ($links[$tipo] ?? '');
        }
        $avisos = TenantRepository::avisos();
        $atual += [
            'por_pagina' => (string) TenantRepository::porPagina(),
            'contato' => TenantRepository::contato(),
            'avisar_pedido' => $avisos['pedido'] ? '1' : '',
            'avisar_envio' => $avisos['envio'] ? '1' : '',
            'emails_aviso' => implode("\n", $avisos['emails']),
        ];
        return $atual;
    }

    /**
     * Escolher o povo só vale uma vez: site que ainda não tem povo, fora do portal comum, e só para o
     * administrador da rede (fora de rede, quem administra o site). Nos outros casos o campo é só de leitura.
     */
    private static function escolhePovo(): bool
    {
        if ((string) get_option(TenantRepository::OPCAO_POVO, '') !== '' || (is_multisite() && is_main_site())) {
            return false;
        }
        return !is_multisite() || current_user_can('manage_network_options');
    }

    public static function url(array $args = []): string
    {
        return add_query_arg(['page' => self::PAGINA] + $args, admin_url('options-general.php'));
    }

    /** @return list<string> povos que podem ser escolhidos ('' = portal comum) */
    private function slugs(): array
    {
        return ['', ...array_map('strval', array_keys(Config::povos()))];
    }

    /** @return array{0:array<string,string>,1:array<string,mixed>} erros e valores devolvidos à tela (uma vez) */
    private function devolucao(): array
    {
        $d = get_transient($this->chave());
        delete_transient($this->chave());
        return is_array($d) ? [(array) $d['erros'], (array) $d['valores']] : [[], []];
    }

    private function chave(): string
    {
        return 'ps_povo_' . get_current_user_id();
    }
}
