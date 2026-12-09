<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/** Pedido de material em alta resolução. Aberto a qualquer pessoa; a curadoria decide. */
final class PedidoMaterial extends Formulario
{
    public const NOME = '^[\p{L}\p{M}][\p{L}\p{M}\' .\-]*$';

    public static function regras(): array
    {
        return [
            'nome' => new Regra(obrigatorio: true, min: 3, max: 120, padrao: self::NOME, msg: [
                'vazio' => 'Digite seu nome.', 'curto' => 'Digite seu nome completo.',
                'invalido' => 'Use só letras, espaço, ponto, hífen e apóstrofo.',
            ]),
            'email' => new Regra(obrigatorio: true, max: 190, email: true, msg: ['vazio' => 'Digite seu e-mail, para a curadoria responder.']),
            'instituicao' => new Regra(max: 160),
            'finalidade' => new Regra(obrigatorio: true, opcoes: array_keys(Finalidade::opcoes()), msg: ['vazio' => 'Escolha para que você quer o material.']),
            'material' => new Regra(obrigatorio: true, min: 3, max: 300, msg: [
                'vazio' => 'Diga qual material você quer.', 'curto' => 'Descreva o material com mais detalhes.',
            ]),
            'mensagem' => new Regra(obrigatorio: true, min: 20, max: 2000, msg: [
                'vazio' => 'Conte como o material será usado.', 'curto' => 'Conte um pouco mais (pelo menos 20 caracteres): onde e como o material será usado.',
            ]),
            'aceite' => new Regra(marcado: true, msg: ['vazio' => 'Para pedir, é preciso concordar com o uso respeitoso do material.']),
        ];
    }

    public function finalidade(): Finalidade
    {
        return Finalidade::from($this->valor('finalidade'));
    }
}
