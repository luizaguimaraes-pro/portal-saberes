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

echo "\n$ok ok, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
