<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Arquivo;

/** Porta para o antivírus (o domínio não sabe se é ClamAV ou outro). */
interface Antivirus
{
    /**
     * @return string '' = limpo; senão, o nome da ameaça encontrada.
     * @throws AntivirusIndisponivel quando não foi possível examinar: o envio é recusado, nunca aceito sem exame.
     */
    public function examinar(string $caminho): string;
}
