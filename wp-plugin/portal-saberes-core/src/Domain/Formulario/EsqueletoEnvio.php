<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/** Envio de material ao acervo. Área e nível têm opções do sistema; arquivos sobem pela API. */
final class EsqueletoEnvio extends Esqueleto
{
    public function id(): string
    {
        return 'envio';
    }

    public function titulo(): string
    {
        return 'Envio ao acervo';
    }

    public function essenciais(): array
    {
        return [
            'arquivos' => new Trava(TipoCampo::Arquivos, obrigatorio: true),
            'titulo' => new Trava(TipoCampo::Texto, obrigatorio: true, piso: 3, teto: 140, msg: [
                'vazio' => 'Dê um título ao material.', 'curto' => 'O título precisa ter pelo menos 3 caracteres.',
            ]),
            'descricao' => new Trava(TipoCampo::TextoLongo, obrigatorio: true, piso: 20, teto: 4000, msg: [
                'vazio' => 'Conte o que é o material.', 'curto' => 'Conte um pouco mais: o que é, quem aparece, quando foi feito.',
            ]),
            'area' => new Trava(TipoCampo::Lista, obrigatorio: true, fonte: 'areas', msg: ['vazio' => 'Escolha a área do saber.', 'invalido' => 'Escolha uma das áreas da lista.']),
            'autoria' => new Trava(TipoCampo::Texto, obrigatorio: true, piso: 2, teto: 160, msg: ['vazio' => 'Diga quem guarda ou contou este saber.']),
            'local' => new Trava(TipoCampo::Texto, teto: 160),
            'nivel' => new Trava(TipoCampo::Escolha, obrigatorio: true, fonte: 'niveis', msg: ['vazio' => 'Escolha quem pode ver.']),
            'consentimento' => new Trava(TipoCampo::Aceite, obrigatorio: true, msg: [
                'vazio' => 'Para enviar, confirme que a comunidade e as pessoas que aparecem autorizam.',
            ]),
        ];
    }

    public function fabrica(): array
    {
        return ['etapas' => [
            ['titulo' => 'Os arquivos', 'campos' => [
                ['chave' => 'arquivos', 'tipo' => 'arquivos', 'rotulo' => 'Escolher arquivos', 'obrigatorio' => true],
            ]],
            ['titulo' => 'O material', 'campos' => [
                ['chave' => 'titulo', 'tipo' => 'texto', 'rotulo' => 'Título', 'dica' => 'Como a comunidade chama este saber.', 'obrigatorio' => true, 'min' => 3, 'max' => 140],
                ['chave' => 'descricao', 'tipo' => 'textarea', 'rotulo' => 'O que é', 'dica' => 'O que se vê ou se ouve, quem aparece, quando e por que foi feito.', 'obrigatorio' => true, 'min' => 20, 'max' => 4000],
                ['chave' => 'area', 'tipo' => 'lista', 'rotulo' => 'Área do saber', 'obrigatorio' => true],
            ]],
            ['titulo' => 'De quem é o saber', 'campos' => [
                ['chave' => 'autoria', 'tipo' => 'texto', 'rotulo' => 'Quem guarda ou contou', 'dica' => 'Pessoa, família ou grupo. A curadoria confirma antes de publicar.', 'obrigatorio' => true, 'min' => 2, 'max' => 160],
                ['chave' => 'local', 'tipo' => 'texto', 'rotulo' => 'Onde foi registrado', 'max' => 160],
            ]],
            ['titulo' => 'Quem pode ver', 'campos' => [
                ['chave' => 'nivel', 'tipo' => 'escolha', 'rotulo' => 'Sugestão de acesso', 'dica' => 'É uma sugestão: o material entra como rascunho e a curadoria decide antes de publicar.', 'obrigatorio' => true],
                ['chave' => 'consentimento', 'tipo' => 'aceite', 'rotulo' => 'A comunidade e as pessoas que aparecem autorizam este envio', 'dica' => 'Inclui quem fala, canta ou aparece nas imagens. Crianças, só com autorização da família.', 'obrigatorio' => true],
            ]],
        ]];
    }
}
