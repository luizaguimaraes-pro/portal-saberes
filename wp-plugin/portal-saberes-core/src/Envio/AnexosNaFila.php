<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Fila\FalhaTemporaria;
use PortalSaberes\Domain\Fila\Tarefa;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Infrastructure\Quarentena;

/**
 * Caso de uso: arquivo aprovado vira anexo do conteúdo pela fila, fora da requisição de salvar.
 *  reservar()  → na requisição: marca os arquivos como "anexando" para o conteúdo e põe na fila (rápido)
 *  executar()  → no trabalhador: confere de novo a integridade, copia para a biblioteca, miniaturas, capa
 *  desistir()  → a fila esgotou as tentativas: o arquivo fica como recusado, com o motivo, e o editor avisa
 * Material enviado pelo site só avisa a curadoria (portal_saberes/envio_recebido) quando o último arquivo
 * terminou, com sucesso ou não: o e-mail nunca chega antes do material.
 */
final class AnexosNaFila
{
    public const AVISO_ENVIO = 'portal_saberes/envio_recebido';

    public function __construct(
        private ArquivoRepository $arquivos,
        private FilaRepository $fila,
        private AnexoSeguro $anexos,
        private Quarentena $quarentena,
    ) {}

    /**
     * Reserva os arquivos para o conteúdo e põe cada um na fila. Tudo ou nada: se um falhar, desfaz os outros.
     * A primeira imagem leva a marca de capa (só vira capa se o conteúdo ainda não tiver uma quando o anexo sair).
     * @param array<string,array> $registros código => registro já conferido (AnexoSeguro::conferir)
     */
    public function reservar(array $registros, int $postId, string $destino, bool $capa = true): bool
    {
        $blog = get_current_blog_id();
        $feitos = [];
        foreach ($registros as $codigo => $r) {
            $ehCapa = $capa && AnexoSeguro::ehImagem($r);
            $reservado = $this->arquivos->reservarAnexo((string) $codigo, $postId);
            if ($reservado) {
                $feitos[] = (string) $codigo; // reservado já conta: se a fila recusar, é liberado junto com os outros
            }
            if (!$reservado || !$this->fila->enfileirar(Tarefa::anexar($blog, (string) $codigo, $postId, $destino, $ehCapa))) {
                foreach ($feitos as $c) {
                    $this->arquivos->liberarAnexo($c);
                }
                return false;
            }
            $capa = $capa && !$ehCapa;
        }
        return true;
    }

    /** @return string 'anexado' | 'ignorado' | 'recusado' */
    public function executar(Tarefa $t): string
    {
        $codigo = $t->codigo();
        $postId = (int) $t->dados['post'];
        $r = $this->arquivos->buscar($codigo);
        // Já feito, desistido ou reservado para outro conteúdo: nada a fazer (a tarefa pode ter rodado duas vezes)
        if (!$r || $r['estado'] !== 'anexando' || (int) $r['post_id'] !== $postId || (int) $r['blog_id'] !== $t->blogId) {
            return 'ignorado';
        }
        $post = get_post($postId);
        if (!$post || $post->post_type === 'revision' || $post->post_status === 'trash') {
            $this->recusar($codigo, 'O conteúdo deste arquivo foi apagado antes de ele ser guardado.');
            $this->avisarSeTerminou($t);
            return 'recusado';
        }
        if (!$this->anexos->integro($r)) {
            $this->recusar($codigo, 'O arquivo mudou ou sumiu depois de aprovado e não foi guardado. Anexe de novo.');
            $this->avisarSeTerminou($t);
            return 'recusado';
        }
        // O anexo fica no nome de quem enviou (o trabalhador não tem sessão)
        $antes = get_current_user_id();
        wp_set_current_user((int) $r['usuario_id']);
        try {
            $anexo = $this->anexos->anexar($codigo, $r, $postId);
        } finally {
            wp_set_current_user($antes);
        }
        if ($anexo === 0) {
            throw new FalhaTemporaria('Não foi possível guardar o arquivo na biblioteca.');
        }
        if ($t->dados['capa'] && !has_post_thumbnail($postId) && wp_attachment_is_image($anexo)) {
            set_post_thumbnail($postId, $anexo);
        }
        $this->avisarSeTerminou($t);
        return 'anexado';
    }

    public function desistir(Tarefa $t, string $erro): void
    {
        $r = $this->arquivos->buscar($t->codigo());
        if ($r && $r['estado'] === 'anexando') {
            $this->recusar($t->codigo(), 'Não foi possível guardar este arquivo. Anexe de novo.' . ($erro !== '' ? " ($erro)" : ''));
        }
        $this->avisarSeTerminou($t);
    }

    private function recusar(string $codigo, string $motivo): void
    {
        $this->quarentena->remover($codigo);
        $this->arquivos->recusar($codigo, $motivo, false);
    }

    /** Último arquivo de um material enviado pelo site: agora sim a curadoria é avisada. */
    private function avisarSeTerminou(Tarefa $t): void
    {
        $postId = (int) $t->dados['post'];
        if ($t->dados['destino'] !== 'envio' || $this->arquivos->anexandoDoPost($t->blogId, $postId) !== []) {
            return;
        }
        // Uma vez só, mesmo que duas tarefas terminem juntas (add_post_meta com $unique)
        if (add_post_meta($postId, '_ps_envio_avisado', gmdate('c'), true)) {
            do_action(self::AVISO_ENVIO, $postId, (int) get_post_field('post_author', $postId));
        }
    }
}
