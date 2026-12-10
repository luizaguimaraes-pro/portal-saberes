<?php

if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\Cabecalho;
use PortalSaberes\Domain\Pessoas\PapelPovo;

$avisos = ['convite' => __('Convite enviado. A pessoa recebe um e-mail para criar a senha. Se não chegar, peça para ela olhar a pasta de spam.', 'portal-saberes-core'), 'incluida' => __('A pessoa já tinha conta no portal e agora faz parte do povo. Ela recebeu um aviso por e-mail.', 'portal-saberes-core'),
    'papel' => __('Papel trocado. A mudança já vale para a pessoa.', 'portal-saberes-core'), 'tirada' => __('A pessoa saiu do povo. A conta dela continua valendo nos outros povos.', 'portal-saberes-core')];
$selo = static fn(?PapelPovo $p, bool $outro = false): string => $outro
    ? sprintf('<span class="ps-selo ps-selo-papel-outro">%s</span>', esc_html__('Outro acesso', 'portal-saberes-core'))
    : sprintf('<span class="ps-selo ps-selo-papel-%s">%s</span>', esc_attr($p?->value ?? 'admin'), esc_html($p?->rotulo() ?? __('Administração', 'portal-saberes-core')));
$iniciais = static function (string $nome): string {
    // Só palavras com letra: "Ana (Kaingang)" vira "AK", não "A(". Sem letra nenhuma, um ponto neutro.
    // "Ana Kaingang (teste)" vira "AK": o que está entre parênteses é nota, não nome.
    preg_match_all('/\p{L}[\p{L}\p{M}\'’-]*/u', preg_replace('/\([^)]*\)?/u', ' ', $nome) ?: $nome, $m);
    $partes = $m[0];
    if ($partes === []) {
        return '•';
    }
    return mb_strtoupper(mb_substr($partes[0], 0, 1) . (count($partes) > 1 ? mb_substr(end($partes), 0, 1) : ''));
};
$total = count($lista);
?>
<div class="wrap ps-pessoas">
  <?php echo Cabecalho::html(__('Pessoas do povo', 'portal-saberes-core'), __('Quem faz parte deste povo e o que cada pessoa pode fazer no portal. Convide pelo e-mail: a pessoa recebe um link para criar a senha.', 'portal-saberes-core')); ?>
  <?php if (isset($avisos[$feito]) && $falha === '') : ?>
    <div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($avisos[$feito]); ?></strong></div></div>
  <?php endif; ?>
  <?php if ($falha !== '') : ?>
    <div class="ps-alerta" role="alert"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($falha); ?></strong></div></div>
  <?php endif; ?>

  <div class="ps-editor-grade">
    <div class="ps-editor-principal">
      <div class="ps-pessoas-lista">
      <form class="search-form ps-pessoas-busca" method="get">
        <input type="hidden" name="page" value="ps-pessoas">
        <p class="search-box"><label class="screen-reader-text" for="ps-busca-pessoas"><?php esc_html_e('Buscar pessoas', 'portal-saberes-core'); ?></label>
          <input type="search" id="ps-busca-pessoas" name="s" value="<?php echo esc_attr($busca); ?>" placeholder="<?php esc_attr_e('Nome ou e-mail', 'portal-saberes-core'); ?>"><button type="submit" class="button"><?php esc_html_e('Buscar pessoas', 'portal-saberes-core'); ?></button></p>
      </form>
      <p class="ps-pessoas-conta" aria-live="polite"><?php echo esc_html($busca !== '' ? /* translators: %d: número de pessoas */ sprintf(_n('%d pessoa encontrada', '%d pessoas encontradas', $total, 'portal-saberes-core'), $total) : /* translators: %d: número de pessoas */ sprintf(_n('%d pessoa no povo', '%d pessoas no povo', $total, 'portal-saberes-core'), $total)); ?></p>
      <table class="wp-list-table widefat fixed striped table-view-list ps-pessoas-tabela">
        <thead><tr><th scope="col" class="column-primary"><?php esc_html_e('Pessoa', 'portal-saberes-core'); ?></th><th scope="col" class="ps-col-papel"><?php esc_html_e('Papel', 'portal-saberes-core'); ?></th><th scope="col" class="ps-col-acoes"><?php esc_html_e('Ações', 'portal-saberes-core'); ?></th></tr></thead>
        <tbody>
        <?php if (!$lista) : ?>
          <tr class="no-items"><td colspan="3"><div class="ps-vazio"><strong><?php echo esc_html($busca !== '' ? __('Ninguém encontrado', 'portal-saberes-core') : __('Ninguém no povo ainda', 'portal-saberes-core')); ?></strong>
            <span><?php echo esc_html($busca !== '' ? __('Confira o nome ou o e-mail buscado.', 'portal-saberes-core') : __('Convide a primeira pessoa no quadro “Convidar pessoa”.', 'portal-saberes-core')); ?></span></div></td></tr>
        <?php endif; ?>
        <?php foreach ($lista as $p) :
            $motivo = $podeMexer($p);
            $id = (int) $p['id']; ?>
          <tr>
            <td class="column-primary">
              <div class="ps-pessoa">
                <span class="ps-pessoa-marca" aria-hidden="true"><?php echo esc_html($iniciais($p['nome'])); ?></span>
                <span class="ps-pessoa-texto"><span class="ps-pedido-nome"><?php echo esc_html($p['nome']); ?></span>
                  <a class="ps-pedido-email" href="mailto:<?php echo esc_attr($p['email']); ?>" title="<?php echo esc_attr($p['email']); ?>"><?php echo esc_html($p['email']); ?></a></span>
              </div>
              <?php echo str_replace('ps-selo ', 'ps-selo ps-selo-celular ', $selo($p['papel'], $p['outro'])); ?>
              <button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e('Mostrar detalhes', 'portal-saberes-core'); ?></span></button>
            </td>
            <td class="ps-col-papel" data-colname="<?php esc_attr_e('Papel', 'portal-saberes-core'); ?>">
              <?php if ($motivo !== '') : ?>
                <?php echo $selo($p['papel'], $p['outro']); ?><p class="ps-pessoa-trava"><?php echo esc_html($motivo); ?></p>
              <?php else : ?>
                <form class="ps-pedido-situacao" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                  <?php wp_nonce_field($nonce . $id, '_ps_pessoas'); ?>
                  <input type="hidden" name="action" value="ps_pessoa_papel"><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="s" value="<?php echo esc_attr($busca); ?>">
                  <label class="screen-reader-text" for="ps-papel-<?php echo $id; ?>"><?php echo esc_html(/* translators: %s: nome da pessoa */ sprintf(__('Papel de %s', 'portal-saberes-core'), $p['nome'])); ?></label>
                  <select id="ps-papel-<?php echo $id; ?>" name="papel" data-lista="compacta">
                    <?php foreach (PapelPovo::cases() as $papel) : ?>
                      <option value="<?php echo esc_attr($papel->value); ?>"<?php selected($p['papel']?->value, $papel->value); disabled(!in_array($papel, $permitidos, true)); ?>><?php echo esc_html($papel->rotulo()); ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="button"><?php esc_html_e('Salvar', 'portal-saberes-core'); ?></button>
                </form>
              <?php endif; ?>
            </td>
            <td class="ps-col-acoes" data-colname="<?php esc_attr_e('Ações', 'portal-saberes-core'); ?>">
              <?php if ($motivo === '') : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-perigo
                  data-confirmar="<?php echo esc_attr(/* translators: %s: nome da pessoa. Título|texto|botão do diálogo de confirmação, separados por | */ sprintf(__('Tirar %s do povo?|A pessoa deixa de ver os conteúdos só do povo e de usar o painel deste site. A conta continua valendo nos outros povos, e você pode convidar de novo depois.|Tirar do povo', 'portal-saberes-core'), $p['nome'])); ?>">
                  <?php wp_nonce_field($nonce . $id, '_ps_pessoas'); ?>
                  <input type="hidden" name="action" value="ps_pessoa_tirar"><input type="hidden" name="id" value="<?php echo $id; ?>"><input type="hidden" name="s" value="<?php echo esc_attr($busca); ?>">
                  <button type="submit" class="ps-link-botao ps-pessoa-tirar"><?php esc_html_e('Tirar do povo', 'portal-saberes-core'); ?></button>
                </form>
              <?php else : ?>
                <span class="ps-pessoa-sem-acao" aria-hidden="true">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>

    <aside class="ps-editor-lado">
      <section class="ps-cartao">
        <h2><?php esc_html_e('Convidar pessoa', 'portal-saberes-core'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ps-form-cartoes form-conta" data-form-conta
          data-regras="<?php echo esc_attr(wp_json_encode((object) $regras, JSON_UNESCAPED_UNICODE)); ?>" novalidate>
          <?php wp_nonce_field('ps_pessoa_convidar', '_ps_pessoas'); ?>
          <input type="hidden" name="action" value="ps_pessoa_convidar">
          <?php
          $campos->campo('nome', 'Nome', sprintf('<input type="text"%s value="%s" maxlength="120" autocomplete="off" placeholder="Informe o nome">', $campos->attrs('nome'), esc_attr($campos->val('nome'))),
              __('Como a pessoa é chamada no portal.', 'portal-saberes-core'), __('Maria Kaingang', 'portal-saberes-core'), false);
          $campos->campo('email', 'E-mail', sprintf('<input type="email"%s value="%s" maxlength="190" autocomplete="off" spellcheck="false" autocapitalize="none" inputmode="email" placeholder="Informe o e-mail">', $campos->attrs('email'), esc_attr($campos->val('email'))),
              __('O convite chega neste e-mail. Se a pessoa já tem conta no portal, ela só passa a fazer parte deste povo.', 'portal-saberes-core'), 'maria@provedor.com', false);
          $opcoes = '';
          foreach ($permitidos as $papel) {
              $opcoes .= sprintf('<option value="%s"%s>%s</option>', esc_attr($papel->value), selected($campos->val('papel'), $papel->value, false), esc_html($papel->rotulo()));
          }
          $campos->campo('papel', 'Papel', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $campos->attrs('papel'), $opcoes), __('O que a pessoa pode fazer. Dá para trocar depois.', 'portal-saberes-core'), '', false);
          ?>
          <div class="ps-acoes"><button class="button button-primary ps-botao-largo" type="submit" data-rotulo-enviando="<?php esc_attr_e('Enviando o convite…', 'portal-saberes-core'); ?>"><?php esc_html_e('Enviar convite', 'portal-saberes-core'); ?></button></div>
        </form>
      </section>
      <section class="ps-cartao">
        <h2><?php esc_html_e('O que cada papel faz', 'portal-saberes-core'); ?></h2>
        <dl class="ps-papeis">
          <?php foreach (PapelPovo::cases() as $papel) : ?>
            <dt><?php echo $selo($papel); ?></dt><dd><?php echo esc_html($papel->descricao()); ?></dd>
          <?php endforeach; ?>
        </dl>
      </section>
    </aside>
  </div>
</div>
