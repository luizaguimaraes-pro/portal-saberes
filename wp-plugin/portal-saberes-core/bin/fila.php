<?php
/**
 * Trabalhador dedicado da fila do portal (serviço "fila" do Docker). Só roda na linha de comando:
 *   php bin/fila.php            → fica rodando: pega tarefas, dá sinal de vida, dorme quando não há nada
 *   php bin/fila.php --uma-vez  → processa o que houver e sai (testes e manutenção)
 *   php bin/fila.php --midia    → trabalhador isolado de mídia (serviço "midia": ffmpeg, exiftool): só tarefas de mídia
 *
 * Carrega o WordPress da rede sem servidor web. Sai sozinho depois de uma hora ou se a memória passar
 * do limite (o Docker sobe de novo): evita processo velho acumulando memória. Com pcntl, termina a tarefa
 * atual antes de parar (docker stop); sem pcntl, a tarefa interrompida volta para a fila quando o serviço sobe de novo.
 * Cada tarefa vira uma linha JSON no log (docker compose logs fila).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$opcoes = getopt('', ['uma-vez', 'raiz:', 'midia']);
$midia = isset($opcoes['midia']);
$raiz = rtrim((string) ($opcoes['raiz'] ?? getenv('PS_WP_RAIZ') ?: dirname(__DIR__, 4)), '/');
if (!is_file("$raiz/wp-load.php")) {
    fwrite(STDERR, "WordPress não encontrado em $raiz (use --raiz ou PS_WP_RAIZ)\n");
    exit(2);
}

// Requisição "de mentira" para a rede (multisite precisa saber o domínio e o caminho do site principal)
$_SERVER['HTTP_HOST'] = (string) (getenv('PS_DOMINIO') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
define('WP_USE_THEMES', false);
define('PS_TRABALHADOR', true);
if ($midia) {
    define('PS_TRABALHADOR_MIDIA', true); // só aqui o WordPress gera tamanhos de imagem (MidiaNaFila)
}
require "$raiz/wp-load.php";

$log = static function (array $dados): void {
    fwrite(STDOUT, json_encode(['quando' => gmdate('c')] + $dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
};
$trabalhador = PortalSaberes\Plugin::trabalhador();
$tipos = $midia ? [PortalSaberes\Domain\Fila\TipoTarefa::Midia] : null; // null = os comuns
$papel = $midia ? 'midia' : 'fila';
PortalSaberes\Infrastructure\Esquema::garantir();
if (!isset($opcoes['uma-vez']) && ($devolvidas = (new PortalSaberes\Infrastructure\FilaRepository())->devolverDaMaquina((string) gethostname()))) {
    $log(['evento' => 'devolvidas', 'quantas' => $devolvidas]); // tarefas que a vida anterior deste serviço deixou pela metade
}

if (isset($opcoes['uma-vez'])) {
    PortalSaberes\Fila\Trabalhador::sinal($papel);
    $placar = $trabalhador->processar(1000, 3600, $log, $tipos);
    $log(['evento' => 'fim', 'placar' => $placar]);
    exit(0);
}

$parar = false;
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    foreach ([SIGTERM, SIGINT] as $sinal) {
        pcntl_signal($sinal, static function () use (&$parar): void { $parar = true; });
    }
}
$limiteMemoria = 200 * 1024 * 1024;
$fim = time() + 3600;
$log(['evento' => 'inicio', 'papel' => $papel, 'pid' => getmypid(), 'pcntl' => function_exists('pcntl_async_signals')]);

while (!$parar && time() < $fim && memory_get_usage(true) < $limiteMemoria) {
    PortalSaberes\Fila\Trabalhador::sinal($papel);
    // Uma tarefa por volta: o sinal de vida e o pedido de parada são conferidos entre uma e outra
    $placar = $trabalhador->processar(1, 900, $log, $tipos);
    if (array_sum($placar) > 0) {
        continue;
    }
    // Fila vazia: dorme 2 s em pedaços curtos, para parar rápido quando pedirem
    for ($i = 0; $i < 20 && !$parar; $i++) {
        usleep(100000);
    }
}
$log(['evento' => 'saida', 'motivo' => $parar ? 'pedido' : (time() >= $fim ? 'tempo' : 'memoria'), 'memoria_mb' => round(memory_get_usage(true) / 1048576)]);
exit(0);
