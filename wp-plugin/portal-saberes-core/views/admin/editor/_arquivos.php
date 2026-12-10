<?php
/**
 * Parte: cartão Arquivos do editor. Variáveis: $anexos (list<array{id:int,titulo:string,tamanho:string,miniatura:string,
 * extensao:string,imagem:bool,capa:bool}>), $envio (null quando não há povo: arquivos novos só no painel do povo;
 * senão array{config:array,aceita:string,limites:list<array{rotulo:string,mb:int}>}), $erros,
 * $processando (arquivos ainda na fila do anexo), $linksAnexos (links novos para o visor: os assinados vencem), $falhas (não viraram anexo) e $situacaoAnexos (URL que o
 * assets/admin/anexos-fila.js consulta para avisar quando os arquivos ficam prontos).
 */
if (!defined('ABSPATH')) {
    exit;
}
$tamanho = static fn(int $mb): string => $mb >= 1024 ? ($mb / 1024) . ' GB' : $mb . ' MB';
?>
<section class="ps-cartao ps-arquivos"><h2>Arquivos</h2>
<?php if ($falhas) : ?>
  <div class="ps-alerta" role="alert"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html(_n('Um arquivo não pôde ser guardado', 'Alguns arquivos não puderam ser guardados', count($falhas), 'portal-saberes-core')); ?></strong>
    <ul class="alerta-lista"><?php foreach ($falhas as $f) : ?><li><strong><?php echo esc_html($f['nome_original']); ?>:</strong> <?php echo esc_html($f['motivo']); ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>
<?php if ($processando) : ?>
  <div class="ps-processando" data-anexos-fila="<?php echo esc_url($situacaoAnexos); ?>">
    <ul class="ps-anexos">
    <?php foreach ($processando as $p) : ?>
      <li class="ps-anexo ps-anexo-fila" data-codigo="<?php echo esc_attr($p['codigo']); ?>"><span class="ps-anexo-tipo" aria-hidden="true"><span class="ps-girando"></span></span>
        <span class="ps-anexo-nome"><span class="ps-anexo-titulo"><?php echo esc_html($p['nome_original']); ?></span>
          <small data-anexo-estado><?php esc_html_e('Guardando na biblioteca…', 'portal-saberes-core'); ?></small></span></li>
    <?php endforeach; ?>
    </ul>
    <p class="campo-dica" data-anexos-aviso aria-live="polite"><?php esc_html_e('Os arquivos ficam prontos em instantes. Você pode continuar editando.', 'portal-saberes-core'); ?></p>
  </div>
<?php endif; ?>
<?php if ($anexos) : ?>
  <ul class="ps-anexos ps-biblioteca" data-biblioteca data-links="<?php echo esc_url($linksAnexos ?? ''); ?>">
  <?php foreach ($anexos as $a) : ?>
    <li class="ps-anexo ps-anexo-<?php echo esc_attr($a['tipo']); ?>">
      <button type="button" class="ps-anexo-abrir" data-abrir data-id="<?php echo (int) $a['id']; ?>" data-url="<?php echo esc_url($a['url']); ?>" data-tipo="<?php echo esc_attr($a['tipo']); ?>" data-titulo="<?php echo esc_attr($a['titulo']); ?>" data-extensao="<?php echo esc_attr($a['extensao']); ?>" data-tamanho="<?php echo esc_attr($a['tamanho']); ?>" data-download="<?php echo esc_url($a['download']); ?>" data-capa="<?php echo esc_url($a['capa']); ?>" data-miniatura="<?php echo esc_url($a['miniatura']); ?>" aria-label="<?php echo esc_attr(sprintf('Abrir %s', $a['titulo'])); ?>">
        <?php if ($a['imagem'] && $a['miniaturaHtml']) : echo $a['miniaturaHtml']; // de wp_get_attachment_image
        elseif ($a['tipo'] === 'video' && $a['capa']) : ?><img src="<?php echo esc_url($a['capa']); ?>" alt="" loading="lazy"><span class="ps-anexo-play" aria-hidden="true"></span>
        <?php else : ?><span class="ps-anexo-tipo" aria-hidden="true"><?php echo esc_html($a['extensao']); ?></span><?php endif; ?>
      </button>
      <span class="ps-anexo-nome"><span class="ps-anexo-titulo" title="<?php echo esc_attr($a['titulo']); ?>"><?php echo esc_html($a['titulo']); ?></span><small><?php echo esc_html(trim($a['extensao'] . ' · ' . $a['tamanho'], ' ·') . ($a['pronta'] ? '' : ' · preparando versões…')); ?></small><small class="ps-anexo-sai">Sai do conteúdo ao salvar.</small></span>
      <span class="ps-anexo-acoes">
      <?php if ($a['imagem']) : ?>
      <label class="ps-anexo-capa"><input type="radio" name="capa" value="<?php echo (int) $a['id']; ?>"<?php checked($a['capaDoConteudo']); ?>> Capa</label>
      <?php endif; ?>
      <label class="ps-anexo-tirar"><input type="checkbox" name="remover[]" value="<?php echo (int) $a['id']; ?>" autocomplete="off"><span class="tirar-nao">Tirar</span><span class="tirar-sim">Desfazer</span></label></span></li>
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
