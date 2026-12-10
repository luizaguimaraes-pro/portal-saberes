<?php
/**
 * View: editor do acervo (criar e editar saber, raiz, pergunta). Quem prepara tudo é Admin\EditorConteudo::telaEditar.
 * Variáveis: $post, $enderecoNovo (rascunho recém-criado: troca o endereço para o do id, sem recarregar), $trilha, $regras (JSON das regras do navegador), $nonce, $erros, $sucesso (texto ou ''),
 * $titulo, $resumo (null quando o tipo não tem resumo), $resumoRecusado, $texto (null quando não tem editor; HTML já limpo),
 * $quadros (normal/side), $situacao, $lugar (null, 'sem-area' ou array{url,rotulo}), $rotuloPublicar, $rotuloRascunho,
 * $urlLixeira ('' quando não pode), $anexos, $envio, $taxonomias.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Apresentacao\Ajuda;
use PortalSaberes\Apresentacao\BarraEditorTexto;
use PortalSaberes\Apresentacao\NaoInformar;

/** Quadro registrado para o tipo (nossos e de outros plugins): desenha a si mesmo e salva no save_post. */
$quadro = static function (array $q) use ($post): void {
    printf('<section class="ps-cartao ps-quadro" id="%s"><h2>%s</h2><div class="ps-quadro-corpo">', esc_attr('quadro-' . $q['id']), wp_kses_post($q['title']));
    call_user_func($q['callback'], $post, $q);
    echo '</div></section>';
};
$classeCampo = static fn(string $nome, string $extra = ''): string => 'campo' . $extra . (isset($erros[$nome]) ? ' com-erro' : '');
$erro = static fn(string $nome): string => sprintf('<p class="campo-erro" id="erro-%s">%s</p>', esc_attr($nome), esc_html($erros[$nome] ?? ''));
$geral = (string) ($erros['geral'] ?? '');
?>
<?php if ($enderecoNovo !== '') : ?><script>history.replaceState(null, "", <?php echo wp_json_encode($enderecoNovo); ?>);</script><?php endif; ?>
<div class="wrap ps-editor">
<div class="ps-trilha-linha"><?php require dirname(__DIR__) . '/_trilha.php'; ?><?php echo \PortalSaberes\Apresentacao\BotaoComoFazer::html('acervo'); ?></div>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ps-editor-form form-conta" data-form-conta data-regras="<?php echo esc_attr($regras); ?>" novalidate>
  <?php wp_nonce_field($nonce, '_ps_editor'); ?>
  <?php wp_nonce_field('update-post_' . $post->ID); // alguns quadros conferem o nonce padrão do post ?>
  <input type="hidden" name="action" value="ps_editor_salvar"><input type="hidden" name="post_ID" value="<?php echo (int) $post->ID; ?>"><input type="hidden" name="post_type" value="<?php echo esc_attr($post->post_type); ?>">
  <div class="ps-editor-grade">
    <div class="ps-editor-principal">
      <?php if ($sucesso !== '') : ?>
      <div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($sucesso); ?></strong></div></div>
      <?php endif; ?>
      <?php /* Aviso geral: só o que não é de um campo. Erro de campo aparece no campo, e a página rola até o primeiro (formulario.js). */ ?>
      <div class="aviso-erro ps-alerta" id="erro-geral" role="alert" tabindex="-1"<?php echo $geral === '' ? ' hidden' : ''; ?>><?php if ($geral !== '') : ?><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($geral); ?></strong></div><?php endif; ?></div>

      <div class="<?php echo esc_attr($classeCampo('titulo')); ?>">
        <label class="leitor" for="titulo">Título</label><textarea id="titulo" name="titulo" class="ps-editor-titulo" rows="1" maxlength="200" required placeholder="Título" aria-describedby="erro-titulo"><?php echo esc_textarea($titulo); ?></textarea>
        <?php echo $erro('titulo'); ?>
      </div>

      <?php if ($resumo !== null) : /* logo abaixo do título, como linha fina */ ?>
      <div class="<?php echo esc_attr($classeCampo('resumo')); ?>">
        <div class="campo-linha"><label for="resumo">Resumo</label><?php echo NaoInformar::html('resumo', $resumoRecusado); ?></div>
        <textarea id="resumo" name="resumo" rows="2" maxlength="600" placeholder="Informe um resumo" aria-describedby="ajuda-resumo erro-resumo"><?php echo esc_textarea($resumo); ?></textarea>
        <?php echo Ajuda::html('resumo', 'Escreva uma ou duas frases contando do que se trata. Aparece nas listas do acervo e quando o link é compartilhado.',
            'Canto entoado na colheita do milho, gravado com os anciãos da aldeia em 2024.'); ?>
        <?php echo $erro('resumo'); ?>
      </div>
      <?php endif; ?>

      <?php if ($texto !== null) : ?>
      <div class="<?php echo esc_attr($classeCampo('conteudo', ' ps-editor-texto')); ?>"><span class="ps-rotulo" id="rotulo-conteudo">Texto</span>
        <div class="editor-texto" data-editor-texto>
          <div class="editor-barra" role="toolbar" aria-label="Formatação do texto" data-barra><?php echo BarraEditorTexto::html(); ?><span class="editor-contador" data-contador aria-live="polite"></span></div>
          <div class="editor-area" contenteditable="true" role="textbox" aria-multiline="true" id="texto-editor" aria-labelledby="rotulo-conteudo" aria-describedby="erro-conteudo" data-placeholder="Escreva o texto" data-area><?php echo $texto; // já limpo por SalvarConteudo ?></div>
          <textarea name="conteudo" hidden><?php echo esc_textarea($texto); ?></textarea>
        </div>
        <?php echo $erro('conteudo'); ?>
      </div>
      <?php endif; ?>

      <?php require __DIR__ . '/_arquivos.php'; ?>
      <?php array_map($quadro, $quadros['normal']); ?>
    </div>

    <aside class="ps-editor-lado">
      <section class="ps-cartao ps-situacao"><h2>Situação</h2>
        <p class="ps-situacao-atual ps-situacao-<?php echo esc_attr($post->post_status); ?>"><?php echo esc_html($situacao); ?></p>
        <?php if ($lugar === 'sem-area') : /* saber só tem lugar no site quando tem área */ ?>
        <p class="campo-dica">Escolha uma área para o saber aparecer no site.</p>
        <?php elseif (is_array($lugar)) : ?>
        <p><a class="ps-ver" href="<?php echo esc_url($lugar['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($lugar['rotulo']); ?><span class="screen-reader-text">, abre em nova aba</span></a></p>
        <?php endif; ?>
        <div class="ps-acoes">
          <button class="button button-primary" type="submit" name="acao" value="publicar" data-rotulo-enviando="Salvando…"><?php echo esc_html($rotuloPublicar); ?></button>
          <button class="button" type="submit" name="acao" value="rascunho" data-rascunho data-rotulo-enviando="Salvando…"><?php echo esc_html($rotuloRascunho); ?></button>
        </div>
        <?php if ($urlLixeira !== '') : ?>
        <p class="ps-lixeira"><a href="<?php echo esc_url($urlLixeira); ?>">Mandar para a lixeira</a></p>
        <?php endif; ?>
      </section>
      <?php array_map($quadro, $quadros['side']); ?>
      <?php require __DIR__ . '/_termos.php'; ?>
    </aside>
  </div>
</form>
</div>
