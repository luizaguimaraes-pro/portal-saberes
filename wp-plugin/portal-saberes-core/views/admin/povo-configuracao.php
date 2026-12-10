<?php
/**
 * View: Povo deste site. Variáveis: $campos (CampoPainel), $povos, $tipos, $padrao (dados padrão do povo atual),
 * $regras (validação no navegador), $acao, $salvo, $escolhePovo (quem está no painel pode trocar o povo),
 * $ocupados (povos que já têm site em outro lugar da rede: slug => endereço).
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Admin\Cabecalho;
use PortalSaberes\Apresentacao\Entradas;
use PortalSaberes\Domain\ConfiguracaoPovo;

// Um povo que já tem site nunca aparece escolhido (nem quando volta de um envio recusado): fica o povo salvo
$escolhido = isset($ocupados[$campos->val('povo')]) ? $povo : $campos->val('povo');
$opcoes = '<option value="">Nenhum — portal comum da rede</option>';
foreach ($povos as $slug => $dados) {
    $temSite = isset($ocupados[$slug]);
    $opcoes .= sprintf('<option value="%s"%s%s>%s</option>', esc_attr($slug), selected($escolhido, (string) $slug, false),
        disabled($temSite, true, false), esc_html(($dados['nome'] ?? $slug) . ($temSite ? ' — já tem site' : '')));
}
$padraoLinks = (array) ($padrao['links'] ?? []);
// Exemplo da dica: o valor padrão do povo, quando houver; é o que o site usa com "Não informar"
$comPadrao = static fn(string $ajuda, string $valor): string => $valor !== '' ? $ajuda . ' Com “Não informar”, o site usa o padrão do exemplo.' : $ajuda;
?>
<div class="wrap">
  <?php echo Cabecalho::html('Povo deste site', $escolhePovo
      ? 'Escolha de qual povo é este site e os links que aparecem nele. Ao escolher o povo, o site ganha as áreas e as perguntas iniciais.'
      : 'Como o povo aparece neste site e os links que aparecem nele.'); ?>
  <?php if ($salvo) : ?>
    <div class="ps-alerta ps-alerta-ok" role="status"><div class="alerta-corpo"><strong class="alerta-titulo">Alterações salvas. O site já mostra as informações novas.</strong></div></div>
  <?php endif; ?>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="ps-form-cartoes form-conta" data-form-conta
    data-regras="<?php echo esc_attr(wp_json_encode((object) $regras, JSON_UNESCAPED_UNICODE)); ?>" novalidate>
    <?php wp_nonce_field($acao, '_ps_povo'); ?>
    <input type="hidden" name="action" value="<?php echo esc_attr($acao); ?>">
    <?php echo $campos->avisoGeral(); ?>
    <div class="ps-editor-grade">
      <div class="ps-editor-principal">
        <section class="ps-cartao">
          <h2>Povo e apresentação</h2>
          <?php
          if ($escolhePovo) {
              $campos->campo('povo', 'Povo', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $campos->attrs('povo'), $opcoes),
                  'Escolha com cuidado: depois de salvar, o povo do site não muda mais. Cada povo tem um site só.', '', false, 'ps-medio');
          } else {
              $comum = is_multisite() && is_main_site();
              $nomePovo = match (true) {
                  $comum => 'Portal comum da rede',
                  $povo === '' => 'Ainda sem povo',
                  default => (string) ($povos[$povo]['nome'] ?? $povo),
              };
              // Só de leitura e sem name: o valor não vai ao servidor (que também ignora qualquer povo enviado)
              $campos->campo('povo', 'Povo', sprintf('<input type="text" id="povo" value="%s" readonly aria-readonly="true" tabindex="-1" aria-describedby="ajuda-povo">', esc_attr($nomePovo)),
                  match (true) {
                      $comum => 'O portal comum reúne todos os povos da rede e não tem povo próprio.',
                      $povo === '' => 'A administração da rede define o povo deste site.',
                      default => 'O povo do site é definido uma vez, pela administração da rede, e não muda depois.',
                  }, '', false, 'ps-medio');
          }
          $nomePadrao = (string) ($padrao['nome'] ?? '');
          $campos->campo('nome', 'Nome exibido', sprintf('<input type="text"%s value="%s" maxlength="80" autocomplete="off" placeholder="Informe o nome">', $campos->attrs('nome'), esc_attr($campos->val('nome'))),
              $comPadrao('Nome do povo como aparece no site.', $nomePadrao), $nomePadrao, true, 'ps-medio');
          $resumoPadrao = (string) ($padrao['resumo'] ?? '');
          $campos->campo('resumo', 'Resumo', sprintf('<textarea%s rows="3" maxlength="300" placeholder="Informe o resumo">%s</textarea>', $campos->attrs('resumo'), esc_textarea($campos->val('resumo'))),
              $comPadrao('Uma frase sobre o povo e o acervo. Aparece no portal comum e nos resultados de buscadores, como o Google.', $resumoPadrao), $resumoPadrao, true);
          ?>
        </section>
        <section class="ps-cartao">
          <h2>Links do acervo</h2>
          <p class="ps-cartao-apoio">Aparecem no rodapé, nas perguntas frequentes e na área da comunidade. Sem endereço e sem padrão, o botão não aparece no site.</p>
          <?php foreach ($tipos as $tipo => [$rotulo, $descricao]) :
              $n = ConfiguracaoPovo::campoLink($tipo);
              $exemplo = (string) ($padraoLinks[$tipo] ?? '');
              $campos->campo($n, $rotulo, sprintf('<input type="url"%s value="%s" maxlength="500" inputmode="url" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o endereço">',
                  $campos->attrs($n), esc_attr($campos->val($n))), $comPadrao($descricao . '.', $exemplo), $exemplo, true);
          endforeach; ?>
        </section>
        <section class="ps-cartao">
          <h2>Acervo no site</h2>
          <?php
          [$pMin, $pMax, $pPadrao] = ConfiguracaoPovo::POR_PAGINA;
          $campos->campo('por_pagina', 'Saberes por página', $campos->numero('por_pagina', 2, 'saberes', 'Informe o número'),
              "Quantos saberes aparecem em cada página do acervo. De $pMin a $pMax.", (string) $pPadrao, false, 'ps-curto');
          $campos->campo('contato', 'E-mail de contato da curadoria', sprintf('<input type="email"%s value="%s" maxlength="190" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o e-mail">', $campos->attrs('contato'), esc_attr($campos->val('contato'))),
              'Aparece no rodapé do site, para quem quer falar com a curadoria. Com “Não informar”, o rodapé não mostra e-mail.', 'curadoria@provedor.com', true, 'ps-medio');
          ?>
        </section>
        <section class="ps-cartao">
          <h2>Avisos por e-mail</h2>
          <p class="ps-cartao-apoio">A curadoria e a administração deste site recebem um e-mail quando chega algo novo.</p>
          <div class="campo"><label class="ps-marcar"><input type="checkbox" name="avisar_pedido" value="1"<?php checked($campos->val('avisar_pedido'), '1'); ?>>
            <span><strong>Avisar quando chegar um pedido de material</strong><small>Com o nome, o e-mail de quem pediu e o que foi pedido.</small></span></label></div>
          <div class="campo"><label class="ps-marcar"><input type="checkbox" name="avisar_envio" value="1"<?php checked($campos->val('avisar_envio'), '1'); ?>>
            <span><strong>Avisar quando chegar material para revisar</strong><small>Com o título e quem enviou.</small></span></label></div>
          <?php
          // Várias entradas: o textarea guarda um e-mail por linha (é o que vai ao servidor); entradas.js desenha a lista
          $cfgEmails = Entradas::config(ConfiguracaoPovo::MAX_EMAILS_AVISO, 'e-mail', 'e-mails', 'nome@provedor.com', true);
          $campos->campo('emails_aviso', 'Outros e-mails que recebem os avisos', sprintf('<textarea%s%s rows="3" maxlength="1000" spellcheck="false" autocapitalize="none" placeholder="Informe os e-mails">%s</textarea>%s',
              $campos->attrs('emails_aviso'), Entradas::atributo($cfgEmails), esc_textarea($campos->val('emails_aviso')),
              Entradas::previa($cfgEmails, $campos->val('emails_aviso'), $campos->recusado('emails_aviso'))),
              'Até ' . ConfiguracaoPovo::MAX_EMAILS_AVISO . ' e-mails. Digite um e-mail e aperte Enter ou Adicionar. Use para quem acompanha o acervo sem ter conta no painel.', 'coordenacao@provedor.com', true);
          ?>
        </section>
      </div>
      <aside class="ps-editor-lado">
        <section class="ps-cartao ps-situacao">
          <h2>Salvar</h2>
          <p class="ps-cartao-apoio">As mudanças aparecem no site assim que você salvar.</p>
          <div class="ps-acoes"><button class="button button-primary" type="submit" data-rotulo-enviando="Salvando…">Salvar alterações</button></div>
        </section>
      </aside>
    </div>
  </form>
</div>
