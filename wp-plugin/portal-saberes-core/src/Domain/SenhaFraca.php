<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Senha de serviço (banco, armazenamento, e-mail) fraca demais para produção: vazia, curta,
 * ainda com o texto de exemplo do .env.example ou numa lista de senhas comuns. Não guarda nem mostra o valor.
 */
final class SenhaFraca
{
    public const MIN = 16;
    private const COMUNS = ['admin', 'senha', 'password', '123456', '12345678', 'qwerty', 'wordpress', 'root', 'minio', 'minioadmin', 'changeme'];

    /** '' = aceitável; senão, o motivo em palavras simples. */
    public static function motivo(string $senha): string
    {
        $s = mb_strtolower(trim($senha));
        return match (true) {
            $s === '' => 'está vazia',
            str_contains($s, 'troque') => 'ainda é a do exemplo',
            in_array($s, self::COMUNS, true) => 'é uma senha muito comum',
            mb_strlen($senha) < self::MIN => 'tem menos de ' . self::MIN . ' caracteres',
            default => '',
        };
    }
}
