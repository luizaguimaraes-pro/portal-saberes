<?php
/** Aba Acesso e segurança: quem vê por padrão e o bloqueio de tentativas de entrada. Variáveis da moldura. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\PoliticaConteudo;
use PortalSaberes\Domain\ConfiguracaoRede;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Domain\PoliticaSessao;

$nomes = ['saber' => ['Saberes do acervo', 'Vale para cada saber novo. A curadoria pode mudar em cada saber.'],
    'memoria_raiz' => ['Memórias da comunidade', 'Vale para cada memória nova. Memórias nunca ficam abertas ao público.']];
$doArquivo = (array) ($padrao['acesso'] ?? []);
?>
<section class="ps-cartao">
  <h2>Quem pode ver, por padrão</h2>
  <p class="ps-cartao-apoio">Nível de acesso que um conteúdo novo recebe quando ninguém escolhe outro.</p>
  <?php foreach ($nomes as $conteudo => [$rotulo, $ajuda]) :
      $n = 'nivel_' . $conteudo;
      $opcoes = '';
      foreach (ConfiguracaoRede::niveisPara($conteudo) as $nivel) {
          $opcoes .= sprintf('<option value="%s"%s>%s</option>', esc_attr($nivel), selected($campos->val($n), $nivel, false), esc_html(NivelAcesso::from($nivel)->rotulo()));
      }
      // O que cada nível quer dizer vai na dica: a lista fica curta e cabe no celular
      $ajuda .= ' ' . implode(' ', array_map(static fn(string $nv): string => NivelAcesso::from($nv)->rotulo() . ': ' . mb_strtolower(NivelAcesso::from($nv)->descricao()), ConfiguracaoRede::niveisPara($conteudo)));
      $exemplo = NivelAcesso::tryFrom((string) ($doArquivo['tipos'][$conteudo] ?? ''));
      $campos->campo($n, $rotulo, sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $campos->attrs($n), $opcoes),
          $ajuda, $exemplo ? $exemplo->rotulo() . ', que é o padrão do portal' : '', false, 'ps-medio');
  endforeach; ?>
</section>
<section class="ps-cartao">
  <h2>Proteção da entrada</h2>
  <p class="ps-cartao-apoio">Depois de várias senhas erradas, a conta espera antes de tentar de novo. A contagem é por pessoa e por conexão, porque escolas e aldeias costumam dividir a mesma internet.</p>
  <?php
  $campos->campo('tentativas', 'Tentativas antes da espera', $campos->numero('tentativas', 2, 'tentativas', 'Informe o número'),
      'Quantas senhas erradas seguidas são aceitas. De 3 a 20.', (string) ($doArquivo['tentativas'] ?? ''), false, 'ps-curto');
  $campos->campo('janela_minutos', 'Tempo de espera', $campos->numero('janela_minutos', 4, 'minutos', 'Informe os minutos'),
      'Quanto tempo a pessoa espera para tentar de novo. De 5 a 1440, que é um dia.', (string) ($doArquivo['janela_minutos'] ?? ''), false, 'ps-curto');
  ?>
</section>
<section class="ps-cartao">
  <h2>Sessão e senha</h2>
  <p class="ps-cartao-apoio">Depois do tempo de sessão, a pessoa entra de novo com usuário e senha. Prazos curtos protegem computadores de uso coletivo, como os de escolas.</p>
  <?php
  $lim = PoliticaSessao::LIMITES;
  $sessao = (array) ($padrao['sessao'] ?? []);
  $intervalo = static fn(string $c, string $unidade): string => 'De ' . $lim[$c][0] . ' a ' . $lim[$c][1] . ' ' . $unidade . '.';
  $campos->campo('horas', 'Tempo de sessão', $campos->numero('horas', 3, 'horas', 'Informe as horas'),
      'Quanto tempo a pessoa fica conectada sem marcar “Manter conectado neste aparelho”. ' . $intervalo('horas', 'horas'), (string) ($sessao['horas'] ?? ''), false, 'ps-curto');
  $campos->campo('dias_lembrar', 'Tempo com “Manter conectado”', $campos->numero('dias_lembrar', 2, 'dias', 'Informe os dias'),
      'Quanto tempo dura a sessão de quem marca “Manter conectado neste aparelho”. ' . $intervalo('dias_lembrar', 'dias'), (string) ($sessao['dias_lembrar'] ?? ''), false, 'ps-curto');
  $campos->campo('senha_min', 'Tamanho mínimo da senha', $campos->numero('senha_min', 2, 'caracteres', 'Informe o tamanho'),
      'Vale para senhas novas. Frases curtas são fáceis de lembrar e difíceis de adivinhar. ' . $intervalo('senha_min', 'caracteres'), (string) ($sessao['senha_min'] ?? ''), false, 'ps-curto');
  $campos->campo('recuperacao_horas', 'Validade do link de nova senha', $campos->numero('recuperacao_horas', 2, 'horas', 'Informe as horas'),
      'Por quanto tempo o link enviado por e-mail para criar uma senha nova funciona. ' . $intervalo('recuperacao_horas', 'horas'), (string) ($sessao['recuperacao_horas'] ?? ''), false, 'ps-curto');
  ?>
</section>
<section class="ps-cartao">
  <h2>Proteção contra programas de fora</h2>
  <p class="ps-cartao-apoio">O navegador só roda programas vindos do próprio portal. Isso impede que um link ou comentário malicioso roube a sessão de quem está conectado.</p>
  <?php
  $modos = '';
  foreach (PoliticaConteudo::MODOS as $valor => $rotulo) {
      $modos .= sprintf('<option value="%s"%s>%s</option>', esc_attr($valor), selected($campos->val('csp'), $valor, false), esc_html($rotulo));
  }
  $campos->campo('csp', 'Modo da proteção', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $campos->attrs('csp'), $modos),
      'Comece em “Só relatar”: nada é bloqueado e o servidor anota o que seria bloqueado. Depois de alguns dias sem anotações, passe para “Bloquear”.',
      (PoliticaConteudo::MODOS[(string) ($doArquivo['csp'] ?? '')] ?? '') . ', que é o padrão do portal', false, 'ps-medio');
  ?>
</section>
