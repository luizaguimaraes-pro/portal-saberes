<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure\Segredos;

/**
 * wp portal segredos estado | recifrar
 * Nunca mostra valores: só de onde vem cada senha. Usado por scripts/regenerar-segredos.sh na troca de chave.
 */
final class SegredosComando
{
    public function __construct(private CofreSegredos $cofre) {}

    /**
     * Mostra de onde vem cada senha (tela, ambiente, nenhuma ou ilegível).
     * @subcommand estado
     */
    public function estado(array $args, array $opcoes): void
    {
        \WP_CLI::log('Chave de cifra: ' . ($this->cofre->disponivel() ? 'válida' : 'ausente ou inválida (' . Cifra::VARIAVEL . ')'));
        foreach (array_keys(CofreSegredos::NOMES) as $nome) {
            \WP_CLI::log(sprintf('%-11s %s', $nome, $this->cofre->origem($nome)));
        }
    }

    /**
     * Cifra de novo com PS_CHAVE_CRIPTO o que só abre com PS_CHAVE_CRIPTO_ANTIGA.
     * @subcommand recifrar
     */
    public function recifrar(array $args, array $opcoes): void
    {
        if (!$this->cofre->disponivel()) {
            \WP_CLI::error('Sem chave de cifra válida em ' . Cifra::VARIAVEL . '.');
        }
        $r = $this->cofre->recifrar();
        if ($r['ilegiveis']) {
            \WP_CLI::error('Não abrem com a chave atual nem com a antiga: ' . implode(', ', $r['ilegiveis']) . '. Defina essas senhas de novo pela tela.');
        }
        \WP_CLI::success("Senhas recifradas: {$r['recifrados']}.");
    }
}
