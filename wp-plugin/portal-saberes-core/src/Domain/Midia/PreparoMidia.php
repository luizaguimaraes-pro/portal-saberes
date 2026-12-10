<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Midia;

use PortalSaberes\Domain\Arquivo\TipoArquivo;

/**
 * Estratégia de preparo de um tipo de mídia (Strategy): do arquivo enviado, faz o original limpo
 * e as versões para a web, em arquivos temporários. Quem chama decide onde guardar e troca o original.
 */
interface PreparoMidia
{
    public function tipo(): TipoArquivo;

    /**
     * @param callable():mixed $vivo sinal de vida (tarefas longas)
     * @return array<string, string> caminho temporário por VersaoMidia->value (todas de VersaoMidia::de)
     * @throws \RuntimeException arquivo inválido ou ferramenta falhou
     */
    public function preparar(string $original, string $pastaTemporaria, callable $vivo): array;
}
