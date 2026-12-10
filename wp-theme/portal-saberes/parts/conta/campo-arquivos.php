<?php
/**
 * Zona de arquivos do envio (campo essencial "arquivos"). Os arquivos sobem em partes pela API
 * (componente "envio" do plugin) e são examinados no servidor antes de virarem "Pronto"; o formulário leva só os códigos.
 * $args: c (estado), campo (rotulo, dica).
 */
if (!defined('ABSPATH')) {
    exit;
}
$c = $args['c'];
$x = $c['extra'];
$erroArquivos = $c['erros']['arquivos'] ?? '';
$aceita = implode(',', array_map(static fn(string $e): string => '.' . $e, array_keys($x['extensoes'])));
$config = [
    'api' => $x['api'], 'nonce' => $x['apiNonce'], 'parte' => $x['parte'], 'max' => $x['maxArquivos'],
    'extensoes' => $x['extensoes'], 'limites' => $x['limites'],
];
$dica = trim(($args['campo']['dica'] ?? '') . ' Até ' . (int) $x['maxArquivos'] . ' arquivos. Cada um é examinado (formato real e antivírus) antes de entrar. Imagens perdem os dados de localização da câmera.');
?>
<div class="campo campo-arquivos<?php echo $erroArquivos !== '' ? ' com-erro' : ''; ?>" data-envio="<?php echo esc_attr(wp_json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
  <label class="soltar" for="seletor-arquivos">
    <svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M224,144v64a8,8,0,0,1-8,8H40a8,8,0,0,1-8-8V144a8,8,0,0,1,16,0v56H208V144a8,8,0,0,1,16,0ZM93.66,77.66,120,51.31V144a8,8,0,0,0,16,0V51.31l26.34,26.35a8,8,0,0,0,11.32-11.32l-40-40a8,8,0,0,0-11.32,0l-40,40A8,8,0,0,0,93.66,77.66Z"/></svg>
    <span class="soltar-texto"><strong><?php echo esc_html($args['campo']['rotulo'] ?? 'Escolher arquivos'); ?></strong> ou arraste para cá</span>
    <span class="soltar-limites">
      <?php foreach ($x['limites'] as $l) : ?><span><?php echo esc_html($l['rotulo']); ?> até <?php echo $l['mb'] >= 1024 ? esc_html(($l['mb'] / 1024) . ' GB') : esc_html($l['mb'] . ' MB'); ?></span><?php endforeach; ?>
    </span>
  </label>
  <input class="seletor" id="seletor-arquivos" type="file" multiple accept="<?php echo esc_attr($aceita); ?>" aria-describedby="dica-arquivos erro-arquivos" data-seletor>
  <p class="campo-dica" id="dica-arquivos"><?php echo esc_html($dica); ?></p>
  <ul class="fichas" data-fichas aria-live="polite">
    <?php foreach ($x['recebidos'] as $r) : ?>
    <li class="ficha pronta" data-codigo="<?php echo esc_attr($r['codigo']); ?>">
      <span class="ficha-nome"><?php echo esc_html($r['nome']); ?></span>
      <span class="ficha-estado">Pronto (<?php echo esc_html(size_format($r['tamanho'], 1)); ?>)</span>
      <span class="ficha-linha" style="--andamento:1" aria-hidden="true"></span>
      <input type="hidden" name="arquivos[]" value="<?php echo esc_attr($r['codigo']); ?>">
      <button class="ficha-tirar" type="button" data-tirar>Remover<span class="leitor"> <?php echo esc_html($r['nome']); ?></span></button>
    </li>
    <?php endforeach; ?>
  </ul>
  <noscript><p class="campo-aviso">Para anexar arquivos, ative o JavaScript do navegador.</p></noscript>
  <p class="campo-erro" id="erro-arquivos" data-erro-arquivos><?php echo esc_html($erroArquivos); ?></p>
</div>
