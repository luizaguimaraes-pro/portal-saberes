<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Formulario\Definicao;
use PortalSaberes\Domain\Formulario\Esqueleto;

/**
 * Onde as definições de formulário ficam: o modelo da rede (opção de rede) e o ajuste de cada
 * povo (opção do site do povo, cópia do modelo que o povo personalizou).
 * Ordem de uso: ajuste do povo → modelo da rede → fábrica (código).
 * Tudo que é lido passa de novo pela validação do domínio: algo inválido no banco é ignorado,
 * nunca chega à tela nem à validação.
 */
final class DefinicaoRepository
{
    public const ORIGEM_POVO = 'povo';
    public const ORIGEM_REDE = 'rede';
    public const ORIGEM_FABRICA = 'fabrica';

    private const OPCAO_REDE = 'ps_formulario_rede_';
    private const OPCAO_POVO = 'ps_formulario_';

    /** @var array<string,Definicao> */
    private array $cache = [];

    /** A definição em uso num site (o atual quando $blogId é null). */
    public function efetiva(string $id, ?int $blogId = null): Definicao
    {
        $blogId ??= get_current_blog_id();
        return $this->cache["$id:$blogId"] ??= $this->doPovo($id, $blogId) ?? $this->daRede($id) ?? $this->esqueleto($id)->padrao();
    }

    public function origem(string $id, int $blogId): string
    {
        return match (true) {
            $this->doPovo($id, $blogId) !== null => self::ORIGEM_POVO,
            $this->daRede($id) !== null => self::ORIGEM_REDE,
            default => self::ORIGEM_FABRICA,
        };
    }

    /** O modelo da rede, ou a fábrica se ninguém editou. */
    public function modelo(string $id): Definicao
    {
        return $this->daRede($id) ?? $this->esqueleto($id)->padrao();
    }

    public function doPovo(string $id, int $blogId): ?Definicao
    {
        return $this->ler((array) get_blog_option($blogId, self::OPCAO_POVO . $id, []), $id, "povo $blogId");
    }

    public function daRede(string $id): ?Definicao
    {
        return $this->ler((array) get_network_option(null, self::OPCAO_REDE . $id, []), $id, 'rede');
    }

    /** @return list<string> problemas; vazio = salvo */
    public function salvarRede(string $id, array $dados): array
    {
        return $this->salvar($id, $dados, fn(array $v) => update_network_option(null, self::OPCAO_REDE . $id, $v));
    }

    /** @return list<string> problemas; vazio = salvo */
    public function salvarPovo(string $id, int $blogId, array $dados): array
    {
        return $this->salvar($id, $dados, fn(array $v) => update_blog_option($blogId, self::OPCAO_POVO . $id, $v));
    }

    /** O povo volta a usar o modelo da rede. */
    public function descartarPovo(string $id, int $blogId): void
    {
        delete_blog_option($blogId, self::OPCAO_POVO . $id);
        $this->cache = [];
    }

    public function descartarRede(string $id): void
    {
        delete_network_option(null, self::OPCAO_REDE . $id);
        $this->cache = [];
    }

    private function salvar(string $id, array $dados, callable $gravar): array
    {
        [$def, $erros] = Definicao::deArray($dados, $this->esqueleto($id));
        if ($def === null) {
            return $erros;
        }
        $gravar($def->paraArray()); // grava a forma normalizada, nunca a entrada crua
        $this->cache = [];
        return [];
    }

    private function ler(array $salvo, string $id, string $onde): ?Definicao
    {
        if ($salvo === []) {
            return null;
        }
        [$def, $erros] = Definicao::deArray($salvo, $this->esqueleto($id));
        if ($def === null) {
            error_log("[portal-saberes] Formulário \"$id\" ($onde) salvo está inválido e foi ignorado: " . implode(' ', $erros));
        }
        return $def;
    }

    private function esqueleto(string $id): Esqueleto
    {
        return Esqueleto::de($id) ?? throw new \InvalidArgumentException("Formulário desconhecido: $id");
    }
}
