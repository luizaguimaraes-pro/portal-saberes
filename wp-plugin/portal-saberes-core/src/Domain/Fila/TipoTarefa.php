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

    /** Quantas vezes tenta antes de desistir (falha temporária: antivírus fora do ar, armazenamento lento). */
    public function maxTentativas(): int
    {
        return match ($this) {
            self::Inspecionar => 4,
            self::Anexar => 5,
        };
    }

    /** Tempo máximo de uma execução; passou disso, a tarefa é tida como travada e volta para a fila. */
    public function limiteSegundos(): int
    {
        return 900; // antivírus num vídeo de 1 GB ou envio dele ao armazenamento
    }

    /** Menor número sai primeiro: quem está olhando a tela (inspeção) passa na frente. */
    public function prioridade(): int
    {
        return match ($this) {
            self::Inspecionar => 10,
            self::Anexar => 20,
        };
    }
}
