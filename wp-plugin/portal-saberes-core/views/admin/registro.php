<?php
/**
 * View: Rede → Portal Saberes → Registro de alterações. Variáveis: $itens, $paginacao (Domain\Paginacao), $total, $dias.
 * Mostra quem mudou o quê e quando; nunca valores de senha (o registro só guarda nomes de campos).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\Cabecalho;
use PortalSaberes\Admin\RegistroPagina;
use PortalSaberes\Apresentacao\RotulosRegistro as R;

$quando = static fn(string $utc): string => wp_date('d/m/Y \à\s H:i', (int) strtotime($utc . ' UTC'));
?>
<div class="wrap ps-registro">
  <?php echo Cabecalho::html('Registro de alterações', "Quem mudou as configurações da rede e dos sites, quando e o quê. Senhas nunca aparecem aqui. O registro guarda os últimos $dias dias."); ?>

  <table class="wp-list-table widefat fixed striped table-view-list ps-registro-tabela">
    <thead><tr>
      <th scope="col" class="column-primary">O que foi feito</th><th scope="col">Onde</th><th scope="col">Quem</th><th scope="col" class="ps-col-quando">Quando</th>
    </tr></thead>
    <tbody>
    <?php if (!$itens) : ?>
      <tr class="no-items"><td colspan="4"><div class="ps-vazio"><strong><?php echo esc_html($total ? 'Esta página não existe' : 'Nenhuma alteração ainda'); ?></strong>
        <span><?php echo esc_html($total ? 'Volte para a primeira página do registro.' : 'Quando alguém salvar uma configuração, ela aparece aqui.'); ?></span></div></td></tr>
    <?php endif; ?>
    <?php foreach ($itens as $i) : ?>
      <tr>
        <td class="column-primary"><strong><?php echo esc_html(R::acao($i['acao'])); ?></strong>
          <?php if ($i['campos']) : ?><p class="ps-registro-campos"><?php echo esc_html(R::campos($i['campos'])); ?></p><?php endif; ?></td>
        <td data-colname="Onde"><?php echo esc_html(R::onde($i['area'], $i['blog_id'])); ?></td>
        <td data-colname="Quem"><?php echo esc_html($i['usuario_nome']); ?></td>
        <td data-colname="Quando" class="ps-col-quando"><time datetime="<?php echo esc_attr(gmdate('c', (int) strtotime($i['criado'] . ' UTC'))); ?>"><?php echo esc_html($quando($i['criado'])); ?></time></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($paginacao->temVarias()) : ?>
    <nav class="tablenav bottom" aria-label="Páginas do registro"><div class="tablenav-pages">
      <span class="displaying-num"><?php echo esc_html(sprintf('Página %d de %d', $paginacao->pagina, $paginacao->paginas())); ?></span>
      <span class="pagination-links">
        <?php if ($paginacao->pagina > 1) : ?><a class="button" href="<?php echo esc_url(RegistroPagina::url(['pagina' => $paginacao->pagina - 1])); ?>">Anterior</a><?php endif; ?>
        <?php if ($paginacao->pagina < $paginacao->paginas()) : ?><a class="button" href="<?php echo esc_url(RegistroPagina::url(['pagina' => $paginacao->pagina + 1])); ?>">Próxima</a><?php endif; ?>
      </span>
    </div></nav>
  <?php endif; ?>
</div>
