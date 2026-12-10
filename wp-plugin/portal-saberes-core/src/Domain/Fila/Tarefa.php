<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Fila;

/**
 * Uma tarefa da fila: tipo, site e dados já conferidos. Sem WordPress.
 * Os dados têm forma fixa por tipo; o que vier fora dela (da fila ou de quem enfileira) é recusado aqui,
 * antes de qualquer trabalho. A chave torna o enfileiramento idempotente (o mesmo arquivo não entra duas vezes).
 */
final class Tarefa
{
    /** Destino do anexo: material enviado pelo site (avisa a curadoria no fim) ou conteúdo do painel. */
    public const DESTINOS = ['envio', 'conteudo'];

    /** @param array{codigo?:string,anexo?:int,post?:int,destino?:string,capa?:bool} $dados */
    private function __construct(
        public readonly TipoTarefa $tipo,
        public readonly int $blogId,
        public readonly array $dados,
    ) {}

    public static function inspecionar(int $blogId, string $codigo): self
    {
        return self::validada(TipoTarefa::Inspecionar, $blogId, ['codigo' => $codigo]);
    }

    public static function anexar(int $blogId, string $codigo, int $postId, string $destino, bool $capa): self
    {
        return self::validada(TipoTarefa::Anexar, $blogId, ['codigo' => $codigo, 'post' => $postId, 'destino' => $destino, 'capa' => $capa]);
    }

    /**
     * Reconstrói a tarefa lida da fila. Dados corrompidos ou de outra versão viram exceção
     * (a fila marca como falha sem tentar de novo: repetir não conserta dado errado).
     */
    public static function daFila(string $tipo, int $blogId, string $json): self
    {
        $t = TipoTarefa::tryFrom($tipo) ?? throw new TarefaInvalida("Tipo desconhecido: $tipo");
        $dados = json_decode($json, true);
        if (!is_array($dados)) {
            throw new TarefaInvalida('Dados da tarefa ilegíveis.');
        }
        return self::validada($t, $blogId, $dados);
    }

    public static function midia(int $blogId, int $anexoId): self
    {
        return self::validada(TipoTarefa::Midia, $blogId, ['anexo' => $anexoId]);
    }

    public function codigo(): string
    {
        return (string) ($this->dados['codigo'] ?? '');
    }

    public function anexo(): int
    {
        return (int) ($this->dados['anexo'] ?? 0);
    }

    /** Uma tarefa por tipo e arquivo (mídia: por anexo do site). */
    public function chave(): string
    {
        return $this->tipo === TipoTarefa::Midia
            ? 'midia:' . $this->blogId . ':' . $this->anexo()
            : $this->tipo->value . ':' . $this->codigo();
    }

    public function json(): string
    {
        return (string) json_encode($this->dados, JSON_UNESCAPED_SLASHES);
    }

    private static function validada(TipoTarefa $tipo, int $blogId, array $d): self
    {
        if ($blogId < 1) {
            throw new TarefaInvalida('Site inválido.');
        }
        if ($tipo === TipoTarefa::Midia) {
            if (array_keys($d) !== ['anexo'] || !is_int($d['anexo']) || $d['anexo'] < 1) {
                throw new TarefaInvalida('Dados da mídia inválidos.');
            }
            return new self($tipo, $blogId, ['anexo' => $d['anexo']]);
        }
        if (!is_string($d['codigo'] ?? null) || !preg_match('/^[a-f0-9]{32}$/', $d['codigo'])) {
            throw new TarefaInvalida('Código de arquivo inválido.');
        }
        if ($tipo === TipoTarefa::Inspecionar) {
            if (array_diff(array_keys($d), ['codigo'])) {
                throw new TarefaInvalida('Dados a mais na inspeção.');
            }
            return new self($tipo, $blogId, ['codigo' => $d['codigo']]);
        }
        if (array_diff(array_keys($d), ['codigo', 'post', 'destino', 'capa'])
            || !is_int($d['post'] ?? null) || $d['post'] < 1
            || !in_array($d['destino'] ?? null, self::DESTINOS, true)
            || !is_bool($d['capa'] ?? null)) {
            throw new TarefaInvalida('Dados do anexo inválidos.');
        }
        return new self($tipo, $blogId, ['codigo' => $d['codigo'], 'post' => $d['post'], 'destino' => $d['destino'], 'capa' => $d['capa']]);
    }
}
