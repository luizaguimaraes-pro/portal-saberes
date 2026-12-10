<?php
/** Contato público da curadoria no rodapé (Configurações → Povo deste site). Args: texto (chamada já escapada). Sem e-mail, nada sai. */
if (!defined('ABSPATH')) {
    exit;
}
$email = PortalSaberes\Portal::contato();
if ($email === '' || !is_email($email)) {
    return;
}
?>
<p class="rodape-contato"><?php echo $args['texto'] ?? ''; ?> <a href="<?php echo esc_url('mailto:' . antispambot($email)); ?>"><?php echo esc_html(antispambot($email)); ?></a></p>
