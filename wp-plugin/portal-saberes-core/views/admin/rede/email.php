<?php
/** Aba E-mail: remetente e servidor de envio. A senha vai cifrada para o cofre. Variáveis da moldura. */
if (!defined('ABSPATH')) {
    exit;
}
use PortalSaberes\Domain\ConfiguracaoRede;

$opcoes = '';
foreach (ConfiguracaoRede::SEGURANCAS as $valor => $rotulo) {
    $opcoes .= sprintf('<option value="%s"%s>%s</option>', esc_attr($valor), selected($campos->val('seguranca'), $valor, false), esc_html($rotulo));
}
?>
<section class="ps-cartao">
  <h2>Remetente</h2>
  <p class="ps-cartao-apoio">Quem aparece como remetente nos e-mails de nova senha e nos avisos à curadoria.</p>
  <?php
  $campos->campo('nome', 'Nome do remetente', sprintf('<input type="text"%s value="%s" maxlength="80" autocomplete="off" placeholder="Informe o nome">', $campos->attrs('nome'), esc_attr($campos->val('nome'))),
      'Com “Não informar”, os e-mails saem com o nome do site.', 'Portal Saberes', true, 'ps-medio');
  $campos->campo('remetente', 'E-mail do remetente', sprintf('<input type="email"%s value="%s" maxlength="190" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o e-mail">', $campos->attrs('remetente'), esc_attr($campos->val('remetente'))),
      'Use um endereço do mesmo domínio do servidor de envio, para os e-mails não caírem no spam. Com “Não informar”, vale o endereço padrão do WordPress.', 'nao-responda@vozesdotempo.com.br', true, 'ps-medio');
  ?>
</section>
<section class="ps-cartao">
  <h2>Servidor de envio</h2>
  <p class="ps-cartao-apoio">Dados do serviço de e-mail usado pela rede. Com “Não informar” no servidor, os e-mails saem pelo envio padrão desta máquina, que costuma cair no spam.</p>
  <?php
  $campos->campo('servidor', 'Servidor', sprintf('<input type="text"%s value="%s" maxlength="253" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o servidor">', $campos->attrs('servidor'), esc_attr($campos->val('servidor'))),
      'Nome do servidor de envio informado pelo seu provedor de e-mail.', 'smtp.provedor.com.br', true, 'ps-medio');
  $campos->campo('porta', 'Porta', $campos->numero('porta', 5, 'porta', 'Informe a porta'),
      'Número informado pelo provedor. O mais comum é 587 com proteção, ou 465 com proteção desde o início.', '587', false, 'ps-curto');
  $campos->campo('seguranca', 'Proteção da conexão', sprintf('<div class="lista-caixa"><select%s>%s</select></div>', $campos->attrs('seguranca'), $opcoes),
      'Protege usuário, senha e mensagens no caminho. Use “Sem proteção” só se o provedor exigir, e nunca com usuário e senha.', '', false, 'ps-medio');
  $campos->campo('usuario', 'Usuário', sprintf('<input type="text"%s value="%s" maxlength="190" autocomplete="off" spellcheck="false" autocapitalize="none" placeholder="Informe o usuário">', $campos->attrs('usuario'), esc_attr($campos->val('usuario'))),
      'Usuário da conta de envio, quase sempre o próprio e-mail.', 'nao-responda@vozesdotempo.com.br', true, 'ps-medio');
  $nome = 'smtp_senha';
  $rotulo = 'Senha';
  $ajuda = 'Senha da conta de envio, informada pelo provedor de e-mail.';
  $placeholder = 'Informe a senha';
  $placeholderNovo = 'Informe a nova senha';
  require __DIR__ . '/_campo-segredo.php';
  ?>
</section>
