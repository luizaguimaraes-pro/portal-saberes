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

# --- Sessão única na rede, permissão por povo ---
r=$(post "$D/fk" --data-urlencode 'identificador=ps_kaingang' --data-urlencode "senha=$SENHA" --data-urlencode "redirect_to=$B/"); ok "fora do povo: login ok" "${r%%|*}" 302
tem "fora do povo: volta para entrar" "${r#*|}" "$B/entrar/?redirect_to="
c=$(curl -s -b "$D/fk" -w '|%{http_code}' "${r#*|}"); ok "fora do povo: tela 200" "${c##*|}" 200
tem "fora do povo: avisa" "$c" "ainda não faz parte deste povo"
tem "fora do povo: leva ao próprio povo" "$c" "/kaingang/"
r=$(curl -s -b "$D/fk" -o /dev/null -w '%{http_code}' "${B%/xokleng}/kaingang/entrar/"); ok "mesma sessão no próprio povo" "$r" 302
login ps_prof; login ps_kaingang

# --- Página do conteúdo ---
# O endereço antigo leva quem pode ver ao cartão na página da área (301 para /saberes/): conta como 200
pg(){ local r; r=$(curl -s -b "${2:-/dev/null}" -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/acervo/teste-acesso-$1/"); [[ ${r%%|*} == 301 && ${r#*|} == */saberes/* ]] && echo 200 || echo "${r%%|*}"; }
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
pid(){ curl -s -I -b "$D/ps_prof" "$B/acervo/teste-acesso-$1/" | grep -io "?p=[0-9]*" | head -1 | cut -d= -f2; }
ok "rest item povo anon" "$(curl -s -o /dev/null -w '%{http_code}' $B/wp-json/wp/v2/saber/"$(pid povo)")" 401
ok "rest item publico anon" "$(curl -s -o /dev/null -w '%{http_code}' $B/wp-json/wp/v2/saber/"$(pid publico)")" 200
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
  r=$(nv "$NOVA" "$NOVA"); tem "salvar senha nova" "$r" "^302|$B/nova-senha/?recibo=[a-f0-9]\{32\}$"
  tem "confirmação abre com o recibo" "$(curl -s "${r#*|}")" "Senha nova salva"
  ok "recibo gasto volta ao formulário" "$(curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' "${r#*|}")" "302|$B/nova-senha/"
  ok "confirmação inventada não abre" "$(curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/pedir-material/?feito=1")" "302|$B/pedir-material/"
  ok "recibo falso não abre" "$(curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' "$B/pedir-material/?recibo=$(printf 'a%.0s' {1..32})")" "302|$B/pedir-material/"
  r=$(post "$D/x" --data-urlencode 'identificador=ps_membro' --data-urlencode "senha=$NOVA" --data-urlencode "redirect_to=$B/"); ok "entra com a senha nova" "${r%%|*}" 302
  r=$(curl -s -c "$D/n2" -o /dev/null "$B/nova-senha/?key=$K&login=ps_membro"; curl -s -b "$D/n2" -o /dev/null -w '%{http_code}' "$B/nova-senha/")
  ok "link usado não vale de novo" "$r" 410
  $PS_WP user update ps_membro --user_pass="$SENHA" >/dev/null 2>&1
fi

# --- Menu da conta ---
c=$(curl -s -b "$D/ps_prof" "$B/")
tem "menu: papel neste povo" "$c" "Professor indígena no acervo"
tem "menu: povo atual marcado" "$c" "você está aqui"
tem "menu: sair de todos" "$c" "Sair de todos os aparelhos"
naotem "menu: professor sem atalho do painel" "$c" "Enviar novo registro"
tem "menu: fora do povo avisa" "$(curl -s -b "$D/ps_kaingang" "$B/")" "Você não faz parte do povo"
naotem "menu: anônimo não tem menu" "$(curl -s "$B/")" "menu-conta-painel"
# Sair de todos: duas sessões da mesma conta; sair por uma derruba a outra
login ps_membro; cp "$D/ps_membro" "$D/outro"; login ps_membro
u=$(curl -s -b "$D/ps_membro" "$B/" | grep -o 'href="[^"]*todos=1[^"]*"' | head -1 | sed 's/href="//;s/"$//;s/&#038;/\&/g;s/&amp;/\&/g')
r=$(curl -s -b "$D/ps_membro" -c "$D/ps_membro" -o /dev/null -w '%{http_code}|%{redirect_url}' "$u"); ok "sair de todos" "$r" "302|$B/sair/?feito=todos"
tem "sair de todos: tela" "$(curl -s "$B/sair/?feito=todos")" "Você saiu de todos os aparelhos"
ok "outra sessão caiu" "$(curl -s -b "$D/outro" -o /dev/null -w '%{http_code}' "$B/acervo/teste-acesso-povo/")" 302

# --- Segurança da instalação ---
R="${B%/xokleng}"
# Um contador para todas as portas: errar no wp-login.php bloqueia também o /entrar/
U=ps_porta_$RANDOM
for i in 1 2 3 4 5; do curl -s -o /dev/null --data-urlencode "log=${U}" --data-urlencode "pwd=errada${i}" "$B/wp-login.php"; done
r=$(post "$D/p" --data-urlencode "identificador=${U}" --data-urlencode 'senha=x'); ok "erros no wp-login.php contam no /entrar/" "${r%%|*}" 429
ok "xmlrpc fechado" "$(curl -s -o /dev/null -w '%{http_code}' -X POST -d '<methodCall><methodName>system.listMethods</methodName></methodCall>' "$R/xmlrpc.php")" 403
ok "xmlrpc fechado no povo" "$(curl -s -o /dev/null -w '%{http_code}' -X POST -d 'x' "$B/xmlrpc.php")" 403
ok "REST não lista usuários" "$(curl -s -o /dev/null -w '%{http_code}' "$B/wp-json/wp/v2/users")" 404
ok "REST não mostra usuário 1" "$(curl -s -o /dev/null -w '%{http_code}' "$B/wp-json/wp/v2/users/1")" 404
r=$(curl -s -o /dev/null -w '%{http_code}|%{redirect_url}' "$R/?author=1"); ok "?author=1 não revela login" "$r" "404|"
naotem "mapa do site sem autores" "$(curl -s "$B/wp-sitemap.xml")" "wp-sitemap-users"
ok "readme.html fechado" "$(curl -s -o /dev/null -w '%{http_code}' "$R/readme.html")" 403
ok "testes do plugin fechados" "$(curl -s -o /dev/null -w '%{http_code}' "$R/wp-content/plugins/portal-saberes-core/tests/acesso-http.sh")" 403
ok "config do plugin fechada" "$(curl -s -o /dev/null -w '%{http_code}' "$R/wp-content/plugins/portal-saberes-core/config/portal.php")" 403
ok "arquivo oculto fechado" "$(curl -s -o /dev/null -w '%{http_code}' "$R/.htaccess")" 403
ok "senha de aplicativo desligada" "$(curl -s -o /dev/null -w '%{http_code}' -u "ps_membro:${SENHA}" "$B/wp-json/wp/v2/settings")" 401
c=$(curl -s -D - "$B/" -o "$D/capa")
tem "nosniff" "$c" "X-Content-Type-Options: nosniff"; tem "frame" "$c" "X-Frame-Options: SAMEORIGIN"
tem "referrer" "$c" "Referrer-Policy: strict-origin"; tem "permissions" "$c" "Permissions-Policy:"
naotem "sem X-Pingback" "$c" "X-Pingback"; naotem "sem versão do WordPress" "$(cat "$D/capa")" 'name="generator"'

echo "$OK ok, $NOK falhas"; rm -rf "$D"; [ $NOK -eq 0 ]
