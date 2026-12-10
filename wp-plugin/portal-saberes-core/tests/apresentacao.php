<?php
/** Regra de origem da blindagem visual (puro PHP): php tests/apresentacao.php */
declare(strict_types=1);
require __DIR__ . '/../src/Apresentacao/Origem.php';
require __DIR__ . '/../src/Registrable.php';
require __DIR__ . '/../src/Apresentacao/Identidade.php';

use PortalSaberes\Apresentacao\Origem;

$ok = 0; $falhas = 0;
$t = static function (string $nome, bool $cond) use (&$ok, &$falhas): void { $cond ? $ok++ : $falhas++; echo ($cond ? '  ok   ' : '  FALHA ') . "$nome\n"; };
$o = (new Origem('/var/www/html/wp-content/plugins', ['portal-saberes-core', 'meu-seo'], 'portal-saberes'))->comHost('portal.test');

echo "== Endereços enfileirados\n";
$t('núcleo (wp-includes)', $o->urlPermitida('http://portal.test/wp-includes/css/admin-bar.min.css'));
$t('núcleo relativo (/wp-admin)', $o->urlPermitida('/wp-admin/css/forms.css'));
$t('nosso plugin', $o->urlPermitida('http://portal.test/wp-content/plugins/portal-saberes-core/assets/admin/painel.css'));
$t('nosso tema em site de povo', $o->urlPermitida('http://portal.test/xokleng/wp-content/themes/portal-saberes/assets/conta.css'));
$t('plugin permitido', $o->urlPermitida('http://portal.test/wp-content/plugins/meu-seo/x.css'));
$t('plugin de fora barrado', !$o->urlPermitida('http://portal.test/wp-content/plugins/tema-bonito/estilo.css'));
$t('outro tema barrado', !$o->urlPermitida('http://portal.test/wp-content/themes/twentytwenty/style.css'));
$t('CDN de terceiros barrado', !$o->urlPermitida('https://cdn.exemplo.com/wp-includes/falso.css'));
$t('wp-includes em outro domínio barrado', !$o->urlPermitida('https://mal.exemplo/wp-includes/x.css'));
$t('pasta parecida não engana (portal-saberes-core-falso)', !$o->urlPermitida('http://portal.test/wp-content/plugins/portal-saberes-core-falso/x.css'));

echo "== Arquivo das funções de gancho\n";
$t('função do núcleo fica', $o->arquivoPermitido('/var/www/html/wp-includes/general-template.php'));
$t('função do nosso plugin fica', $o->arquivoPermitido('/var/www/html/wp-content/plugins/portal-saberes-core/src/Plugin.php'));
$t('função de plugin de fora sai', !$o->arquivoPermitido('/var/www/html/wp-content/plugins/tema-bonito/tema.php'));
$t('mu-plugin fica (instalado pelo servidor)', $o->arquivoPermitido('/var/www/html/wp-content/mu-plugins/x.php'));
$t('arquivoDe acha o arquivo de um closure', Origem::arquivoDe(static fn() => 1) === __FILE__);
$t('arquivoDe de função inexistente é vazio', Origem::arquivoDe('nao_existe_nunca') === '');

// Identidade que o tema entrega: só entra o que passa na conferência
use PortalSaberes\Apresentacao\Identidade;
$css = Identidade::deConfig(['cores' => ['tinta' => '#112233', 'destaque' => 'red;}body{display:none', 'papel' => '#FFF'], 'fontes' => ['sans' => 'Inter, sans-serif', 'serifa' => 'x</style><script>'], 'raio' => 99])->css();
$t('cor válida vira variável dos componentes e do painel', str_contains($css, '--pc-tinta:#112233') && str_contains($css, '--ps-tinta:#112233'));
$t('cor com injeção ou curta fica de fora', !str_contains($css, 'display:none') && !str_contains($css, '--pc-papel:'));
$t('fonte segura entra, a com tag não', str_contains($css, '--pc-sans:Inter, sans-serif') && !str_contains($css, 'script'));
$t('raio fora de 0–24 fica de fora', !str_contains($css, '--pc-raio'));
$t('sem configuração, nada é impresso', Identidade::deConfig([])->css() === '');

// ---- Sem piscar ao carregar: o servidor desenha o que os scripts montariam ----
foreach (['esc_attr', 'esc_html'] as $f) {
    if (!function_exists($f)) { eval("function $f(\$t) { return htmlspecialchars((string) \$t, ENT_QUOTES, 'UTF-8'); }"); }
}
if (!function_exists('wp_json_encode')) { function wp_json_encode($v, $f = 0) { return json_encode($v, $f); } }
require_once __DIR__ . '/../src/Domain/Formulario/Regra.php';
foreach (['Entradas', 'Ajuda', 'NaoInformar', 'CampoPainel'] as $c) { require_once __DIR__ . "/../src/Apresentacao/$c.php"; }
use PortalSaberes\Apresentacao\Entradas;
use PortalSaberes\Apresentacao\CampoPainel;

$cfg = Entradas::config(5, 'e-mail', 'e-mails', 'nome@provedor.com', true);
$t('entradas: separa por linha, vírgula e espaço, minúsculas e sem repetir',
    Entradas::itens("A@x.org\nb@x.org, a@x.org  c@x.org;", true) === ['a@x.org', 'b@x.org', 'c@x.org']);
$p = Entradas::previa($cfg, "a@x.org\nb@x.org\nc@x.org\nd@x.org");
$t('prévia: inerte e fora do leitor de tela', str_contains($p, 'aria-hidden="true" inert'));
$t('prévia: 4 entradas, a 4ª escondida até "Ver mais"', substr_count($p, '<li class="entrada') === 4 && substr_count($p, '<li class="entrada" hidden') === 1);
$t('prévia: "Ver mais 1 e-mail" e "4 de 5 e-mails"', str_contains($p, 'Ver mais 1 e-mail') && str_contains($p, '4 de 5 e-mails'));
$t('prévia: cada entrada tem editar e remover', substr_count($p, 'entrada-acao remover') === 4 && substr_count($p, '<svg') === 4 * 2 + 2);
$t('prévia: e-mail incompleto marcado', str_contains(Entradas::previa($cfg, 'semarroba'), 'entrada invalida'));
$vazia = Entradas::previa($cfg, '');
$t('prévia vazia: sem lista nem rodapé visível', str_contains($vazia, 'entradas entradas-previa vazia') && str_contains($vazia, 'entradas-rodape" hidden'));
$cheia = Entradas::previa($cfg, 'a@x.org b@x.org c@x.org d@x.org e@x.org');
$t('prévia cheia: campo desligado com o aviso do máximo', str_contains($cheia, 'Você já colocou 5 e-mails, o máximo') && str_contains($cheia, ' disabled'));
$t('prévia com "Não informar": desabilitada', str_contains(Entradas::previa($cfg, 'a@x.org', true), 'desabilitada'));
$t('prévia escapa o texto', !str_contains(Entradas::previa(Entradas::config(5, 'item', 'itens', ''), '<b>'), '<b>'));

$campos = new CampoPainel([], ['resumo' => 'Olá', 'nome' => ''], static fn(string $n): bool => $n === 'nome');
ob_start();
$campos->campo('resumo', 'Resumo', '<textarea' . $campos->attrs('resumo') . ' maxlength="300">Olá</textarea>', 'Ajuda', '', true);
$campos->campo('nome', 'Nome', '<input type="text"' . $campos->attrs('nome') . '>', 'Ajuda', '', true);
$campos->campo('emails', 'E-mails', '<textarea' . $campos->attrs('emails') . ' data-entradas="{}" maxlength="1000"></textarea>', 'Ajuda', '', true);
$html = ob_get_clean();
$t('contador já vem do servidor com o tamanho atual', str_contains($html, '<p class="campo-contador" aria-hidden="true">3 de 300</p>'));
$t('campo de várias entradas não ganha contador de caracteres', substr_count($html, 'campo-contador') === 1);
$t('"Não informar" marcado: campo já desabilitado e com a classe recusado', str_contains($html, 'id="nome" name="nome" aria-describedby="ajuda-nome erro-nome" disabled') && str_contains($html, 'class="campo recusado"'));
$t('campo preenchido não sai desabilitado', !preg_match('/id="resumo"[^>]*disabled/', $html));

echo "\n== Telas com o visual do portal\n";
require_once __DIR__ . '/../src/Apresentacao/TelasDoAcervo.php';
$telas = new PortalSaberes\Apresentacao\TelasDoAcervo();
$t('registro na rede, menu "Vozes do Tempo"', $telas->eh('vozes-do-tempo_page_ps-registro-network', '', ''));
$t('registro na rede com o menu renomeado', $telas->eh('outro-nome_page_ps-registro-network', '', ''));
$t('registro fora da rede não conta', !$telas->eh('vozes-do-tempo_page_ps-registro', '', ''));
$t('tela do WordPress não conta', !$telas->eh('dashboard-network', '', ''));

echo "\n$ok ok, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
