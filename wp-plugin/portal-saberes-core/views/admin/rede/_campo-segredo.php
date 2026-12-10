<?php
/**
 * Campo de senha guardada no cofre (cifrada). Nunca mostra o valor: só de onde ele vem.
 * Variáveis: $campos (CampoPainel), $cofre (CofreSegredos), $nome, $rotulo, $ajuda, $placeholder, $placeholderNovo.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\AlteracaoSegredo;
use PortalSaberes\Infrastructure\Segredos\CofreSegredos;

if (!$cofre->disponivel()) {
    $temNoAmbiente = $cofre->origem($nome) === CofreSegredos::AMBIENTE;
    printf('<div class="campo"><p class="ps-rotulo-fixo">%s</p><p class="ps-situacao-senha %s">%s</p></div>', esc_html($rotulo), $temNoAmbiente ? 'tem' : 'falta', esc_html(
        ($temNoAmbiente ? 'Hoje vale o valor do arquivo de ambiente do servidor.' : 'Ainda sem valor.')
        . ' Para guardar pela tela, o servidor precisa de uma chave de cifra: quem cuida do servidor resolve rodando o script de regenerar segredos.'));
    return;
}
$origem = $cofre->origem($nome);
$situacao = [
    CofreSegredos::TELA => 'Já existe um valor guardado com cifra. Deixe em branco para manter, ou marque “Não informar” para apagar.',
    CofreSegredos::AMBIENTE => 'Hoje vale o valor do arquivo de ambiente do servidor. Preencha para usar outro.',
    CofreSegredos::ILEGIVEL => 'O valor guardado não abre com a chave atual do servidor. Informe de novo.',
    CofreSegredos::NENHUMA => 'O valor fica guardado com cifra e nunca aparece de novo nesta tela.',
][$origem];
$guardado = in_array($origem, [CofreSegredos::TELA, CofreSegredos::ILEGIVEL], true);
$campos->campo($nome, $rotulo, $campos->senha($nome, $guardado ? $placeholderNovo : $placeholder, AlteracaoSegredo::MAX), $ajuda . ' ' . $situacao, '', true, 'ps-medio');
