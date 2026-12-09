<?php
/**
 * Desenha qualquer formulário definido no painel (Formulários): etapas numeradas e seus campos.
 * A definição vem pronta do plugin (extra.formulario); aqui só se escolhe o componente de cada tipo.
 * Tipo novo de campo = um caso no $componente abaixo.
 * $args: c (estado).
 */
if (!defined('ABSPATH')) {
    exit;
}
$c = $args['c'];
$etapas = $c['extra']['formulario'] ?? [];
$descricoes = $c['extra']['descricoes'] ?? [];
// O navegador preenche sozinho os campos que reconhece
$preencher = ['nome' => 'name', 'email' => 'email', 'instituicao' => 'organization'];
$etapas = array_values(array_filter($etapas, static fn(array $e): bool => $e['campos'] !== []));
$numerar = count($etapas) > 1;

// Escolhas viram cartões: rótulo + texto de apoio (quando o sistema tem um, como nos níveis de acesso)
$comDescricao = static function (array $f) use ($descricoes): array {
    $saida = [];
    foreach ($f['opcoes'] as $v => $r) {
        $saida[$v] = ['rotulo' => $r, 'descricao' => $descricoes[$f['chave']][$v] ?? ''];
    }
    return $saida;
};
$componente = static function (array $f) use ($c, $preencher, $comDescricao): void {
    $base = ['c' => $c, 'nome' => $f['chave'], 'rotulo' => $f['rotulo'], 'dica' => $f['dica']];
    $linha = static fn(array $extra) => get_template_part('parts/conta/campo', null, $base + $extra);
    $livre = static fn(array $extra) => get_template_part('parts/conta/campo-livre', null, $base + $extra);
    match ($f['tipo']) {
        'email' => $linha(['tipo' => 'email', 'autocomplete' => $preencher[$f['chave']] ?? 'email']),
        'telefone' => $linha(['tipo' => 'tel', 'autocomplete' => 'tel', 'modo' => 'tel']),
        'numero' => $linha(['modo' => 'numeric']),
        'data' => $linha(['tipo' => 'date']),
        'textarea' => $livre(['tipo' => 'textarea', 'linhas' => $f['max'] > 1000 ? 6 : 4]),
        'lista' => $livre(['tipo' => 'select', 'opcoes' => $f['opcoes'], 'vazio' => 'Escolha uma opção']),
        'escolha', 'multipla' => $livre([
            'tipo' => $f['tipo'] === 'escolha' ? 'radio' : 'multipla',
            'opcoes' => $comDescricao($f),
        ]),
        'aceite' => $livre(['tipo' => 'checkbox']),
        'arquivos' => get_template_part('parts/conta/campo-arquivos', null, ['c' => $c, 'campo' => $f]),
        default => $linha(['texto' => true, 'autocomplete' => $preencher[$f['chave']] ?? 'off']),
    };
};
?>
<?php foreach ($etapas as $i => $etapa) : ?>
<fieldset class="etapa">
  <legend class="passo"><?php if ($numerar) : ?><span class="passo-numero" aria-hidden="true"><?php echo (int) $i + 1; ?></span><?php endif; ?><?php echo esc_html($etapa['titulo']); ?></legend>
  <?php foreach ($etapa['campos'] as $f) { $componente($f); } ?>
</fieldset>
<?php endforeach; ?>
