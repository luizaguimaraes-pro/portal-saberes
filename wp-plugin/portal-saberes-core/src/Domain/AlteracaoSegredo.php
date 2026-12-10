<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

use PortalSaberes\Domain\Formulario\Regra;

/**
 * O que fazer com uma senha enviada pela tela. O campo de senha nunca mostra o valor guardado, então:
 * "Não informar" marcado = apagar o que a tela guardou; campo vazio com senha guardada = manter;
 * campo vazio sem senha guardada = pedir a senha ou "Não informar"; campo preenchido = trocar.
 */
final class AlteracaoSegredo
{
    public const MANTER = 'manter';
    public const TROCAR = 'trocar';
    public const APAGAR = 'apagar';
    public const MAX = 512;

    private function __construct(public readonly string $acao, public readonly string $valor = '', public readonly string $erro = '') {}

    /** Regra do campo para o navegador e para o servidor: sem senha guardada, exige preencher ou "Não informar". */
    public static function regra(bool $temGuardado, string $rotulo): Regra
    {
        $regra = new Regra(max: self::MAX, padrao: '^[^\x00-\x1F\x7F]*$', msg: [
            'longo' => 'Use no máximo ' . self::MAX . ' caracteres.',
            'invalido' => 'Tire as quebras de linha e os caracteres invisíveis.',
            'recusa' => "Informe $rotulo ou marque “Não informar”.",
        ]);
        return $temGuardado ? $regra : $regra->comNaoInformar();
    }

    /** @param array<string,mixed> $entrada dados do formulário, já sem barras do WordPress */
    public static function de(array $entrada, string $campo, bool $temGuardado, string $rotulo): self
    {
        if (Regra::recusado($entrada, $campo)) {
            return new self(self::APAGAR);
        }
        $valor = is_string($entrada[$campo] ?? null) ? $entrada[$campo] : '';
        $erro = self::regra($temGuardado, $rotulo)->validar($valor);
        if ($erro !== '') {
            return new self(self::MANTER, '', $erro);
        }
        return $valor === '' ? new self(self::MANTER) : new self(self::TROCAR, $valor);
    }
}
