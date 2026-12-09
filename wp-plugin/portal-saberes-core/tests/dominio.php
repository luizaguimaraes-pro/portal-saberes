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

echo $falhas ? "\n$falhas de $total falharam\n" : "$total testes passaram\n";
exit($falhas ? 1 : 0);
