<?php
declare(strict_types=1);

namespace PortalSaberes\Envio;

use PortalSaberes\Domain\Formulario\PedidoMaterial;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Registrable;

/**
 * Avisa a curadoria do povo (curadoria e administração do site) por e-mail.
 * Texto puro; nenhum dado digitado vai para cabeçalho além do Reply-To, que já passou pela regra de e-mail
 * (sem espaço nem quebra de linha: não dá para injetar cabeçalho). Nunca escreve para o e-mail de quem pediu:
 * o formulário é aberto e serviria para mandar mensagens a terceiros.
 */
final class Notificacoes implements Registrable
{
    public function register(): void
    {
        add_action('portal_saberes/pedido_recebido', [$this, 'pedido'], 10, 2);
        add_action('portal_saberes/envio_recebido', [$this, 'envio'], 10, 2);
    }

    public function pedido(int $id, PedidoMaterial $p): void
    {
        if (!TenantRepository::avisos()['pedido']) {
            return;
        }
        $texto = implode("\n", [
            'Chegou um pedido de material em alta resolução.',
            '',
            'Nome: ' . $p->valor('nome'),
            'E-mail: ' . $p->valor('email'),
            'Instituição: ' . ($p->valor('instituicao') ?: '(não informada)'),
            'Finalidade: ' . $p->finalidadeRotulo(),
            'Material: ' . $p->valor('material'),
            '',
            $p->valor('mensagem'),
            '',
            ...array_map(static fn(array $r): string => $r['rotulo'] . ': ' . $r['valor'], $p->respostas(true)),
            '',
            'Responder e mudar a situação: ' . admin_url('admin.php?page=ps-pedidos'),
        ]);
        $this->enviar('Pedido de material #' . $id, $texto, ['Reply-To: ' . $p->valor('email')]);
    }

    public function envio(int $postId, int $usuarioId): void
    {
        if (!TenantRepository::avisos()['envio']) {
            return;
        }
        $u = get_userdata($usuarioId);
        $texto = implode("\n", [
            'Chegou material novo para revisar no acervo.',
            '',
            'Título: ' . get_the_title($postId),
            'Enviado por: ' . ($u ? $u->display_name : '?'),
            '',
            'Revisar e publicar: ' . admin_url('post.php?action=edit&post=' . $postId),
        ]);
        $this->enviar('Material enviado para revisão', $texto);
    }

    private function enviar(string $assunto, string $texto, array $cabecalhos = []): void
    {
        // Curadoria e administração do site, mais os e-mails extras da tela Povo deste site
        $emails = array_values(array_unique([...array_map(static fn(\WP_User $u) => $u->user_email, get_users([
            'blog_id' => get_current_blog_id(), 'role__in' => ['administrator', 'curador_comunidade'], 'fields' => 'all',
        ])), ...TenantRepository::avisos()['emails']]));
        if ($emails) {
            wp_mail($emails, '[' . wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) . '] ' . $assunto, $texto, $cabecalhos);
        }
    }
}
