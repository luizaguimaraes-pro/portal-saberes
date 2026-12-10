<?php
/**
 * Teste de integração da fila de arquivos (banco, trabalhador, exame e anexo de verdade):
 *   docker compose stop fila
 *   docker compose run --rm -T setup wp --url=<host>/xokleng eval-file /var/www/html/wp-content/plugins/portal-saberes-core/tests/fila-integracao.php
 *   docker compose start fila
 * O serviço "fila" precisa estar parado: ele pegaria as tarefas deste teste. Usa a conta de teste membro do povo,
 * grava só o que cria (códigos, saberes, anexos) e apaga tudo no fim.
 */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\Arquivo\InspetorArquivo;
use PortalSaberes\Domain\Fila\Tarefa;
use PortalSaberes\Envio\AnexoSeguro;
use PortalSaberes\Envio\AnexosNaFila;
use PortalSaberes\Envio\RecebimentoArquivos;
use PortalSaberes\Fila\Trabalhador;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\ClamAv;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\Esquema;
use PortalSaberes\Infrastructure\FilaRepository;
use PortalSaberes\Infrastructure\ImagemSegura;
use PortalSaberes\Infrastructure\Quarentena;
use PortalSaberes\Plugin;

global $wpdb;
$ok = 0; $falhas = 0;
$t = static function (string $nome, bool $cond, string $extra = '') use (&$ok, &$falhas): void {
    $cond ? $ok++ : $falhas++;
    echo ($cond ? '  ok   ' : '  FALHA ') . $nome . ($cond || $extra === '' ? '' : " -> $extra") . "\n";
};
$tab = Esquema::fila();
$fila = new FilaRepository();
$arquivos = new ArquivoRepository();
$quarentena = Quarentena::doAmbiente();
$blog = get_current_blog_id();
$membro = get_user_by('login', 'teste_xokleng_membro');
$outro = get_user_by('login', 'teste_xokleng_professor') ?: get_user_by('login', 'teste_kaingang_membro');
if ($blog !== 2 || !$membro || !$outro) {
    echo "Rode no site do povo Xokleng (--url=.../xokleng), com as contas de teste criadas (tests/contas-teste.php).\n";
    exit(1);
}
if (Trabalhador::dedicadoAtivo() && time() - (int) get_site_option(Trabalhador::BATIMENTO, 0) < 10) {
    echo "O serviço \"fila\" está no ar: pare com  docker compose stop fila  antes deste teste.\n";
    exit(1);
}
Trabalhador::sinal(); // o WP-Cron do site acha que o serviço dedicado está no ar e não rouba as tarefas do teste

$codigosTeste = []; // tudo o que este teste cria sai no fim
$postsTeste = [];
$cod = static function () use (&$codigosTeste): string { return $codigosTeste[] = bin2hex(random_bytes(16)); };
$linha = static fn(string $chave): ?array => $wpdb->get_row($wpdb->prepare("SELECT * FROM $tab WHERE chave = %s", $chave), ARRAY_A);
$estadoArquivo = static fn(string $c): string => (string) ($arquivos->buscar($c)['estado'] ?? '');
$disponivelAgora = static fn(string $chave) => $wpdb->query($wpdb->prepare("UPDATE $tab SET disponivel_em = NOW() WHERE chave = %s", $chave));
// Tarefas pendentes que não são deste teste ficam de fora enquanto ele roda
$alheias = (array) $wpdb->get_col("SELECT id FROM $tab WHERE estado = 'pendente'");
if ($alheias) {
    $wpdb->query("UPDATE $tab SET disponivel_em = NOW() + INTERVAL 1 DAY WHERE id IN (" . implode(',', array_map('intval', $alheias)) . ')');
}

$rest = static function (string $metodo, string $rota, array $params = [], ?string $corpo = null, ?int $usuario = null) use ($membro): WP_REST_Response {
    wp_set_current_user($usuario ?? $membro->ID);
    $r = new WP_REST_Request($metodo, '/portal/v1' . $rota);
    foreach ($params as $k => $v) {
        $r->set_param($k, $v);
    }
    if ($corpo !== null) {
        $r->set_header('Content-Type', 'application/octet-stream');
        $r->set_body($corpo);
    }
    return rest_do_request($r);
};
$png = static function (int $semente): string {
    $i = imagecreatetruecolor(40, 30);
    imagefill($i, 0, 0, imagecolorallocate($i, 40 + $semente % 200, 120, 60));
    ob_start(); imagepng($i); return (string) ob_get_clean();
};
// Envio completo pela API (como o navegador): devolve [código, resposta da última parte]
$enviar = static function (string $dados, string $nome) use ($rest, &$codigosTeste): array {
    $ini = $rest('POST', '/envios', ['nome' => $nome, 'tamanho' => strlen($dados)]);
    $c = (string) ($ini->get_data()['codigo'] ?? '');
    $c !== '' && $codigosTeste[] = $c;
    return [$c, $rest('POST', "/envios/$c", ['inicio' => 0], $dados)];
};
$trabalhador = Plugin::trabalhador();
$saber = static function (string $titulo, int $autor) use (&$postsTeste): int {
    return $postsTeste[] = (int) wp_insert_post(['post_type' => 'saber', 'post_status' => 'pending', 'post_title' => $titulo, 'post_author' => $autor]);
};

try {
    echo "== Fila no banco\n";
    $c1 = $cod();
    $ti = Tarefa::inspecionar($blog, $c1);
    $avisos = 0; $contaNova = static function () use (&$avisos): void { $avisos++; };
    add_action('portal_saberes/fila_nova', $contaNova);
    $t('enfileira uma tarefa nova', $fila->enfileirar($ti));
    $t('a mesma tarefa de novo não duplica', $fila->enfileirar($ti) && (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tab WHERE chave = %s", $ti->chave())) === 1);
    remove_action('portal_saberes/fila_nova', $contaNova);
    $t('avisa o agendador só quando a tarefa entra (a repetida idêntica não acorda ninguém)', $avisos === 1, "avisos=$avisos");
    $l = $linha($ti->chave());
    $t('nasce pendente, com prioridade e limite do tipo', $l['estado'] === 'pendente' && (int) $l['prioridade'] === 10 && (int) $l['max_tentativas'] === 4 && (int) $l['tentativas'] === 0);

    $pega = $fila->pegar('dono-a');
    $t('pegar marca a tarefa para um dono e conta a tentativa', $pega && $pega['id'] === (int) $l['id'] && $pega['tentativas'] === 1);
    $t('outro dono não pega a mesma tarefa', $fila->pegar('dono-b') === null);
    $t('só o dono conclui', !$fila->concluir($pega['id'], 'dono-b') && $fila->concluir($pega['id'], 'dono-a'));
    $l = $linha($ti->chave());
    $t('concluída fica "feita", sem dono nem trava', $l['estado'] === 'feita' && $l['dono'] === null && $l['travada_em'] === null);
    $t('concluir de novo não muda nada', !$fila->concluir($pega['id'], 'dono-a'));
    $t('enfileirar uma tarefa já feita faz ela valer de novo, do zero', $fila->enfileirar($ti) && ($l = $linha($ti->chave()))['estado'] === 'pendente' && (int) $l['tentativas'] === 0);

    // Dez tarefas, dez donos: cada uma sai uma vez só
    $chaves = [];
    foreach (range(1, 10) as $i) {
        $tk = Tarefa::inspecionar($blog, $cod());
        $fila->enfileirar($tk);
        $chaves[] = $tk->chave();
    }
    $ids = [];
    while ($p = $fila->pegar('dono-' . count($ids))) {
        $ids[] = $p['id'];
    }
    $t('cada tarefa é pega uma vez só (11 tarefas, 11 ids diferentes)', count($ids) === 11 && count(array_unique($ids)) === 11, count($ids) . ' pegas');
    $t('fila vazia: pegar devolve nada', $fila->pegar('dono-x') === null);
    $placarAntes = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tab WHERE chave IN (" . implode(',', array_fill(0, count($chaves), '%s')) . ") AND estado = 'processando'", ...$chaves));
    $t('todas ficaram "processando"', (int) $placarAntes === 10);

    $l = $linha($ti->chave());
    $vaiRepetir = $fila->falhar((int) $l['id'], (string) $l['dono'], 'antivírus fora do ar');
    $l = $linha($ti->chave());
    $espera = strtotime($l['disponivel_em']) - strtotime((string) $wpdb->get_var('SELECT NOW()'));
    $t('falha passageira volta para a fila', $vaiRepetir && $l['estado'] === 'pendente' && $l['dono'] === null && $l['erro'] === 'antivírus fora do ar');
    $t('com espera de 30 a 36 s na primeira falha', $espera >= 29 && $espera <= 37, "espera={$espera}s");
    $t('antes da espera, ninguém pega', $fila->pegar('dono-c') === null);
    $wpdb->query($wpdb->prepare("UPDATE $tab SET disponivel_em = NOW(), tentativas = 3 WHERE id = %d", $l['id']));
    $p = $fila->pegar('dono-d');
    $t('última tentativa: falha vira definitiva', $p && !$fila->falhar($p['id'], 'dono-d', 'de novo') && $linha($ti->chave())['estado'] === 'falhou');
    $t('falha só pelo dono atual', !$fila->falhar($p['id'], 'dono-d', 'x'));

    $l2 = $linha($chaves[0]);
    $t('erro de dado (definitiva) falha na primeira vez', !$fila->falhar((int) $l2['id'], (string) $l2['dono'], 'dado ruim', true) && $linha($chaves[0])['estado'] === 'falhou');

    $wpdb->query($wpdb->prepare("UPDATE $tab SET travada_em = NOW() - INTERVAL 1000 SECOND WHERE chave IN (%s, %s)", $chaves[1], $chaves[2]));
    $wpdb->query($wpdb->prepare("UPDATE $tab SET tentativas = max_tentativas WHERE chave = %s", $chaves[2]));
    $rec = $fila->recuperarTravadas();
    $porChave = array_column($rec, 'falhou', 'chave');
    $t('tarefa presa além do limite volta para a fila', ($porChave[$chaves[1]] ?? null) === false && $linha($chaves[1])['estado'] === 'pendente' && $linha($chaves[1])['dono'] === null);
    $t('presa sem tentativas sobrando vira falha', ($porChave[$chaves[2]] ?? null) === true && $linha($chaves[2])['estado'] === 'falhou');
    $t('tarefa rodando dentro do limite não é tocada', $linha($chaves[3])['estado'] === 'processando');
    $t('o dono antigo de uma tarefa recuperada não conclui mais', !$fila->concluir((int) $linha($chaves[1])['id'], (string) 'dono-2'));
    $wpdb->query($wpdb->prepare("UPDATE $tab SET dono = 'maquina-x:1:aa' WHERE chave = %s", $chaves[5]));
    $wpdb->query($wpdb->prepare("UPDATE $tab SET dono = 'maquina-xy:1:aa' WHERE chave = %s", $chaves[6]));
    $t('ao subir, o trabalhador devolve só as tarefas da própria máquina', $fila->devolverDaMaquina('maquina-x') === 1 && $linha($chaves[5])['estado'] === 'pendente' && $linha($chaves[6])['estado'] === 'processando');
    $t('nome de máquina vazio não devolve nada', $fila->devolverDaMaquina('') === 0);
    $cont = $fila->contagem();
    $t('contagem por estado', $cont['falhou'] >= 3 && $cont['processando'] >= 6, json_encode($cont));

    echo "== Restrições no banco\n";
    $wpdb->suppress_errors(true);
    $c0 = bin2hex(random_bytes(16)); $codigosTeste[] = $c0;
    $tenta = static fn(string $tipo, string $chave, int $b, string $dados, string $extra = '') =>
        $wpdb->query($wpdb->prepare("INSERT INTO $tab (tipo, chave, blog_id, dados, prioridade, max_tentativas$extra) VALUES (%s, %s, %d, %s, 10, 4" . ($extra ? ', 5' : '') . ')', $tipo, $chave, $b, $dados));
    $t('banco recusa chave fora do padrão', $tenta('inspecionar', 'inspecionar:XYZ', 2, '{"codigo":"x"}') === false);
    $t('banco recusa chave de outro tipo', $tenta('inspecionar', "anexar:$c0", 2, '{"codigo":"x"}') === false);
    $t('banco recusa dados que não são JSON', $tenta('inspecionar', "inspecionar:$c0", 2, 'não é json') === false);
    $t('banco recusa JSON que não é objeto', $tenta('inspecionar', "inspecionar:$c0", 2, '[1,2]') === false);
    $t('banco recusa site 0', $tenta('inspecionar', "inspecionar:$c0", 0, '{"codigo":"x"}') === false);
    $t('banco recusa mais tentativas que o limite', $tenta('inspecionar', "inspecionar:$c0", 2, '{"codigo":"x"}', ', tentativas') === false);
    $t('banco recusa tipo desconhecido', $tenta('apagar', "inspecionar:$c0", 2, '{"codigo":"x"}') === false);
    $t('banco recusa "processando" sem dono', $wpdb->query($wpdb->prepare("UPDATE $tab SET dono = NULL WHERE chave = %s", $chaves[3])) === false);
    $t('banco recusa "pendente" com dono', $wpdb->query($wpdb->prepare("UPDATE $tab SET estado = 'pendente' WHERE chave = %s", $chaves[3])) === false);
    $t('banco recusa chave repetida', $wpdb->query($wpdb->prepare("INSERT INTO $tab (tipo, chave, blog_id, dados, prioridade, max_tentativas) VALUES ('inspecionar', %s, 2, '{}', 10, 4)", $chaves[4])) === false);
    $wpdb->suppress_errors(false);
    // Limpa a parte do banco antes do fluxo real (o trabalhador não deve ver tarefas de códigos inexistentes)
    $wpdb->query("DELETE FROM $tab WHERE chave IN ('" . implode("','", array_map('esc_sql', array_merge($chaves, [$ti->chave()]))) . "')");

    echo "== Envio pela API: a última parte não espera o exame\n";
    $antes = microtime(true);
    [$cA, $res] = $enviar($png(1), 'retrato.png');
    $ms = (int) ((microtime(true) - $antes) * 1000);
    $t('última parte responde 202 "examinando"', $res->get_status() === 202 && ($res->get_data()['estado'] ?? '') === 'examinando', json_encode($res->get_data()));
    $t("e responde rápido ($ms ms, sem passar pelo antivírus)", $ms < 2000);
    $t('arquivo fica "examinando" e a inspeção entra na fila', $estadoArquivo($cA) === 'examinando' && ($linha("inspecionar:$cA")['estado'] ?? '') === 'pendente');
    $sit = $rest('GET', "/envios/$cA");
    $t('quem enviou acompanha: "examinando"', $sit->get_status() === 200 && $sit->get_data()['estado'] === 'examinando');
    $t('outra pessoa não vê o envio (404)', $rest('GET', "/envios/$cA", [], null, $outro->ID)->get_status() === 404);
    $seguro = new AnexoSeguro($arquivos, $quarentena);
    wp_set_current_user($membro->ID);
    $t('arquivo em exame não pode ser usado num saber', $seguro->conferir($cA, $membro->ID) === null);
    $t('e o motivo diz que ainda está em exame (não "perdido")', str_contains($seguro->motivoIndisponivel($cA, $membro->ID, 'perdido'), 'examinado'));
    $t('para outra pessoa, o motivo não revela o estado', $seguro->motivoIndisponivel($cA, $outro->ID, 'perdido') === 'perdido');
    $saude = new \PortalSaberes\Infrastructure\SaudePortal(\PortalSaberes\Infrastructure\Segredos\CofreSegredos::padrao(), ClamAv::doAmbiente(2), $fila);
    $t('saúde do site: fila andando, sem alerta', $saude->testarFila()['status'] !== 'critical', json_encode($saude->testarFila()['label']));
    $wpdb->query($wpdb->prepare("UPDATE $tab SET disponivel_em = NOW() - INTERVAL 20 MINUTE WHERE chave = %s", "inspecionar:$cA"));
    $t('saúde do site: tarefa parada há 20 min vira alerta crítico', $saude->testarFila()['status'] === 'critical');
    $t('envio em exame não aceita mais partes (409)', $rest('POST', "/envios/$cA", ['inicio' => 0], $png(1))->get_status() === 409);

    $placar = $trabalhador->processar(10, 60);
    $sit = $rest('GET', "/envios/$cA");
    $t('o trabalhador examina: arquivo aprovado', $placar['feitas'] >= 1 && $sit->get_data()['estado'] === 'aprovado' && $sit->get_data()['formato'] === 'png', json_encode([$placar, $sit->get_data()]));
    $t('tarefa de exame fica "feita"', $linha("inspecionar:$cA")['estado'] === 'feita');
    $t('rodar de novo não refaz nada', $trabalhador->processar(10, 5) === ['feitas' => 0, 'repetir' => 0, 'falhas' => 0]);

    echo "== Cancelado durante o exame\n";
    [$cB] = $enviar($png(2), 'cancelada.png');
    $t('quem enviou pode cancelar no meio do exame', $rest('DELETE', "/envios/$cB")->get_status() < 300 && $estadoArquivo($cB) === 'recusado');
    $trabalhador->processar(10, 30);
    $t('o exame vê o cancelamento e não aprova', $estadoArquivo($cB) === 'recusado' && $linha("inspecionar:$cB")['estado'] === 'feita' && !file_exists($quarentena->caminho($cB)));

    echo "== Antivírus fora do ar: tenta de novo e, no fim, desiste avisando\n";
    [$cC] = $enviar($png(3), 'sem-antivirus.png');
    $semAntivirus = new Trabalhador($fila, new RecebimentoArquivos($arquivos, $quarentena,
        new InspetorArquivo(new ClamAv((string) (getenv('PS_CLAMAV_HOST') ?: 'clamav'), 1, 2), Config::envio()),
        new ImagemSegura(), Config::envio(), $fila), new AnexosNaFila($arquivos, $fila, new AnexoSeguro($arquivos, $quarentena), $quarentena), 'teste');
    $p = $semAntivirus->processar(1, 30);
    $l = $linha("inspecionar:$cC");
    $t('sem antivírus: a tarefa volta para a fila', $p['repetir'] === 1 && $l['estado'] === 'pendente' && (int) $l['tentativas'] === 1, json_encode($p));
    $t('o arquivo continua em exame (nada passa sem antivírus)', $estadoArquivo($cC) === 'examinando');
    $wpdb->query($wpdb->prepare("UPDATE $tab SET disponivel_em = NOW(), tentativas = 3 WHERE chave = %s", "inspecionar:$cC"));
    $p = $semAntivirus->processar(1, 30);
    $reg = $arquivos->buscar($cC);
    $t('na última tentativa, desiste: arquivo recusado com motivo', $p['falhas'] === 1 && $reg['estado'] === 'recusado' && $reg['motivo'] !== '' && $linha("inspecionar:$cC")['estado'] === 'falhou', json_encode([$p, $reg['motivo'] ?? '']));
    $t('quem enviou vê a recusa', $rest('GET', "/envios/$cC")->get_data()['estado'] === 'recusado');

    echo "== Anexo pela fila\n";
    $postA = $saber('Teste da fila', $membro->ID);
    $anexos = new AnexosNaFila($arquivos, $fila, new AnexoSeguro($arquivos, $quarentena), $quarentena);
    wp_set_current_user($membro->ID);
    $rA = (new AnexoSeguro($arquivos, $quarentena))->conferir($cA, $membro->ID);
    $avisoEnvio = [];
    $ouve = static function (int $post, int $autor) use (&$avisoEnvio): void { $avisoEnvio[] = [$post, $autor]; };
    add_action(AnexosNaFila::AVISO_ENVIO, $ouve, 10, 2);
    $t('reserva o arquivo aprovado para o saber', $rA !== null && $anexos->reservar([$cA => $rA], $postA, 'envio') && $estadoArquivo($cA) === 'anexando');
    $l = $linha("anexar:$cA");
    $t('tarefa de anexo leva post, destino e capa', $l && json_decode($l['dados'], true) === ['codigo' => $cA, 'post' => $postA, 'destino' => 'envio', 'capa' => true]);
    $t('arquivo reservado não pode ser reservado de novo', !$arquivos->reservarAnexo($cA, $postA));
    $t('a curadoria ainda não foi avisada (arquivo não está guardado)', $avisoEnvio === []);
    $trabalhador->processar(10, 60);
    $anexo = (int) ($arquivos->buscar($cA)['anexo_id'] ?? 0);
    $t('arquivo vira anexo do saber', $anexo > 0 && (int) get_post_field('post_parent', $anexo) === $postA && $estadoArquivo($cA) === 'vinculado');
    $t('o anexo fica no nome de quem enviou', (int) get_post_field('post_author', $anexo) === $membro->ID);
    $t('primeira imagem vira capa', (int) get_post_thumbnail_id($postA) === $anexo);
    $t('arquivo sai da quarentena', !file_exists($quarentena->caminho($cA)));
    $t('curadoria avisada uma vez, quando o último arquivo foi guardado', $avisoEnvio === [[$postA, $membro->ID]], json_encode($avisoEnvio));
    $l = $linha("anexar:$cA");
    $wpdb->query($wpdb->prepare("UPDATE $tab SET estado = 'pendente', tentativas = 0 WHERE id = %d", $l['id']));
    $trabalhador->processar(10, 30);
    $t('tarefa de anexo repetida não duplica nem avisa de novo', count(get_children(['post_parent' => $postA, 'post_type' => 'attachment'])) === 1 && count($avisoEnvio) === 1);

    echo "== Saber apagado antes do anexo\n";
    [$cD] = $enviar($png(4), 'orfa.png');
    $trabalhador->processar(10, 60);
    $postB = $saber('Teste apagado', $membro->ID);
    wp_set_current_user($membro->ID);
    $anexos->reservar([$cD => (new AnexoSeguro($arquivos, $quarentena))->conferir($cD, $membro->ID)], $postB, 'envio');
    wp_trash_post($postB);
    $trabalhador->processar(10, 30);
    $t('saber na lixeira: arquivo recusado, sem anexo solto', $estadoArquivo($cD) === 'recusado' && !get_children(['post_parent' => $postB, 'post_type' => 'attachment']) && !file_exists($quarentena->caminho($cD)));

    echo "== Reserva desfeita e refeita para outro saber\n";
    [$cE] = $enviar($png(5), 'refeita.png');
    $trabalhador->processar(10, 60);
    $postC = $saber('Primeiro destino', $membro->ID);
    $postD = $saber('Destino final', $membro->ID);
    wp_set_current_user($membro->ID);
    $rE = (new AnexoSeguro($arquivos, $quarentena))->conferir($cE, $membro->ID);
    $anexos->reservar([$cE => $rE], $postC, 'conteudo');
    $arquivos->liberarAnexo($cE); // como o tudo-ou-nada faz quando outro arquivo do mesmo pedido falha
    $t('arquivo liberado volta a "aprovado"', $estadoArquivo($cE) === 'aprovado');
    $t('reservar para outro saber troca os dados da tarefa', $anexos->reservar([$cE => $rE], $postD, 'conteudo') && (int) json_decode($linha("anexar:$cE")['dados'], true)['post'] === $postD);
    $trabalhador->processar(10, 60);
    $anexoE = (int) ($arquivos->buscar($cE)['anexo_id'] ?? 0);
    $t('o arquivo vai para o saber certo', $anexoE > 0 && (int) get_post_field('post_parent', $anexoE) === $postD && !get_children(['post_parent' => $postC, 'post_type' => 'attachment']));

    echo "== Tudo ou nada\n";
    [$cF] = $enviar($png(6), 'parte-um.png');
    $trabalhador->processar(10, 60);
    $postE = $saber('Tudo ou nada', $membro->ID);
    wp_set_current_user($membro->ID);
    $rF = (new AnexoSeguro($arquivos, $quarentena))->conferir($cF, $membro->ID);
    $falso = $cod(); // código que não existe: a reserva dele falha
    $t('um arquivo inválido desfaz a reserva dos outros', !$anexos->reservar([$cF => $rF, $falso => $rF], $postE, 'envio') && $estadoArquivo($cF) === 'aprovado');
    $trabalhador->processar(10, 30);
    $t('a tarefa que sobrou não anexa nada', $estadoArquivo($cF) === 'aprovado' && !get_children(['post_parent' => $postE, 'post_type' => 'attachment']));
    remove_action(AnexosNaFila::AVISO_ENVIO, $ouve, 10);

    echo "== Tarefa com site inexistente ou dado corrompido\n";
    $cG = $cod();
    $fila->enfileirar(Tarefa::inspecionar(999999, $cG));
    $p = $trabalhador->processar(1, 10);
    $t('site que não existe: falha definitiva, sem repetir', $p['falhas'] === 1 && $linha("inspecionar:$cG")['estado'] === 'falhou' && (int) $linha("inspecionar:$cG")['tentativas'] === 1);
    $cH = $cod();
    $wpdb->query($wpdb->prepare("INSERT INTO $tab (tipo, chave, blog_id, dados, prioridade, max_tentativas) VALUES ('anexar', %s, 2, %s, 20, 5)", "anexar:$cH", '{"codigo":"' . $cH . '","post":"x"}'));
    $p = $trabalhador->processar(1, 10);
    $t('dado corrompido: falha definitiva com o motivo', $p['falhas'] === 1 && $linha("anexar:$cH")['estado'] === 'falhou' && $linha("anexar:$cH")['erro'] !== '');
} catch (Throwable $e) {
    $t('sem exceção', false, $e->getMessage() . ' em ' . basename($e->getFile()) . ':' . $e->getLine());
} finally {
    wp_set_current_user(0);
    foreach ($postsTeste as $p) {
        foreach (get_children(['post_parent' => $p, 'post_type' => 'attachment']) as $a) {
            wp_delete_attachment($a->ID, true);
        }
        wp_delete_post($p, true);
    }
    foreach ($codigosTeste as $c) {
        $quarentena->remover($c);
    }
    if ($codigosTeste) {
        $em = "'" . implode("','", array_map('esc_sql', $codigosTeste)) . "'";
        $wpdb->query("DELETE FROM $tab WHERE SUBSTRING_INDEX(chave, ':', -1) IN ($em)");
        $wpdb->query('DELETE FROM ' . Esquema::arquivos() . " WHERE codigo IN ($em)");
    }
    if ($alheias) {
        $wpdb->query("UPDATE $tab SET disponivel_em = NOW() WHERE id IN (" . implode(',', array_map('intval', $alheias)) . ')');
    }
    delete_site_option(Trabalhador::BATIMENTO);
}
echo "\n$ok ok, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
