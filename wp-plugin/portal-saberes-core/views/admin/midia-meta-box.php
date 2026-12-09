<?php
/** View do quadro de mídia. Variáveis: $nonceAction, $nonceField, $youtube, $pdf, $tipo, $erros, $recusados. */
if (!defined('ABSPATH')) {
    exit;
}
wp_nonce_field($nonceAction, $nonceField);
$campos = [
    ['ps_youtube_url', 'Vídeo ou áudio no YouTube', 'text', $youtube, 'https://www.youtube.com/watch?v=…', '', 'url'],
    ['ps_pdf_url', 'Documento em PDF', 'url', $pdf, 'https://…/documento.pdf', '', 'url'],
    ['ps_tipo_midia', 'Formato', 'text', $tipo, 'Ex.: Livro digital', 'Aparece como etiqueta no cartão do saber.', 'text'],
];
echo '<div class="ps-campos">';
foreach ($campos as [$nome, $rotulo, $tipoCampo, $valor, $exemplo, $dica, $modo]) {
    $erro = (string) ($erros[$nome] ?? '');
    $descr = trim(($dica ? "dica-$nome " : '') . "erro-$nome");
    printf('<div class="campo%s"><div class="campo-linha"><label for="%s">%s</label>%s</div>', $erro ? ' com-erro' : '', esc_attr($nome), esc_html($rotulo),
        \PortalSaberes\Apresentacao\NaoInformar::html($nome, !empty($recusados[$nome])));
    if ($dica) {
        printf('<p class="campo-dica" id="dica-%s">%s</p>', esc_attr($nome), esc_html($dica));
    }
    printf('<input id="%1$s" name="%1$s" type="%2$s" inputmode="%3$s" value="%4$s" placeholder="%5$s" autocomplete="off" spellcheck="false" aria-describedby="%6$s"%7$s>',
        esc_attr($nome), esc_attr($tipoCampo), esc_attr($modo), esc_attr((string) $valor), esc_attr($exemplo), esc_attr($descr), $erro ? ' aria-invalid="true"' : '');
    printf('<p class="campo-erro" id="erro-%s">%s</p></div>', esc_attr($nome), esc_html($erro));
}
echo '</div>';
