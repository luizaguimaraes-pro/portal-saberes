<?php
/** View do meta box de mídia. Variáveis: $nonceAction, $nonceField, $youtube, $pdf, $tipo. */
if (!defined('ABSPATH')) {
    exit;
}
wp_nonce_field($nonceAction, $nonceField);
?>
<p><label><strong>Link ou ID do YouTube (vídeo ou som):</strong><br>
  <input type="text" name="ps_youtube_url" value="<?php echo esc_attr($youtube); ?>" style="width:100%" placeholder="https://www.youtube.com/watch?v=... ou ID de 11 caracteres"></label></p>
<p><label><strong>Link do PDF / Documento (Biblioteca):</strong><br>
  <input type="url" name="ps_pdf_url" value="<?php echo esc_attr($pdf); ?>" style="width:100%" placeholder="https://.../arquivo.pdf"></label></p>
<p><label><strong>Etiqueta de formato:</strong><br>
  <input type="text" name="ps_tipo_midia" value="<?php echo esc_attr($tipo); ?>" style="width:100%" placeholder="Ex.: Áudio e vídeo, Livro digital, Pesquisa, Fotografia"></label></p>
