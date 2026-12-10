<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

use PortalSaberes\Domain\Arquivo\PoliticaEnvio;
use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\Formulario\Regra;

/**
 * Configuração da rede (Rede → Vozes do Tempo), sem WordPress: regras de cada seção e os dados a gravar.
 * As mesmas regras vão ao navegador (Regra::paraNavegador). Seções:
 *   povo   → padrões que os sites de um povo herdam (nome, língua, resumo, links);
 *   links  → tipos de link que os povos podem ter;
 *   acesso → quem vê por padrão e o bloqueio de tentativas de entrada;
 *   envio  → tipos de arquivo aceitos, tamanho de cada um e cota diária;
 *   pedidos → limite por hora e por quanto tempo os pedidos concluídos ficam guardados;
 *   email  → remetente e servidor de envio (a senha fica só no .env, em PS_SMTP_SENHA).
 */
final class ConfiguracaoRede
{
    public const SECOES = ['povo', 'links', 'acesso', 'envio', 'pedidos', 'email'];
    /** Nome do servidor de e-mail: letras, números, ponto e hífen, como smtp.provedor.com.br. */
    public const SERVIDOR = '^[a-z0-9]([a-z0-9.-]{0,251}[a-z0-9])?$';
    public const SEGURANCAS = ['tls' => 'Protegida, porta 587', 'ssl' => 'Protegida desde o início, porta 465', 'nenhuma' => 'Sem proteção'];
    public const LINGUA = '^[a-z]{2,3}$';
    /** Conteúdos com nível padrão; memórias nunca abrem ao público (são da comunidade). */
    public const CONTEUDOS = ['saber' => true, 'memoria_raiz' => false];

    // ---- Povo ----

    /** @param list<string> $tiposLink */
    public static function regrasPovo(array $tiposLink): array
    {
        $regras = [
            'nome' => new Regra(obrigatorio: true, min: 2, max: 60, msg: ['vazio' => 'Informe o nome do povo.', 'curto' => 'Use pelo menos 2 caracteres.', 'longo' => 'Use no máximo 60 caracteres.']),
            'lingua_nome' => new Regra(obrigatorio: true, min: 2, max: 60, msg: ['vazio' => 'Informe o nome da língua.', 'curto' => 'Use pelo menos 2 caracteres.', 'longo' => 'Use no máximo 60 caracteres.']),
            'lingua' => new Regra(obrigatorio: true, padrao: self::LINGUA, msg: ['vazio' => 'Informe o código da língua.', 'invalido' => 'Use 2 ou 3 letras minúsculas, sem acento.']),
            'resumo' => new Regra(obrigatorio: true, min: 20, max: 300, msg: ['vazio' => 'Informe o resumo.', 'curto' => 'Use pelo menos 20 caracteres.', 'longo' => 'Use no máximo 300 caracteres.']),
        ];
        foreach ($tiposLink as $tipo) {
            $regras[ConfiguracaoPovo::campoLink($tipo)] = new Regra(max: 500, padrao: ConfiguracaoPovo::LINK, naoInformar: true,
                msg: ['invalido' => 'Informe o endereço completo, começando por https://', 'longo' => 'Use no máximo 500 caracteres.']);
        }
        return $regras;
    }

    /** @return array{nome:string,lingua:string,lingua_nome:string,resumo:string,links:array<string,string>} */
    public static function povo(array $e, array $tiposLink): array
    {
        $links = [];
        foreach ($tiposLink as $tipo) {
            $c = ConfiguracaoPovo::campoLink($tipo);
            $links[$tipo] = Regra::recusado($e, $c) ? '' : Regra::texto($e[$c] ?? '');
        }
        return ['nome' => Regra::texto($e['nome'] ?? ''), 'lingua' => strtolower(Regra::texto($e['lingua'] ?? '')),
            'lingua_nome' => Regra::texto($e['lingua_nome'] ?? ''), 'resumo' => Regra::texto($e['resumo'] ?? ''), 'links' => $links];
    }

    // ---- Tipos de link ----

    public static function campoRotulo(string $tipo): string
    {
        return 'rotulo_' . $tipo;
    }

    public static function campoDescricao(string $tipo): string
    {
        return 'descricao_' . $tipo;
    }

    public static function campoAtivo(string $tipo): string
    {
        return 'ativo_' . $tipo;
    }

    /** @param list<string> $tipos */
    public static function regrasLinks(array $tipos): array
    {
        $regras = [];
        foreach ($tipos as $t) {
            $regras[self::campoRotulo($t)] = new Regra(obrigatorio: true, min: 2, max: 40, msg: ['vazio' => 'Informe o nome do link.', 'curto' => 'Use pelo menos 2 caracteres.', 'longo' => 'Use no máximo 40 caracteres.']);
            $regras[self::campoDescricao($t)] = new Regra(obrigatorio: true, min: 5, max: 120, msg: ['vazio' => 'Informe a descrição.', 'curto' => 'Use pelo menos 5 caracteres.', 'longo' => 'Use no máximo 120 caracteres.']);
        }
        return $regras;
    }

    /** @return array{tipos_link:array<string,array{0:string,1:string}>,tipos_link_inativos:list<string>} */
    public static function links(array $e, array $tipos): array
    {
        $dados = ['tipos_link' => [], 'tipos_link_inativos' => []];
        foreach ($tipos as $t) {
            $dados['tipos_link'][$t] = [Regra::texto($e[self::campoRotulo($t)] ?? ''), Regra::texto($e[self::campoDescricao($t)] ?? '')];
            if (($e[self::campoAtivo($t)] ?? '') !== '1') {
                $dados['tipos_link_inativos'][] = $t;
            }
        }
        return $dados;
    }

    // ---- Acesso ----

    /** Níveis que cada conteúdo pode ter por padrão. @return list<string> */
    public static function niveisPara(string $conteudo): array
    {
        $niveis = array_map(static fn(NivelAcesso $n): string => $n->value, NivelAcesso::cases());
        return (self::CONTEUDOS[$conteudo] ?? false) ? $niveis : array_values(array_diff($niveis, [NivelAcesso::Publico->value]));
    }

    public static function regrasAcesso(): array
    {
        $regras = [];
        foreach (array_keys(self::CONTEUDOS) as $c) {
            $regras['nivel_' . $c] = new Regra(obrigatorio: true, opcoes: self::niveisPara($c), msg: ['vazio' => 'Escolha quem pode ver.', 'invalido' => 'Escolha uma opção da lista.']);
        }
        $regras['tentativas'] = self::numero(3, 20, 'Informe o número de tentativas.');
        $regras['janela_minutos'] = self::numero(5, 1440, 'Informe o tempo de espera.');
        $regras['csp'] = new Regra(obrigatorio: true, opcoes: array_keys(PoliticaConteudo::MODOS), msg: ['vazio' => 'Escolha uma opção.', 'invalido' => 'Escolha uma opção da lista.']);
        return $regras;
    }

    /** @return array{acesso:array{tipos:array<string,string>,tentativas:int,janela_minutos:int,csp:string}} */
    public static function acesso(array $e): array
    {
        $tipos = [];
        foreach (array_keys(self::CONTEUDOS) as $c) {
            $tipos[$c] = Regra::texto($e['nivel_' . $c] ?? '');
        }
        return ['acesso' => ['tipos' => $tipos, 'tentativas' => (int) Regra::texto($e['tentativas'] ?? ''), 'janela_minutos' => (int) Regra::texto($e['janela_minutos'] ?? ''), 'csp' => Regra::texto($e['csp'] ?? '')]];
    }

    // ---- Sessão e senha (na aba Acesso) ----

    public static function regrasSessao(): array
    {
        $vazio = ['horas' => 'Informe as horas.', 'dias_lembrar' => 'Informe os dias.', 'senha_min' => 'Informe o tamanho mínimo.', 'recuperacao_horas' => 'Informe as horas.'];
        $regras = [];
        foreach (PoliticaSessao::LIMITES as $c => [$min, $max]) {
            $regras[$c] = self::numero($min, $max, $vazio[$c]);
        }
        return $regras;
    }

    /** @return array{sessao:array<string,int>} */
    public static function sessao(array $e): array
    {
        return ['sessao' => array_map(static fn(string $c): int => (int) Regra::texto($e[$c] ?? ''), array_combine(array_keys(PoliticaSessao::LIMITES), array_keys(PoliticaSessao::LIMITES)))];
    }

    // ---- Pedidos e privacidade ----

    public static function regrasPedidos(): array
    {
        [$hMin, $hMax] = PoliticaPedidos::LIMITES['por_hora'];
        [$dMin, $dMax] = PoliticaPedidos::LIMITES['guardar_dias'];
        return ['por_hora' => self::numero($hMin, $hMax, 'Informe o número de pedidos.'), 'guardar_dias' => self::numero($dMin, $dMax, 'Informe os dias.')];
    }

    /** @return array{pedidos:array{por_hora:int,guardar_dias:int}} */
    public static function pedidos(array $e): array
    {
        return ['pedidos' => ['por_hora' => (int) Regra::texto($e['por_hora'] ?? ''), 'guardar_dias' => (int) Regra::texto($e['guardar_dias'] ?? '')]];
    }

    // ---- E-mail ----

    public static function regrasEmail(): array
    {
        return [
            'nome' => new Regra(max: 80, naoInformar: true, msg: ['longo' => 'Use no máximo 80 caracteres.']),
            'remetente' => new Regra(max: 190, email: true, naoInformar: true, msg: ['longo' => 'Use no máximo 190 caracteres.', 'email' => 'Este e-mail parece incompleto. Ele deve ser como contato@provedor.com']),
            'servidor' => new Regra(max: 253, padrao: self::SERVIDOR, naoInformar: true, msg: ['invalido' => 'Use só o nome do servidor, sem https://, como smtp.provedor.com.br', 'longo' => 'Use no máximo 253 caracteres.']),
            'porta' => self::numero(1, 65535, 'Informe a porta.'),
            'seguranca' => new Regra(obrigatorio: true, opcoes: array_keys(self::SEGURANCAS), msg: ['vazio' => 'Escolha a proteção.', 'invalido' => 'Escolha uma opção da lista.']),
            'usuario' => new Regra(max: 190, naoInformar: true, msg: ['longo' => 'Use no máximo 190 caracteres.']),
        ];
    }

    /** @return array{email:array{nome:string,remetente:string,servidor:string,porta:int,seguranca:string,usuario:string}} */
    public static function email(array $e): array
    {
        $v = static fn(string $c): string => Regra::recusado($e, $c) ? '' : Regra::texto($e[$c] ?? '');
        return ['email' => ['nome' => $v('nome'), 'remetente' => strtolower($v('remetente')), 'servidor' => strtolower($v('servidor')),
            'porta' => (int) Regra::texto($e['porta'] ?? ''), 'seguranca' => Regra::texto($e['seguranca'] ?? ''), 'usuario' => $v('usuario')]];
    }

    /** Regras que cruzam campos: usuário e senha nunca viajam sem proteção. @return array<string,string> */
    public static function validarEmail(array $e): array
    {
        $erros = self::validar(self::regrasEmail(), $e);
        $d = self::email($e)['email'];
        if (!isset($erros['seguranca']) && $d['usuario'] !== '' && $d['seguranca'] === 'nenhuma') {
            $erros['seguranca'] = 'Com usuário e senha, escolha uma conexão protegida.';
        }
        if (!isset($erros['usuario']) && $d['usuario'] !== '' && $d['servidor'] === '') {
            $erros['usuario'] = 'Informe também o servidor de envio.';
        }
        return $erros;
    }

    // ---- Envio ----

    public static function campoMb(TipoArquivo $t): string
    {
        return 'mb_' . $t->value;
    }

    public static function campoTipoAtivo(TipoArquivo $t): string
    {
        return 'aceita_' . $t->value;
    }

    public static function regrasEnvio(): array
    {
        $regras = [];
        foreach (TipoArquivo::cases() as $t) {
            $regras[self::campoMb($t)] = self::numero(1, intdiv($t->maxBytes(), 1024 * 1024), 'Informe o tamanho máximo.');
        }
        $regras['arquivos_dia'] = self::numero(1, PoliticaEnvio::TETO_ARQUIVOS_DIA, 'Informe o número de arquivos.');
        $regras['gb_dia'] = self::numero(1, PoliticaEnvio::TETO_GB_DIA, 'Informe o volume por dia.');
        return $regras;
    }

    /** @return array{envio:array{ativos:list<string>,limites_mb:array<string,int>,arquivos_dia:int,gb_dia:int}} */
    public static function envio(array $e): array
    {
        $ativos = [];
        $limites = [];
        foreach (TipoArquivo::cases() as $t) {
            if ($t === PoliticaEnvio::SEMPRE || ($e[self::campoTipoAtivo($t)] ?? '') === '1') {
                $ativos[] = $t->value;
            }
            $limites[$t->value] = (int) Regra::texto($e[self::campoMb($t)] ?? '');
        }
        return ['envio' => ['ativos' => $ativos, 'limites_mb' => $limites,
            'arquivos_dia' => (int) Regra::texto($e['arquivos_dia'] ?? ''), 'gb_dia' => (int) Regra::texto($e['gb_dia'] ?? '')]];
    }

    // ---- Comum ----

    /** Número inteiro obrigatório entre $min e $max, com a mesma frase para qualquer valor fora do intervalo. */
    private static function numero(int $min, int $max, string $vazio): Regra
    {
        $fora = "Use um número de $min a $max.";
        return new Regra(obrigatorio: true, min: $min, max: $max, valor: 'numero', msg: ['vazio' => $vazio, 'invalido' => $fora, 'curto' => $fora, 'longo' => $fora]);
    }

    /**
     * @param array<string,Regra> $regras
     * @return array<string,string> campo => mensagem
     */
    public static function validar(array $regras, array $e): array
    {
        $erros = [];
        foreach ($regras as $campo => $regra) {
            if ($m = $regra->validar(Regra::texto($e[$campo] ?? ''), Regra::recusado($e, $campo))) {
                $erros[$campo] = $m;
            }
        }
        return $erros;
    }
}
