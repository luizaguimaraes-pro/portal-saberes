<?php
declare(strict_types=1);

namespace PortalSaberes\Apresentacao;

use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\ConfiguracaoRede;
use PortalSaberes\Infrastructure\Config;

/** Nomes em palavras simples para o registro de alterações: onde, o que foi feito e quais campos. */
final class RotulosRegistro
{
    private const ACOES = ['salvou' => 'Salvou', 'padrao' => 'Voltou ao padrão', 'email_teste' => 'Enviou e-mail de teste',
        'convidou' => 'Convidou', 'incluiu' => 'Incluiu no povo', 'mudou_papel' => 'Trocou o papel', 'tirou' => 'Tirou do povo'];
    private const ABAS = ['povo' => 'Povos', 'links' => 'Tipos de link', 'acesso' => 'Acesso e segurança', 'envio' => 'Envio de arquivos',
        'armazenamento' => 'Armazenamento', 'pedidos' => 'Pedidos e privacidade', 'email' => 'E-mail', 'ajuda' => 'Ajuda'];
    private const CAMPOS = [
        'nome' => 'Nome', 'lingua' => 'Código da língua', 'lingua_nome' => 'Nome da língua', 'resumo' => 'Resumo', 'povo' => 'Povo do site',
        'tentativas' => 'Tentativas antes da espera', 'janela_minutos' => 'Tempo de espera', 'horas' => 'Tempo de sessão',
        'dias_lembrar' => 'Tempo com “Manter conectado”', 'senha_min' => 'Tamanho mínimo da senha', 'recuperacao_horas' => 'Validade do link de nova senha',
        'arquivos_dia' => 'Arquivos por dia', 'gb_dia' => 'Tamanho total por dia', 'por_hora' => 'Pedidos por hora', 'guardar_dias' => 'Guarda dos pedidos',
        'remetente' => 'E-mail do remetente', 'servidor' => 'Servidor de envio', 'porta' => 'Porta', 'seguranca' => 'Proteção da conexão', 'usuario' => 'Usuário',
        'por_pagina' => 'Saberes por página', 'contato' => 'E-mail de contato', 'avisar_pedido' => 'Aviso de pedido', 'avisar_envio' => 'Aviso de material enviado',
        'emails_aviso' => 'Outros e-mails dos avisos', 'csp' => 'Proteção contra programas de fora', 'smtp_senha' => 'Senha do e-mail', 's3_chave' => 'Chave do armazenamento', 's3_segredo' => 'Segredo do armazenamento',
    ];

    /** Ações que o registro conhece, com o nome em palavras simples (filtro "O que foi feito"). @return array<string,string> */
    public static function acoes(): array
    {
        return self::ACOES;
    }

    public static function acao(string $acao): string
    {
        return self::ACOES[$acao] ?? $acao;
    }

    public static function onde(string $area, int $blogId): string
    {
        $partes = explode(':', $area);
        if ($partes[0] === 'rede') {
            $aba = self::ABAS[$partes[1] ?? ''] ?? ($partes[1] ?? '');
            $povo = isset($partes[2]) ? (string) (Config::povos()[$partes[2]]['nome'] ?? $partes[2]) : '';
            return implode(' · ', array_filter(['Rede', $aba, $povo]));
        }
        $site = $blogId && function_exists('get_blog_details') ? get_blog_details($blogId) : null;
        return ($site ? $site->blogname : 'Site') . ($partes[0] === 'pessoas' ? ' · Pessoas do povo' : ' · Povo deste site');
    }

    /** @param list<string> $campos */
    public static function campos(array $campos): string
    {
        return implode(', ', array_map([self::class, 'campo'], $campos));
    }

    private static function campo(string $c): string
    {
        if (preg_match('/^(\w+):(trocada|apagada)$/', $c, $m)) {
            return self::campo($m[1]) . ($m[2] === 'trocada' ? ' trocada' : ' apagada');
        }
        if (isset(self::CAMPOS[$c])) {
            return self::CAMPOS[$c];
        }
        // Pessoas do povo: o registro guarda o id (nunca o e-mail); o nome é buscado na hora
        if (preg_match('/^pessoa:(\d+)$/', $c, $m)) {
            $u = function_exists('get_userdata') ? get_userdata((int) $m[1]) : false;
            return 'Pessoa: ' . ($u ? $u->display_name : 'conta apagada');
        }
        if (preg_match('/^papel:([a-z]+)$/', $c, $m)) {
            return 'Papel: ' . (\PortalSaberes\Domain\Pessoas\PapelPovo::tryFrom($m[1])?->rotulo() ?? $m[1]);
        }
        if (str_starts_with($c, 'video_')) {
            return 'Vídeo: ' . (\PortalSaberes\Domain\Ajuda\ComoFazer::telas()[substr($c, 6)][0] ?? substr($c, 6));
        }
        foreach (['link_' => 'Link', 'rotulo_' => 'Nome do link', 'descricao_' => 'Descrição do link', 'ativo_' => 'Link ligado', 'nivel_' => 'Quem pode ver'] as $prefixo => $rotulo) {
            if (str_starts_with($c, $prefixo)) {
                $chave = substr($c, strlen($prefixo));
                $nome = $prefixo === 'nivel_' ? $chave : (string) (Config::todosTiposLink()[$chave][0] ?? $chave);
                return "$rotulo: $nome";
            }
        }
        foreach (TipoArquivo::cases() as $t) {
            if ($c === ConfiguracaoRede::campoMb($t)) {
                return 'Tamanho máximo: ' . $t->rotulo();
            }
            if ($c === ConfiguracaoRede::campoTipoAtivo($t)) {
                return 'Aceitar: ' . $t->rotulo();
            }
        }
        return ucfirst(str_replace('_', ' ', $c));
    }
}
