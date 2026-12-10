#!/usr/bin/env bash
# Regras de dependência entre as camadas do plugin. Falha (exit 1) e lista o que quebrou a regra.
#   Domínio: regras puras. Não conhece estado nem ganchos do WordPress, banco, rede, processos nem as
#   outras camadas do plugin. Aceita só tradução e escape de texto (__, esc_html…) e ler o arquivo que
#   recebe para inspecionar.
set -euo pipefail
cd "$(dirname "$0")/../../wp-plugin/portal-saberes-core/src"

falhas=0
regra() { # <descrição> <pasta> <padrão proibido>
  local achados
  achados=$(grep -rnE "$3" "$2" --include='*.php' || true)
  if [[ -n "$achados" ]]; then
    echo "::error::$1"; echo "$achados"; falhas=1
  else
    echo "ok  $1"
  fi
}

regra "Domínio não usa estado, ganchos nem classes do WordPress" Domain \
  '\b(wp_[a-z_]+|(get|update|delete|add)_(option|site_option|post_meta|user_meta|transient)|get_(post|posts|user|userdata|site|sites|current_user|current_blog_id)|switch_to_blog|current_user_can|is_user_logged_in|add_(action|filter)|do_action|apply_filters)\s*\(|\$wpdb|\bWP_[A-Z][A-Za-z_]+\b'
regra "Domínio não depende das outras camadas do plugin" Domain \
  'PortalSaberes\\(Infrastructure|Admin|Apresentacao|Http|Midia|Envio|Fila|Seguranca)\\'
regra "Domínio não grava arquivo, nem acessa rede, processo ou banco" Domain \
  '\b(file_put_contents|unlink|rename|mkdir|curl_[a-z_]+|fsockopen|stream_socket_client|proc_open|shell_exec|exec|system|passthru|popen|mysqli_[a-z_]+)\s*\(|new\s+\\?PDO\b'

exit $falhas
