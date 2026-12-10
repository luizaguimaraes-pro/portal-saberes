<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/** Porta do armazenamento de arquivos. Implementação atual: S3 (MinIO, AWS S3, R2...). */
interface Armazenamento
{
    /** Envia um arquivo local. Lança \RuntimeException se falhar. */
    public function enviar(ChaveObjeto $chave, string $caminhoLocal, string $tipoMime): void;

    public function apagar(ChaveObjeto $chave): void;

    /** URL direta (só funciona para chaves em publico/). */
    public function urlPublica(ChaveObjeto $chave): string;

    /** URL temporária assinada (para restrito/); com $baixarComo, o navegador salva o arquivo com esse nome. */
    public function urlAssinada(ChaveObjeto $chave, int $segundos, ?string $baixarComo = null): string;

    /** '' se está tudo certo; senão, a mensagem do problema. */
    public function diagnosticar(): string;
}
