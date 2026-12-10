#!/usr/bin/env bash
# Dois trabalhadores ao mesmo tempo na mesma fila: nenhuma tarefa pode sair para os dois.
# Para o serviço "fila" durante o teste e o religa no fim. Uso: bash tests/fila-concorrencia.sh
set -uo pipefail
cd "$(dirname "$0")/../../.." || exit 1
N="${PS_TAREFAS:-60}"
TMP="$(mktemp -d)"
wp() { docker compose run --rm -T --entrypoint wp setup "$@" 2>/dev/null | tr -d '\r'; }
limpar() { wp eval 'global $wpdb; $wpdb->query("DELETE FROM ".PortalSaberes\Infrastructure\Esquema::fila()." WHERE dados LIKE \"%\\\"teste\\\":\\\"concorrencia%\" OR erro = \"teste-concorrencia\"");' >/dev/null; }
trap 'limpar; rm -rf "$TMP"; docker compose start fila >/dev/null 2>&1' EXIT
docker compose stop fila >/dev/null 2>&1
# Tarefas de teste: códigos aleatórios, marcadas pelo erro para a limpeza achar
wp eval '$f=new PortalSaberes\Infrastructure\FilaRepository(); global $wpdb;
for($i=0;$i<'"$N"';$i++){ $t=PortalSaberes\Domain\Fila\Tarefa::inspecionar(2,bin2hex(random_bytes(16))); $f->enfileirar($t);
$wpdb->query($wpdb->prepare("UPDATE ".PortalSaberes\Infrastructure\Esquema::fila()." SET erro=%s WHERE chave=%s","teste-concorrencia",$t->chave())); }' >/dev/null
pegar() { wp eval '$f=new PortalSaberes\Infrastructure\FilaRepository(); global $wpdb; $t=PortalSaberes\Infrastructure\Esquema::fila();
while($l=$f->pegar("'"$1"'-".bin2hex(random_bytes(3)))){ if($wpdb->get_var($wpdb->prepare("SELECT erro FROM $t WHERE id=%d",$l["id"]))!=="teste-concorrencia"){ continue; } echo $l["id"],"\n"; usleep(random_int(0,3000)); }'; }
pegar A > "$TMP/a" & pegar B > "$TMP/b" & pegar C > "$TMP/c" & wait
total=$(cat "$TMP"/a "$TMP"/b "$TMP"/c | grep -c .); unicos=$(cat "$TMP"/a "$TMP"/b "$TMP"/c | sort -u | grep -c .)
echo "  A pegou $(grep -c . "$TMP/a"), B pegou $(grep -c . "$TMP/b"), C pegou $(grep -c . "$TMP/c")"
ok=0
[ "$total" -eq "$N" ] && echo "  ok   todas as $N tarefas foram pegas" || { echo "  FALHA pegas: $total de $N"; ok=1; }
[ "$unicos" -eq "$total" ] && echo "  ok   nenhuma tarefa saiu para dois trabalhadores" || { echo "  FALHA $((total - unicos)) tarefa(s) repetida(s)"; ok=1; }
[ "$(grep -c . "$TMP/a")" -gt 0 ] && [ "$(grep -c . "$TMP/b")" -gt 0 ] && echo "  ok   os trabalhadores rodaram juntos" || echo "  aviso: um trabalhador terminou antes do outro começar (rode com PS_TAREFAS maior)"
exit $ok
