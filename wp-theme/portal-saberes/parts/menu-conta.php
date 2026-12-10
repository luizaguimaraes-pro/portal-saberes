<?php
/**
 * Menu da conta (topo): quem a pessoa é neste povo, os povos dela, atalhos de quem edita e as saídas.
 * Dados prontos em Portal::sessao() (plugin); aqui só a apresentação. Comportamento: assets/menu-conta.js.
 * $args: sessao (array), comunidade (bool: a capa tem a pintura e o painel "Área da comunidade").
 */
if (!defined('ABSPATH')) {
    exit;
}
['sessao' => $s, 'comunidade' => $comunidade] = $args;
$povos = $s['povos'] ?? [];
?>
<div class="menu-conta" data-menu-conta>
  <button class="btn-entrar btn-conta" type="button" aria-expanded="false" aria-controls="menu-conta-painel"
    aria-label="<?php echo esc_attr('Sua conta: ' . $s['nome']); ?>">
    <svg aria-hidden="true"><use href="#i-pessoa" /></svg><span><?php echo esc_html($s['primeiroNome']); ?></span>
  </button>

  <div class="menu-conta-painel" id="menu-conta-painel" hidden>
    <div class="mc-quem">
      <p class="mc-nome"><?php echo esc_html($s['nome']); ?></p>
      <?php if ($s['foraDoPovo']) : ?>
      <p class="mc-fora">Você não faz parte do povo <?php echo esc_html($s['povoAtual']); ?>. Aqui você vê só o acervo aberto.</p>
      <?php elseif ($s['papel'] !== '') : ?>
      <p class="mc-papel"><?php echo esc_html($s['papel']); ?><?php echo $s['povoAtual'] !== '' ? ' no acervo ' . esc_html($s['povoAtual']) : ''; ?></p>
      <?php endif; ?>
    </div>

    <?php if ($povos) : ?>
    <nav class="mc-povos" aria-label="Seus povos">
      <p class="mc-rotulo"><?php echo count($povos) > 1 ? 'Seus povos' : 'Seu povo'; ?></p>
      <ul>
        <?php foreach ($povos as $p) : ?>
        <li>
          <?php if ($p['atual']) : ?>
          <span class="mc-povo mc-povo-atual" aria-current="page"><span class="mc-ponto" aria-hidden="true"></span><?php echo esc_html($p['nome']); ?><small>você está aqui</small></span>
          <?php else : ?>
          <a class="mc-povo" href="<?php echo esc_url($p['url']); ?>"><span class="mc-ponto" aria-hidden="true"></span><?php echo esc_html($p['nome']); ?></a>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php elseif ($s['foraDoPovo']) : ?>
    <p class="mc-vazio">Sua conta ainda não faz parte de nenhum povo. Quem cria o acesso é a curadoria de cada povo.</p>
    <?php endif; ?>

    <?php if ($s['atalhos'] || $comunidade) : ?>
    <ul class="mc-acoes">
      <?php foreach ($s['atalhos'] as $a) : ?>
      <li><a href="<?php echo esc_url($a['url']); ?>"><?php echo esc_html($a['rotulo']); ?></a></li>
      <?php endforeach; ?>
      <?php if ($comunidade) : ?>
      <li><button type="button" data-abrir="comunidade" data-fechar-conta>Área da comunidade</button></li>
      <?php endif; ?>
    </ul>
    <?php endif; ?>

    <div class="mc-sair">
      <a class="mc-sair-aqui" href="<?php echo esc_url($s['urlSair']); ?>">Sair</a>
      <a class="mc-sair-todos" href="<?php echo esc_url($s['urlSairTodos']); ?>">Sair de todos os aparelhos</a>
    </div>
  </div>
</div>
