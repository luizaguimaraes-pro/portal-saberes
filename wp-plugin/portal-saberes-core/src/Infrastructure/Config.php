<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/** Lê config/portal.php uma vez por requisição; extensível pelo filtro "portal_saberes/config". */
final class Config
{
    private static ?array $dados = null;

    public static function todos(): array
    {
        if (self::$dados === null) {
            $arquivo = require PS_CORE_DIR . 'config/portal.php';
            self::$dados = (array) apply_filters('portal_saberes/config', $arquivo);
        }
        return self::$dados;
    }

    /** @return array<string,array> slug => dados do povo */
    public static function povos(): array
    {
        return self::todos()['povos'] ?? [];
    }

    /** @return array<string,array{0:string,1:string}> chave => [rótulo, descrição] */
    public static function tiposLink(): array
    {
        return self::todos()['tipos_link'] ?? [];
    }

    /** @return array{tipos:array<string,string>,papel_professor:string,tentativas:int,janela_minutos:int} */
    public static function acesso(): array
    {
        return (self::todos()['acesso'] ?? []) + [
            'tipos' => [], 'papel_professor' => 'professor_indigena', 'tentativas' => 5, 'janela_minutos' => 15,
        ];
    }
}
