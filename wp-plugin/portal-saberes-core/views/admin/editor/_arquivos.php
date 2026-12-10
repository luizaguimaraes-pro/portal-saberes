<?php
/**
 * Parte: cartão Arquivos do editor. Variáveis: $anexos (list<array{id:int,titulo:string,tamanho:string,miniatura:string,
 * extensao:string,imagem:bool,capa:bool}>), $envio (null quando não há povo: arquivos novos só no painel do povo;
 * senão array{config:array,aceita:string,limites:list<array{rotulo:string,mb:int}>}), $erros.
 */
if (!defined('ABSPATH')) {
    exit;
}
$tamanho = static fn(int $mb): string => $mb >= 1024 ? ($mb / 1024) . ' GB' : $mb . ' MB';
?>
<section class="ps-cartao ps-arquivos"><h2>Arquivos</h2>
<?php if ($anexos) : ?>
  <ul class="ps-anexos">
  <?php foreach ($anexos as $a) : ?>
    <li class="ps-anexo"><?php echo $a['imagem'] ? $a['miniatura'] : '<span class="ps-anexo-tipo" aria-hidden="true">' . esc_html($a['extensao']) . '</span>'; // miniatura vem de wp_get_attachment_image ?>
      <span class="ps-anexo-nome"><span class="ps-anexo-titulo"><?php echo esc_html($a['titulo']); ?></span><small><?php echo esc_html($a['tamanho']); ?></small><small class="ps-anexo-sai">Sai do conteúdo ao salvar.</small></span>
      <?php if ($a['imagem']) : ?>
      <label class="ps-anexo-capa"><input type="radio" name="capa" value="<?php echo (int) $a['id']; ?>"<?php checked($a['capa']); ?>> Capa</label>
      <?php endif; ?>
      <label class="ps-anexo-tirar"><input type="checkbox" name="remover[]" value="<?php echo (int) $a['id']; ?>" autocomplete="off"><span class="tirar-nao">Tirar</span><span class="tirar-sim">Desfazer</span></label></li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php if ($envio === null) : ?>
  <p class="campo-dica">Arquivos novos são anexados no painel do povo.</p>
<?php else : ?>
  <div class="campo campo-arquivos<?php echo isset($erros['arquivos']) ? ' com-erro' : ''; ?>" data-envio="<?php echo esc_attr(wp_json_encode($envio['config'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
    <label class="soltar" for="seletor-arquivos"><span class="soltar-texto"><strong>Escolher arquivos</strong> ou arraste para cá</span><span class="soltar-limites"><?php foreach ($envio['limites'] as $l) : ?><span><?php echo esc_html($l['rotulo'] . ' até ' . $tamanho((int) $l['mb'])); ?></span><?php endforeach; ?></span></label>
    <input class="seletor" id="seletor-arquivos" type="file" multiple accept="<?php echo esc_attr($envio['aceita']); ?>" aria-describedby="dica-arquivos erro-arquivos" data-seletor>
    <p class="campo-dica" id="dica-arquivos">Se ainda não houver capa, a primeira imagem enviada vira a capa.</p>
    <ul class="fichas" data-fichas aria-live="polite"></ul><p class="campo-erro" id="erro-arquivos" data-erro-arquivos><?php echo esc_html($erros['arquivos'] ?? ''); ?></p>
  </div>
<?php endif; ?>
</section>
