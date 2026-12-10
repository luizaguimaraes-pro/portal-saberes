<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Formulario;

/**
 * Tipos de campo que o painel oferece. Tipo novo = um case aqui + como o tema o desenha
 * (parts/conta/formulario.php) + como o formulario.js lê o valor, se for diferente de texto.
 */
enum TipoCampo: string
{
    case Texto      = 'texto';
    case Email      = 'email';
    case Telefone   = 'telefone';
    case Numero     = 'numero';
    case Data       = 'data';
    case TextoLongo = 'textarea';
    case Lista      = 'lista';
    case Escolha    = 'escolha';
    case Multipla   = 'multipla';
    case Aceite     = 'aceite';
    /** Só como campo essencial do envio: os arquivos sobem antes, pela API. */
    case Arquivos   = 'arquivos';

    public function rotulo(): string
    {
        return match ($this) {
            self::Texto => 'Texto curto',
            self::Email => 'E-mail',
            self::Telefone => 'Telefone',
            self::Numero => 'Número',
            self::Data => 'Data',
            self::TextoLongo => 'Texto longo',
            self::Lista => 'Lista de opções',
            self::Escolha => 'Escolha única',
            self::Multipla => 'Várias escolhas',
            self::Aceite => 'Caixa de aceite',
            self::Arquivos => 'Arquivos',
        };
    }

    public function temOpcoes(): bool
    {
        return in_array($this, [self::Lista, self::Escolha, self::Multipla], true);
    }

    /** min/max contam caracteres. */
    public function temTamanho(): bool
    {
        return in_array($this, [self::Texto, self::TextoLongo], true);
    }

    /** min/max são o menor e o maior valor. */
    public function temFaixa(): bool
    {
        return $this === self::Numero;
    }

    /** Maior tamanho que o painel pode configurar (o banco e a tela aguentam). */
    public function teto(): int
    {
        return match ($this) {
            self::Texto => 300,
            self::TextoLongo => 5000,
            self::Email => 190,
            self::Telefone => 20,
            self::Multipla => 50,
            default => 0,
        };
    }

    /** Pode ser criado no painel (os demais só existem como essenciais). */
    public function criavel(): bool
    {
        return $this !== self::Arquivos;
    }

    /** @return array<string,string> valor => rótulo, para o painel */
    public static function criaveis(): array
    {
        $saida = [];
        foreach (self::cases() as $t) {
            if ($t->criavel()) {
                $saida[$t->value] = $t->rotulo();
            }
        }
        return $saida;
    }
}
