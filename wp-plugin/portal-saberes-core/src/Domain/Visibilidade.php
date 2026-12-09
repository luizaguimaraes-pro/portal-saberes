<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/** Onde um arquivo mora no armazenamento: aberto a todos ou só por link assinado. */
enum Visibilidade: string
{
    case Publico  = 'publico';
    case Restrito = 'restrito';

    /** Mídia segue o nível de acesso do conteúdo a que pertence. */
    public static function deNivel(NivelAcesso $nivel): self
    {
        return $nivel === NivelAcesso::Publico ? self::Publico : self::Restrito;
    }
}
