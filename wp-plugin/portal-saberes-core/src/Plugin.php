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

    public static function boot(): void
    {
        $niveis = new Infrastructure\NivelRepository();
        $guarda = new Http\AccessGuard(new Domain\AccessPolicy(), self::visitantes(), $niveis, self::estadoConta());
        $s3 = Infrastructure\Armazenamento\S3Config::doAmbiente();
        $arm = $s3 ? new Infrastructure\Armazenamento\S3Armazenamento($s3) : null;
        $offload = $arm ? new Midia\OffloadMidia($arm, $s3->linkSegundos, $niveis, $guarda) : null;
        (new self([
            new Infrastructure\ContentTypes(),
            self::setup(),
            new Http\Router(),
            new Admin\TenantSettings(),
            new Admin\MediaMetaBox(),
            new Admin\AreaSaberFields(),
            new Admin\PainelMetaBox(),
            new Admin\AcessoMetaBox($niveis),
            $guarda,
            // Telas de conta: cada uma é um controller; o tema desenha (template-conta.php)
            new Http\LoginController(self::estadoConta(), Infrastructure\LimiteTentativas::daConfig('login')),
            new Http\SairController(self::estadoConta()),
            new Http\RecuperarSenhaController(self::estadoConta(), Infrastructure\LimiteTentativas::daConfig('senha')),
            new Http\NovaSenhaController(self::estadoConta()),
            new Http\TemplateConta(self::estadoConta()),
            new Http\WpLoginRedirect(),
            // Mídia: armazenamento S3 (desligado sem PS_S3_* no .env)
            new Midia\SaudeArmazenamento($arm),
            ...($offload ? [$offload] : []),
        ]))->registrar();

        if (defined('WP_CLI') && WP_CLI) {
            \WP_CLI::add_command('portal midia', new Midia\MidiaComando($arm, $offload));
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
