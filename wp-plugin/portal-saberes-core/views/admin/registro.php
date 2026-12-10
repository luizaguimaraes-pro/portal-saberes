<?php
/**
 * View: Rede → Vozes do Tempo → Registro de alterações.
 * Variáveis: $itens, $paginacao (Domain\Paginacao), $total, $dias, $filtro (Domain\Registro\FiltroRegistro),
 * $sites (id => nome), $acoes (chave => nome), $pessoas (id => nome), $por, $base (query que todo link mantém).
 * Mostra quem mudou o quê e quando; nunca valores de senha (o registro só guarda nomes de campos).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\Cabecalho;
use PortalSaberes\Admin\RegistroPagina;
use PortalSaberes\Apresentacao\RotulosRegistro as R;
use PortalSaberes\Domain\Registro\FiltroRegistro;

$quando = static fn(string $utc): string => wp_date('d/m/Y \à\s H:i', (int) strtotime($utc . ' UTC'));
$periodos = ['hoje' => __('Hoje', 'portal-saberes-core'), '7' => __('Últimos 7 dias', 'portal-saberes-core'),
    '30' => __('Últimos 30 dias', 'portal-saberes-core'), '90' => __('Últimos 90 dias', 'portal-saberes-core')];
$nomeOnde = static fn(string $onde): string => $onde === 'rede' ? __('Configurações da rede', 'portal-saberes-core') : (string) ($sites[(int) substr($onde, 5)] ?? '');
$link = static fn(array $troca = []): string => RegistroPagina::url(array_merge($base, $troca));
$opcao = static fn(string $valor, string $rotulo, string $atual): string => sprintf('<option value="%s"%s>%s</option>', esc_attr($valor), selected($atual, $valor, false), esc_html($rotulo));

// Filtros ligados, cada um com o link que o desliga
$chips = [];
if ($filtro->onde !== '') {
    $chips[] = [__('Onde', 'portal-saberes-core'), $nomeOnde($filtro->onde), $link(['onde' => ''])];
}
if ($filtro->acao !== '') {
    $chips[] = [__('O que', 'portal-saberes-core'), $acoes[$filtro->acao], $link(['acao' => ''])];
}
if ($filtro->quem > 0) {
    $chips[] = [__('Quem', 'portal-saberes-core'), $pessoas[$filtro->quem], $link(['quem' => ''])];
}
if ($filtro->periodo !== '') {
    $chips[] = [__('Quando', 'portal-saberes-core'), $periodos[$filtro->periodo], $link(['periodo' => ''])];
}
$primeiro = $total ? $paginacao->deslocamento() + 1 : 0;
$ultimo = min($total, $paginacao->deslocamento() + $por);

$paginas = static function () use ($paginacao, $link): void {
    if (!$paginacao->temVarias()) {
        return;
    }
    $p = $paginacao->pagina;
    echo '<span class="pagination-links">';
    echo $p > 1
        ? sprintf('<a class="button ps-pagina-seta" href="%s" rel="prev"><span aria-hidden="true">‹</span><span class="ps-pagina-texto">%s</span></a>', esc_url($link(['pagina' => min($p - 1, $paginacao->paginas())])), esc_html__('Anterior', 'portal-saberes-core'))
        : sprintf('<span class="tablenav-pages-navspan button ps-pagina-seta" aria-hidden="true"><span>‹</span><span class="ps-pagina-texto">%s</span></span>', esc_html__('Anterior', 'portal-saberes-core'));
    foreach ($paginacao->numeros() as $n) {
        if ($n === null) {
            echo '<span class="ps-pagina-salto" aria-hidden="true">…</span>';
        } elseif ($n === $p) {
            printf('<span class="button ps-pagina-atual" aria-current="page"><span class="screen-reader-text">%s </span>%d</span>', esc_html__('Página', 'portal-saberes-core'), $n);
        } else {
            printf('<a class="button ps-pagina-numero" href="%s"><span class="screen-reader-text">%s </span>%d</a>', esc_url($link(['pagina' => $n])), esc_html__('Página', 'portal-saberes-core'), $n);
        }
    }
    echo $p < $paginacao->paginas()
        ? sprintf('<a class="button ps-pagina-seta" href="%s" rel="next"><span class="ps-pagina-texto">%s</span><span aria-hidden="true">›</span></a>', esc_url($link(['pagina' => $p + 1])), esc_html__('Próxima', 'portal-saberes-core'))
        : sprintf('<span class="tablenav-pages-navspan button ps-pagina-seta" aria-hidden="true"><span class="ps-pagina-texto">%s</span><span>›</span></span>', esc_html__('Próxima', 'portal-saberes-core'));
    echo '</span>';
};
?>
<div class="wrap ps-registro">
  <?php echo Cabecalho::html(__('Registro de alterações', 'portal-saberes-core'), sprintf(
      /* translators: %d: dias que o registro fica guardado */
      __('Quem mudou as configurações da rede e dos sites, quando e o quê. Senhas nunca aparecem aqui. O registro guarda os últimos %d dias.', 'portal-saberes-core'), $dias)); ?>

  <?php if ($filtro->invalidos()) : ?>
    <div class="ps-alerta" role="status"><div class="alerta-corpo"><strong class="alerta-titulo"><?php esc_html_e('Um dos filtros do link não existe mais e foi deixado de lado.', 'portal-saberes-core'); ?></strong></div></div>
  <?php endif; ?>

  <form class="ps-filtros" method="get" action="<?php echo esc_url(network_admin_url('admin.php')); ?>" role="search" aria-label="<?php esc_attr_e('Filtrar o registro', 'portal-saberes-core'); ?>">
    <input type="hidden" name="page" value="<?php echo esc_attr(RegistroPagina::PAGINA); ?>">
    <?php if ($por !== RegistroPagina::POR_PAGINA[0]) : ?><input type="hidden" name="por" value="<?php echo (int) $por; ?>"><?php endif; ?>
    <div class="ps-filtro">
      <label for="ps-filtro-onde"><?php esc_html_e('Onde', 'portal-saberes-core'); ?></label>
      <select id="ps-filtro-onde" name="onde" data-lista="compacta" data-lista-todos>
        <?php echo $opcao('', __('Rede e todos os sites', 'portal-saberes-core'), $filtro->onde) . $opcao('rede', __('Configurações da rede', 'portal-saberes-core'), $filtro->onde);
        foreach ($sites as $id => $nome) {
            echo $opcao("site:$id", $nome, $filtro->onde);
        } ?>
      </select>
    </div>
    <div class="ps-filtro">
      <label for="ps-filtro-acao"><?php esc_html_e('O que foi feito', 'portal-saberes-core'); ?></label>
      <select id="ps-filtro-acao" name="acao" data-lista="compacta" data-lista-todos>
        <?php echo $opcao('', __('Todas as ações', 'portal-saberes-core'), $filtro->acao);
        foreach ($acoes as $k => $nome) {
            echo $opcao($k, $nome, $filtro->acao);
        } ?>
      </select>
    </div>
    <div class="ps-filtro">
      <label for="ps-filtro-quem"><?php esc_html_e('Quem', 'portal-saberes-core'); ?></label>
      <select id="ps-filtro-quem" name="quem" data-lista="compacta" data-lista-todos>
        <?php echo $opcao('', __('Todas as pessoas', 'portal-saberes-core'), (string) ($filtro->quem ?: ''));
        foreach ($pessoas as $id => $nome) {
            echo $opcao((string) $id, $nome, (string) $filtro->quem);
        } ?>
      </select>
    </div>
    <div class="ps-filtro">
      <label for="ps-filtro-periodo"><?php esc_html_e('Quando', 'portal-saberes-core'); ?></label>
      <select id="ps-filtro-periodo" name="periodo" data-lista="compacta" data-lista-todos>
        <?php echo $opcao('', __('Qualquer data', 'portal-saberes-core'), $filtro->periodo);
        foreach ($periodos as $k => $nome) {
            echo $opcao((string) $k, $nome, $filtro->periodo);
        } ?>
      </select>
    </div>
    <div class="ps-filtros-acoes">
      <button type="submit" class="button button-primary"><?php esc_html_e('Filtrar', 'portal-saberes-core'); ?></button>
      <?php if ($filtro->ativo()) : ?>
        <a class="button" href="<?php echo esc_url(RegistroPagina::url($por !== RegistroPagina::POR_PAGINA[0] ? ['por' => $por] : [])); ?>"><?php esc_html_e('Limpar filtros', 'portal-saberes-core'); ?></a>
      <?php endif; ?>
    </div>
  </form>

  <div class="ps-registro-resumo">
    <p class="ps-registro-conta" aria-live="polite"><?php
      if ($total === 0) {
          esc_html_e('Nenhuma alteração', 'portal-saberes-core');
      } elseif (!$itens) { // página fora do intervalo: só o total
          echo wp_kses(sprintf(/* translators: %d: total de alterações */ _n('<strong>%d</strong> alteração', '<strong>%d</strong> alterações', $total, 'portal-saberes-core'), $total), ['strong' => []]);
      } else {
          echo wp_kses(sprintf(
              /* translators: 1: primeiro item, 2: último item, 3: total de alterações */
              _n('Mostrando <strong>%1$d–%2$d</strong> de <strong>%3$d</strong> alteração', 'Mostrando <strong>%1$d–%2$d</strong> de <strong>%3$d</strong> alterações', $total, 'portal-saberes-core'),
              $primeiro, $ultimo, $total), ['strong' => []]);
      } ?></p>
    <?php if ($chips) : ?>
      <ul class="ps-filtros-ligados" aria-label="<?php esc_attr_e('Filtros ligados', 'portal-saberes-core'); ?>">
        <?php foreach ($chips as [$rotulo, $valor, $url]) : ?>
          <li><a class="ps-filtro-ligado" href="<?php echo esc_url($url); ?>"><span><?php echo esc_html($rotulo); ?>: <strong><?php echo esc_html($valor); ?></strong></span>
            <span class="ps-filtro-ligado-x" aria-hidden="true">×</span><span class="screen-reader-text"><?php esc_html_e('(tirar este filtro)', 'portal-saberes-core'); ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>

  <table class="wp-list-table widefat fixed striped table-view-list ps-registro-tabela">
    <thead><tr>
      <th scope="col" class="column-primary"><?php esc_html_e('O que foi feito', 'portal-saberes-core'); ?></th><th scope="col"><?php esc_html_e('Onde', 'portal-saberes-core'); ?></th>
      <th scope="col"><?php esc_html_e('Quem', 'portal-saberes-core'); ?></th><th scope="col" class="ps-col-quando"><?php esc_html_e('Quando', 'portal-saberes-core'); ?></th>
    </tr></thead>
    <tbody>
    <?php if (!$itens) : ?>
      <tr class="no-items"><td colspan="4"><div class="ps-vazio">
        <?php if ($total > 0) : ?>
          <strong><?php esc_html_e('Esta página não existe', 'portal-saberes-core'); ?></strong>
          <span><a href="<?php echo esc_url($link()); ?>"><?php esc_html_e('Voltar para a primeira página', 'portal-saberes-core'); ?></a></span>
        <?php elseif ($filtro->ativo()) : ?>
          <strong><?php esc_html_e('Nenhuma alteração com esses filtros', 'portal-saberes-core'); ?></strong>
          <span><?php esc_html_e('Tire um dos filtros acima ou escolha um período maior.', 'portal-saberes-core'); ?></span>
        <?php else : ?>
          <strong><?php esc_html_e('Nenhuma alteração ainda', 'portal-saberes-core'); ?></strong>
          <span><?php esc_html_e('Quando alguém salvar uma configuração, ela aparece aqui.', 'portal-saberes-core'); ?></span>
        <?php endif; ?>
      </div></td></tr>
    <?php endif; ?>
    <?php foreach ($itens as $i) : ?>
      <tr>
        <td class="column-primary"><strong><?php echo esc_html(R::acao($i['acao'])); ?></strong>
          <?php if ($i['campos']) : ?><p class="ps-registro-campos"><?php echo esc_html(R::campos($i['campos'])); ?></p><?php endif; ?></td>
        <td data-colname="<?php esc_attr_e('Onde', 'portal-saberes-core'); ?>"><?php echo esc_html(R::onde($i['area'], $i['blog_id'])); ?></td>
        <td data-colname="<?php esc_attr_e('Quem', 'portal-saberes-core'); ?>"><?php echo esc_html($i['usuario_nome']); ?></td>
        <td data-colname="<?php esc_attr_e('Quando', 'portal-saberes-core'); ?>" class="ps-col-quando"><time datetime="<?php echo esc_attr(gmdate('c', (int) strtotime($i['criado'] . ' UTC'))); ?>"><?php echo esc_html($quando($i['criado'])); ?></time></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($total > 0) : ?>
    <nav class="ps-paginacao" aria-label="<?php esc_attr_e('Páginas do registro', 'portal-saberes-core'); ?>">
      <form class="ps-por-pagina" method="get" action="<?php echo esc_url(network_admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="<?php echo esc_attr(RegistroPagina::PAGINA); ?>">
        <?php foreach ($filtro->query() as $k => $v) : ?><input type="hidden" name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($v); ?>"><?php endforeach; ?>
        <label for="ps-por-pagina"><?php esc_html_e('Por página', 'portal-saberes-core'); ?></label>
        <select id="ps-por-pagina" name="por" data-lista="compacta" data-enviar-ao-mudar>
          <?php foreach (RegistroPagina::POR_PAGINA as $n) {
              echo $opcao((string) $n, (string) $n, (string) $por);
          } ?>
        </select>
        <noscript><button type="submit" class="button"><?php esc_html_e('Aplicar', 'portal-saberes-core'); ?></button></noscript>
      </form>
      <div class="tablenav-pages"><?php $paginas(); ?></div>
    </nav>
  <?php endif; ?>
</div>
