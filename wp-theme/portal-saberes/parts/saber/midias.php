<?php
/**
 * Mídias de um saber no card: a primeira em destaque e as outras numa faixa; cada uma abre o visor
 * do portal (assets/js/visor.js no plugin). $args: midias (MidiasDoConteudo::listar), titulo, thumb.
 */
if (!defined('ABSPATH')) {
    exit;
}
$midias = (array) ($args['midias'] ?? []);
$titulo = (string) ($args['titulo'] ?? '');
$total = count($midias);
$NA_FAIXA = 4; // depois disso, "+N"
$botao = static function (array $m, string $classe, string $rotulo, string $dentro, bool $oculto = false): void {
    printf(
        '<button type="button" class="%s" data-abrir data-id="%d" data-url="%s" data-tipo="%s" data-titulo="%s" data-extensao="%s" data-tamanho="%s" data-miniatura="%s" data-download="%s" data-capa="%s" aria-label="%s"%s>%s</button>',
        esc_attr($classe), (int) $m['id'], esc_url($m['url']), esc_attr($m['tipo']), esc_attr($m['titulo']), esc_attr($m['extensao']),
        esc_attr($m['tamanho']), esc_url($m['miniatura']), esc_url($m['download']), esc_url($m['capa']), esc_attr($rotulo), $oculto ? ' hidden' : '', $dentro // $dentro já vem escapado
    );
};
$previa = static function (array $m, bool $grande): string {
    if ($m['tipo'] === 'imagem') {
        return '<img src="' . esc_url($m['miniatura'] ?: $m['url']) . '" alt="" loading="lazy" decoding="async">';
    }
    if ($m['tipo'] === 'video' && $m['capa']) {
        return '<img src="' . esc_url($m['capa']) . '" alt="" loading="lazy" decoding="async">'; // quadro do vídeo (versão "capa")
    }
    return '<span class="midia-tipo">' . esc_html($m['extensao']) . '</span>';
};
$tocar = '<span class="midia-play" aria-hidden="true"></span>';
$primeira = $midias[0];
?>
<div class="publicado-midias">
  <?php $botao($primeira, 'publicado-foto midia-' . $primeira['tipo'], sprintf('Abrir %s de %s', $total > 1 ? 'as mídias' : 'a mídia', $titulo), $previa($primeira, true) . ($primeira['tipo'] === 'video' ? $tocar : '') . ($total > 1 ? '<span class="midia-conta">' . esc_html(sprintf('%d mídias', $total)) . '</span>' : '')); ?>
  <?php if ($total > 1) : ?>
  <div class="midia-faixa">
    <?php foreach (array_slice($midias, 1) as $k => $m) :
        $resto = $total - 1 - $NA_FAIXA;
        $ultimaVisivel = $k === $NA_FAIXA - 1 && $resto > 0;
        $dentro = $previa($m, false) . ($m['tipo'] === 'video' ? $tocar : '') . ($ultimaVisivel ? '<span class="midia-mais">+' . (int) ($resto + 1) . '</span>' : '');
        $botao($m, 'midia-mini midia-' . $m['tipo'], $ultimaVisivel ? sprintf('Ver mais %d mídias', $resto + 1) : sprintf('Abrir %s', $m['titulo']), $dentro, $k >= $NA_FAIXA);
    endforeach; ?>
  </div>
  <?php endif; ?>
</div>
