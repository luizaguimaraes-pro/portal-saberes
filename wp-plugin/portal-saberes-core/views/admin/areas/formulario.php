<?php
/**
 * View: criar ou editar uma área do acervo (duas colunas: dados | salvar e cartão). Quem prepara é Admin\AreasDoAcervo.
 * Variáveis: $trilha, $c (Apresentacao\CampoPainel), $editando (bool), $id, $nonce, $regras (JSON), $sucesso (texto ou ''),
 * $pais (list<\WP_Term> áreas que podem ser a mãe), $urlVer, $urlExcluir, $urlCancelar ('' quando não se aplica),
 * $urlCapa, $envio (null fora de um povo; senão array{config:array,aceita:string,mb:int}).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Apresentacao\Ajuda;
use PortalSaberes\Apresentacao\NaoInformar;

$erroCapa = $c->erro('capa');
?>
<div class="wrap ps-editor ps-area">
<?php require dirname(__DIR__) . '/_trilha.php'; ?>
<?php if ($sucesso !== '') : ?>
<div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($sucesso); ?></strong></div></div>
<?php endif; ?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ps-area-form ps-form-cartoes form-conta ps-area-editar" data-form-conta data-regras="<?php echo esc_attr($regras); ?>" novalidate>
  <?php wp_nonce_field($nonce, '_ps_area'); ?>
  <input type="hidden" name="action" value="ps_area_salvar"><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
  <?php echo $c->avisoGeral(); ?>
  <div class="ps-editor-grade">
    <div class="ps-editor-principal">
      <section class="ps-cartao ps-area-dados"><h2>Dados da área</h2>
      <?php
      $c->campo('nome', 'Nome', sprintf('<input type="text"%s value="%s" maxlength="60" required autocomplete="off" placeholder="Informe o nome da área">', $c->attrs('nome'), esc_attr($c->val('nome'))),
          'Como a área aparece no site: no cartão da página inicial, no título da página da área e nos filtros do acervo.', 'Cantos e danças', false, 'ps-medio');
      $c->campo('endereco', 'Endereço da página', sprintf('<div class="ps-endereco"><span aria-hidden="true">/saberes/</span><input type="text"%s value="%s" maxlength="60" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o endereço"></div>', $c->attrs('endereco'), esc_attr($c->val('endereco'))),
          'Parte final do link da página da área. Se não informar, ele é criado a partir do nome.', 'cantos-e-dancas', true, 'ps-medio');
      $opcoes = '<option value="0">Nenhuma, é uma área principal</option>';
      foreach ($pais as $p) {
          $opcoes .= sprintf('<option value="%d"%s>%s</option>', $p->term_id, selected($c->val('pai'), (string) $p->term_id, false), esc_html($p->name));
      }
      $c->campo('pai', 'Área-mãe', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $c->attrs('pai'), $opcoes),
          'Use para organizar um subtema dentro de uma área maior. Para uma área principal, deixe “Nenhuma”.', 'Artesanato dentro de Arte', false, 'ps-medio');
      $c->campo('descricao', 'Descrição', sprintf('<textarea%s rows="4" maxlength="600" placeholder="Informe a descrição">%s</textarea>', $c->attrs('descricao'), esc_textarea($c->val('descricao'))),
          'Texto de apresentação mostrado na página da área, abaixo do título.', 'Acampamentos antigos no Vale do Itajaí, contados pelos anciãos e por pesquisas arqueológicas.', true);
      ?>
      </section>
    </div>
    <aside class="ps-editor-lado">
      <section class="ps-cartao ps-situacao"><h2><?php echo $editando ? 'Salvar' : 'Criar'; ?></h2>
        <?php if ($urlVer !== '') : ?>
        <p class="ps-area-link"><a href="<?php echo esc_url($urlVer); ?>" target="_blank" rel="noopener">Ver no site<span class="screen-reader-text">, abre em nova aba</span></a></p>
        <?php endif; ?>
        <div class="ps-acoes"><button class="button button-primary" type="submit" data-rotulo-enviando="Salvando…"><?php echo $editando ? 'Salvar área' : 'Criar área'; ?></button></div>
        <?php if ($urlExcluir !== '') : ?>
        <p class="ps-lixeira"><a href="<?php echo esc_url($urlExcluir); ?>">Excluir área</a></p>
        <?php elseif ($urlCancelar !== '') : ?>
        <p class="ps-lixeira ps-cancelar"><a href="<?php echo esc_url($urlCancelar); ?>">Cancelar</a></p>
        <?php endif; ?>
      </section>
      <section class="ps-cartao ps-area-cartao"><h2>Cartão na página inicial</h2>
        <figure class="ps-previa-cartao<?php echo $c->val('claro') === '1' ? ' claro' : ''; ?>" data-previa aria-hidden="true"><span class="previa-imagem"<?php echo $urlCapa !== '' ? ' style="background-image:url(' . esc_url($urlCapa) . ')"' : ''; ?>></span><figcaption><span class="previa-rotulo"><?php echo esc_html($c->val('rotulo')); ?></span><strong class="previa-nome"><?php echo esc_html($c->val('nome') ?: 'Nome da área'); ?></strong></figcaption></figure>
        <?php $c->campo('rotulo', 'Rótulo', sprintf('<input type="text"%s value="%s" maxlength="40" autocomplete="off" placeholder="Informe o rótulo">', $c->attrs('rotulo'), esc_attr($c->val('rotulo'))),
            'Palavra curta que aparece no topo do cartão da área.', 'Alimentação tradicional', true); ?>

        <?php /* Capa: sobe pela esteira segura (quarentena + antivírus) e só aceita imagem */ ?>
        <div class="campo campo-arquivos ps-capa<?php echo $erroCapa !== '' ? ' com-erro' : ''; ?>" data-tem-capa="<?php echo $urlCapa !== '' ? 1 : 0; ?>"<?php if ($envio !== null) : ?> data-envio="<?php echo esc_attr(wp_json_encode($envio['config'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>"<?php endif; ?>>
          <div class="campo-linha"><label for="capa-arquivo">Imagem de capa</label><?php echo NaoInformar::html('capa', $c->recusado('capa')); ?></div>
          <?php if ($envio !== null) : ?>
          <label class="soltar" for="capa-arquivo"><span class="soltar-texto"><strong><?php echo $urlCapa !== '' ? 'Trocar imagem' : 'Escolher imagem'; ?></strong> ou arraste para cá</span><span class="soltar-limites"><span>JPG, PNG ou WebP até <?php echo (int) $envio['mb']; ?> MB</span></span></label>
          <input class="seletor" id="capa-arquivo" type="file" accept="<?php echo esc_attr($envio['aceita']); ?>" aria-describedby="<?php echo esc_attr(Ajuda::id('capa')); ?> erro-capa" data-seletor><ul class="fichas" data-fichas aria-live="polite"></ul>
          <?php else : ?>
          <p class="campo-dica" id="capa-arquivo">Imagens novas são enviadas no painel do povo.</p>
          <?php endif; ?>
          <?php echo Ajuda::html('capa', 'Foto de fundo do cartão. Prefira imagens horizontais e nítidas. Toda imagem passa pelo antivírus antes de ser aceita.', 'foto da aldeia em 1600 × 900 pixels'); ?>
          <p class="campo-erro" id="erro-capa" data-erro-arquivos><?php echo esc_html($erroCapa); ?></p>
        </div>

        <div class="campo"><label class="ps-marcar"><input type="checkbox" name="claro" value="1"<?php checked($c->val('claro'), '1'); ?>><span><strong>Cartão claro</strong><small>Para imagens claras, como mapas: o texto do cartão fica escuro.</small></span></label></div>
      </section>
    </aside>
  </div>
</form>
</div>
