<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Fila;

/** Trabalhos pesados que saem da requisição e vão para a fila. Sem WordPress. */
enum TipoTarefa: string
{
    /** Arquivo terminou de subir: estrutura, conteúdo, antivírus e recodificação de imagem. */
    case Inspecionar = 'inspecionar';
    /** Arquivo aprovado vira anexo do saber: cópia para a biblioteca, miniaturas e armazenamento. */
    case Anexar = 'anexar';
    /**
     * Anexo de imagem ou vídeo ganha o original limpo (sem metadados, sem perder qualidade) e as versões
     * para a web. Pesado e lendo arquivo de terceiros: só o trabalhador isolado de mídia pega (serviço "midia").
     */
    case Midia = 'midia';

    /** Tipos que o trabalhador comum (serviço "fila" e WP-Cron) pega: todos menos mídia. */
    public static function comuns(): array
    {
        return array_values(array_filter(self::cases(), static fn(self $t): bool => $t !== self::Midia));
    }

    /** Quantas vezes tenta antes de desistir (falha temporária: antivírus fora do ar, armazenamento lento). */
    public function maxTentativas(): int
    {
        return match ($this) {
            self::Inspecionar => 4,
            self::Anexar => 5,
            self::Midia => 4,
        };
    }

    /** Tempo máximo de uma execução; passou disso, a tarefa é tida como travada e volta para a fila. */
    public function limiteSegundos(): int
    {
        // Mídia: o processador dá sinal de vida a cada 30 s durante a conversão (FilaRepository::renovar);
        // 10 min sem sinal = processo morto. Os outros: antivírus num vídeo de 1 GB ou envio ao armazenamento.
        return $this === self::Midia ? 600 : 900;
    }

    /** Nome da etapa para quem acompanha o processamento (alerta do painel). */
    public function etapa(): string
    {
        return match ($this) {
            self::Inspecionar => 'Verificação de segurança',
            self::Anexar => 'Registro no acervo',
            self::Midia => 'Otimização de mídia',
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Inspecionar => 'Análise antivírus e validação da estrutura do arquivo',
            self::Anexar => 'Transferência para a biblioteca de mídia do acervo',
            self::Midia => 'Remoção de metadados e geração das versões de exibição',
        };
    }

    /** Menor número sai primeiro: quem está olhando a tela (inspeção) passa na frente. */
    public function prioridade(): int
    {
        return match ($this) {
            self::Inspecionar => 10,
            self::Anexar => 20,
            self::Midia => 30,
        };
    }
}
