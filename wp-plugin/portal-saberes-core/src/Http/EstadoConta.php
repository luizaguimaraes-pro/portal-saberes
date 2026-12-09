<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

/**
 * Estado das telas de conta nesta requisição (qual tela, erros, valores digitados).
 * Preenchido pelos controllers, lido pelo tema via Portal::conta(). Nunca guarda senha.
 */
final class EstadoConta
{
    public const ENTRAR        = 'entrar';
    public const SEM_ACESSO    = 'sem-acesso';
    public const FORA_DO_POVO  = 'fora-do-povo';
    public const SAIR          = 'sair';
    public const SAIU          = 'saiu';
    public const SAIU_TODOS    = 'saiu-todos';
    public const RECUPERAR     = 'recuperar';
    public const ENVIADO       = 'enviado';
    public const NOVA          = 'nova-senha';
    public const NOVA_OK       = 'nova-senha-ok';
    public const LINK_INVALIDO = 'link-invalido';
    public const ENVIAR        = 'enviar';
    public const ENVIADO_MATERIAL = 'material-enviado';
    public const ENVIO_SEM_POVO = 'envio-sem-povo';
    public const PEDIR         = 'pedir';
    public const PEDIDO_OK     = 'pedido-enviado';

    public bool $ativo = false;
    public string $tela = self::ENTRAR;
    /** @var array<string,string> campo => mensagem */
    public array $erros = [];
    public string $geral = '';
    /** @var array<string,string> campo => valor a repor no formulário */
    public array $valores = [];
    public bool $lembrar = false;
    public string $destino = '';
    public string $acao = '';
    public string $nonceAcao = '';
    public array $regras = [];
    /** Login da conta em recuperação (campo oculto, ajuda gerenciadores de senha). */
    public string $usuario = '';
    /** @var list<array{nome:string,url:string}> povos de quem entrou, quando está fora deste */
    public array $povos = [];
    /** Dados próprios de cada tela (opções de campos, limites de arquivo, endereços da API...). */
    public array $extra = [];
}
