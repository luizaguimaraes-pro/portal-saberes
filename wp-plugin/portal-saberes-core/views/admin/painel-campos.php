<?php
/** View: formulário do painel. Variáveis: $dados, $ponto, $nonce, $max. */
if (!defined('ABSPATH')) {
    exit;
}
wp_nonce_field($nonce, $nonce);
$modos = ['area' => 'Foto da área do link', 'retrato' => 'Retrato desenhado', 'propria' => 'Imagem própria'];
?>
<style>
  .ps-painel p { margin: 0 0 16px; }
  .ps-painel label > strong { display: block; margin-bottom: 4px; }
  .ps-painel input[type=text], .ps-painel input[type=url], .ps-painel textarea { width: 100%; }
  .ps-itens { width: 100%; border-collapse: collapse; }
  .ps-itens th { text-align: left; padding: 6px 8px; border-bottom: 1px solid #c3c4c7; }
  .ps-itens td { padding: 6px 8px; vertical-align: top; border-bottom: 1px solid #f0f0f1; }
  .ps-itens .ps-img { display: flex; gap: 6px; }
  .ps-ajuda { color: #646970; font-size: 12px; }
</style>
<div class="ps-painel">
  <p class="ps-ajuda">Ponto na pintura: <strong><?php echo esc_html($ponto); ?></strong>. O título acima é o título do painel.</p>
  <p><label><strong>Subtítulo</strong>
    <input type="text" name="ps_subtitulo" value="<?php echo esc_attr($dados['subtitulo']); ?>"></label></p>
  <p><label><strong>Texto</strong>
    <textarea name="ps_texto" rows="4"><?php echo esc_textarea($dados['texto']); ?></textarea></label></p>
  <p><label><strong>Chamada acima das imagens</strong>
    <input type="text" name="ps_chamada" value="<?php echo esc_attr($dados['chamada']); ?>"></label></p>

  <strong>Itens: até <?php echo (int) $max; ?>. Deixe o nome vazio para remover</strong>
  <table class="ps-itens">
    <thead><tr><th style="width:4%">#</th><th style="width:24%">Nome</th><th style="width:24%">Link</th><th style="width:18%">Imagem</th><th>Link da imagem própria</th></tr></thead>
    <tbody>
    <?php for ($i = 0; $i < $max; $i++) :
        $it = $dados['itens'][$i] ?? ['nome' => '', 'link' => '', 'modo' => 'area', 'imagem' => ''];
        $base = 'ps_itens[' . $i . ']'; ?>
      <tr>
        <td><?php echo (int) $i + 1; ?></td>
        <td><input type="text" name="<?php echo esc_attr($base); ?>[nome]" value="<?php echo esc_attr($it['nome']); ?>" aria-label="Nome do item <?php echo (int) $i + 1; ?>"></td>
        <td><input type="text" name="<?php echo esc_attr($base); ?>[link]" value="<?php echo esc_attr($it['link']); ?>" placeholder="saberes/arte/" aria-label="Link do item <?php echo (int) $i + 1; ?>"></td>
        <td><select name="<?php echo esc_attr($base); ?>[modo]" aria-label="Tipo de imagem do item <?php echo (int) $i + 1; ?>">
          <?php foreach ($modos as $valor => $rotulo) : ?>
            <option value="<?php echo esc_attr($valor); ?>" <?php selected($it['modo'], $valor); ?>><?php echo esc_html($rotulo); ?></option>
          <?php endforeach; ?>
        </select></td>
        <td><span class="ps-img">
          <input type="url" id="ps-img-<?php echo (int) $i; ?>" name="<?php echo esc_attr($base); ?>[imagem]" value="<?php echo esc_attr($it['imagem']); ?>" aria-label="Link da imagem do item <?php echo (int) $i + 1; ?>">
          <button type="button" class="button" data-ps-escolher="ps-img-<?php echo (int) $i; ?>">Escolher</button>
        </span></td>
      </tr>
    <?php endfor; ?>
    </tbody>
  </table>
  <p class="ps-ajuda">Links internos podem ser curtos (ex.: <code>saberes/comida/</code>). "Foto da área do link" usa a capa da área configurada em Saberes → Áreas de Saberes.</p>
</div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-ps-escolher]');
  if (!b || !window.wp || !wp.media) return;
  var alvo = document.getElementById(b.dataset.psEscolher);
  var f = wp.media({ title: 'Imagem do item', library: { type: 'image' }, multiple: false });
  f.on('select', function () {
    alvo.value = f.state().get('selection').first().toJSON().url;
    var modo = alvo.closest('tr').querySelector('select');
    if (modo) modo.value = 'propria';
  });
  f.open();
});
</script>
