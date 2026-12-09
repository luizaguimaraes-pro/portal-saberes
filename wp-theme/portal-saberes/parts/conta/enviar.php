<?php
/**
 * Enviar material ao acervo. Os arquivos sobem em partes pela API (assets/envio.js) e são examinados
 * no servidor antes de virarem "Pronto"; o formulário leva só os códigos (arquivos[]).
 * Arquivos vêm primeiro: um vídeo grande sobe enquanto a pessoa preenche o resto.
 */
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx] = $args;
$x = $c['extra'];
$erroArquivos = $c['erros']['arquivos'] ?? '';
$aceita = implode(',', array_map(static fn(string $e): string => '.' . $e, array_keys($x['extensoes'])));
$config = [
    'api' => $x['api'], 'nonce' => $x['apiNonce'], 'parte' => $x['parte'], 'max' => $x['maxArquivos'],
    'extensoes' => $x['extensoes'], 'limites' => $x['limites'],
];
$passo = static function (int $n, string $titulo): void {
    echo '<legend class="passo"><span class="passo-numero" aria-hidden="true">' . (int) $n . '</span>' . esc_html($titulo) . '</legend>';
};
?>
<h2 id="titulo-cartao"><?php echo $tx('enviar_cartao'); ?></h2>
<?php get_template_part('parts/conta/form-abre', null, ['c' => $c]); ?>

  <fieldset class="etapa">
    <?php $passo(1, 'Os arquivos'); ?>
    <div class="campo campo-arquivos<?php echo $erroArquivos !== '' ? ' com-erro' : ''; ?>" data-envio="<?php echo esc_attr(wp_json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
      <label class="soltar" for="seletor-arquivos">
        <svg viewBox="0 0 256 256" aria-hidden="true"><path fill="currentColor" d="M224,144v64a8,8,0,0,1-8,8H40a8,8,0,0,1-8-8V144a8,8,0,0,1,16,0v56H208V144a8,8,0,0,1,16,0ZM93.66,77.66,120,51.31V144a8,8,0,0,0,16,0V51.31l26.34,26.35a8,8,0,0,0,11.32-11.32l-40-40a8,8,0,0,0-11.32,0l-40,40A8,8,0,0,0,93.66,77.66Z"/></svg>
        <span class="soltar-texto"><strong>Escolher arquivos</strong> ou arraste para cá</span>
        <span class="soltar-limites">
          <?php foreach ($x['limites'] as $l) : ?><span><?php echo esc_html($l['rotulo']); ?> até <?php echo $l['mb'] >= 1024 ? esc_html(($l['mb'] / 1024) . ' GB') : esc_html($l['mb'] . ' MB'); ?></span><?php endforeach; ?>
        </span>
      </label>
      <input class="seletor" id="seletor-arquivos" type="file" multiple accept="<?php echo esc_attr($aceita); ?>" aria-describedby="dica-arquivos erro-arquivos" data-seletor>
      <p class="campo-dica" id="dica-arquivos">Até <?php echo (int) $x['maxArquivos']; ?> arquivos. Cada um é examinado (formato real e antivírus) antes de entrar. Imagens perdem os dados de localização da câmera.</p>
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
  </fieldset>

  <fieldset class="etapa">
    <?php $passo(2, 'O material'); ?>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'titulo', 'rotulo' => 'Título', 'texto' => true, 'dica' => 'Como a comunidade chama este saber.']); ?>
    <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'descricao', 'tipo' => 'textarea', 'linhas' => 6, 'rotulo' => 'O que é', 'dica' => 'O que se vê ou se ouve, quem aparece, quando e por que foi feito.']); ?>
    <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'area', 'tipo' => 'select', 'rotulo' => 'Área do saber', 'opcoes' => $x['areas'], 'vazio' => 'Escolha a área']); ?>
  </fieldset>

  <fieldset class="etapa">
    <?php $passo(3, 'De quem é o saber'); ?>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'autoria', 'rotulo' => 'Quem guarda ou contou', 'texto' => true, 'autocomplete' => 'off', 'dica' => 'Pessoa, família ou grupo. A curadoria confirma antes de publicar.']); ?>
    <?php get_template_part('parts/conta/campo', null, ['c' => $c, 'nome' => 'local', 'rotulo' => 'Onde foi registrado', 'texto' => true]); ?>
  </fieldset>

  <fieldset class="etapa">
    <?php $passo(4, 'Quem pode ver'); ?>
    <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'nivel', 'tipo' => 'radio', 'rotulo' => 'Sugestão de acesso', 'opcoes' => $x['niveis'], 'dica' => 'É uma sugestão: o material entra como rascunho e a curadoria decide antes de publicar.']); ?>
    <?php get_template_part('parts/conta/campo-livre', null, ['c' => $c, 'nome' => 'consentimento', 'tipo' => 'checkbox', 'rotulo' => 'A comunidade e as pessoas que aparecem autorizam este envio', 'dica' => 'Inclui quem fala, canta ou aparece nas imagens. Crianças, só com autorização da família.']); ?>
  </fieldset>

  <button class="btn btn-primario btn-largo" type="submit" data-rotulo-enviando="Enviando para a curadoria…">Enviar para a curadoria</button>
</form>
<p class="conta-rodape"><?php echo $tx('enviar_rodape'); ?></p>
