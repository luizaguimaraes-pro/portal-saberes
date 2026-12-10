<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Segredos;

/**
 * Senhas da rede guardadas pela tela (Rede → Vozes do Tempo), sempre cifradas (Cifra), na opção da rede "ps_segredos".
 * O valor da tela vale primeiro; sem ele, vale a variável do ambiente (.env). Os valores nunca voltam para a tela:
 * ela só sabe de onde vem cada senha (origem).
 */
final class CofreSegredos
{
    public const OPCAO = 'ps_segredos';
    /** Segredos aceitos => variável do ambiente usada quando a tela não guardou nada. */
    public const NOMES = ['smtp_senha' => 'PS_SMTP_SENHA', 's3_chave' => 'PS_S3_CHAVE', 's3_segredo' => 'PS_S3_SEGREDO'];

    public const TELA = 'tela';
    public const AMBIENTE = 'ambiente';
    public const NENHUMA = 'nenhuma';
    /** Guardado pela tela, mas não abre com a chave atual (chave trocada sem recifrar). */
    public const ILEGIVEL = 'ilegivel';

    private static ?self $padrao = null;

    public function __construct(private ?Cifra $cifra) {}

    public static function padrao(): self
    {
        return self::$padrao ??= new self(Cifra::doAmbiente());
    }

    /** A tela pode guardar senhas (há chave de cifra válida no ambiente). */
    public function disponivel(): bool
    {
        return $this->cifra !== null;
    }

    public function valor(string $nome): string
    {
        $guardado = $this->guardados()[self::validar($nome)] ?? '';
        $tela = $guardado !== '' && $this->cifra ? $this->cifra->decifrar($guardado, $nome) : null;
        return $tela ?? trim((string) (getenv(self::NOMES[$nome]) ?: ''));
    }

    public function origem(string $nome): string
    {
        $guardado = $this->guardados()[self::validar($nome)] ?? '';
        if ($guardado !== '') {
            return $this->cifra?->decifrar($guardado, $nome) !== null ? self::TELA : self::ILEGIVEL;
        }
        return trim((string) (getenv(self::NOMES[$nome]) ?: '')) !== '' ? self::AMBIENTE : self::NENHUMA;
    }

    public function guardadoNaTela(string $nome): bool
    {
        return in_array($this->origem($nome), [self::TELA, self::ILEGIVEL], true);
    }

    public function definir(string $nome, string $valor): void
    {
        if (!$this->cifra) {
            throw new \RuntimeException('Sem chave de cifra no ambiente (' . Cifra::VARIAVEL . ').');
        }
        $this->gravar([self::validar($nome) => $this->cifra->cifrar($valor, $nome)] + $this->guardados());
    }

    public function apagar(string $nome): void
    {
        $todos = $this->guardados();
        unset($todos[self::validar($nome)]);
        $this->gravar($todos);
    }

    /**
     * Cifra de novo, com a chave atual, o que só abre com PS_CHAVE_CRIPTO_ANTIGA (troca de chave).
     * @return array{recifrados:int, ilegiveis:list<string>}
     */
    public function recifrar(): array
    {
        if (!$this->cifra) {
            throw new \RuntimeException('Sem chave de cifra no ambiente (' . Cifra::VARIAVEL . ').');
        }
        $todos = $this->guardados();
        $recifrados = 0;
        $ilegiveis = [];
        foreach ($todos as $nome => $guardado) {
            $texto = $this->cifra->decifrar($guardado, $nome);
            if ($texto === null) {
                $ilegiveis[] = $nome;
            } elseif ($this->cifra->precisaRecifrar($guardado, $nome)) {
                $todos[$nome] = $this->cifra->cifrar($texto, $nome);
                $recifrados++;
            }
        }
        if ($recifrados > 0) {
            $this->gravar($todos);
        }
        return ['recifrados' => $recifrados, 'ilegiveis' => $ilegiveis];
    }

    /** @return array<string,string> */
    private function guardados(): array
    {
        $v = get_site_option(self::OPCAO, []);
        return is_array($v) ? array_filter(array_intersect_key($v, self::NOMES), 'is_string') : [];
    }

    private function gravar(array $todos): void
    {
        $todos ? update_site_option(self::OPCAO, $todos) : delete_site_option(self::OPCAO);
    }

    private static function validar(string $nome): string
    {
        if (!isset(self::NOMES[$nome])) {
            throw new \InvalidArgumentException("Segredo desconhecido: $nome");
        }
        return $nome;
    }
}
