<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/** Chaves de meta da mídia de um saber — fonte única para Controller e Repository. */
final class MidiaSaber
{
    public const YOUTUBE = '_ps_youtube_url';
    public const PDF     = '_ps_pdf_url';
    public const TIPO    = '_ps_tipo_midia';
}
