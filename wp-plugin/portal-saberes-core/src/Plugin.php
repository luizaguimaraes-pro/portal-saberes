<?php
declare(strict_types=1);

namespace PortalSaberes;

/** Composition root do plugin: liga os módulos. Recurso novo = um Registrable incluído aqui. */
final class Plugin
{
    private static ?Infrastructure\SiteSetup $setup = null;
    private static ?Http\EstadoConta $estadoConta = null;
    private static ?Infrastructure\VisitanteAtual $visitantes = null;

    /** @param list<Registrable> $modulos */
    private function __construct(private array $modulos) {}

    public static function autoload(): void
    {
        spl_autoload_register(static function (string $classe): void {
            if (str_starts_with($classe, __NAMESPACE__ . '\\')) {
                $arquivo = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen(__NAMESPACE__) + 1)) . '.php';
                if (is_file($arquivo)) {
                    require $arquivo;
                }
            }
        });
    }

    private static ?Fila\Trabalhador $trabalhador = null;

    /** O trabalhador da fila, montado com as mesmas peças do site (usado por bin/fila.php). */
    public static function trabalhador(): Fila\Trabalhador
    {
        return self::$trabalhador ?? throw new \LogicException('Plugin ainda não iniciou.');
    }

    public static function boot(): void
    {
        $niveis = new Infrastructure\NivelRepository();
        $politica = new Domain\AccessPolicy();
        $limiteLogin = Infrastructure\LimiteTentativas::daConfig('login'); // um contador para todas as portas de login
        $guarda = new Http\AccessGuard($politica, self::visitantes(), $niveis, self::estadoConta());
        $cofre = Infrastructure\Segredos\CofreSegredos::padrao(); // senhas cifradas pela tela, ou do .env
        $s3 = Infrastructure\Armazenamento\S3Config::doAmbiente($cofre);
        $arm = $s3 ? new Infrastructure\Armazenamento\S3Armazenamento($s3) : null;
        $offload = $arm ? new Midia\OffloadMidia($arm, $s3->linkSegundos, $niveis, $guarda) : null;
        // Envio de material: arquivos chegam em partes, são inspecionados e só então viram saber pendente
        $povos = new Infrastructure\TenantRepository();
        $arquivos = new Infrastructure\ArquivoRepository();
        $quarentena = Infrastructure\Quarentena::doAmbiente();
        $anexoSeguro = new Envio\AnexoSeguro($arquivos, $quarentena);
        // Fila: inspeção e anexo dos arquivos fora da requisição (bin/fila.php; WP-Cron se ele parar)
        $fila = new Infrastructure\FilaRepository();
        $recebimento = new Envio\RecebimentoArquivos(
            $arquivos, $quarentena,
            new Domain\Arquivo\InspetorArquivo(Infrastructure\ClamAv::doAmbiente(), Infrastructure\Config::envio()),
            new Infrastructure\ImagemSegura(),
            Infrastructure\Config::envio(),
            $fila,
        );
        $anexosNaFila = new Envio\AnexosNaFila($arquivos, $fila, $anexoSeguro, $quarentena);
        // Mídia: original limpo e versões para a web (Strategy por tipo), só no trabalhador isolado (serviço "midia")
        $execucao = new Infrastructure\Midia\ExecucaoSegura();
        $processadorMidia = new Midia\ProcessadorMidia([new Infrastructure\Midia\PreparoImagem($execucao), new Infrastructure\Midia\PreparoVideo($execucao)]);
        self::$trabalhador = new Fila\Trabalhador($fila, $recebimento, $anexosNaFila, null, $processadorMidia);
        $definicoes = new Infrastructure\DefinicaoRepository();
        $pedidos = new Infrastructure\PedidoRepository();
        $servidorEmail = new Infrastructure\ServidorEmail($cofre);
        $registro = new Infrastructure\RegistroRepository();
        (new self([
            new Infrastructure\ContentTypes(),
            self::setup(),
            new Http\Router(),
            new Admin\TenantSettings($povos),
            new Infrastructure\PovoPorSite($povos), // um site por povo, garantido no banco
            new Admin\ConfiguracaoRedePagina(new Infrastructure\RedeRepository(), $servidorEmail, $cofre, $povos),
            $servidorEmail,
            new Infrastructure\SessaoSegura(),
            new Infrastructure\FusoDaRede(),
            new Infrastructure\SaudePortal($cofre, Infrastructure\ClamAv::doAmbiente(5), $fila),
            new Infrastructure\RegistroAlteracoes($registro),
            new Admin\RegistroPagina($registro),
            new Infrastructure\LimpezaPedidos($pedidos),
            new Admin\MediaMetaBox(),
            new Midia\MidiasDoConteudo(), // mídias do conteúdo para o visor e links novos (os assinados vencem)
            new Midia\MidiaNaFila($fila), // imagem e vídeo novos entram na fila de mídia; exibição pela versão web
            new Admin\AreasDoAcervo($anexoSeguro, $povos),
            new Admin\PainelMetaBox(),
            new Admin\AcessoMetaBox($niveis),
            $guarda,
            // Telas de conta: cada uma é um controller; o tema desenha (template-conta.php)
            new Http\LoginController(
                self::estadoConta(), $limiteLogin,
                $politica, self::visitantes(), new Infrastructure\TenantRepository(),
            ),
            new Http\SairController(self::estadoConta()),
            new Http\RecuperarSenhaController(self::estadoConta(), Infrastructure\LimiteTentativas::daConfig('senha')),
            new Http\NovaSenhaController(self::estadoConta()),
            new Http\TemplateConta(self::estadoConta()),
            new Http\WpLoginRedirect(),
            // Envio de material ao acervo e pedido de material em alta resolução
            new Envio\Manutencao($recebimento),
            new Fila\FilaDoPortal($fila, self::$trabalhador),
            new Http\EnvioArquivosRest($recebimento, $politica, self::visitantes(), $povos),
            new Http\EnviarController(self::estadoConta(), $politica, self::visitantes(), $povos, $arquivos,
                new Envio\PublicacaoEnvio($anexoSeguro, $niveis, $anexosNaFila), $definicoes),
            new Http\PedirController(self::estadoConta(), $pedidos, $povos, $guarda, $definicoes),
            new Admin\FormulariosPagina($definicoes),
            new Envio\Notificacoes(),
            new Admin\PedidosPagina($pedidos),
            new Admin\PessoasPagina(new Infrastructure\PessoasRepository()),
            new Admin\MenuDoPortal(),
            new Admin\Cabecalho(),
            new Admin\EnvioMetaBox(),
            // Segurança da instalação: freio em toda autenticação, portas sem uso fechadas, sem expor logins e versão
            new Http\PainelDoPovo(),
            // Visual do portal no painel do acervo e blindagem contra estilos de plugins de fora
            new Apresentacao\Blindagem($telasAcervo = new Apresentacao\TelasDoAcervo()),
            new Admin\PainelVisual($telasAcervo),
            new Admin\ProcessamentoEmAndamento($fila, $arquivos, $telasAcervo), // alerta das etapas da fila no topo do painel
            new Admin\AvisosDoPainel($telasAcervo),
            new Admin\ListaDoAcervo($telasAcervo),
            new Http\EnderecoDoSaber(), // saber aparece no cartão da página da área
            new Apresentacao\Identidade(), // cores e fontes vêm do tema (add_theme_support('portal-saberes'))
            new Admin\EditorConteudo(new Envio\SalvarConteudo($anexoSeguro, $anexosNaFila), $povos),
            new Seguranca\FreioLogin($limiteLogin),
            new Seguranca\PortasFechadas(),
            new Seguranca\SemEnumeracaoUsuarios(),
            new Seguranca\CabecalhosSeguranca(),
            new Seguranca\PoliticaDeConteudo(),
            new Seguranca\SemGravatar(),
            // Mídia: armazenamento S3 (desligado sem PS_S3_* no .env)
            new Midia\SaudeArmazenamento($arm),
            ...($offload ? [$offload] : []),
        ]))->registrar();

        if (defined('WP_CLI') && WP_CLI) {
            \WP_CLI::add_command('portal midia', new Midia\MidiaComando($arm, $offload, $fila));
            \WP_CLI::add_command('portal segredos', new Infrastructure\Segredos\SegredosComando($cofre));
        }
    }

    public static function setup(): Infrastructure\SiteSetup
    {
        return self::$setup ??= new Infrastructure\SiteSetup(new Infrastructure\TenantRepository());
    }

    /** Estado das telas de conta nesta requisição (lido pela fachada Portal). */
    public static function estadoConta(): Http\EstadoConta
    {
        return self::$estadoConta ??= new Http\EstadoConta();
    }

    public static function visitantes(): Infrastructure\VisitanteAtual
    {
        return self::$visitantes ??= new Infrastructure\VisitanteAtual();
    }

    private function registrar(): void
    {
        foreach ($this->modulos as $modulo) {
            $modulo->register();
        }
    }
}
