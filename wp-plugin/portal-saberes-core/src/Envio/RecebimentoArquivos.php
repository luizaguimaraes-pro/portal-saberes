<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Arquivo\InspetorArquivo;
use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\ImagemSegura;
use PortalSaberes\Infrastructure\Quarentena;

/**
 * Caso de uso: receber um arquivo em partes e só aprová-lo depois da inspeção completa.
 *  iniciar()  → cota da pessoa conferida no banco, código aleatório, registro "recebendo"
 *  parte()    → cada parte na ordem, sem passar do tamanho anunciado; na última, inspeciona
 *  cancelar() → apaga da quarentena
 * Arquivo recusado é apagado na hora; só fica o registro (com o motivo) para a curadoria.
 */
final class RecebimentoArquivos
{
    public const PARTE = 4 * 1024 * 1024;
    public const MAX_DIA = 40;
    public const MAX_BYTES_DIA = 4 * 1024 * 1024 * 1024;
    public const MAX_SIMULTANEOS = 10;

    public function __construct(
        private ArquivoRepository $arquivos,
        private Quarentena $quarentena,
        private InspetorArquivo $inspetor,
        private ImagemSegura $imagens,
    ) {}

    /** @return array{codigo?:string,parte?:int,erro?:string,status:int} */
    public function iniciar(int $usuarioId, int $blogId, string $nome, int $tamanho): array
    {
        $nome = trim($nome);
        if ($motivo = InspetorArquivo::nome($nome)) {
            return ['erro' => $motivo, 'status' => 422];
        }
        if ($tamanho < 1 || $tamanho > TipoArquivo::maiorLimite()) {
            return ['erro' => 'Arquivos podem ter até ' . intdiv(TipoArquivo::maiorLimite(), 1024 * 1024) . ' MB.', 'status' => 422];
        }
        [$n, $bytes] = $this->arquivos->cota($usuarioId);
        if ($n >= self::MAX_DIA || $bytes + $tamanho > self::MAX_BYTES_DIA) {
            return ['erro' => 'Você chegou ao limite de envios de hoje. Tente de novo amanhã ou fale com a curadoria.', 'status' => 429];
        }
        if ($this->arquivos->recebendo($usuarioId) >= self::MAX_SIMULTANEOS) {
            return ['erro' => 'Há envios demais em andamento. Espere os atuais terminarem.', 'status' => 429];
        }
        $codigo = bin2hex(random_bytes(16));
        if (!$this->arquivos->criar($codigo, $blogId, $usuarioId, $nome, $tamanho)) {
            return ['erro' => 'Não foi possível começar o envio.', 'status' => 500];
        }
        return ['codigo' => $codigo, 'parte' => self::PARTE, 'status' => 201];
    }

    /**
     * @return array{recebido?:int,estado?:string,formato?:string,motivo?:string,erro?:string,status:int}
     */
    public function parte(int $usuarioId, string $codigo, int $inicio, string $dados): array
    {
        $reg = $this->doDono($usuarioId, $codigo);
        if (!$reg) {
            return ['erro' => 'Envio não encontrado.', 'status' => 404];
        }
        if ($reg['estado'] !== 'recebendo') {
            return ['erro' => 'Este envio já terminou.', 'status' => 409];
        }
        $tamanho = (int) $reg['tamanho'];
        if ($dados === '' || strlen($dados) > self::PARTE
            || !$this->quarentena->acrescentar($codigo, $inicio, $dados, $tamanho)) {
            return ['erro' => 'Parte fora de ordem ou maior que o anunciado.', 'recebido' => $this->quarentena->tamanho($codigo), 'status' => 409];
        }
        $recebido = $this->quarentena->tamanho($codigo);
        if ($recebido < $tamanho) {
            return ['recebido' => $recebido, 'estado' => 'recebendo', 'status' => 200];
        }
        return $this->concluir($codigo, (string) $reg['nome_original'], $tamanho);
    }

    public function cancelar(int $usuarioId, string $codigo): bool
    {
        $reg = $this->doDono($usuarioId, $codigo);
        if (!$reg || !in_array($reg['estado'], ['recebendo', 'aprovado'], true)) {
            return false;
        }
        $this->quarentena->remover($codigo);
        return $this->arquivos->recusar($codigo, 'Cancelado por quem enviou.', false);
    }

    /** Limpeza (cron): envios abandonados saem da quarentena. */
    public function limpar(): int
    {
        $codigos = $this->arquivos->abandonados(24);
        foreach ($codigos as $c) {
            $this->quarentena->remover($c);
            $this->arquivos->recusar($c, 'Envio abandonado.', false);
        }
        return count($codigos);
    }

    private function concluir(string $codigo, string $nome, int $tamanho): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(600); // antivírus em vídeo grande leva tempo
        }
        $caminho = $this->quarentena->caminho($codigo);
        $r = $this->inspetor->inspecionar($caminho, $nome, $tamanho);
        $motivo = $r->motivo;
        if ($r->aprovado && ($motivo = $this->imagens->recodificar($caminho, $r->formato))) {
            $r = null; // imagem não recodificou
        }
        if ($r === null || !$r->aprovado) {
            $this->quarentena->remover($codigo);
            $this->arquivos->recusar($codigo, $motivo, $r?->suspeito ?? false);
            return ['estado' => 'recusado', 'motivo' => $motivo, 'status' => 422];
        }
        clearstatcache(true, $caminho);
        $this->arquivos->aprovar($codigo, $r->formato, (string) hash_file('sha256', $caminho), (int) filesize($caminho));
        return ['estado' => 'aprovado', 'formato' => $r->formato->value, 'status' => 200];
    }

    private function doDono(int $usuarioId, string $codigo): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $codigo)) {
            return null;
        }
        $reg = $this->arquivos->buscar($codigo);
        // Envio de outra pessoa ou de outro povo responde igual a inexistente (não confirma que existe)
        return $reg && (int) $reg['usuario_id'] === $usuarioId && (int) $reg['blog_id'] === get_current_blog_id() ? $reg : null;
    }
}
