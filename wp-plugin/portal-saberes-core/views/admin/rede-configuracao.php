<?php
/**
 * View: Rede → Vozes do Tempo. Variáveis: $aba, $povo, $abas, $povos, $padrao (config/portal.php), $campos (CampoPainel),
 * $regras (validação no navegador), $personalizado (a aba tem valores gravados pela rede), $feito, $nonce,
 * $flash (aviso de uma vez só: teste de e-mail), $cofre (senhas cifradas), $armazenamento (situação, só na aba Armazenamento),
 * $siteDoPovo (site que usa o povo aberto e o que ele trocou, só na aba Povos; null = o povo ainda não tem site).
 * Cada aba tem a sua parte em views/admin/rede/<aba>.php.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\Cabecalho;
use PortalSaberes\Admin\ConfiguracaoRedePagina as Pagina;

$alvo = ['aba' => $aba] + ($povo !== '' ? ['povo' => $povo] : []);
$nomeDaParte = $aba === 'povo' ? 'os padrões de ' . ($povos[$povo]['nome'] ?? $povo) : 'esta aba';
$avisos = ['salvo' => 'Alterações salvas. Os sites da rede já usam os valores novos.', 'padrao' => 'Os valores padrão do portal voltaram a valer.'];
?>
<div class="wrap">
  <?php echo Cabecalho::html('Vozes do Tempo', 'Configurações que valem para todos os sites da rede. Cada povo ajusta o próprio site em Configurações, na tela Povo deste site.'); ?>

  <nav class="ps-abas" aria-label="Seções da configuração">
    <?php foreach ($abas as $chave => $rotulo) : ?>
      <a href="<?php echo esc_url(Pagina::url(['aba' => $chave])); ?>"<?php echo $chave === $aba ? ' aria-current="page"' : ''; ?>><?php echo esc_html($rotulo); ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if ($aba === 'povo') : ?>
    <nav class="ps-abas" aria-label="Povo">
      <?php foreach ($povos as $slug => $dados) : ?>
        <a href="<?php echo esc_url(Pagina::url(['aba' => 'povo', 'povo' => $slug])); ?>"<?php echo $slug === $povo ? ' aria-current="page"' : ''; ?>><?php echo esc_html($dados['nome'] ?? $slug); ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <?php if (isset($avisos[$feito])) : ?>
    <div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($avisos[$feito]); ?></strong></div></div>
  <?php endif; ?>
  <?php if ($flash) : ?>
    <div class="ps-alerta<?php echo $flash['tipo'] === 'ok' ? ' ps-alerta-ok' : ''; ?>" role="<?php echo $flash['tipo'] === 'ok' ? 'status' : 'alert'; ?>"><div class="alerta-corpo"><strong class="alerta-titulo"><?php echo esc_html($flash['texto']); ?></strong></div></div>
  <?php endif; ?>

  <div class="ps-editor-grade ps-form-cartoes">
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="ps-rede-form" class="ps-editor-principal form-conta" data-form-conta
      data-regras="<?php echo esc_attr(wp_json_encode((object) $regras, JSON_UNESCAPED_UNICODE)); ?>" novalidate>
      <?php wp_nonce_field($nonce, '_ps_rede'); ?>
      <input type="hidden" name="action" value="ps_rede_salvar">
      <?php foreach ($alvo as $k => $v) : ?>
        <input type="hidden" name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($v); ?>">
      <?php endforeach; ?>
      <?php echo $campos->avisoGeral(); ?>
      <?php require __DIR__ . '/rede/' . $aba . '.php'; ?>
    </form>

    <aside class="ps-editor-lado">
      <section class="ps-cartao ps-situacao">
        <h2>Salvar</h2>
        <p class="ps-cartao-apoio"><?php echo esc_html(match (true) {
            $aba === 'armazenamento' && !$cofre->disponivel() => 'Sem chave de cifra no servidor, esta parte só mostra a situação.',
            $aba === 'armazenamento' => 'A conexão é testada antes de salvar. Se o serviço recusar, nada muda.',
            $personalizado => 'Esta parte foi ajustada para a rede. Os sites usam os valores novos assim que você salvar.',
            default => 'Esta parte usa os valores padrão do portal. Ao salvar, os sites passam a usar os seus.',
        }); ?></p>
        <?php if ($aba !== 'armazenamento' || $cofre->disponivel()) : ?>
          <div class="ps-acoes"><button class="button button-primary" type="submit" form="ps-rede-form" data-rotulo-enviando="<?php echo esc_attr($aba === 'armazenamento' ? 'Testando a conexão…' : 'Salvando…'); ?>">Salvar alterações</button></div>
        <?php endif; ?>
        <?php if ($personalizado) : ?>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ps-padrao" data-perigo
            data-confirmar="<?php echo esc_attr('Voltar ao padrão?|Os valores que você gravou para ' . $nomeDaParte . ' serão apagados e os sites voltam a usar os valores padrão do portal.|Voltar ao padrão'); ?>">
            <?php wp_nonce_field('ps_rede_padrao_' . $aba . $povo, '_ps_rede'); ?>
            <input type="hidden" name="action" value="ps_rede_padrao">
            <?php foreach ($alvo as $k => $v) : ?>
              <input type="hidden" name="<?php echo esc_attr($k); ?>" value="<?php echo esc_attr($v); ?>">
            <?php endforeach; ?>
            <button type="submit" class="ps-link-botao">Voltar ao padrão</button>
          </form>
        <?php endif; ?>
      </section>
      <?php if ($aba === 'email') : ?>
        <section class="ps-cartao">
          <h2>Testar o envio</h2>
          <p class="ps-cartao-apoio">Salve antes de testar. O teste manda um e-mail para <?php echo esc_html((string) wp_get_current_user()->user_email); ?>.</p>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('ps_rede_email_teste', '_ps_rede'); ?>
            <input type="hidden" name="action" value="ps_rede_email_teste">
            <div class="ps-acoes"><button type="submit" class="button ps-botao-largo">Enviar e-mail de teste</button></div>
          </form>
        </section>
      <?php endif; ?>
      <?php if ($aba === 'povo') :
          $tiposLink = \PortalSaberes\Infrastructure\Config::todosTiposLink();
          $proprios = array_map(static fn(string $c): string => match (true) {
              $c === 'nome' => 'nome exibido',
              $c === 'resumo' => 'resumo',
              default => 'link ' . mb_strtolower((string) ($tiposLink[substr($c, 5)][0] ?? substr($c, 5))),
          }, $siteDoPovo['proprios'] ?? []); ?>
        <section class="ps-cartao">
          <h2>Site deste povo</h2>
          <?php if ($siteDoPovo === null) : ?>
            <p class="ps-cartao-apoio">Nenhum site da rede é deste povo ainda. Para ligar um site, abra Configurações → Povo deste site no painel dele e escolha o povo.</p>
          <?php else : ?>
            <p class="ps-cartao-apoio"><a href="<?php echo esc_url($siteDoPovo['url']); ?>"><?php echo esc_html(untrailingslashit(preg_replace('#^https?://#', '', $siteDoPovo['url']))); ?></a></p>
            <p class="ps-cartao-apoio"><?php echo esc_html($proprios
                ? 'O site usa valores próprios em: ' . implode(', ', $proprios) . '. Nesses pontos, o que você salvar aqui não aparece nele.'
                : 'O site usa todos os padrões desta tela.'); ?></p>
            <p class="ps-cartao-apoio"><a href="<?php echo esc_url($siteDoPovo['painel']); ?>">Abrir Povo deste site</a></p>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </aside>
  </div>
</div>
