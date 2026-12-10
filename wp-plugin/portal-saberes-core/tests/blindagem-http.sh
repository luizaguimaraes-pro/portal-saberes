#!/usr/bin/env bash
# Blindagem visual: instala um "plugin de estilização" de mentira que tenta de tudo (CSS e JS
# enfileirados, <style> direto no <head> e no rodapé, esquema de cores do painel) e confere que
# nada disso chega ao tema nem às telas do acervo, mas continua valendo no resto do painel.
# Uso: PS_URL=http://192.168.3.202 bash tests/blindagem-http.sh   (remove o plugin no fim)
set -uo pipefail
cd "$(dirname "$0")/../../.." || exit 1
URL="${PS_URL:-http://192.168.3.202}"
TMP="$(mktemp -d)"
ok=0; falha=0
passa() { echo "  ok   $1"; ok=$((ok + 1)); }
erra() { echo "  FALHA $1"; falha=$((falha + 1)); }
wp() { docker compose run --rm -T --entrypoint wp setup --url="${URL#http://}" "$@" 2>/dev/null | tr -d '\r'; }
tem() { grep -q "$2" "$1"; }
limpar() {
  wp plugin deactivate ps-intruso-teste --network >/dev/null
  docker compose exec -T wordpress rm -rf /var/www/html/wp-content/plugins/ps-intruso-teste
  rm -rf "$TMP"
}
trap limpar EXIT

echo "== Instalando o plugin intruso"
docker compose exec -T wordpress sh -c 'mkdir -p /var/www/html/wp-content/plugins/ps-intruso-teste && cat > /var/www/html/wp-content/plugins/ps-intruso-teste/ps-intruso-teste.php && echo "body{background:red}/*INTRUSO-CSS*/" > /var/www/html/wp-content/plugins/ps-intruso-teste/estilo.css && echo "/*INTRUSO-JS*/" > /var/www/html/wp-content/plugins/ps-intruso-teste/script.js && chown -R www-data: /var/www/html/wp-content/plugins/ps-intruso-teste' <<'PHP'
<?php
/* Plugin Name: PS intruso (teste da blindagem) */
foreach (['wp_enqueue_scripts', 'admin_enqueue_scripts'] as $g) {
    add_action($g, function () {
        wp_enqueue_style('intruso', plugins_url('estilo.css', __FILE__));
        wp_enqueue_script('intruso', plugins_url('script.js', __FILE__));
    });
}
add_action('wp_head', function () { echo "<style>/*INTRUSO-HEAD*/</style>"; });
add_action('wp_footer', function () { echo "<style>/*INTRUSO-RODAPE*/</style>"; });
add_action('admin_head', function () { echo "<style>/*INTRUSO-ADMIN*/</style>"; });
add_filter('get_user_option_admin_color', fn() => 'midnight');
PHP
wp plugin activate ps-intruso-teste --network >/dev/null && passa "intruso ativo na rede" || { erra "não ativou"; exit 1; }

CK="$(docker compose run --rm -T --entrypoint wp setup --url="${URL#http://}/xokleng" eval '$u=get_user_by("login","teste_xokleng_admin"); if(!$u){$u=get_user_by("login",get_super_admins()[0]);} $e=time()+900; echo AUTH_COOKIE."=".wp_generate_auth_cookie($u->ID,$e,"auth")."; ".LOGGED_IN_COOKIE."=".wp_generate_auth_cookie($u->ID,$e,"logged_in");' 2>/dev/null)"
baixa() { curl -s -b "$CK" -o "$TMP/$1" "$2"; }

echo "== Site (tema portal-saberes)"
for pagina in capa:"$URL/xokleng/" pedir:"$URL/xokleng/pedir-material/" area:"$URL/xokleng/saberes/arqueologia/"; do
  n="${pagina%%:*}"; baixa "$n.html" "${pagina#*:}"
  tem "$TMP/$n.html" 'INTRUSO' && erra "$n: intruso apareceu" || passa "$n: nada do intruso (CSS, JS, <head>, rodapé)"
  tem "$TMP/$n.html" "global-styles-inline-css\|wp-block-library\|wp-emoji" && erra "$n: CSS de design do núcleo apareceu" || passa "$n: sem CSS de design do núcleo"
done
tem "$TMP/capa.html" 'assets/css/fontes.css' && passa "capa: fontes do tema continuam" || erra "capa: perdeu as fontes do tema"
baixa enviar.html "$URL/xokleng/enviar/"
tem "$TMP/enviar.html" 'assets/js/envio.js' && tem "$TMP/enviar.html" 'assets/js/formulario.js' && passa "enviar: scripts do portal continuam" || erra "enviar: perdeu scripts do portal"
tem "$TMP/enviar.html" 'INTRUSO' && erra "enviar (logado): intruso apareceu" || passa "enviar (logado, com barra do WP): nada do intruso"

echo "== Painel: telas do acervo"
for tela in lista:"edit.php?post_type=saber" novo:"admin.php?page=ps-editor&tipo=saber" editar:"admin.php?page=ps-editor&id=117" excluir:"admin.php?page=ps-editor&id=117&acao=excluir" areas:"edit-tags.php?taxonomy=area_saber&post_type=saber" formularios:"admin.php?page=ps-formularios"; do
  n="${tela%%:*}"; baixa "a-$n.html" "$URL/xokleng/wp-admin/${tela#*:}"
  tem "$TMP/a-$n.html" 'INTRUSO-CSS\|INTRUSO-ADMIN' && erra "$n: estilo do intruso apareceu" || passa "$n: sem estilo do intruso"
  tem "$TMP/a-$n.html" 'class="[^"]*ps-painel' && tem "$TMP/a-$n.html" 'assets/admin/painel.css' && passa "$n: visual do portal carregado" || erra "$n: sem visual do portal"
  tem "$TMP/a-$n.html" 'admin-color-fresh' && passa "$n: esquema de cores fixo" || erra "$n: esquema de cores trocado"
done
tem "$TMP/a-lista.html" 'class="ps-nivel ps-nivel-' && passa "lista: selos de quem pode ver" || erra "lista: sem selos de nível"

echo "== Painel: fora do acervo, o intruso segue valendo (a blindagem tem escopo)"
baixa a-painel.html "$URL/xokleng/wp-admin/"
tem "$TMP/a-painel.html" 'INTRUSO-ADMIN' && tem "$TMP/a-painel.html" 'admin-color-midnight' && passa "painel inicial: intruso ativo" || erra "painel inicial: intruso sumiu (blindagem larga demais)"
tem "$TMP/a-painel.html" 'class="[^"]*ps-painel' && erra "painel inicial: visual do acervo vazou" || passa "painel inicial: visual do acervo não vaza"

echo
echo "$ok ok, $falha falha(s)"
[ "$falha" -eq 0 ]
