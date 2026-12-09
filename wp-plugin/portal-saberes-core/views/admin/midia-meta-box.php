<?php
/** View do quadro de mídia. Variáveis: $nonceAction, $nonceField, $youtube, $pdf, $tipo, $erros, $recusados. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Apresentacao\{Ajuda, NaoInformar};

wp_nonce_field($nonceAction, $nonceField);
// nome, rótulo, tipo, valor, placeholder, ajuda, exemplo, inputmode
$campos = [
    ['ps_youtube_url', 'Vídeo ou áudio no YouTube', 'text', $youtube, 'Informe o link do vídeo ou áudio',
        'Cole o endereço de um vídeo ou áudio publicado no YouTube. Ele passa a tocar direto no cartão do saber.', 'https://youtu.be/abc123XYZ_0', 'url'],
    ['ps_pdf_url', 'Documento em PDF', 'url', $pdf, 'Informe o link do documento',
        'Cole o endereço de um arquivo em PDF, como um livro, uma pesquisa ou uma cartilha. O cartão ganha o botão “Abrir PDF”.', 'https://www.exemplo.org/cartilha-da-lingua.pdf', 'url'],
    ['ps_tipo_midia', 'Formato', 'text', $tipo, 'Informe o formato',
        'Diga em poucas palavras que tipo de material é este. Aparece como etiqueta no cartão do saber.', 'Livro digital, Gravação de canto ou Pesquisa acadêmica', 'text'],
];
echo '<div class="ps-campos">';
foreach ($campos as [$nome, $rotulo, $tipoCampo, $valor, $exemplo, $ajuda, $modelo, $modo]) {
    $erro = (string) ($erros[$nome] ?? '');
    printf('<div class="campo%s"><div class="campo-linha"><label for="%s">%s</label>%s</div>', $erro ? ' com-erro' : '', esc_attr($nome), esc_html($rotulo),
        NaoInformar::html($nome, !empty($recusados[$nome])));
    printf('<input id="%1$s" name="%1$s" type="%2$s" inputmode="%3$s" value="%4$s" placeholder="%5$s" autocomplete="off"%6$s aria-describedby="%7$s"%8$s>',
        esc_attr($nome), esc_attr($tipoCampo), esc_attr($modo), esc_attr((string) $valor), esc_attr($exemplo),
        $modo === 'url' ? ' spellcheck="false" autocapitalize="none"' : '', esc_attr(Ajuda::id($nome) . " erro-$nome"), $erro ? ' aria-invalid="true"' : '');
    echo Ajuda::html($nome, $ajuda, $modelo);
    printf('<p class="campo-erro" id="erro-%s">%s</p></div>', esc_attr($nome), esc_html($erro));
}
echo '</div>';
