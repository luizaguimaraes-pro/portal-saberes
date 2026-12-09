<?php
/** Telas sem formulário: saiu, e-mail enviado, senha salva, link inválido, conteúdo restrito. */
if (!defined('ABSPATH')) {
    exit;
}
['c' => $c, 'tx' => $tx, 'capa' => $capa, 'prefixo' => $p] = $args;
$u = $c['urls'];
// tela => [ícone, [rótulo, url, classe]...]
$acoes = [
    'saiu'          => ['ok', [['Voltar à capa', $u['capa'], 'primario'], ['Entrar de novo', $u['entrar'], 'contorno']]],
    'saiu-todos'    => ['ok', [['Voltar à capa', $u['capa'], 'primario'], ['Entrar de novo', $u['entrar'], 'contorno']]],
    'enviado'       => ['carta', [['Voltar para entrar', $u['entrar'], 'primario'], ['Pedir outro link', $u['recuperar'], 'contorno']]],
    'nova-senha-ok' => ['ok', [['Entrar no acervo', $u['entrar'], 'primario']]],
    'link-invalido' => ['alerta', [['Pedir outro link', $u['recuperar'], 'primario'], ['Voltar para entrar', $u['entrar'], 'contorno']]],
    'sem-acesso'    => ['cadeado', [['Voltar à capa', $u['capa'], 'primario'], ['Entrar com outra conta', $u['trocar'], 'contorno']]],
    'material-enviado' => ['ok', [['Enviar outro material', $u['enviar'], 'primario'], ['Voltar à capa', $u['capa'], 'contorno']]],
    'pedido-enviado' => ['carta', [['Voltar à capa', $u['capa'], 'primario']]],
    'envio-sem-povo' => ['cadeado', [
        ...array_map(static fn(array $p): array => ['Enviar ao acervo ' . $p['nome'], trailingslashit($p['url']) . 'enviar/', 'contorno'], array_slice($c['povos'], 0, 3)),
        ['Voltar à capa', $u['capa'], 'contorno'],
    ]],
    // Os povos da pessoa vêm primeiro: é o caminho que ela provavelmente procurava
    'fora-do-povo'  => ['cadeado', [
        ...array_map(static fn(array $p): array => ['Ir para o acervo ' . $p['nome'], $p['url'], 'contorno'], array_slice($c['povos'], 0, 3)),
        ['Ver o acervo aberto daqui', $u['capa'], 'contorno'],
        ['Entrar com outra conta', $u['trocar'], 'contorno'],
    ]],
][$c['tela']] ?? ['ok', [['Voltar à capa', $u['capa'], 'primario']]];
if (in_array($c['tela'], ['fora-do-povo', 'envio-sem-povo'], true)) {
    $acoes[1][0][2] = 'primario'; // o primeiro caminho é o destaque
}
$icones = [
    'ok'      => 'M229.66,77.66l-128,128a8,8,0,0,1-11.32,0l-56-56a8,8,0,0,1,11.32-11.32L96,188.69,218.34,66.34a8,8,0,0,1,11.32,11.32Z',
    'carta'   => 'M224,48H32a8,8,0,0,0-8,8V192a16,16,0,0,0,16,16H216a16,16,0,0,0,16-16V56A8,8,0,0,0,224,48Zm-96,85.15L52.57,64H203.43ZM98.71,128,40,181.81V74.19Zm11.84,10.85,12,11.05a8,8,0,0,0,10.82,0l12-11.05,58,53.15H52.57ZM157.29,128,216,74.18V181.82Z',
    'alerta'  => 'M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm0,192a88,88,0,1,1,88-88A88.1,88.1,0,0,1,128,216Zm-8-80V80a8,8,0,0,1,16,0v56a8,8,0,0,1-16,0Zm20,36a12,12,0,1,1-12-12A12,12,0,0,1,140,172Z',
    'cadeado' => 'M208,80H176V56a48,48,0,0,0-96,0V80H48A16,16,0,0,0,32,96V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V96A16,16,0,0,0,208,80ZM96,56a32,32,0,0,1,64,0V80H96ZM208,208H48V96H208V208Z',
];
[$icone, $botoes] = $acoes;
?>
<span class="conta-icone conta-icone-<?php echo esc_attr($icone); ?>" aria-hidden="true"><svg viewBox="0 0 256 256"><path fill="currentColor" d="<?php echo esc_attr($icones[$icone]); ?>"/></svg></span>
<h2 id="titulo-cartao"><?php echo $tx($p . '_cartao'); ?></h2>
<?php
$lista = array_filter([1, 2, 3], static fn(int $n): bool => $capa->texto($p . '_item_' . $n) !== '');
if ($lista) : ?>
<ul class="conta-lista">
  <?php foreach ($lista as $n) : ?><li><?php echo $tx($p . '_item_' . $n); ?></li><?php endforeach; ?>
</ul>
<?php endif; ?>
<div class="conta-acoes">
  <?php foreach ($botoes as [$rotulo, $url, $classe]) : ?>
  <a class="btn btn-<?php echo esc_attr($classe); ?> btn-largo" href="<?php echo esc_url($url); ?>"><?php echo esc_html($rotulo); ?></a>
  <?php endforeach; ?>
</div>
