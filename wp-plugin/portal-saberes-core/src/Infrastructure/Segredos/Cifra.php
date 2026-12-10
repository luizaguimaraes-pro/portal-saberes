<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Segredos;

/**
 * Cifra autenticada das senhas guardadas pela tela: XChaCha20-Poly1305 (libsodium), nonce aleatório por valor.
 * A chave (32 bytes em base64) fica só no ambiente, em PS_CHAVE_CRIPTO, nunca no banco: quem copiar o banco
 * não lê as senhas. O contexto (nome do segredo) entra como dado associado, então um valor cifrado não
 * serve no lugar de outro. Na troca de chave, PS_CHAVE_CRIPTO_ANTIGA ainda abre os valores antigos até a recifra.
 * Formato guardado: "ps1:" + base64(nonce || texto cifrado).
 */
final class Cifra
{
    public const VARIAVEL = 'PS_CHAVE_CRIPTO';
    public const VARIAVEL_ANTIGA = 'PS_CHAVE_CRIPTO_ANTIGA';
    private const PREFIXO = 'ps1:';
    private const DADO_ASSOCIADO = 'portal-saberes:';

    private function __construct(private string $chave, private ?string $antiga) {}

    /** null = sem chave válida no ambiente (as senhas não podem ser guardadas pela tela). */
    public static function doAmbiente(): ?self
    {
        return self::deChaves((string) (getenv(self::VARIAVEL) ?: ''), (string) (getenv(self::VARIAVEL_ANTIGA) ?: ''));
    }

    public static function deChaves(string $chave, string $antiga = ''): ?self
    {
        $bruta = self::decodificar($chave);
        return $bruta === null ? null : new self($bruta, self::decodificar($antiga));
    }

    /** Chave em base64 que abre exatamente 32 bytes; qualquer outra coisa é recusada. */
    public static function decodificar(string $base64): ?string
    {
        $bruta = base64_decode(trim($base64), true);
        return is_string($bruta) && strlen($bruta) === SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES ? $bruta : null;
    }

    public function cifrar(string $texto, string $contexto): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $cifrado = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($texto, self::DADO_ASSOCIADO . $contexto, $nonce, $this->chave);
        return self::PREFIXO . base64_encode($nonce . $cifrado);
    }

    /** null = não abre (chave errada, contexto errado ou valor alterado). */
    public function decifrar(string $guardado, string $contexto): ?string
    {
        return $this->abrir($guardado, $contexto, $this->chave) ?? ($this->antiga === null ? null : $this->abrir($guardado, $contexto, $this->antiga));
    }

    /** O valor só abre com a chave antiga: precisa ser cifrado de novo com a atual. */
    public function precisaRecifrar(string $guardado, string $contexto): bool
    {
        return $this->abrir($guardado, $contexto, $this->chave) === null && $this->decifrar($guardado, $contexto) !== null;
    }

    private function abrir(string $guardado, string $contexto, string $chave): ?string
    {
        if (!str_starts_with($guardado, self::PREFIXO)) {
            return null;
        }
        $bruto = base64_decode(substr($guardado, strlen(self::PREFIXO)), true);
        $tamNonce = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        if (!is_string($bruto) || strlen($bruto) <= $tamNonce + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES) {
            return null;
        }
        $texto = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($bruto, $tamNonce), self::DADO_ASSOCIADO . $contexto, substr($bruto, 0, $tamNonce), $chave);
        return $texto === false ? null : $texto;
    }

    public function __destruct()
    {
        sodium_memzero($this->chave);
        if ($this->antiga !== null) {
            sodium_memzero($this->antiga);
        }
    }

    /** Nunca aparece em var_dump, print_r ou registro de erro. */
    public function __debugInfo(): array
    {
        return ['chave' => '[oculta]'];
    }
}
