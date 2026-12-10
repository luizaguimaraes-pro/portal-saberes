<?php
/** Aba Pedidos e privacidade: limite contra spam e por quanto tempo os pedidos concluídos ficam guardados. Variáveis da moldura. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\PoliticaPedidos;

$lim = PoliticaPedidos::LIMITES;
$doArquivo = (array) ($padrao['pedidos'] ?? []);
?>
<section class="ps-cartao">
  <h2>Proteção contra excesso de pedidos</h2>
  <p class="ps-cartao-apoio">Evita que uma mesma conexão mande pedidos demais em pouco tempo, como acontece com robôs de spam.</p>
  <?php $campos->campo('por_hora', 'Pedidos por hora', $campos->numero('por_hora', 2, 'pedidos', 'Informe o número'),
      'Quantos pedidos de material uma mesma conexão pode mandar por hora. De ' . $lim['por_hora'][0] . ' a ' . $lim['por_hora'][1] . '.', (string) ($doArquivo['por_hora'] ?? ''), false, 'ps-curto'); ?>
</section>
<section class="ps-cartao">
  <h2>Guarda dos dados pessoais</h2>
  <p class="ps-cartao-apoio">Pedidos têm nome e e-mail de quem pediu. Guardar só pelo tempo necessário protege essas pessoas, como pede a Lei Geral de Proteção de Dados.</p>
  <?php $campos->campo('guardar_dias', 'Guardar pedidos concluídos por', $campos->numero('guardar_dias', 4, 'dias', 'Informe os dias'),
      'Depois desse prazo, pedidos atendidos ou recusados são apagados automaticamente, uma vez por dia. Pedidos ainda sem resposta nunca são apagados. De ' . $lim['guardar_dias'][0] . ' a ' . $lim['guardar_dias'][1] . ' dias.', (string) ($doArquivo['guardar_dias'] ?? ''), false, 'ps-curto'); ?>
</section>
