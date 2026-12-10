#!/usr/bin/env bash
# Regenera as chaves do sistema no .env, com valores aleatórios fortes:
#   - as 8 chaves de sessão do WordPress (WORDPRESS_*_KEY e *_SALT): todos precisam entrar de novo;
#   - a chave de cifra das senhas guardadas pela tela (PS_CHAVE_CRIPTO): as senhas já guardadas são
#     cifradas de novo com a chave nova, sem precisar digitar nada.
# Não mexe em senha de banco nem de armazenamento. Antes de mudar, guarda uma cópia do .env.
#
# Uso: bash scripts/regenerar-segredos.sh [--sim] [--sem-reiniciar]
#   PS_ARQUIVO_ENV=<caminho>  usa outro arquivo no lugar do .env da raiz (ex.: staging)
#   --sim            não pede confirmação
#   --sem-reiniciar  só muda o .env (sem Docker); a recifra fica para depois: veja o aviso no fim
set -euo pipefail
umask 077

RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
ENV="${PS_ARQUIVO_ENV:-$RAIZ/.env}"
SIM=0
REINICIAR=1
for a in "$@"; do
  case "$a" in
    --sim) SIM=1 ;;
    --sem-reiniciar) REINICIAR=0 ;;
    -h|--ajuda) sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) echo "Opção desconhecida: $a (veja --ajuda)" >&2; exit 2 ;;
  esac
done

[ -f "$ENV" ] || { echo "Não achei $ENV. Copie o .env.example para .env antes." >&2; exit 1; }
cd "$RAIZ"
if [ "$REINICIAR" = 1 ]; then
  docker compose version >/dev/null 2>&1 || { echo "Docker Compose não encontrado. Use --sem-reiniciar para só mudar o .env." >&2; exit 1; }
fi

# Valor atual de uma variável do .env (sem aspas em volta).
valor() { grep -E "^$1=" "$ENV" | tail -n 1 | cut -d= -f2- | sed -e 's/^["'\'']//' -e 's/["'\'']$//' || true; }

# Troca (ou acrescenta) NOME=valor sem passar o valor por expressão regular.
definir() {
  local tmp; tmp="$(mktemp "$ENV.XXXXXX")"
  NOME="$1" VALOR="$2" awk 'BEGIN { n = ENVIRON["NOME"]; v = ENVIRON["VALOR"]; feito = 0 }
    index($0, n "=") == 1 { if (!feito) { print n "=" v; feito = 1 } ; next }
    { print }
    END { if (!feito) print n "=" v }' "$ENV" > "$tmp"
  chmod 600 "$tmp"; mv "$tmp" "$ENV"
}

remover() {
  local tmp; tmp="$(mktemp "$ENV.XXXXXX")"
  NOME="$1" awk 'index($0, ENVIRON["NOME"] "=") != 1' "$ENV" > "$tmp"
  chmod 600 "$tmp"; mv "$tmp" "$ENV"
}

# 64 letras e números (sem símbolos que o .env ou o Docker poderiam interpretar).
aleatorio() {
  local v; v="$(head -c 768 /dev/urandom | LC_ALL=C tr -dc 'A-Za-z0-9' | cut -c1-64)"
  [ "${#v}" -eq 64 ] || { echo "Falha ao gerar valor aleatório." >&2; exit 1; }
  printf '%s' "$v"
}

# 32 bytes aleatórios em base64: a chave de cifra (XChaCha20-Poly1305).
chave_cifra() { head -c 32 /dev/urandom | base64 | tr -d '\n'; }

recriar() { docker compose up -d --no-deps --force-recreate wordpress >/dev/null 2>&1; }

if [ -n "$(valor PS_CHAVE_CRIPTO_ANTIGA)" ]; then
  echo "Uma troca anterior ainda não terminou: PS_CHAVE_CRIPTO_ANTIGA está no .env." >&2
  echo "Termine antes com: docker compose run --rm -T setup wp portal segredos recifrar" >&2
  echo "e apague a linha PS_CHAVE_CRIPTO_ANTIGA. Trocar de novo agora faria as senhas guardadas pararem de abrir." >&2
  exit 1
fi

if [ "$SIM" = 0 ]; then
  echo "Isto troca as chaves de sessão (todos precisam entrar de novo) e a chave de cifra das senhas."
  printf 'Continuar? [s/N] '
  read -r resposta
  case "$resposta" in s|S|sim|SIM) ;; *) echo "Nada foi mudado."; exit 0 ;; esac
fi

COPIA="$ENV.copia-$(date +%Y%m%d-%H%M%S)"
cp -p "$ENV" "$COPIA"; chmod 600 "$COPIA"

ANTIGA="$(valor PS_CHAVE_CRIPTO)"
for n in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
  definir "WORDPRESS_$n" "$(aleatorio)"
done
definir PS_CHAVE_CRIPTO "$(chave_cifra)"
if [ -n "$ANTIGA" ]; then
  definir PS_CHAVE_CRIPTO_ANTIGA "$ANTIGA"   # enquanto recifra, a chave antiga ainda abre as senhas
else
  remover PS_CHAVE_CRIPTO_ANTIGA
fi
echo "• Chaves novas gravadas no .env (cópia do anterior: $(basename "$COPIA"))."

if [ "$REINICIAR" = 0 ]; then
  echo "• Docker não foi reiniciado. Para terminar:"
  echo "    docker compose up -d --no-deps --force-recreate wordpress"
  [ -n "$ANTIGA" ] && echo "    docker compose run --rm -T setup wp portal segredos recifrar" \
    && echo "    depois apague a linha PS_CHAVE_CRIPTO_ANTIGA do .env e recrie o wordpress de novo."
  exit 0
fi

recriar
echo "• Site reiniciado com as chaves novas."
if [ -n "$ANTIGA" ]; then
  if saida="$(docker compose run --rm -T setup wp portal segredos recifrar 2>&1)"; then
    printf '%s\n' "$saida" | grep -v 'level=warning\| Container ' | sed 's/^/  /' || true
  else
    printf '%s\n' "$saida" | grep -v 'level=warning\| Container ' >&2 || true
    echo "A recifra falhou. O site continua funcionando com as duas chaves; corrija e rode:" >&2
    echo "    docker compose run --rm -T setup wp portal segredos recifrar" >&2
    exit 1
  fi
  remover PS_CHAVE_CRIPTO_ANTIGA
  recriar
  echo "• Senhas guardadas cifradas com a chave nova; a chave antiga saiu do .env."
fi
echo "Pronto. Todos precisam entrar de novo. Confira o site e apague a cópia $(basename "$COPIA") quando não precisar mais dela."
