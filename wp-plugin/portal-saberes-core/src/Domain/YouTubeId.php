<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/** Value object: extrai o ID de 11 caracteres do YouTube de uma URL ou ID. Sem dependência do WordPress. */
final class YouTubeId
{
    public static function from(?string $raw): string
    {
        $raw = trim((string) $raw);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $raw)) {
            return $raw;
        }
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $raw, $m)) {
            return $m[1];
        }
        return '';
    }
}
