<?php
declare(strict_types=1);

namespace PortalSaberes\Infrastructure;

use PortalSaberes\Domain\Pessoas\ConvitePessoa;
use PortalSaberes\Domain\Pessoas\PapelPovo;
use PortalSaberes\Http\NovaSenhaController;

final class PessoasRepository
{
    public const LIMITE = 500;

    /**
     * @return list<array{id:int,nome:string,email:string,papel:?PapelPovo,administra:bool,desde:string}>
     *   papel null + administra = administração do site ou da rede (não muda por aqui)
     */
    public function doSite(int $blogId, string $busca = ''): array
    {
        $args = ['blog_id' => $blogId, 'number' => self::LIMITE, 'orderby' => 'display_name', 'fields' => 'all_with_meta'];
        if ($busca !== '') {
            $args += ['search' => '*' . $busca . '*', 'search_columns' => ['display_name', 'user_email', 'user_login']];
        }
        $professor = (string) Config::acesso()['papel_professor'];
        $lista = [];
        foreach (get_users($args) as $u) {
            $papeis = (array) $u->roles;
            $administra = in_array('administrator', $papeis, true) || is_super_admin($u->ID);
            $papel = null;
            foreach ($papeis as $p) {
                $papel ??= PapelPovo::deWp((string) $p, $professor);
            }
            // Papel do WordPress que não é do povo (editor, autor…): aparece, mas fica travado. Sem papel nenhum = membro.
            $outro = !$administra && $papel === null && $papeis !== [];
            $lista[] = ['id' => (int) $u->ID, 'nome' => (string) ($u->display_name ?: $u->user_login), 'email' => (string) $u->user_email,
                'papel' => $administra || $outro ? null : ($papel ?? PapelPovo::Membro), 'administra' => $administra, 'outro' => $outro,
                'desde' => (string) $u->user_registered];
        }
        return $lista;
    }

    /** Papel atual da pessoa neste site (null = administra, tem outro acesso ou não faz parte; ver pessoa e fazParte). */
    public function papel(int $blogId, int $usuarioId): ?PapelPovo
    {
        return $this->pessoa($blogId, $usuarioId)['papel'] ?? null;
    }

    /** A pessoa como aparece na lista do povo, ou null se não faz parte. */
    public function pessoa(int $blogId, int $usuarioId): ?array
    {
        $u = get_userdata($usuarioId);
        if (!$u || !is_user_member_of_blog($usuarioId, $blogId)) {
            return null;
        }
        foreach ($this->doSite($blogId, $u->user_email) as $p) {
            if ($p['id'] === $usuarioId) {
                return $p;
            }
        }
        return null;
    }

    public function fazParte(int $blogId, int $usuarioId): bool
    {
        return is_user_member_of_blog($usuarioId, $blogId);
    }

    /**
     * Conta nova recebe um e-mail para criar a senha; conta que já existe na rede só ganha o vínculo e um aviso.
     * @return array{id:int,nova:bool,erro:string,campo:string} campo = onde mostrar o erro ('' = aviso geral)
     */
    public function convidar(int $blogId, ConvitePessoa $c): array
    {
        $papelWp = $c->papel()->papelWp((string) Config::acesso()['papel_professor']);
        $existente = get_user_by('email', $c->email);
        if ($existente) {
            if (is_user_member_of_blog($existente->ID, $blogId)) {
                return ['id' => (int) $existente->ID, 'nova' => false, 'campo' => 'email', 'erro' => __('Esta pessoa já faz parte do povo. Troque o papel dela na lista.', 'portal-saberes-core')];
            }
            $r = add_user_to_blog($blogId, $existente->ID, $papelWp);
            if (is_wp_error($r)) {
                return ['id' => 0, 'nova' => false, 'erro' => __('Não foi possível incluir a pessoa agora. Tente de novo.', 'portal-saberes-core')];
            }
            $this->avisarInclusao($existente, $c->papel());
            return ['id' => (int) $existente->ID, 'nova' => false, 'erro' => ''];
        }
        $id = wp_insert_user([
            'user_login' => $this->loginLivre($c->email), 'user_email' => $c->email, 'display_name' => $c->nome,
            'first_name' => $c->nome, 'user_pass' => wp_generate_password(32, true, true), 'role' => $papelWp,
        ]);
        if (is_wp_error($id)) {
            return ['id' => 0, 'nova' => true, 'erro' => __('Não foi possível criar a conta agora. Tente de novo.', 'portal-saberes-core')];
        }
        if (is_multisite() && !is_user_member_of_blog($id, $blogId)) {
            add_user_to_blog($blogId, $id, $papelWp);
        }
        $this->enviarConvite(get_userdata($id), $c->papel());
        return ['id' => (int) $id, 'nova' => true, 'erro' => ''];
    }

    public function mudarPapel(int $blogId, int $usuarioId, PapelPovo $papel): bool
    {
        return !is_wp_error(add_user_to_blog($blogId, $usuarioId, $papel->papelWp((string) Config::acesso()['papel_professor']))); // também troca o papel
    }

    public function tirar(int $blogId, int $usuarioId): bool
    {
        if (!is_multisite()) {
            $u = get_userdata($usuarioId);
            $u?->set_role('');
            return (bool) $u;
        }
        return remove_user_from_blog($usuarioId, $blogId) === true;
    }

    /** Usuário de entrada a partir do e-mail (a pessoa entra também pelo e-mail). */
    private function loginLivre(string $email): string
    {
        $base = sanitize_user(strtolower(strstr($email, '@', true) ?: 'pessoa'), true);
        $base = substr(preg_replace('/[^a-z0-9._-]/', '', $base) ?: 'pessoa', 0, 40);
        $login = $base;
        for ($i = 2; username_exists($login); $i++) {
            $login = $base . $i;
        }
        return $login;
    }

    private function enviarConvite(\WP_User $u, PapelPovo $papel): void
    {
        $chave = get_password_reset_key($u);
        if (is_wp_error($chave)) {
            return;
        }
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        wp_mail($u->user_email, /* translators: %s: nome do site do povo */ sprintf(__('Convite para o %s', 'portal-saberes-core'), $site), implode("\n", [
            /* translators: %s: nome da pessoa */ sprintf(__('Olá, %s.', 'portal-saberes-core'), $u->display_name),
            '',
            /* translators: 1: nome do site do povo, 2: papel da pessoa (ex.: professor indígena) */ sprintf(__('Você recebeu um convite para participar do %1$s como %2$s.', 'portal-saberes-core'), $site, mb_strtolower($papel->rotulo())),
            /* translators: %d: horas de validade do link */ sprintf(__('Para começar, crie a sua senha pelo link abaixo. Ele vale por %d horas e só pode ser usado uma vez:', 'portal-saberes-core'), Config::sessao()->recuperacaoHoras),
            '',
            NovaSenhaController::url(['key' => $chave, 'login' => $u->user_login]),
            '',
            /* translators: %s: e-mail da pessoa */ sprintf(__('Depois, entre com o seu e-mail (%s) e a senha que você criou.', 'portal-saberes-core'), $u->user_email),
            __('Não esperava este convite? Pode ignorar este e-mail.', 'portal-saberes-core'),
            '',
            __('— ', 'portal-saberes-core') . $site,
        ]));
    }

    private function avisarInclusao(\WP_User $u, PapelPovo $papel): void
    {
        $site = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        wp_mail($u->user_email, /* translators: %s: nome do site do povo */ sprintf(__('Você agora faz parte do %s', 'portal-saberes-core'), $site), implode("\n", [
            /* translators: %s: nome da pessoa */ sprintf(__('Olá, %s.', 'portal-saberes-core'), $u->display_name ?: $u->user_login),
            '',
            /* translators: 1: nome do site do povo, 2: papel da pessoa */ sprintf(__('Você agora faz parte do %1$s como %2$s.', 'portal-saberes-core'), $site, mb_strtolower($papel->rotulo())),
            __('Entre com a mesma conta e a mesma senha que você já usa no portal:', 'portal-saberes-core'),
            '',
            home_url('/'),
            '',
            __('— ', 'portal-saberes-core') . $site,
        ]));
    }
}
