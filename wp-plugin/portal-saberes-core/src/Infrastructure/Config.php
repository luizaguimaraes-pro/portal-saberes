<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Arquivo\PoliticaEnvio;
use PortalSaberes\Domain\PoliticaPedidos;
use PortalSaberes\Domain\PoliticaSessao;

/**
 * Configuração do portal, lida uma vez por requisição:
 *   1. config/portal.php: valores padrão, versionados com o código;
 *   2. por cima, o que o administrador da rede gravou em Rede → Portal Saberes (RedeRepository);
 *   3. por fim, o filtro "portal_saberes/config", para extensões.
 */
final class Config
{
    private static ?array $dados = null;
    private static ?array $arquivo = null;

    public static function todos(): array
    {
        if (self::$dados === null) {
            self::$dados = (array) apply_filters('portal_saberes/config', array_replace_recursive(self::padrao(), RedeRepository::ler()));
        }
        return self::$dados;
    }

    /** Só o arquivo, sem o que a rede gravou: é o "padrão" mostrado na tela da rede. */
    public static function padrao(): array
    {
        return self::$arquivo ??= (array) require PS_CORE_DIR . 'config/portal.php';
    }

    /** Depois de gravar, a mesma requisição passa a ler os valores novos. */
    public static function recarregar(): void
    {
        self::$dados = null;
    }

    /** @return array<string,array> slug => dados do povo */
    public static function povos(): array
    {
        return self::todos()['povos'] ?? [];
    }

    /** @return array<string,array{0:string,1:string}> tipos ligados: chave => [rótulo, descrição] */
    public static function tiposLink(): array
    {
        return array_diff_key(self::todosTiposLink(), array_flip((array) (self::todos()['tipos_link_inativos'] ?? [])));
    }

    /** @return array<string,array{0:string,1:string}> todos os tipos, inclusive os desligados (tela da rede) */
    public static function todosTiposLink(): array
    {
        return self::todos()['tipos_link'] ?? [];
    }

    /** @return array{tipos:array<string,string>,papel_professor:string,tentativas:int,janela_minutos:int} */
    public static function acesso(): array
    {
        return (self::todos()['acesso'] ?? []) + [
            'tipos' => [], 'papel_professor' => 'professor_indigena', 'tentativas' => 5, 'janela_minutos' => 15, 'csp' => 'relatar',
        ];
    }

    public static function envio(): PoliticaEnvio
    {
        return PoliticaEnvio::de((array) (self::todos()['envio'] ?? []));
    }

    public static function sessao(): PoliticaSessao
    {
        return PoliticaSessao::de((array) (self::todos()['sessao'] ?? []));
    }

    public static function pedidos(): PoliticaPedidos
    {
        return PoliticaPedidos::de((array) (self::todos()['pedidos'] ?? []));
    }

    /** Vídeos "Como fazer" escolhidos pela rede. @return array<string,string> tela => ID do YouTube */
    public static function ajuda(): array
    {
        return (array) (self::todos()['ajuda'] ?? []);
    }

    /** @return array{nome:string,remetente:string,servidor:string,porta:int,seguranca:string,usuario:string} */
    public static function email(): array
    {
        return (array) (self::todos()['email'] ?? []) + ['nome' => '', 'remetente' => '', 'servidor' => '', 'porta' => 587, 'seguranca' => 'tls', 'usuario' => ''];
    }
}
