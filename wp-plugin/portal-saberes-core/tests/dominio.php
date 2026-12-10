<?php
/**
 * Testes do domínio de acesso, sem WordPress:  php tests/dominio.php
 * Sai com código 1 se algum falhar.
 */
declare(strict_types=1);

spl_autoload_register(static function (string $c): void {
    $f = __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, strlen('PortalSaberes\\'))) . '.php';
    if (str_starts_with($c, 'PortalSaberes\\') && is_file($f)) {
        require $f;
    }
});

use PortalSaberes\Domain\AccessPolicy;
use PortalSaberes\Domain\CredenciaisLogin;
use PortalSaberes\Domain\NivelAcesso as N;
use PortalSaberes\Domain\NovaSenha;
use PortalSaberes\Domain\Identificador;
use PortalSaberes\Domain\ChaveObjeto as K;
use PortalSaberes\Domain\Visibilidade as Vis;
use PortalSaberes\Infrastructure\Armazenamento\AssinaturaS3;
use PortalSaberes\Domain\Visitante as V;

$falhas = 0;
$total = 0;
function confere(string $nome, mixed $obtido, mixed $esperado): void
{
    global $falhas, $total;
    $total++;
    if ($obtido !== $esperado) {
        $falhas++;
        echo "FALHOU  $nome: esperado ", var_export($esperado, true), ', veio ', var_export($obtido, true), "\n";
    }
}

$p = new AccessPolicy();
$perfis = [
    'anonimo'        => V::anonimo(),
    'logado-outro'   => new V(logado: true),
    'membro'         => new V(logado: true, membroDoPovo: true),
    'professor'      => new V(logado: true, membroDoPovo: true, professor: true),
    'prof-outro'     => new V(logado: true, professor: true),
    'curador'        => new V(logado: true, membroDoPovo: true, curador: true),
];
// perfil => [publico, povo, professores]
$tabela = [
    'anonimo'      => [true, false, false],
    'logado-outro' => [true, false, false],
    'membro'       => [true, true, false],
    'professor'    => [true, true, true],
    'prof-outro'   => [true, false, false],
    'curador'      => [true, true, true],
];
foreach ($tabela as $perfil => [$pub, $povo, $prof]) {
    confere("$perfil vê publico", $p->podeVer($perfis[$perfil], N::Publico), $pub);
    confere("$perfil vê povo", $p->podeVer($perfis[$perfil], N::Povo), $povo);
    confere("$perfil vê professores", $p->podeVer($perfis[$perfil], N::Professores), $prof);
}
confere('visiveis membro', array_map(fn($n) => $n->value, $p->visiveis($perfis['membro'])), ['publico', 'povo']);
confere('anonimo precisa entrar', $p->precisaEntrar($perfis['anonimo']), true);
confere('logado não precisa entrar', $p->precisaEntrar($perfis['logado-outro']), false);
// Sessão única na rede, permissão por povo: só quem entrou sem fazer parte daqui vê o aviso
foreach (['anonimo' => false, 'logado-outro' => true, 'prof-outro' => true, 'membro' => false, 'professor' => false, 'curador' => false] as $perfil => $esperado) {
    confere("$perfil fora do povo", $p->foraDoPovo($perfis[$perfil]), $esperado);
}
confere('curador sem ser membro não é fora', $p->foraDoPovo(new V(logado: true, curador: true)), false);

// Entrada desconhecida nunca abre mais que o padrão
confere('nivel lixo -> padrão', N::deEntrada('admin', N::Povo), N::Povo);
confere('nivel null -> padrão', N::deEntrada(null, N::Povo), N::Povo);
confere('nivel array -> padrão', N::deEntrada(['publico'], N::Povo), N::Povo);
confere('nivel com espaço', N::deEntrada(' professores ', N::Publico), N::Professores);

$val = fn(array $d) => CredenciaisLogin::de($d)->validar();
confere('vazio', array_keys($val([])), ['identificador', 'senha']);
confere('ok usuario', $val(['identificador' => 'admin', 'senha' => 'admin']), []);
confere('ok email', $val(['identificador' => ' ana@aldeia.org ', 'senha' => 'x']), []);
confere('email incompleto', array_keys($val(['identificador' => 'ana@aldeia', 'senha' => 'x'])), ['identificador']);
confere('caractere proibido', array_keys($val(['identificador' => "ana<script>", 'senha' => 'x'])), ['identificador']);
confere('acento proibido', array_keys($val(['identificador' => 'joão', 'senha' => 'x'])), ['identificador']);
confere('id longo', array_keys($val(['identificador' => str_repeat('a', 101), 'senha' => 'x'])), ['identificador']);
confere('id limite', $val(['identificador' => str_repeat('a', 100), 'senha' => 'x']), []);
confere('senha longa', array_keys($val(['identificador' => 'a', 'senha' => str_repeat('s', 201)])), ['senha']);
confere('senha só espaços conta', $val(['identificador' => 'a', 'senha' => '   ']), []);
confere('senha não é aparada', CredenciaisLogin::de(['senha' => ' a '])->senha, ' a ');
confere('tipo errado não quebra', array_keys($val(['identificador' => ['x'], 'senha' => 5])), ['identificador', 'senha']);
confere('lembrar', CredenciaisLogin::de(['lembrar' => '1'])->lembrar, true);
confere('regras = limites', CredenciaisLogin::regras()['identificador']['max'], CredenciaisLogin::IDENTIFICADOR_MAX);

$ns = fn(string $a, string $b, string $login = 'ana') => array_keys(NovaSenha::de(['senha_nova' => $a, 'senha_confirma' => $b], $login)->validar());
confere('nova vazia', $ns('', ''), ['senha_nova', 'senha_confirma']);
confere('nova curta', $ns('123456789', '123456789'), ['senha_nova']);
confere('nova limite min', $ns('1234567890', '1234567890'), []);
confere('nova com acento conta caractere', $ns('ãããããããããã', 'ãããããããããã'), []);
confere('nova longa', $ns(str_repeat('a', 201), str_repeat('a', 201)), ['senha_nova']);
confere('nova diferente', $ns('rio claro na aldeia', 'rio claro'), ['senha_confirma']);
confere('nova igual login', $ns('AnaMaria12', 'AnaMaria12', 'anamaria12'), ['senha_nova']);
confere('nova tipo errado', array_keys(NovaSenha::de(['senha_nova' => ['x']], 'a')->validar()), ['senha_nova', 'senha_confirma']);
confere('regras nova = MIN', NovaSenha::regras()['senha_nova']['min'], NovaSenha::MIN);
confere('identificador ok', Identificador::validar('ps_membro'), '');
confere('identificador regra max', Identificador::regra()['max'], Identificador::MAX);

// --- Estrutura do armazenamento ---
$xok = K::escopo('xokleng');
confere('escopo povo', $xok, 'povos/xokleng');
confere('escopo rede', K::escopo(null), 'rede');
confere('chave mídia', (string) K::deUpload(Vis::Publico, $xok, '2026/12/foto.jpg'), 'publico/povos/xokleng/midia/2026/12/foto.jpg');
confere('chave acervo', (string) K::deUpload(Vis::Publico, $xok, 'acervo/mapa/x.png'), 'publico/povos/xokleng/acervo/mapa/x.png');
confere('chave restrita', (string) K::deUpload(Vis::Restrito, 'rede', '2026/12/a.mp4'), 'restrito/rede/midia/2026/12/a.mp4');
confere('barras extras', (string) K::deUpload(Vis::Publico, $xok, '//2026//12/a.jpg'), 'publico/povos/xokleng/midia/2026/12/a.jpg');
confere('trocar visibilidade', (string) K::deUpload(Vis::Publico, $xok, '2026/12/a.jpg')->comVisibilidade(Vis::Restrito), 'restrito/povos/xokleng/midia/2026/12/a.jpg');
confere('irmão (tamanho)', (string) K::deUpload(Vis::Publico, $xok, '2026/12/a.jpg')->irmao('a-300x300.jpg'), 'publico/povos/xokleng/midia/2026/12/a-300x300.jpg');
confere('visibilidade lida', K::de('restrito/rede/midia/a.jpg')->visibilidade(), Vis::Restrito);
confere('nível -> visibilidade', [Vis::deNivel(N::Publico), Vis::deNivel(N::Povo), Vis::deNivel(N::Professores)], [Vis::Publico, Vis::Restrito, Vis::Restrito]);
$recusa = function (callable $f): bool { try { $f(); return false; } catch (\InvalidArgumentException | \ValueError) { return true; } };
confere('recusa ..', $recusa(fn() => K::deUpload(Vis::Publico, $xok, '2026/../../etc/passwd')), true);
confere('recusa escopo forjado', $recusa(fn() => K::deUpload(Vis::Publico, 'povos/../sistema', 'a.jpg')), true);
confere('recusa povo com barra', $recusa(fn() => K::escopo('xok/../a')), true);
confere('recusa espaço', $recusa(fn() => K::deUpload(Vis::Publico, $xok, '2026/12/a b.jpg')), true);
confere('recusa visibilidade desconhecida', $recusa(fn() => K::de('aberto/rede/a.jpg')), true);

// --- Assinatura S3 v4: vetores oficiais da documentação da AWS ---
$aws = new AssinaturaS3('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');
$t = gmmktime(0, 0, 0, 5, 24, 2013);
$cab = $aws->cabecalhos('GET', 'https://examplebucket.s3.amazonaws.com/test.txt', hash('sha256', ''), ['range' => 'bytes=0-9'], $t);
confere('aws: assinatura de cabeçalho', substr($cab['authorization'], -64), 'f0e8bdb87c964420e857bd35b5d6ed310bd44f0170aba48dd91039c6036bdb41');
$pre = $aws->preAssinar('https://examplebucket.s3.amazonaws.com/test.txt', 86400, $t);
confere('aws: URL pré-assinada', substr($pre, -64), 'aeeed9bbccd4d02ee5c0109b86d86835f995330da4c265957d157751f604d404');

// Povo deste site: opcionais pedem preencher ou "Não informar"; link precisa ser endereço completo
$cfgPovos = ['', 'xokleng'];
$cfgTipos = ['instagram'];
$cfgBase = ['por_pagina' => '9', 'contato__nao' => '1', 'emails_aviso__nao' => '1'];
$cfg = static fn(array $e): array => PortalSaberes\Domain\ConfiguracaoPovo::de($e + $cfgBase, $cfgTipos)->validar($cfgPovos);
confere('povo: tudo vazio pede escolha', array_keys($cfg(['povo' => 'xokleng'])), ['nome', 'resumo', 'link_instagram']);
confere('povo: não informar aceita', $cfg(['povo' => 'xokleng', 'nome__nao' => '1', 'resumo__nao' => '1', 'link_instagram__nao' => '1']), []);
confere('povo: não informar ignora o texto', PortalSaberes\Domain\ConfiguracaoPovo::de(['nome' => 'X', 'nome__nao' => '1'], $cfgTipos)->nome, '');
confere('povo: link sem https', array_keys($cfg(['povo' => '', 'nome' => 'A', 'resumo' => 'B', 'link_instagram' => 'instagram.com/x'])), ['link_instagram']);
confere('povo: link certo', $cfg(['povo' => '', 'nome' => 'A', 'resumo' => 'B', 'link_instagram' => 'https://instagram.com/x']), []);
confere('povo: povo fora da lista', array_keys($cfg(['povo' => 'outro', 'nome__nao' => '1', 'resumo__nao' => '1', 'link_instagram__nao' => '1'])), ['povo']);
confere('povo: lista no lugar de texto', PortalSaberes\Domain\ConfiguracaoPovo::de(['nome' => ['x']], $cfgTipos)->nome, '');

confere('povo: por página fora do intervalo', $cfg(['por_pagina' => '99', 'nome__nao' => '1', 'resumo__nao' => '1', 'link_instagram__nao' => '1']), ['por_pagina' => 'Use um número de 3 a 48.']);
confere('povo: e-mails de aviso inválidos', $cfg(['emails_aviso__nao' => '', 'emails_aviso' => "a@b.com\nerrado", 'nome__nao' => '1', 'resumo__nao' => '1', 'link_instagram__nao' => '1']), ['emails_aviso' => 'Confira estes e-mails: errado.']);
confere('povo: e-mails de aviso separados por vírgula', PortalSaberes\Domain\ConfiguracaoPovo::listaEmails('A@b.com, c@d.org;a@b.com'), ['a@b.com', 'c@d.org']);
confere('povo: mais de 5 e-mails', $cfg(['emails_aviso__nao' => '', 'emails_aviso' => 'a@a.com,b@b.com,c@c.com,d@d.com,e@e.com,f@f.com', 'nome__nao' => '1', 'resumo__nao' => '1', 'link_instagram__nao' => '1']), ['emails_aviso' => 'Informe no máximo 5 e-mails.']);

// Rede: regras de cada seção
use PortalSaberes\Domain\ConfiguracaoRede as Rede;
use PortalSaberes\Domain\Arquivo\PoliticaEnvio;
use PortalSaberes\Domain\Arquivo\TipoArquivo;
$povoOk = ['nome' => 'Kaingang', 'lingua_nome' => 'Kaingang', 'lingua' => 'kgp', 'resumo' => 'Saberes do povo Kaingang no Sul do Brasil.', 'link_instagram__nao' => '1'];
confere('rede povo: completo', Rede::validar(Rede::regrasPovo(['instagram']), $povoOk), []);
confere('rede povo: código da língua', array_keys(Rede::validar(Rede::regrasPovo(['instagram']), ['lingua' => 'KGP1'] + $povoOk)), ['lingua']);
confere('rede povo: link sem padrão vira vazio', Rede::povo($povoOk, ['instagram'])['links'], ['instagram' => '']);
confere('rede acesso: memória nunca pública', in_array('publico', Rede::niveisPara('memoria_raiz'), true), false);
confere('rede acesso: memória pública recusada', array_keys(Rede::validar(Rede::regrasAcesso(), ['nivel_saber' => 'publico', 'nivel_memoria_raiz' => 'publico', 'tentativas' => '5', 'janela_minutos' => '15', 'csp' => 'relatar'])), ['nivel_memoria_raiz']);
confere('rede acesso: tentativas fora do intervalo', Rede::validar(Rede::regrasAcesso(), ['nivel_saber' => 'publico', 'nivel_memoria_raiz' => 'povo', 'tentativas' => '99', 'janela_minutos' => '15', 'csp' => 'relatar']), ['tentativas' => 'Use um número de 3 a 20.']);
confere('rede acesso: modo de proteção desconhecido recusado', Rede::validar(Rede::regrasAcesso(), ['nivel_saber' => 'publico', 'nivel_memoria_raiz' => 'povo', 'tentativas' => '5', 'janela_minutos' => '15', 'csp' => 'desligar']), ['csp' => 'Escolha uma opção da lista.']);
confere('rede links: desmarcado fica desligado', Rede::links(['rotulo_youtube' => 'YouTube', 'descricao_youtube' => 'Canal'], ['youtube'])['tipos_link_inativos'], ['youtube']);
confere('rede envio: imagem sempre ligada', Rede::envio(['mb_imagem' => '10'])['envio']['ativos'], ['imagem']);
confere('rede envio: acima do teto recusado', isset(Rede::validar(Rede::regrasEnvio(), ['mb_imagem' => '9999', 'mb_audio' => '1', 'mb_video' => '1', 'mb_pdf' => '1', 'arquivos_dia' => '10', 'gb_dia' => '1'])['mb_imagem']), true);
$pol = PoliticaEnvio::de(['ativos' => ['pdf'], 'limites_mb' => ['imagem' => 10, 'pdf' => 99999], 'arquivos_dia' => 999]);
confere('envio: desligado não aceita', $pol->aceita(TipoArquivo::Video), false);
confere('envio: imagem sempre aceita', $pol->aceita(TipoArquivo::Imagem), true);
confere('envio: limite nunca passa do teto', $pol->limiteBytes(TipoArquivo::Pdf), TipoArquivo::Pdf->maxBytes());
confere('envio: cota diária no teto', $pol->arquivosDia, PoliticaEnvio::TETO_ARQUIVOS_DIA);
confere('envio: maior limite só entre ligados', $pol->maiorLimite(), TipoArquivo::Pdf->maxBytes());

// Sessão, pedidos e e-mail
$ses = PortalSaberes\Domain\PoliticaSessao::de(['senha_min' => 4, 'horas' => 9999]);
confere('sessão: senha nunca abaixo de 10', $ses->senhaMin, 10);
confere('sessão: horas no teto', $ses->horas, 168);
confere('sessão: manter conectado usa dias', PortalSaberes\Domain\PoliticaSessao::de(['dias_lembrar' => 3])->duracao(true), 3 * 86400);
confere('senha: mínimo configurado', (new NovaSenha('abcdefghijk', 'abcdefghijk', 'x', 12))->validar(), ['senha_nova' => 'Use pelo menos 12 caracteres.']);
confere('senha: mínimo nunca abaixo de 10', NovaSenha::de(['senha_nova' => 'abcdefghij', 'senha_confirma' => 'abcdefghij'], 'x', 3)->validar(), []);
confere('pedidos: guarda no mínimo 30 dias', PortalSaberes\Domain\PoliticaPedidos::de(['guardar_dias' => 1])->guardarDias, 30);
$mail = ['nome__nao' => '1', 'remetente__nao' => '1', 'servidor' => 'smtp.provedor.com.br', 'porta' => '587', 'seguranca' => 'nenhuma', 'usuario' => 'eu'];
confere('e-mail: usuário sem proteção recusado', array_keys(Rede::validarEmail($mail)), ['seguranca']);
confere('e-mail: servidor com https recusado', array_keys(Rede::validarEmail(['servidor' => 'https://smtp.x.com', 'seguranca' => 'tls'] + $mail)), ['servidor']);
confere('e-mail: configuração protegida aceita', Rede::validarEmail(['seguranca' => 'tls'] + $mail), []);
confere('e-mail: usuário sem servidor recusado', array_keys(Rede::validarEmail(['servidor__nao' => '1', 'servidor' => '', 'seguranca' => 'tls'] + $mail)), ['usuario']);

// Senhas de serviço fracas
use PortalSaberes\Domain\SenhaFraca;
confere('senha vazia', SenhaFraca::motivo(''), 'está vazia');
confere('senha do exemplo', SenhaFraca::motivo('troque-esta-senha-bem-longa'), 'ainda é a do exemplo');
confere('senha comum', SenhaFraca::motivo('Password'), 'é uma senha muito comum');
confere('senha curta', SenhaFraca::motivo('Ab3$xyz'), 'tem menos de 16 caracteres');
confere('senha forte', SenhaFraca::motivo('q8Zr2pV7mK1sT4wY9bN0'), '');

// Política de conteúdo (CSP)
use PortalSaberes\Domain\PoliticaConteudo as Csp;
$csp = new Csp('relatar', ['http://192.168.100.6:9000/bucket/x', 'https://cdn.exemplo.org/', 'javascript:alert(1)', 'https://*.mal.org', ''], false, 'http://site/wp-json/r');
confere('csp: relatar usa Report-Only', $csp->cabecalho(), 'Content-Security-Policy-Report-Only');
confere('csp: bloquear aplica', (new Csp('bloquear', [], true))->cabecalho(), 'Content-Security-Policy');
confere('csp: só scripts do site', str_contains($csp->valor(), "script-src 'self' 'inline-speculation-rules';"), true);
confere('csp: mídia do armazenamento reduzida à origem', str_contains($csp->valor(), "img-src 'self' data: blob: http://192.168.100.6:9000 https://cdn.exemplo.org;"), true);
confere('csp: endereço perigoso ou curinga ignorado', str_contains($csp->valor(), 'javascript') || str_contains($csp->valor(), '*'), false);
confere('csp: sem objetos e sem moldura de fora', str_contains($csp->valor(), "object-src 'none'") && str_contains($csp->valor(), "frame-ancestors 'self'"), true);
confere('csp: https pede upgrade', str_contains((new Csp('bloquear', [], true))->valor(), 'upgrade-insecure-requests'), true);
confere('csp: nonce entra em script-src', str_contains((new Csp('bloquear', [], false, '', 'AbCdEfGhIjKlMnOpQrSt'))->valor(), "'nonce-AbCdEfGhIjKlMnOpQrSt'"), true);
confere('csp: nonce malformado ignorado', str_contains((new Csp('bloquear', [], false, '', "x' 'unsafe-inline"))->valor(), "script-src 'self' 'inline-speculation-rules';"), true);
confere('csp: relatório', str_ends_with($csp->valor(), 'report-uri http://site/wp-json/r'), true);

echo $falhas ? "\n$falhas de $total falharam\n" : "$total testes passaram\n";
exit($falhas ? 1 : 0);
