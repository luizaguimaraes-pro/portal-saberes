#!/usr/bin/env bash
# Antivírus de ponta a ponta: arquivos VÁLIDOS (passam por assinatura, estrutura e varredura) com um
# marcador escondido que o ClamAV reconhece pela assinatura de teste docker/clamav/ps-teste.ndb.
# Se o envio volta "recusado" com o nome da ameaça, a cadeia inteira funciona: API → quarentena →
# inspeção → clamd → recusa, apaga da quarentena e marca como suspeito no banco.
# Nada aqui é malware: o marcador é texto comum. Uso: PS_URL=http://192.168.3.202 bash tests/antivirus-http.sh
set -uo pipefail
cd "$(dirname "$0")/../../.." || exit 1
URL="${PS_URL:-http://192.168.3.202}"
POVO="${PS_POVO:-xokleng}"
API="$URL/$POVO/wp-json/portal/v1/envios"
MARCA="PORTAL-SABERES-MALWARE-DE-TESTE-7f3c9a"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
ok=0; falha=0
passa() { echo "  ok   $1"; ok=$((ok + 1)); }
erra() { echo "  FALHA $1 -> $2"; falha=$((falha + 1)); }
wp() { docker compose run --rm -T --entrypoint wp setup --url="${URL#http://}/$POVO" "$@" 2>/dev/null | tr -d '\r'; }

echo "== Preparando"
for _ in $(seq 1 30); do # clamd leva ~1 min para carregar as assinaturas depois de iniciar
  [ "$(docker inspect -f '{{.State.Health.Status}}' "$(docker compose ps -q clamav)")" = healthy ] && break; sleep 5
done
[ "$(docker inspect -f '{{.State.Health.Status}}' "$(docker compose ps -q clamav)")" = healthy ] || { echo "clamd não ficou pronto."; exit 1; }
# Sessão de uma conta de teste membro do povo, gerada no servidor (sem digitar senha)
CK="$(wp eval '$u=get_user_by("login","teste_'"$POVO"'_membro"); $e=time()+900; echo AUTH_COOKIE."=".wp_generate_auth_cookie($u->ID,$e,"auth")."; ".LOGGED_IN_COOKIE."=".wp_generate_auth_cookie($u->ID,$e,"logged_in");')"
NONCE="$(curl -s -b "$CK" "$URL/$POVO/enviar/" | grep -o '&quot;nonce&quot;:&quot;[a-f0-9]*' | sed 's/.*;//')"
[ -n "$NONCE" ] || { echo "Não consegui abrir /enviar/ com a conta de teste."; exit 1; }

# Amostras: limpas (controle) e com o marcador em lugares legítimos de cada formato
php -r '
[$dir, $marca] = [$argv[1], $argv[2]];
$chunk = fn($t, $d) => pack("N", strlen($d)) . $t . $d . pack("N", crc32($t . $d));
$i = imagecreatetruecolor(32, 24); imagefill($i, 0, 0, imagecolorallocate($i, 180, 60, 30));
ob_start(); imagepng($i); $png = ob_get_clean();
file_put_contents("$dir/limpa.png", $png);
// PNG: marcador num bloco tEXt com CRC certo, antes do IEND (estrutura perfeita)
$iend = strrpos($png, "IEND") - 4;
file_put_contents("$dir/marcada.png", substr($png, 0, $iend) . $chunk("tEXt", "Comment\0" . $marca) . substr($png, $iend));
// PDF: marcador dentro de um objeto de texto, sem nada ativo
$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
     . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\n4 0 obj($marca)endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
file_put_contents("$dir/marcado.pdf", $pdf);
// WAV: marcador como amostras de áudio, com os tamanhos RIFF exatos
$wav = fn($dados) => "RIFF" . pack("V", 36 + strlen($dados)) . "WAVEfmt " . pack("VvvVVvv", 16, 1, 1, 8000, 8000, 1, 8) . "data" . pack("V", strlen($dados)) . $dados;
file_put_contents("$dir/limpo.wav", $wav(str_repeat("\x80", 800)));
file_put_contents("$dir/marcado.wav", $wav(str_repeat("\x80", 400) . $marca . str_repeat("\x80", 400 - strlen($marca))));
' "$TMP" "$MARCA"

enviar() { # arquivo nome → resposta final da API
  local t; t=$(stat -c%s "$1")
  local cod; cod=$(curl -s -b "$CK" -H "X-WP-Nonce: $NONCE" -H 'Content-Type: application/json' -d "{\"nome\":\"$2\",\"tamanho\":$t}" "$API" | grep -o '[a-f0-9]\{32\}')
  [ -n "$cod" ] || { echo '{"erro":"não iniciou"}'; return; }
  echo "$cod" > "$TMP/ultimo"
  local r; r=$(curl -s -b "$CK" -H "X-WP-Nonce: $NONCE" -H 'Content-Type: application/octet-stream' --data-binary @"$1" "$API/$cod?inicio=0")
  # A última parte só põe o arquivo na fila (202, "examinando"): o exame roda no serviço "fila".
  for _ in $(seq 1 60); do
    echo "$r" | grep -q '"estado":"examinando"' || break
    sleep 1; r=$(curl -s -b "$CK" -H "X-WP-Nonce: $NONCE" "$API/$cod")
  done
  echo "$r"
}
enviar_sem_esperar() {
  local t; t=$(stat -c%s "$1")
  local cod; cod=$(curl -s -b "$CK" -H "X-WP-Nonce: $NONCE" -H 'Content-Type: application/json' -d "{\"nome\":\"$2\",\"tamanho\":$t}" "$API" | grep -o '[a-f0-9]\{32\}')
  echo "$cod" > "$TMP/ultimo"
  curl -s -b "$CK" -H "X-WP-Nonce: $NONCE" -H 'Content-Type: application/octet-stream' --data-binary @"$1" "$API/$cod?inicio=0"
}
espera() { # descrição arquivo nome trecho-esperado
  local r; r=$(enviar "$2" "$3")
  if echo "$r" | grep -q "$4"; then passa "$1"; else erra "$1" "$r"; fi
}

echo "== A última parte responde logo, sem esperar o exame"
T0=$(date +%s%N); R0=$(enviar_sem_esperar "$TMP/limpa.png" rapida.png); T1=$(date +%s%N)
echo "$R0" | grep -q '"estado":"examinando"' && passa "última parte volta \"examinando\" (202)" || erra "resposta da última parte" "$R0"
[ $(( (T1 - T0) / 1000000 )) -lt 3000 ] && passa "resposta em menos de 3 s ($(( (T1 - T0) / 1000000 )) ms)" || erra "resposta lenta" "$(( (T1 - T0) / 1000000 )) ms"
OUTRO=$(curl -s -o /dev/null -w '%{http_code}' -H "X-WP-Nonce: $NONCE" "$API/$(cat "$TMP/ultimo")")
[ "$OUTRO" = 401 ] || [ "$OUTRO" = 403 ] && passa "situação do envio exige a sessão de quem enviou ($OUTRO)" || erra "situação sem sessão" "$OUTRO"

echo "== Controle: arquivos limpos passam"
espera "PNG limpo aprovado" "$TMP/limpa.png" foto.png '"estado":"aprovado"'
espera "WAV limpo aprovado" "$TMP/limpo.wav" som.wav '"estado":"aprovado"'

echo "== Ameaça escondida em arquivo válido: o ClamAV barra"
for a in marcada.png:retrato.png marcado.pdf:documento.pdf marcado.wav:canto.wav; do
  espera "${a%%:*} recusado pelo antivírus" "$TMP/${a%%:*}" "${a##*:}" 'PortalSaberes.Teste.Malware'
done

echo "== Depois da recusa"
COD="$(cat "$TMP/ultimo")"
LINHA="$(wp eval 'global $wpdb; $r=$wpdb->get_row($wpdb->prepare("SELECT estado, suspeito FROM {$wpdb->base_prefix}ps_envio_arquivos WHERE codigo=%s", "'"$COD"'")); echo $r ? "$r->estado $r->suspeito" : "";')"
[ "$(echo "$LINHA" | tr -s '[:space:]' ' ' | xargs)" = "recusado 1" ] && passa "registro fica recusado e suspeito" || erra "registro no banco" "$LINHA"
docker compose exec -T wordpress test -e "/var/ps-quarentena/$COD" && erra "arquivo saiu da quarentena" "ainda existe" || passa "arquivo apagado da quarentena"
CODIGO_RES=$(curl -s -o /dev/null -w '%{http_code}' -b "$CK" -H "X-WP-Nonce: $NONCE" -H 'Content-Type: application/octet-stream' --data-binary @"$TMP/limpa.png" "$API/$COD?inicio=0")
[ "$CODIGO_RES" = 409 ] && passa "envio recusado não aceita mais partes (409)" || erra "reenvio no mesmo código" "$CODIGO_RES"

echo "== EICAR (arquivo de teste padrão) pelo adaptador do WordPress"
R="$(wp eval '$f=tempnam(sys_get_temp_dir(),"e"); file_put_contents($f,"X5O!P%@AP[4\\PZX54(P^)7CC)7}\$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!\$H+H*"); echo PortalSaberes\Infrastructure\ClamAv::doAmbiente()->examinar($f); unlink($f);')"
[ "$R" = "Eicar-Test-Signature" ] && passa "EICAR detectado ($R)" || erra "EICAR" "$R"

echo "== Antivírus fora do ar: falha fechada"
R="$(docker compose run --rm -T -e PS_CLAMAV_PORTA=1 --entrypoint wp setup --url="${URL#http://}/$POVO" eval '
$i=new PortalSaberes\Domain\Arquivo\InspetorArquivo(PortalSaberes\Infrastructure\ClamAv::doAmbiente());
$f=tempnam(sys_get_temp_dir(),"p"); $g=imagecreatetruecolor(8,8); imagepng($g,$f);
$r=$i->inspecionar($f,"a.png",filesize($f)); echo $r->aprovado ? "aprovado" : "recusado: ".$r->motivo; unlink($f);' 2>/dev/null)"
echo "$R" | grep -q "^recusado" && passa "sem antivírus, nada entra ($R)" || erra "falha fechada" "$R"

echo
echo "$ok ok, $falha falha(s)"
[ "$falha" -eq 0 ]
