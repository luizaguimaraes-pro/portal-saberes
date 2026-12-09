<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

use PortalSaberes\Domain\NivelAcesso;

/**
 * Envio de material ao acervo de um povo, por quem é desse povo.
 * Vira um saber "pendente": só aparece depois que a curadoria revisa e publica.
 * Os arquivos chegam antes (envio em partes, já inspecionados) e aqui vêm só os códigos deles.
 */
final class EnvioMaterial extends Formulario
{
    public const MAX_ARQUIVOS = 10;
    /** Código de um arquivo já recebido: 32 caracteres hexadecimais. */
    public const CODIGO = '/^[a-f0-9]{32}$/';

    /** @var list<string> */
    private array $codigos = [];
    /** @var list<string> áreas existentes no povo */
    private array $areas = [];

    public static function regras(): array
    {
        return [
            'titulo' => new Regra(obrigatorio: true, min: 3, max: 140, msg: [
                'vazio' => 'Dê um título ao material.', 'curto' => 'O título precisa ter pelo menos 3 caracteres.',
            ]),
            'descricao' => new Regra(obrigatorio: true, min: 20, max: 4000, msg: [
                'vazio' => 'Conte o que é o material.', 'curto' => 'Conte um pouco mais (pelo menos 20 caracteres): o que é, quem aparece, quando foi feito.',
            ]),
            'area' => new Regra(obrigatorio: true, msg: ['vazio' => 'Escolha a área do saber.', 'invalido' => 'Escolha uma das áreas da lista.']),
            'autoria' => new Regra(obrigatorio: true, min: 2, max: 160, msg: [
                'vazio' => 'Diga quem guarda ou contou este saber.',
            ]),
            'local' => new Regra(max: 160),
            'nivel' => new Regra(obrigatorio: true, opcoes: array_map(static fn(NivelAcesso $n) => $n->value, NivelAcesso::cases()), msg: [
                'vazio' => 'Escolha quem pode ver.',
            ]),
            'consentimento' => new Regra(marcado: true, msg: [
                'vazio' => 'Para enviar, confirme que a comunidade e as pessoas que aparecem autorizam.',
            ]),
        ];
    }

    /** @param list<string> $areas slugs das áreas do povo (opções válidas para o campo "area") */
    public static function deEnvio(array $entrada, array $areas): self
    {
        $f = self::de($entrada);
        $f->areas = $areas;
        $brutos = $entrada['arquivos'] ?? [];
        $f->codigos = is_array($brutos)
            ? array_values(array_unique(array_filter(array_map(static fn($c) => is_string($c) ? strtolower(trim($c)) : '', $brutos))))
            : [];
        return $f;
    }

    public function validar(): array
    {
        $erros = parent::validar();
        if (!isset($erros['area']) && !in_array($this->valor('area'), $this->areas, true)) {
            $erros['area'] = 'Escolha uma das áreas da lista.';
        }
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
