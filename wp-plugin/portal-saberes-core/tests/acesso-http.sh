#!/usr/bin/env bash
# Testes de back-end do controle de acesso (curl puro, sem navegador).
# Antes: wp eval-file tests/fixtures-acesso.php   Uso: PS_URL=http://seu-dominio bash tests/acesso-http.sh
export LC_ALL=C
B="${PS_URL:-http://vozesdotempo.localhost}/xokleng"; SENHA="${PS_SENHA_TESTE:-Teste-Acesso-2026}"; D=$(mktemp -d); OK=0; NOK=0
ok(){ if [ "$2" = "$3" ]; then OK=$((OK+1)); else NOK=$((NOK+1)); echo "FALHOU $1: esperado [$3] veio [$2]"; fi; }
tem(){ if grep -q "$3" <<<"$2"; then OK=$((OK+1)); else NOK=$((NOK+1)); echo "FALHOU $1: não achou [$3]"; fi; }
naotem(){ if grep -q "$3" <<<"$2"; then NOK=$((NOK+1)); echo "FALHOU $1: achou [$3]"; else OK=$((OK+1)); fi; }
nonce(){ curl -s -c "$1" -b "$1" "$B/entrar/" | grep -o 'name="_ps_nonce" value="[^"]*"' | sed 's/.*value="//;s/"//'; }
post(){ # jar, campos... -> "status|location|corpo"
  local j=$1; shift; local n; n=$(nonce "$j")
  curl -s -c "$j" -b "$j" -o "$D/corpo" -w '%{http_code}|%{redirect_url}' --data-urlencode "_ps_nonce=$n" "$@" "$B/entrar/"
}
login(){ post "$D/$1" --data-urlencode "identificador=$1" --data-urlencode "senha=$SENHA" --data-urlencode "redirect_to=$B/" >/dev/null; }

# --- Formulário ---
r=$(curl -s -o /dev/null -w '%{http_code}' "$B/entrar/"); ok "GET entrar" "$r" 200
r=$(curl -s -o /dev/null -w '%{http_code}' --data 'identificador=a&senha=b' "$B/entrar/"); ok "sem nonce" "$r" 400
r=$(post "$D/a" --data-urlencode 'identificador=' --data-urlencode 'senha='); ok "vazio" "${r%%|*}" 422
c=$(cat "$D/corpo"); tem "msg vazio id" "$c" "Digite seu usuário ou e-mail."; tem "msg vazio senha" "$c" "Digite sua senha."
r=$(post "$D/a" --data-urlencode 'identificador=ana@aldeia' --data-urlencode 'senha=x'); ok "email incompleto" "${r%%|*}" 422
tem "msg email" "$(cat $D/corpo)" "parece incompleto"
r=$(post "$D/a" --data-urlencode 'identificador=<script>alert(1)</script>' --data-urlencode 'senha=x'); ok "xss id" "${r%%|*}" 422
naotem "xss escapado" "$(cat $D/corpo)" "<script>alert(1)"
r=$(post "$D/a" --data-urlencode "identificador=$(printf 'a%.0s' {1..150})" --data-urlencode 'senha=x'); ok "id longo" "${r%%|*}" 422
r=$(post "$D/a" --data-urlencode 'identificador=ps_membro' --data-urlencode 'senha=x' --data-urlencode 'site_pessoal=http://spam'); ok "armadilha" "${r%%|*}" 400
naotem "senha nunca volta no html" "$(cat $D/corpo)" 'Teste-Acesso'

# --- Limite de tentativas (5 erros por usuário+IP) ---
U=ps_inexistente_$RANDOM
for i in 1 2 3 4 5; do r=$(post "$D/l" --data-urlencode "identificador=$U" --data-urlencode 'senha=errada'); done
ok "5a tentativa errada" "${r%%|*}" 401; tem "msg genérica" "$(cat $D/corpo)" "não conferem"
r=$(post "$D/l" --data-urlencode "identificador=$U" --data-urlencode 'senha=errada'); ok "6a bloqueada" "${r%%|*}" 429
tem "msg espera" "$(cat $D/corpo)" "espere 15 minutos"

# --- Login e redirecionamento seguro ---
r=$(post "$D/m" --data-urlencode 'identificador=ps_membro' --data-urlencode "senha=$SENHA" --data-urlencode "redirect_to=https://site-malicioso.com/"); ok "login ok" "${r%%|*}" 302
ok "redirect externo vira capa" "${r#*|}" "$B/"
r=$(post "$D/e" --data-urlencode 'identificador=ps_membro@exemplo.org' --data-urlencode "senha=$SENHA" --data-urlencode "redirect_to=$B/saberes/arte/"); ok "login por email" "$r" "302|$B/saberes/arte/"
r=$(curl -s -b "$D/m" -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/entrar/"); ok "logado em /entrar/ volta" "${r%%|*}" 302
login ps_prof; login ps_kaingang

# --- Página do conteúdo ---
pg(){ curl -s -b "${2:-/dev/null}" -o /dev/null -w '%{http_code}' "$B/acervo/teste-acesso-$1/"; }
ok "anon publico" "$(pg publico)" 200
r=$(curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/acervo/teste-acesso-povo/"); ok "anon povo -> entrar" "${r%%|*}" 302
tem "anon povo leva redirect_to" "${r#*|}" "entrar/?redirect_to="
ok "membro povo" "$(pg povo $D/m)" 200
ok "membro professores" "$(pg professores $D/m)" 403
ok "prof professores" "$(pg professores $D/ps_prof)" 200
ok "kaingang povo xokleng" "$(pg povo $D/ps_kaingang)" 403
tem "403 explica" "$(curl -s -b $D/ps_kaingang $B/acervo/teste-acesso-povo/)" "acesso restrito"

# --- Listagem, busca e REST ---
lista(){ curl -s -b "${2:-/dev/null}" "$B/$1" | grep -o 'Teste acesso [a-z]*' | sort -u | tr '\n' ' '; }
ok "lista anon" "$(lista saberes/cura/)" "Teste acesso publico "
ok "lista membro" "$(lista saberes/cura/ $D/m)" "Teste acesso povo Teste acesso publico "
ok "lista prof" "$(lista saberes/cura/ $D/ps_prof)" "Teste acesso povo Teste acesso professores Teste acesso publico "
ok "lista kaingang" "$(lista saberes/cura/ $D/ps_kaingang)" "Teste acesso publico "
ok "busca rest anon" "$(curl -s "$B/wp-json/wp/v2/search?search=Teste%20acesso" | grep -o "Teste acesso [a-z]*" | sort -u | tr "\n" " ")" "Teste acesso publico "
rest(){ curl -s "$B/wp-json/wp/v2/saber?search=Teste%20acesso&per_page=20" | grep -o '"rendered":"Teste acesso [a-z]*' | sed 's/.*acesso //' | sort | tr '\n' ' '; }
ok "rest lista anon" "$(rest)" "publico "
pid(){ curl -s -b "$D/ps_prof" "$B/acervo/teste-acesso-$1/" | grep -o "?p=[0-9]*" | head -1 | cut -d= -f2; }
ok "rest item povo anon" "$(curl -s -o /dev/null -w '%{http_code}' $B/wp-json/wp/v2/saber/$(pid povo))" 401
ok "rest item publico anon" "$(curl -s -o /dev/null -w '%{http_code}' $B/wp-json/wp/v2/saber/$(pid publico))" 200
ok "oembed povo anon" "$(curl -s -o /dev/null -w '%{http_code}' "$B/wp-json/oembed/1.0/embed?url=$B/acervo/teste-acesso-povo/")" 404
ok "oembed publico anon" "$(curl -s -o /dev/null -w '%{http_code}' "$B/wp-json/oembed/1.0/embed?url=$B/acervo/teste-acesso-publico/")" 200
ok "feed anon" "$(curl -s "$B/feed/?post_type=saber" | grep -c 'Teste acesso p[o]vo')" 0

# --- Sair ---
login ps_membro
r=$(curl -s -b "$D/ps_membro" "$B/sair/"); tem "sair sem nonce pede confirmação" "$r" "Sair da sua conta?"
ok "ainda logado após só abrir /sair/" "$(curl -s -b "$D/ps_membro" -o /dev/null -w '%{http_code}' "$B/entrar/")" 302
lk=$(curl -s -b "$D/ps_membro" "$B/" | grep -o 'sair/?_wpnonce=[^"&]*' | head -1)
tem "link de sair com nonce na capa" "$lk" "_wpnonce="
naotem "link de sair sem &amp;amp;" "$(curl -s -b "$D/ps_membro" "$B/")" "amp;amp;_wpnonce"
n=$(echo "$r" | grep -o 'name="_ps_nonce" value="[^"]*"' | sed 's/.*value="//;s/"//')
r=$(curl -s -b "$D/ps_membro" -c "$D/ps_membro" -o /dev/null -w '%{http_code}|%{redirect_url}' --data-urlencode "_ps_nonce=$n" "$B/sair/")
ok "confirmar sair" "$r" "302|$B/sair/?feito=1"
ok "deslogado de fato" "$(curl -s -b "$D/ps_membro" -o /dev/null -w '%{http_code}' "$B/entrar/")" 200
r=$(curl -s -b "$D/ps_membro" -o /dev/null -w '%{http_code}' "$B/$lk"); ok "nonce de sessão antiga só pede confirmação" "$r" 200
login ps_membro
lk=$(curl -s -b "$D/ps_membro" "$B/" | grep -o 'sair/?_wpnonce=[^"&]*' | head -1)
r=$(curl -s -b "$D/ps_membro" -c "$D/ps_membro" -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/$lk")
ok "link da capa sai direto" "$r" "302|$B/sair/?feito=1"
ok "wp-login logout -> /sair/" "$(curl -s -o /dev/null -w '%{redirect_url}' "$B/wp-login.php?action=logout")" "$B/sair/"

# --- Recuperar senha ---
rec(){ local n; n=$(curl -s -c "$D/r" -b "$D/r" "$B/recuperar-senha/" | grep -o 'name="_ps_nonce" value="[^"]*"' | sed 's/.*value="//;s/"//')
  curl -s -c "$D/r" -b "$D/r" -o "$D/corpo" -w '%{http_code}|%{redirect_url}' --data-urlencode "_ps_nonce=$n" --data-urlencode "identificador=$1" "$B/recuperar-senha/"; }
r=$(rec ''); ok "recuperar vazio" "${r%%|*}" 422; tem "msg recuperar vazio" "$(cat $D/corpo)" "Digite seu usuário ou e-mail."
r=$(rec 'ana@aldeia'); ok "recuperar email incompleto" "${r%%|*}" 422
U=ninguem_$RANDOM
ok "recuperar conta inexistente (mesma resposta)" "$(rec $U)" "302|$B/recuperar-senha/?enviado=1"
for i in 2 3 4 5; do rec $U >/dev/null; done
ok "recuperar 6o pedido freado" "$(rec $U | cut -d'|' -f1)" 429
ok "wp-login lostpassword -> nossa" "$(curl -s -o /dev/null -w '%{redirect_url}' "$B/wp-login.php?action=lostpassword")" "$B/recuperar-senha/"
ok "wp-login sem ação -> /entrar/" "$(curl -s -o /dev/null -w '%{redirect_url}' "$B/wp-login.php")" "$B/entrar/"

# --- Nova senha (precisa do WP-CLI para gerar a chave: PS_WP="docker compose run --rm -T setup wp") ---
if [ -n "$PS_WP" ]; then
  K=$(echo '<?php echo get_password_reset_key(get_user_by("login", "ps_membro"));' | $PS_WP eval-file - --url="$B/" 2>/dev/null | tail -1)
  r=$(curl -s -c "$D/n" -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/nova-senha/?key=$K&login=ps_membro")
  ok "link do e-mail tira a chave da URL" "$r" "302|$B/nova-senha/"
  r=$(curl -s -b "$D/n" -c "$D/n" "$B/nova-senha/"); tem "form senha nova" "$r" "Crie uma senha nova"; tem "mostra a conta" "$r" "ps_membro"
  nv(){ local n; n=$(curl -s -b "$D/n" -c "$D/n" "$B/nova-senha/" | grep -o 'name="_ps_nonce" value="[^"]*"' | sed 's/.*value="//;s/"//')
    curl -s -b "$D/n" -c "$D/n" -o "$D/corpo" -w '%{http_code}|%{redirect_url}' --data-urlencode "_ps_nonce=$n" --data-urlencode "senha_nova=$1" --data-urlencode "senha_confirma=$2" "$B/nova-senha/"; }
  r=$(nv curta curta); ok "senha curta" "${r%%|*}" 422; tem "msg curta" "$(cat $D/corpo)" "pelo menos 10"
  r=$(nv 'uma senha longa' 'outra senha longa'); ok "confirmação diferente" "${r%%|*}" 422; tem "msg diferente" "$(cat $D/corpo)" "não estão iguais"
  r=$(nv 'PS_Membro' 'PS_Membro'); ok "igual ao usuário" "${r%%|*}" 422
  NOVA='rio claro na aldeia'
  ok "salvar senha nova" "$(nv "$NOVA" "$NOVA")" "302|$B/nova-senha/?feito=1"
  r=$(post "$D/x" --data-urlencode 'identificador=ps_membro' --data-urlencode "senha=$NOVA" --data-urlencode "redirect_to=$B/"); ok "entra com a senha nova" "${r%%|*}" 302
  r=$(curl -s -c "$D/n2" -o /dev/null "$B/nova-senha/?key=$K&login=ps_membro"; curl -s -b "$D/n2" -o /dev/null -w '%{http_code}' "$B/nova-senha/")
  ok "link usado não vale de novo" "$r" 410
  $PS_WP user update ps_membro --user_pass="$SENHA" >/dev/null 2>&1
fi

echo "$OK ok, $NOK falhas"; rm -rf "$D"; [ $NOK -eq 0 ]
