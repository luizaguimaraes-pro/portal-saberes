<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

/**
 * O que o administrador da rede gravou por cima de config/portal.php, numa opção da rede inteira.
 * Cada seção (povos, tipos de link, acesso, envio) é gravada e desfeita separadamente.
 */
final class RedeRepository
{
    public const OPCAO = 'ps_rede';

    /** @return array<string,mixed> */
    public static function ler(): array
    {
        if (!function_exists('get_site_option')) {
            return [];
        }
        $v = is_multisite() ? get_site_option(self::OPCAO, []) : get_option(self::OPCAO, []);
        return is_array($v) ? $v : [];
    }

    /** Grava as chaves de uma seção (ex.: ['acesso' => [...]]), sem mexer nas outras. */
    public function gravar(array $chaves): void
    {
        $this->salvar(array_replace(self::ler(), $chaves));
    }

    /** Um povo, dentro de "povos", sem mexer nos outros. */
    public function gravarPovo(string $slug, array $dados): void
    {
        $atual = self::ler();
        $atual['povos'][$slug] = $dados;
        $this->salvar($atual);
    }

    /** Volta ao padrão do arquivo: apaga as chaves gravadas (ou só um povo). */
    public function desfazer(array $chaves, string $povo = ''): void
    {
        $atual = self::ler();
        if ($povo !== '') {
            unset($atual['povos'][$povo]);
            if (empty($atual['povos'])) {
                unset($atual['povos']);
            }
        } else {
            $atual = array_diff_key($atual, array_flip($chaves));
        }
        $this->salvar($atual);
    }

    private function salvar(array $dados): void
    {
        is_multisite() ? update_site_option(self::OPCAO, $dados) : update_option(self::OPCAO, $dados, false);
        Config::recarregar();
    }
}
