<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/** Pedido de material em alta resolução. Travas iguais aos CHECK da tabela ps_pedidos. */
final class EsqueletoPedido extends Esqueleto
{
    public const NOME = '^[\p{L}\p{M}][\p{L}\p{M}\' .\-]*$';

    public function id(): string
    {
        return 'pedido';
    }

    public function titulo(): string
    {
        return 'Pedido de material';
    }

    public function essenciais(): array
    {
        return [
            'nome' => new Trava(TipoCampo::Texto, obrigatorio: true, piso: 3, teto: 120, padrao: self::NOME, msg: [
                'vazio' => 'Digite seu nome.', 'curto' => 'Digite seu nome completo.',
                'invalido' => 'Use só letras, espaço, ponto, hífen e apóstrofo.',
            ]),
            'email' => new Trava(TipoCampo::Email, obrigatorio: true, msg: ['vazio' => 'Digite seu e-mail, para a curadoria responder.']),
            'instituicao' => new Trava(TipoCampo::Texto, teto: 160),
            'material' => new Trava(TipoCampo::Texto, obrigatorio: true, piso: 3, teto: 300, msg: [
                'vazio' => 'Diga qual material você quer.', 'curto' => 'Descreva o material com mais detalhes.',
            ]),
            'finalidade' => new Trava(TipoCampo::Lista, obrigatorio: true, msg: ['vazio' => 'Escolha para que você quer o material.']),
            'mensagem' => new Trava(TipoCampo::TextoLongo, obrigatorio: true, piso: 20, teto: 2000, msg: [
                'vazio' => 'Conte como o material será usado.', 'curto' => 'Conte um pouco mais: onde e como o material será usado.',
            ]),
            'aceite' => new Trava(TipoCampo::Aceite, obrigatorio: true, msg: ['vazio' => 'Para pedir, é preciso concordar com o uso respeitoso do material.']),
        ];
    }

    public function fabrica(): array
    {
        $finalidades = [];
        foreach (Finalidade::opcoes() as $v => $r) {
            $finalidades[] = ['valor' => $v, 'rotulo' => $r];
        }
        return ['etapas' => [
            ['titulo' => 'Quem pede', 'campos' => [
                ['chave' => 'nome', 'tipo' => 'texto', 'rotulo' => 'Seu nome', 'obrigatorio' => true, 'min' => 3, 'max' => 120],
                ['chave' => 'email', 'tipo' => 'email', 'rotulo' => 'E-mail para a resposta', 'obrigatorio' => true],
                ['chave' => 'instituicao', 'tipo' => 'texto', 'rotulo' => 'Escola, universidade ou organização', 'max' => 160],
            ]],
            ['titulo' => 'O que você precisa', 'campos' => [
                ['chave' => 'material', 'tipo' => 'texto', 'rotulo' => 'Material', 'dica' => 'O título que aparece no acervo, ou uma descrição.', 'obrigatorio' => true, 'min' => 3, 'max' => 300],
                ['chave' => 'finalidade', 'tipo' => 'lista', 'rotulo' => 'Para que vai usar', 'obrigatorio' => true, 'opcoes' => $finalidades],
                ['chave' => 'mensagem', 'tipo' => 'textarea', 'rotulo' => 'Conte como vai usar', 'dica' => 'Onde vai aparecer, para quem e por quanto tempo. Isso ajuda a comunidade a decidir.', 'obrigatorio' => true, 'min' => 20, 'max' => 2000],
                ['chave' => 'aceite', 'tipo' => 'aceite', 'rotulo' => 'Vou citar o povo e quem guarda o saber, e usar o material só para o que descrevi', 'dica' => 'O material continua sendo da comunidade.', 'obrigatorio' => true],
            ]],
        ]];
    }
}
