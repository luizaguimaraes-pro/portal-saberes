<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/** Usuário ou e-mail digitado para entrar ou recuperar a senha. Mesmas regras nas duas telas. */
final class Identificador
{
    public const MAX = 100;
    /** Caracteres aceitos em nomes de usuário do WordPress (modo estrito) + e-mail. */
    public const PADRAO = '^[A-Za-z0-9 _.@+\-]+$';
    public const PADRAO_EMAIL = '^[^\s@]+@[^\s@]+\.[^\s@]{2,}$';

    public const MSG = [
        'vazio'    => 'Digite seu usuário ou e-mail.',
        'longo'    => 'Use no máximo ' . self::MAX . ' caracteres.',
        'invalido' => 'Use só letras sem acento, números e os sinais . - _ @',
        'email'    => 'Este e-mail parece incompleto. Ele deve ser como nome@provedor.com',
    ];

    public static function normalizar(mixed $v): string
    {
        return is_string($v) ? trim($v) : '';
    }

    /** Mensagem do primeiro problema, ou '' se válido. */
    public static function validar(string $id): string
    {
        return match (true) {
            $id === ''                          => self::MSG['vazio'],
            mb_strlen($id) > self::MAX          => self::MSG['longo'],
            !preg_match('/' . self::PADRAO . '/', $id) => self::MSG['invalido'],
            str_contains($id, '@') && !self::ehEmail($id) => self::MSG['email'],
            default                             => '',
        };
    }

    public static function ehEmail(string $id): bool
    {
        return (bool) preg_match('/' . self::PADRAO_EMAIL . '/', $id);
    }

    /** Regra no formato do validador do navegador (assets/js/formulario.js). */
    public static function regra(): array
    {
        return ['aparar' => true, 'obrigatorio' => true, 'max' => self::MAX, 'padrao' => self::PADRAO,
            'email' => self::PADRAO_EMAIL, 'emailSeArroba' => true, 'msg' => self::MSG];
    }
}
