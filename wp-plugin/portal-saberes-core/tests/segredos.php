<?php
/** Cifra das senhas e regra de troca pela tela (puro PHP): php tests/segredos.php */
declare(strict_types=1);
require __DIR__ . '/../src/Domain/Formulario/Regra.php';
require __DIR__ . '/../src/Domain/AlteracaoSegredo.php';
require __DIR__ . '/../src/Infrastructure/Segredos/Cifra.php';

use PortalSaberes\Domain\AlteracaoSegredo as A;
use PortalSaberes\Infrastructure\Segredos\Cifra;

$ok = 0; $falhas = 0;
$t = static function (string $nome, bool $cond) use (&$ok, &$falhas): void { $cond ? $ok++ : $falhas++; echo ($cond ? '  ok   ' : '  FALHA ') . "$nome\n"; };
$k1 = base64_encode(random_bytes(32));
$k2 = base64_encode(random_bytes(32));

echo "== Cifra\n";
$c = Cifra::deChaves($k1);
$g = $c->cifrar('s3nh@ forte', 'smtp_senha');
$t('abre o que cifrou', $c->decifrar($g, 'smtp_senha') === 's3nh@ forte');
$t('valor guardado não contém a senha', !str_contains($g, 's3nh@') && str_starts_with($g, 'ps1:'));
$t('mesma senha cifra diferente a cada vez', $c->cifrar('s3nh@ forte', 'smtp_senha') !== $g);
$t('não abre em outro contexto', $c->decifrar($g, 's3_segredo') === null);
$b = base64_decode(substr($g, 4)); $b[30] = chr(ord($b[30]) ^ 1);
$t('valor alterado não abre', $c->decifrar('ps1:' . base64_encode($b), 'smtp_senha') === null);
$t('lixo não abre', $c->decifrar('ps1:abc', 'smtp_senha') === null && $c->decifrar('texto puro', 'smtp_senha') === null);
$t('outra chave não abre', Cifra::deChaves($k2)->decifrar($g, 'smtp_senha') === null);
$t('chave curta recusada', Cifra::deChaves(base64_encode(random_bytes(16))) === null);
$t('chave vazia ou inválida recusada', Cifra::deChaves('') === null && Cifra::deChaves('não é base64!') === null);
$nova = Cifra::deChaves($k2, $k1);
$t('chave antiga ainda abre na troca', $nova->decifrar($g, 'smtp_senha') === 's3nh@ forte');
$t('valor antigo precisa recifrar', $nova->precisaRecifrar($g, 'smtp_senha'));
$t('valor novo não precisa recifrar', !$nova->precisaRecifrar($nova->cifrar('x', 'smtp_senha'), 'smtp_senha'));
$t('chave nunca aparece ao inspecionar', !str_contains(print_r($c, true), base64_decode($k1)));

echo "== Troca pela tela\n";
$t('preenchido troca', A::de(['s' => 'nova'], 's', false, 'a senha')->acao === A::TROCAR);
$t('vazio com guardada mantém', A::de(['s' => ''], 's', true, 'a senha')->acao === A::MANTER && A::de(['s' => ''], 's', true, 'a senha')->erro === '');
$t('vazio sem guardada pede senha ou Não informar', A::de(['s' => ''], 's', false, 'a senha')->erro === 'Informe a senha ou marque “Não informar”.');
$t('Não informar apaga', A::de(['s' => 'x', 's__nao' => '1'], 's', true, 'a senha')->acao === A::APAGAR);
$t('Não informar sem guardada não dá erro', A::de(['s' => '', 's__nao' => '1'], 's', false, 'a senha')->erro === '');
$t('quebra de linha recusada', A::de(['s' => "a\nb"], 's', true, 'a senha')->erro !== '');
$t('acima do máximo recusada', A::de(['s' => str_repeat('a', A::MAX + 1)], 's', true, 'a senha')->erro !== '');
$t('espaços e símbolos aceitos', A::de(['s' => ' a$b "c" ç '], 's', true, 'a senha')->valor === ' a$b "c" ç ');
$t('valor que não é texto vira vazio', A::de(['s' => ['x']], 's', true, 'a senha')->acao === A::MANTER);
$t('regra do navegador sem guardada pede escolha', A::regra(false, 'a senha')->naoInformar && !A::regra(true, 'a senha')->naoInformar);

echo "\n$ok ok, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
