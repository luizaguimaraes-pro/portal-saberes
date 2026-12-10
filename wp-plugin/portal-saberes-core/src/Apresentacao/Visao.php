<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

/**
 * Desenha uma view de views/admin/ só com as variáveis dadas (sem vazar o escopo de quem chama).
 * O controlador prepara os dados; a view só mostra.
 */
final class Visao
{
    public static function mostrar(string $view, array $dados): void
    {
        $arquivo = PS_CORE_DIR . 'views/admin/' . $view . '.php';
        if (!preg_match('#^[a-z0-9_/-]+$#', $view) || !is_file($arquivo)) {
            throw new \InvalidArgumentException("View desconhecida: $view");
        }
        (static function (string $__arquivo, array $__dados): void {
            extract($__dados, EXTR_SKIP);
            require $__arquivo;
        })($arquivo, $dados);
    }
}
