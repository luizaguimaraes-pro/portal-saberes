<?php
/**
 * Formulários definidos no painel (puro PHP, sem WordPress): php tests/formularios.php
 * Cobre: fábrica válida, travas dos essenciais, campos livres, opções, tipos e a validação das respostas.
 */
declare(strict_types=1);

spl_autoload_register(static function (string $c): void {
    $f = __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, strlen('PortalSaberes\\'))) . '.php';
    if (str_starts_with($c, 'PortalSaberes\\') && is_file($f)) {
        require $f;
    }
});

use PortalSaberes\Domain\Paginacao;
use PortalSaberes\Domain\Formulario\{Definicao, EnvioMaterial, Esqueleto, EsqueletoPedido, PedidoMaterial, Regra};

$ok = 0; $falhas = 0;
$t = static function (string $nome, bool $cond) use (&$ok, &$falhas): void {
    $cond ? $ok++ : $falhas++;
    echo ($cond ? '  ok   ' : '  FALHA ') . $nome . "\n";
};
$pedido = new EsqueletoPedido();
$base = $pedido->fabrica();
$com = static function (callable $muda) use ($base): array { $d = $base; $muda($d); return $d; };
$erros = static fn(array $d) => Definicao::deArray($d, new EsqueletoPedido())[1];

echo "== Fábrica\n";
foreach (Esqueleto::todos() as $id => $e) {
    $t("fábrica de $id é válida", $e->padrao() instanceof Definicao);
}

echo "== Travas dos essenciais\n";
$t('não remove campo essencial', (bool) $erros($com(fn(&$d) => array_splice($d['etapas'][0]['campos'], 1, 1))));
$t('não muda o tipo de um essencial', (bool) $erros($com(fn(&$d) => $d['etapas'][0]['campos'][1]['tipo'] = 'texto')));
$t('não afrouxa o mínimo do banco (mensagem ≥ 20)', (bool) $erros($com(fn(&$d) => $d['etapas'][1]['campos'][2]['min'] = 5)));
$t('não passa do teto do banco (mensagem ≤ 2000)', (bool) $erros($com(fn(&$d) => $d['etapas'][1]['campos'][2]['max'] = 9000)));
$t('essencial obrigatório continua obrigatório', Definicao::deArray($com(fn(&$d) => $d['etapas'][0]['campos'][0]['obrigatorio'] = false), $pedido)[0]->campos()['nome']->obrigatorio);
$t('muda texto e dica de um essencial', $erros($com(fn(&$d) => $d['etapas'][0]['campos'][0]['rotulo'] = 'Nome completo')) === []);
$t('troca as opções de finalidade', $erros($com(fn(&$d) => $d['etapas'][1]['campos'][1]['opcoes'] = [['valor' => 'tcc', 'rotulo' => 'TCC']])) === []);

echo "== Campos livres\n";
$livre = fn(array $c) => $com(fn(&$d) => $d['etapas'][0]['campos'][] = $c);
$t('aceita campo novo com chave c_*', $erros($livre(['chave' => 'c_cidade', 'tipo' => 'texto', 'rotulo' => 'Cidade', 'max' => 80])) === []);
$t('recusa chave que colide com o WordPress (name)', (bool) $erros($livre(['chave' => 'name', 'tipo' => 'texto', 'rotulo' => 'X'])));
$t('recusa chave repetida', (bool) $erros($livre(['chave' => 'email', 'tipo' => 'email', 'rotulo' => 'Outro'])));
$t('recusa tipo inexistente', (bool) $erros($livre(['chave' => 'c_x', 'tipo' => 'script', 'rotulo' => 'X'])));
$t('recusa campo livre de arquivos', (bool) $erros($livre(['chave' => 'c_x', 'tipo' => 'arquivos', 'rotulo' => 'X'])));
$t('recusa lista sem opções', (bool) $erros($livre(['chave' => 'c_x', 'tipo' => 'lista', 'rotulo' => 'X'])));
$t('recusa opção com valor inválido', (bool) $erros($livre(['chave' => 'c_x', 'tipo' => 'lista', 'rotulo' => 'X', 'opcoes' => [['valor' => '<b>', 'rotulo' => 'B']]])));
$t('recusa opções repetidas', (bool) $erros($livre(['chave' => 'c_x', 'tipo' => 'escolha', 'rotulo' => 'X', 'opcoes' => [['valor' => 'a', 'rotulo' => 'A'], ['valor' => 'a', 'rotulo' => 'B']]])));
$t('recusa mínimo maior que máximo', (bool) $erros($livre(['chave' => 'c_x', 'tipo' => 'texto', 'rotulo' => 'X', 'min' => 50, 'max' => 10])));
[$d] = Definicao::deArray($livre(['chave' => 'c_x', 'tipo' => 'texto', 'rotulo' => '<script>alert(1)</script>Bairro']), $pedido);
$t('tira tags do rótulo', $d && $d->campos()['c_x']->rotulo === 'alert(1)Bairro');
$t('recusa etapa sem título', (bool) $erros($com(fn(&$d) => $d['etapas'][0]['titulo'] = '')));
$t('recusa mais de 8 etapas', (bool) $erros($com(fn(&$d) => $d['etapas'] = array_merge($d['etapas'], array_fill(0, 7, ['titulo' => 'E', 'campos' => []])))));

echo "== Respostas\n";
// Opcionais que a resposta não traz: "Não informar" marcado (sem isso, a regra pede preencher ou marcar)
$semResposta = static fn(Definicao $d, array $entrada): array => array_fill_keys(array_map(static fn(string $k): string => $k . Regra::RECUSA,
    array_keys(array_filter($d->regras(), static fn(Regra $g, string $k): bool => $g->naoInformar && !isset($entrada[$k]), ARRAY_FILTER_USE_BOTH))), '1');
[$def] = Definicao::deArray($com(function (&$d) {
    $d['etapas'][0]['campos'][] = ['chave' => 'c_idade', 'tipo' => 'numero', 'rotulo' => 'Idade', 'min' => 1, 'max' => 120];
    $d['etapas'][0]['campos'][] = ['chave' => 'c_dia', 'tipo' => 'data', 'rotulo' => 'Data da visita'];
    $d['etapas'][0]['campos'][] = ['chave' => 'c_temas', 'tipo' => 'multipla', 'rotulo' => 'Temas', 'obrigatorio' => true, 'max' => 2,
        'opcoes' => [['valor' => 'canto', 'rotulo' => 'Canto'], ['valor' => 'pintura', 'rotulo' => 'Pintura'], ['valor' => 'lingua', 'rotulo' => 'Língua']]];
}), $pedido);
$valido = ['nome' => 'Ana Souza', 'email' => 'ana@exemplo.org', 'material' => 'Canto da colheita', 'finalidade' => 'escola',
    'mensagem' => 'Para uma aula sobre música indígena no 7º ano.', 'aceite' => '1', 'c_idade' => '30', 'c_dia' => '2026-12-09', 'c_temas' => ['canto', 'lingua']];
$valido += $semResposta($def, $valido);
$r = PedidoMaterial::de($def, $valido);
$t('resposta completa é válida', $r->validar() === []);
$t('retrato usa os rótulos', in_array(['chave' => 'c_temas', 'rotulo' => 'Temas', 'valor' => 'Canto, Língua'], $r->respostas(true), true));
$t('rótulo da finalidade', $r->finalidadeRotulo() !== '' && $r->finalidadeRotulo() !== 'escola');
$e = fn(array $muda) => PedidoMaterial::de($def, array_merge($valido, $muda))->validar();
$t('finalidade fora da lista', isset($e(['finalidade' => 'hackear'])['finalidade']));
$t('número fora da faixa', isset($e(['c_idade' => '500'])['c_idade']));
$t('número com letras', isset($e(['c_idade' => '3e5'])['c_idade']));
$t('data que não existe (31/02)', isset($e(['c_dia' => '2026-02-31'])['c_dia']));
$t('várias escolhas acima do máximo', isset($e(['c_temas' => ['canto', 'pintura', 'lingua']])['c_temas']));
$t('várias escolhas com opção inventada', isset($e(['c_temas' => ['canto', 'x']])['c_temas']));
$t('várias escolhas como texto vira vazio', isset($e(['c_temas' => 'canto'])['c_temas']));
$t('campo fora da definição é ignorado', !array_key_exists('admin', PedidoMaterial::de($def, $valido + ['admin' => '1'])->valores));
$t('nome com caractere de controle', isset($e(['nome' => "Ana\x07"])['nome']));

echo "== Envio\n";
$env = Esqueleto::de('envio')->padrao()->comFontes(['areas' => ['cantos' => 'Cantos'], 'niveis' => ['povo' => 'Povo', 'publico' => 'Público']]);
$base = ['titulo' => 'Canto', 'descricao' => 'Gravação do canto da colheita na aldeia.', 'area' => 'cantos', 'autoria' => 'Família Patté', 'nivel' => 'povo', 'consentimento' => '1', 'arquivos' => [str_repeat('a', 32)]];
$base += $semResposta($env, $base);
$t('envio válido', EnvioMaterial::deEnvio($env, $base)->validar() === []);
$t('área de outro povo é recusada', isset(EnvioMaterial::deEnvio($env, ['area' => 'outra'] + $base)->validar()['area']));
$t('sem arquivos é recusado', isset(EnvioMaterial::deEnvio($env, ['arquivos' => []] + $base)->validar()['arquivos']));
$t('regras do navegador sem arquivos', !isset($env->regrasNavegador()['arquivos']) && isset($env->regrasNavegador()['area']['opcoes']));

// Editor do acervo: rascunho só pede título; publicar pede texto e área
$ed = fn(array $e) => PortalSaberes\Domain\Conteudo\EdicaoConteudo::de($e + ['titulo' => 'Saber bom'], ['area_saber' => [2, 3]])->validar();
$t('rascunho sem texto e sem área passa', $ed(['acao' => 'rascunho']) === []);
$t('publicar sem texto é recusado', isset($ed(['acao' => 'publicar', 'termos' => ['area_saber' => [2]]])['conteudo']));
$t('publicar com só espaços e &nbsp; é recusado', isset($ed(['acao' => 'publicar', 'conteudo' => '<p>&nbsp; </p>', 'termos' => ['area_saber' => [2]]])['conteudo']));
$t('publicar sem área é recusado', isset($ed(['acao' => 'revisao', 'conteudo' => '<p>Texto</p>'])['termos']));
$t('publicar completo passa', $ed(['acao' => 'publicar', 'conteudo' => '<p>Texto</p>', 'termos' => ['area_saber' => [3]]]) === []);
$t('tipo sem áreas publica sem área', PortalSaberes\Domain\Conteudo\EdicaoConteudo::de(['titulo' => 'Pergunta', 'acao' => 'publicar', 'conteudo' => 'x'], [])->validar() === []);
$t('título curto é recusado', isset($ed(['titulo' => 'ab', 'acao' => 'rascunho'])['titulo']));
// Mídia: links conferidos dos dois lados
$m = fn(array $e) => PortalSaberes\Domain\MidiaSaber::validar($e);
$t('YouTube: id, watch e youtu.be passam', $m(['ps_youtube_url' => 'dQw4w9WgXcQ']) === [] && $m(['ps_youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']) === [] && $m(['ps_youtube_url' => 'https://youtu.be/dQw4w9WgXcQ']) === []);
$t('YouTube: outro site é recusado', isset($m(['ps_youtube_url' => 'https://vimeo.com/123'])['ps_youtube_url']));
$t('PDF: javascript: é recusado', isset($m(['ps_pdf_url' => 'javascript:alert(1)'])['ps_pdf_url']));
$t('mídia vazia sem "Não informar" pede escolha', count($m(['ps_youtube_url' => '', 'ps_pdf_url' => '', 'ps_tipo_midia' => ''])) === 3);
$t('mídia com "Não informar" passa e ignora o valor', $m(['ps_youtube_url' => 'lixo', 'ps_youtube_url__nao' => '1', 'ps_pdf_url__nao' => '1', 'ps_tipo_midia__nao' => '1']) === []);
$t('quadro fora da tela não é cobrado', $m([]) === []);

echo "== Não informar\n";
$t('opcional vazio sem marcar é recusado', isset(PedidoMaterial::de($def, array_diff_key($valido, ['c_idade__nao' => 1, 'c_idade' => 1]))->validar()['c_idade']));
$t('opcional recusado passa e fica vazio', ($x = PedidoMaterial::de($def, ['c_idade' => '999', 'c_idade__nao' => '1'] + $valido)) && !isset($x->validar()['c_idade']) && $x->valor('c_idade') === '' && in_array('c_idade', $x->recusados, true));
$t('retrato mostra "Não informado"', in_array(['chave' => 'c_dia', 'rotulo' => 'Data da visita', 'valor' => 'Não informado'], PedidoMaterial::de($def, ['c_dia__nao' => '1'] + $valido)->respostas(true), true));
$t('obrigatório ignora "Não informar"', isset(PedidoMaterial::de($def, ['c_temas' => [], 'c_temas__nao' => '1'] + $valido)->validar()['c_temas']));
$t('regra do navegador avisa', !empty($def->regrasNavegador()['c_idade']['naoInformar']) && empty($def->regrasNavegador()['nome']['naoInformar']));
$ed2 = fn(array $e) => PortalSaberes\Domain\Conteudo\EdicaoConteudo::de($e + ['titulo' => 'Saber bom', 'acao' => 'publicar', 'conteudo' => '<p>Texto</p>'], [])->validar();
$t('rascunho com resumo vazio passa (só pede título)', $ed2(['acao' => 'rascunho', 'resumo' => '']) === []);
$t('rascunho ainda confere o que foi escrito', isset($ed2(['acao' => 'rascunho', 'resumo' => str_repeat('a', 601)])['resumo']));
$t('mídia vazia no rascunho passa', PortalSaberes\Domain\MidiaSaber::validar(['ps_youtube_url' => '', 'ps_pdf_url' => '', 'ps_tipo_midia' => ''], false) === []);
$t('mídia inválida no rascunho é recusada', isset(PortalSaberes\Domain\MidiaSaber::validar(['ps_pdf_url' => 'javascript:x'], false)['ps_pdf_url']));
$t('resumo vazio sem marcar é recusado', isset($ed2(['resumo' => ''])['resumo']));
$t('resumo recusado passa', $ed2(['resumo' => '', 'resumo__nao' => '1']) === []);
$t('formato longo é recusado', isset($m(['ps_tipo_midia' => str_repeat('a', 41)])['ps_tipo_midia']));

// Áreas do acervo
$area = fn(array $e) => PortalSaberes\Domain\Conteudo\EdicaoArea::de($e + ['nome' => 'Cantos e danças', 'pai' => '0', 'endereco__nao' => '1', 'descricao__nao' => '1', 'rotulo__nao' => '1', 'capa__nao' => '1'], [2, 3]);
$t('área válida passa', $area([])->validar() === []);
$t('área: opcional vazio sem marcar é recusado', isset($area(['descricao__nao' => '', 'descricao' => ''])->validar()['descricao']));
$t('área: nome curto ou com símbolo é recusado', isset($area(['nome' => 'x'])->validar()['nome']) && isset($area(['nome' => '<b>Arte</b>'])->validar()['nome']));
$t('área: endereço em minúsculas e válido', $area(['endereco__nao' => '', 'endereco' => 'Cantos-E-Dancas'])->endereco === 'cantos-e-dancas' && isset($area(['endereco__nao' => '', 'endereco' => 'com espaço'])->validar()['endereco']));
$t('área: capa só por código de envio (link é recusado)', isset($area(['capa__nao' => '', 'capa' => 'https://x.org/a.jpg'])->validar()['capa']) && $area(['capa__nao' => '', 'capa' => str_repeat('ab', 16)])->validar() === []);
$t('área: sem capa nem "Não informar" é recusado', isset($area(['capa__nao' => ''])->validar()['capa']));
$capaMantida = PortalSaberes\Domain\Conteudo\EdicaoArea::de(['nome' => 'Arte', 'pai' => '0', 'endereco__nao' => '1', 'descricao__nao' => '1', 'rotulo__nao' => '1'], [], true);
$t('área: capa atual vale como preenchida', $capaMantida->validar() === [] && $capaMantida->capa === '');
$t('área: mãe fora da lista é recusada', isset($area(['pai' => '9'])->validar()['pai']) && isset($area(['pai' => 'abc'])->validar()['pai']) && $area(['pai' => '3'])->validar() === []);
$t('área: recusado fica vazio', $area(['rotulo' => 'Algo'])->rotulo === '');

// Paginação
$t('paginação: 12 itens em 9 por página = 2 páginas', (new Paginacao(1, 9, 12))->paginas() === 2 && (new Paginacao(2, 9, 12))->deslocamento() === 9);
$t('paginação: página além do fim não existe', !(new Paginacao(3, 9, 12))->existe() && (new Paginacao(1, 9, 0))->existe());
$t('paginação: só dígitos sem zero à esquerda', Paginacao::lerPagina('2') === 2 && Paginacao::lerPagina('02') === 0 && Paginacao::lerPagina('abc') === 0 && Paginacao::lerPagina('') === 1 && Paginacao::lerPagina('99999') === 0);
$t('paginação: posição vira página', Paginacao::paginaDaPosicao(0, 9) === 1 && Paginacao::paginaDaPosicao(8, 9) === 1 && Paginacao::paginaDaPosicao(9, 9) === 2);
$t('paginação: números com salto', (new Paginacao(6, 9, 9 * 12))->numeros() === [1, null, 5, 6, 7, null, 12] && (new Paginacao(1, 9, 27))->numeros() === [1, 2, 3]);

echo "\n$ok ok, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
