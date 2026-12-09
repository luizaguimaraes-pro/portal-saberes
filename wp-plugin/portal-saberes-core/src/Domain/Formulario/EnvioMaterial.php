<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

use PortalSaberes\Domain\NivelAcesso;

/**
 * Envio de material ao acervo de um povo, por quem é desse povo.
 * Vira um saber "pendente": só aparece depois que a curadoria revisa e publica.
 * Campos e textos vêm da definição (EsqueletoEnvio); as áreas válidas são as opções do campo "area".
 * Os arquivos chegam antes (envio em partes, já inspecionados) e aqui vêm só os códigos deles.
 */
final class EnvioMaterial extends Formulario
{
    public const MAX_ARQUIVOS = 10;
    /** Código de um arquivo já recebido: 32 caracteres hexadecimais. */
    public const CODIGO = '/^[a-f0-9]{32}$/';

    /** @var list<string> */
    private array $codigos = [];

    public static function deEnvio(Definicao $definicao, array $entrada): self
    {
        $f = self::de($definicao, $entrada);
        $brutos = $entrada['arquivos'] ?? [];
        $f->codigos = is_array($brutos)
            ? array_values(array_unique(array_filter(array_map(static fn($c) => is_string($c) ? strtolower(trim($c)) : '', array_slice($brutos, 0, self::MAX_ARQUIVOS + 1)))))
            : [];
        return $f;
    }

    public function validar(): array
    {
        $erros = parent::validar();
        $invalidos = array_filter($this->codigos, static fn(string $c): bool => !preg_match(self::CODIGO, $c));
        $erros += match (true) {
            $this->codigos === [] => ['arquivos' => 'Anexe pelo menos um arquivo.'],
            count($this->codigos) > self::MAX_ARQUIVOS => ['arquivos' => 'Envie no máximo ' . self::MAX_ARQUIVOS . ' arquivos por vez.'],
            $invalidos !== [] => ['arquivos' => 'Um dos arquivos não foi reconhecido. Remova e anexe de novo.'],
            default => [],
        };
        return $erros;
    }

    /** @return list<string> */
    public function codigos(): array
    {
        return $this->codigos;
    }

    public function nivel(): NivelAcesso
    {
        return NivelAcesso::deEntrada($this->valor('nivel'), NivelAcesso::Povo);
    }
}
