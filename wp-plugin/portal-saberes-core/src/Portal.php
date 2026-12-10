<?php
declare(strict_types=1);

namespace PortalSaberes;

use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Http\ControladorConta;
use PortalSaberes\Http\LoginController;
use PortalSaberes\Http\RecuperarSenhaController;
use PortalSaberes\Infrastructure\AcervoRepository;
use PortalSaberes\Infrastructure\AreaRepository;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\PainelRepository;
use PortalSaberes\Infrastructure\PapelAtual;
use PortalSaberes\Infrastructure\PerguntaRepository;
use PortalSaberes\Infrastructure\SaberRepository;
use PortalSaberes\Infrastructure\TenantRepository;

/**
 * Fachada pública do plugin: o ÚNICO contrato que temas (ou um front-end headless futuro) usam.
 * Retorna arrays simples, sem objetos do WordPress, para a apresentação não depender da infraestrutura.
 */
final class Portal
{
    /** Bloco de ajuda abaixo do campo (id "ajuda-<nome>", para o aria-describedby). */
    public static function ajuda(string $nome, string $texto, string $exemplo = ''): string
    {
        return $texto === '' ? '' : Apresentacao\Ajuda::html($nome, $texto, $exemplo);
    }

    /** Caixa "Não informar" de um campo opcional (regra com naoInformar). */
    public static function naoInformar(string $nome, array $valores): string
    {
        return Apresentacao\NaoInformar::html($nome, Apresentacao\NaoInformar::marcado($valores, $nome));
    }

    /** Botão "Como fazer" de uma tela do site ('' sem vídeo). Precisa de componente('como-fazer') na página. */
    public static function comoFazer(string $tela): string
    {
        return Apresentacao\BotaoComoFazer::html($tela);
    }

    public static function componente(string $nome): string
    {
        // 'componentes.css' = aparência dos componentes (lista, "Não informar", alerta), igual no site e no painel
        $caminho = match (true) {
            in_array($nome, ['formulario', 'seletor', 'envio', 'editor-texto', 'dialogo', 'entradas', 'como-fazer', 'visor'], true) => "assets/js/$nome.js",
            $nome === 'componentes.css' => 'assets/css/componentes.css',
            $nome === 'visor.css' => 'assets/css/visor.css', // visor de mídias: editor e site
            default => '',
        };
        if ($caminho === '') {
            return '';
        }
        $arquivo = dirname(__DIR__) . '/' . $caminho;
        return plugins_url($caminho, dirname(__DIR__) . '/portal-saberes-core.php') . '?v=' . (is_file($arquivo) ? filemtime($arquivo) : '0');
    }

    /**
     * Fontes do portal servidas pelo próprio site: pré-carrega as duas mais usadas (texto e títulos) e liga o CSS.
     * Vai no <head> antes de qualquer outro CSS, para o texto já nascer com a fonte certa.
     */
    public static function fontes(): string
    {
        $raiz = dirname(__DIR__) . '/portal-saberes-core.php';
        $html = '';
        foreach (['manrope-normal-latin', 'newsreader-normal-latin'] as $nome) {
            $html .= sprintf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(plugins_url("assets/fonts/$nome.woff2", $raiz)));
        }
        $css = dirname(__DIR__) . '/assets/css/fontes.css';
        return $html . sprintf('<link rel="stylesheet" href="%s">' . "\n", esc_url(plugins_url('assets/css/fontes.css', $raiz) . '?v=' . (is_file($css) ? filemtime($css) : '0')));
    }

    /** @font-face com endereços completos, para CSS embutido (ex.: canvas do editor de blocos). */
    public static function fontesCss(): string
    {
        $css = (string) @file_get_contents(dirname(__DIR__) . '/assets/css/fontes.css');
        return str_replace('../fonts/', plugins_url('assets/fonts/', dirname(__DIR__) . '/portal-saberes-core.php'), $css);
    }

    public static function povo(): ?array
    {
        return (new TenantRepository())->atual()?->paraArray();
    }

    /** Povos da rede (para o portal comum). */
    public static function povos(): array
    {
        return (new TenantRepository())->rede();
    }

    public static function areas(): array
    {
        return (new AreaRepository())->todas();
    }

    public static function perguntas(): array
    {
        return (new PerguntaRepository())->todas();
    }

    /** Painéis da pintura do site atual, com a imagem de cada item já resolvida. */
    public static function paineis(): array
    {
        $fotos = array_column(self::areas(), 'foto', 'slug');
        return (new PainelRepository($fotos, trailingslashit(home_url('/'))))->todos();
    }

    public static function saberesPorArea(string $area, int $limite = 40): array
    {
        return (new SaberRepository())->publicadosPorArea($area, $limite, Http\EnderecoDoSaber::previaPedida($area));
    }

    /** Saberes por página na página da área (/saberes/<área>/pagina/<n>/), em Configurações → Povo deste site. */
    public static function porPagina(): int
    {
        return Infrastructure\TenantRepository::porPagina();
    }

    /** E-mail público da curadoria deste site ('' = não mostrar). */
    public static function contato(): string
    {
        return Infrastructure\TenantRepository::contato();
    }

    /**
     * A página pedida dos saberes da área, com a paginação e o link de cada página (já com ?sub= quando houver).
     * @return array{itens:list<array>,paginacao:Domain\Paginacao,links:array{anterior:string,proxima:string,numeros:list<array{numero:?int,url:string,atual:bool}>}}
     */
    public static function paginaDeSaberes(string $area): array
    {
        $pedido = new Domain\Paginacao(Domain\Paginacao::lerPagina(get_query_var(Http\Router::PAGINA)) ?: 1, self::porPagina(), 0);
        $r = (new SaberRepository())->paginaDaArea($area, $pedido, Http\EnderecoDoSaber::previaPedida($area));
        $p = $r['paginacao'];
        $url = static fn(int $n): string => Http\Router::urlDaPagina((string) get_query_var(Http\Router::QUERY_VAR), $n);
        $r['links'] = [
            'anterior' => $p->pagina > 1 ? $url($p->pagina - 1) : '',
            'proxima' => $p->pagina < $p->paginas() ? $url($p->pagina + 1) : '',
            'numeros' => array_map(static fn(?int $n): array => ['numero' => $n, 'url' => $n ? $url($n) : '', 'atual' => $n === $p->pagina], $p->numeros()),
        ];
        return $r;
    }

    /** Página do acervo-base do povo atual (área, quem-somos, notícias) ou null. */
    public static function acervo(string $slug): ?array
    {
        return (new AcervoRepository((string) (self::povo()['slug'] ?? '')))->pagina($slug);
    }

    /** Catálogo de povos conhecidos (slug => nome padrão). */
    public static function catalogo(): array
    {
        return array_map(static fn(array $p) => (string) ($p['nome'] ?? ''), Config::povos());
    }

    /** Tipos de link do acervo: tipo => rótulo (para menus e botões). */
    public static function tiposLink(): array
    {
        return array_map(static fn(array $t) => (string) $t[0], Config::tiposLink());
    }

    /** Quem está navegando, para o topo do site (entrar/sair). */
    public static function sessao(): array
    {
        $u = wp_get_current_user();
        $v = Plugin::visitantes()->obter();
        global $wp; // caminho relativo ao site atual (REQUEST_URI já traz o /povo/ e duplicaria)
        $aqui = home_url(user_trailingslashit((string) ($wp->request ?? '')));
        $nome = $v->logado ? (string) ($u->display_name ?: $u->user_login) : '';
        $sessao = [
            'logado'       => $v->logado,
            'nome'         => $nome,
            'primeiroNome' => $nome !== '' ? (string) strtok($nome, ' ') : '',
            'membro'       => $v->membroDoPovo || $v->curador,
            'urlEntrar'    => wp_login_url($aqui),
            'urlSair'      => wp_logout_url(), // sai direto e mostra "Você saiu" (SairController)
            'urlConta'     => \PortalSaberes\Http\SairController::url(), // sem nonce: pede confirmação
        ];
        return $v->logado ? $sessao + self::menuConta($u, $v) : $sessao;
    }

    /**
     * Menu da conta no topo: quem a pessoa é aqui, os povos dela, atalhos de quem edita e as saídas.
     * Só para quem entrou. "Fora do povo" usa a mesma regra do aviso no login (AccessPolicy).
     */
    private static function menuConta(\WP_User $u, \PortalSaberes\Domain\Visitante $v): array
    {
        $povoAtual = (new TenantRepository())->atual();
        $atalhos = [];
        if ($povoAtual !== null && (new \PortalSaberes\Domain\AccessPolicy())->podeEnviar($v)) {
            $atalhos[] = ['rotulo' => 'Enviar material ao acervo', 'url' => \PortalSaberes\Http\EnviarController::url()];
        }
        if (current_user_can('edit_posts')) {
            $atalhos[] = ['rotulo' => 'Abrir o painel do acervo', 'url' => admin_url()];
        }
        return [
            'papel'        => PapelAtual::rotulo($u),
            'povoAtual'    => $povoAtual?->nome ?? '',
            'foraDoPovo'   => $povoAtual !== null && (new \PortalSaberes\Domain\AccessPolicy())->foraDoPovo($v),
            'povos'        => (new TenantRepository())->daPessoa($u->ID),
            'atalhos'      => $atalhos,
            'urlSairTodos' => \PortalSaberes\Http\SairController::urlTodos(),
        ];
    }

    /** Tela de conta atual (entrar, sair, recuperar, nova senha, sem acesso) com tudo que o tema precisa. */
    public static function conta(): array
    {
        $e = Plugin::estadoConta();
        return [
            'tela'       => $e->tela,
            'acao'       => $e->acao,
            'nonceCampo' => ControladorConta::NONCE_CAMPO,
            'nonce'      => $e->nonceAcao !== '' ? wp_create_nonce($e->nonceAcao) : '',
            'armadilha'  => ControladorConta::ARMADILHA,
            'regras'     => $e->regras,
            'erros'      => $e->erros,
            'geral'      => $e->geral,
            'valores'    => $e->valores,
            'lembrar'    => $e->lembrar,
            'destino'    => $e->destino ?: home_url('/'),
            'usuario'    => $e->usuario,
            'povos'      => $e->povos,
            'extra'      => $e->extra,
            'sessao'     => self::sessao(),
            'urls'       => [
                'capa'      => home_url('/'),
                'entrar'    => LoginController::url(),
                'recuperar' => RecuperarSenhaController::url(),
                'sair'      => wp_logout_url(),
                'trocar'    => wp_logout_url(wp_login_url($e->destino ?: home_url('/'))),
                'enviar'    => \PortalSaberes\Http\EnviarController::url(),
                'pedir'     => \PortalSaberes\Http\PedirController::url(),
            ],
        ];
    }

    /** Níveis de acesso: valor => [rotulo, descricao]. */
    public static function niveisAcesso(): array
    {
        return NivelAcesso::opcoes();
    }
}
