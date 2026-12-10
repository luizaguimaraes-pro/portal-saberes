<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Arquivo\InspetorArquivo;
use PortalSaberes\Domain\Arquivo\PoliticaEnvio;
use PortalSaberes\Domain\Fila\FalhaTemporaria;
use PortalSaberes\Domain\Fila\Tarefa;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Infrastructure\ImagemSegura;
use PortalSaberes\Infrastructure\Quarentena;

/**
 * Caso de uso: receber um arquivo em partes e só aprová-lo depois da inspeção completa.
 *  iniciar()  → cota da pessoa conferida no banco, código aleatório, registro "recebendo"
 *  parte()    → cada parte na ordem, sem passar do tamanho anunciado; a última põe a inspeção na fila
 *  situacao() → o navegador acompanha a inspeção (examinando → aprovado | recusado)
 *  inspecionar() → chamada pela fila (fora da requisição): estrutura, conteúdo, antivírus e imagem
 *  cancelar() → apaga da quarentena
 * Arquivo recusado é apagado na hora; só fica o registro (com o motivo) para a curadoria.
 */
final class RecebimentoArquivos
{
    public const PARTE = 4 * 1024 * 1024;
    public const MAX_SIMULTANEOS = 10;

    public function __construct(
        private ArquivoRepository $arquivos,
        private Quarentena $quarentena,
        private InspetorArquivo $inspetor,
        private ImagemSegura $imagens,
        private PoliticaEnvio $politica,
        private FilaRepository $fila,
    ) {}

    /** @return array{codigo?:string,parte?:int,erro?:string,status:int} */
    public function iniciar(int $usuarioId, int $blogId, string $nome, int $tamanho): array
    {
        $nome = trim($nome);
        if ($motivo = InspetorArquivo::nome($nome)) {
            return ['erro' => $motivo, 'status' => 422];
        }
        $teto = $this->politica->maiorLimite();
        if ($tamanho < 1 || $tamanho > $teto) {
            return ['erro' => 'Arquivos podem ter até ' . intdiv($teto, 1024 * 1024) . ' MB.', 'status' => 422];
        }
        [$n, $bytes] = $this->arquivos->cota($usuarioId);
        if ($n >= $this->politica->arquivosDia || $bytes + $tamanho > $this->politica->bytesDia()) {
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
        // Chegou tudo: a inspeção (que leva minutos num vídeo) vai para a fila; o navegador acompanha por situacao()
        if (!$this->arquivos->examinar($codigo) || !$this->fila->enfileirar(Tarefa::inspecionar((int) $reg['blog_id'], $codigo))) {
            return ['erro' => 'Não foi possível pôr o arquivo na fila de exame. Tente de novo.', 'status' => 503];
        }
        return ['estado' => 'examinando', 'recebido' => $recebido, 'status' => 202];
    }

    /** @return array{estado?:string,formato?:string,motivo?:string,erro?:string,status:int} */
    public function situacao(int $usuarioId, string $codigo): array
    {
        $reg = $this->doDono($usuarioId, $codigo);
        if (!$reg) {
            return ['erro' => 'Envio não encontrado.', 'status' => 404];
        }
        return match ((string) $reg['estado']) {
            'aprovado' => ['estado' => 'aprovado', 'formato' => (string) $reg['formato'], 'status' => 200],
            'recusado' => ['estado' => 'recusado', 'motivo' => (string) $reg['motivo'], 'status' => 200],
            'examinando' => ['estado' => 'examinando', 'status' => 200],
            'recebendo' => ['estado' => 'recebendo', 'recebido' => $this->quarentena->tamanho($codigo), 'status' => 200],
            default => ['erro' => 'Este arquivo já foi usado.', 'status' => 409],
        };
    }

    public function cancelar(int $usuarioId, string $codigo): bool
    {
        $reg = $this->doDono($usuarioId, $codigo);
        if (!$reg || !in_array($reg['estado'], ['recebendo', 'examinando', 'aprovado'], true)) {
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

    /**
     * Inspeção completa (pela fila). Idempotente: arquivo que não está mais "examinando" (cancelado,
     * já decidido) não é tocado. Antivírus fora do ar vira FalhaTemporaria: a fila tenta de novo mais tarde.
     * @return string 'aprovado' | 'recusado' | 'ignorado'
     */
    public function inspecionar(string $codigo): string
    {
        $reg = $this->arquivos->buscar($codigo);
        if (!$reg || $reg['estado'] !== 'examinando') {
            return 'ignorado';
        }
        $caminho = $this->quarentena->caminho($codigo);
        $tamanho = (int) $reg['tamanho'];
        if ($this->quarentena->tamanho($codigo) !== $tamanho) {
            $this->arquivos->recusar($codigo, 'O arquivo não chegou inteiro. Anexe de novo.', false);
            $this->quarentena->remover($codigo);
            return 'recusado';
        }
        $r = $this->inspetor->inspecionar($caminho, (string) $reg['nome_original'], $tamanho);
        if ($r->temporario) {
            throw new FalhaTemporaria($r->motivo);
        }
        $motivo = $r->motivo;
        if ($r->aprovado && ($motivo = $this->imagens->recodificar($caminho, $r->formato))) {
            $r = null; // imagem não recodificou
        }
        if ($r === null || !$r->aprovado) {
            $this->quarentena->remover($codigo);
            $this->arquivos->recusar($codigo, $motivo, $r?->suspeito ?? false);
            return 'recusado';
        }
        clearstatcache(true, $caminho);
        return $this->arquivos->aprovar($codigo, $r->formato, (string) hash_file('sha256', $caminho), (int) filesize($caminho)) ? 'aprovado' : 'ignorado';
    }

    /** A fila desistiu de inspecionar (antivírus fora do ar por muito tempo): quem enviou vê o motivo e tenta de novo. */
    public function desistir(string $codigo, string $motivo): void
    {
        $reg = $this->arquivos->buscar($codigo);
        if ($reg && $reg['estado'] === 'examinando') {
            $this->quarentena->remover($codigo);
            $this->arquivos->recusar($codigo, $motivo !== '' ? $motivo : 'Não foi possível examinar o arquivo agora. Anexe de novo daqui a pouco.', false);
        }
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
