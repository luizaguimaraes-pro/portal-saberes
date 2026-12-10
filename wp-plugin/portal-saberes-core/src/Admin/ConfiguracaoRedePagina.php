<?php
declare(strict_types=1);

namespace PortalSaberes\Admin;

use PortalSaberes\Apresentacao\CampoPainel;
use PortalSaberes\Domain\AlteracaoSegredo;
use PortalSaberes\Domain\Ajuda\ComoFazer;
use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\ConfiguracaoPovo;
use PortalSaberes\Domain\ConfiguracaoRede;
use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Domain\Registro\Diferenca;
use PortalSaberes\Infrastructure\Armazenamento\S3Armazenamento;
use PortalSaberes\Infrastructure\Armazenamento\S3Config;
use PortalSaberes\Infrastructure\Config;
use PortalSaberes\Infrastructure\RedeRepository;
use PortalSaberes\Infrastructure\RegistroAlteracoes;
use PortalSaberes\Infrastructure\Segredos\CofreSegredos;
use PortalSaberes\Infrastructure\ServidorEmail;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Portal;
use PortalSaberes\Registrable;

/**
 * Rede → Portal Saberes (controlador), só para o administrador da rede.
 * Cada aba grava só a sua parte por cima de config/portal.php (RedeRepository) e pode voltar ao padrão do arquivo.
 * Senhas (e-mail e armazenamento) vão cifradas para o cofre (CofreSegredos) e nunca voltam para a tela.
 * Regras em Domain\ConfiguracaoRede e Domain\AlteracaoSegredo; HTML em views/admin/rede/.
 * Com erro, valores e mensagens voltam uma vez (transient), sem as senhas.
 */
final class ConfiguracaoRedePagina implements Registrable
{
    public const PAGINA = 'ps-rede';
    private const CAP = 'manage_network_options';
    private const NONCE = 'ps_rede_';
    private const ABAS = ['povo' => 'Povos', 'links' => 'Tipos de link', 'acesso' => 'Acesso e segurança', 'envio' => 'Envio de arquivos', 'armazenamento' => 'Armazenamento', 'pedidos' => 'Pedidos e privacidade', 'email' => 'E-mail', 'ajuda' => 'Ajuda'];
    /** Intervalo mínimo entre dois e-mails de teste da mesma pessoa. */
    private const TESTE_INTERVALO = 30;
    /** Chaves que cada aba grava na opção da rede (o povo grava dentro de "povos"). */
    private const CHAVES = ['links' => ['tipos_link', 'tipos_link_inativos'], 'acesso' => ['acesso', 'sessao'], 'envio' => ['envio'], 'armazenamento' => [], 'pedidos' => ['pedidos'], 'email' => ['email'], 'ajuda' => ['ajuda']];
    /** Senhas de cada aba => como a mensagem de erro chama cada uma. */
    private const SEGREDOS = ['email' => ['smtp_senha' => 'a senha'], 'armazenamento' => ['s3_chave' => 'a chave de acesso', 's3_segredo' => 'o segredo da chave']];

    public function __construct(private RedeRepository $rede, private ServidorEmail $email, private CofreSegredos $cofre, private TenantRepository $povos) {}

    public function register(): void
    {
        add_action('network_admin_menu', function (): void {
            $gancho = add_menu_page('Portal Saberes', 'Portal Saberes', self::CAP, self::PAGINA, [$this, 'tela'], 'dashicons-admin-site-alt3', 3);
            add_submenu_page(self::PAGINA, 'Portal Saberes', 'Configurações', self::CAP, self::PAGINA, [$this, 'tela']);
            add_action('load-' . $gancho, [$this, 'carregar']);
        });
        add_action('admin_post_ps_rede_salvar', [$this, 'gravar']);
        add_action('admin_post_ps_rede_padrao', [$this, 'voltarAoPadrao']);
        add_action('admin_post_ps_rede_email_teste', [$this, 'testarEmail']);
    }

    public function carregar(): void
    {
        add_action('admin_enqueue_scripts', static function (): void {
            $arquivo = 'assets/admin/editor.css';
            wp_enqueue_style('ps-editor', plugins_url($arquivo, PS_CORE_DIR . 'portal-saberes-core.php'), ['ps-painel'], (string) filemtime(PS_CORE_DIR . $arquivo));
            foreach (['formulario', 'seletor'] as $c) {
                wp_enqueue_script("ps-$c", Portal::componente($c), [], null, true);
            }
        }, 101);
    }

    public static function url(array $args = []): string
    {
        return add_query_arg(['page' => self::PAGINA] + $args, network_admin_url('admin.php'));
    }

    public function tela(): void
    {
        [$aba, $povo] = $this->onde($_GET);
        [$erros, $voltou, $houveDevolucao] = $this->devolucao($aba, $povo);
        $atual = $this->valores($aba, $povo);
        $regrasAba = $this->regras($aba);
        // Campo opcional guardado vazio = "Não informar" marcado
        $campos = new CampoPainel($erros, $houveDevolucao ? $voltou : $atual, $houveDevolucao
            ? static fn(string $n): bool => Regra::recusado($voltou, $n)
            : static fn(string $n): bool => ($regrasAba[$n]->naoInformar ?? false) && ($atual[$n] ?? '') === '');
        $regras = array_map(static fn(Regra $r): array => $r->paraNavegador(), $regrasAba);
        $flash = $this->flash();
        $cofre = $this->cofre;
        $armazenamento = $aba === 'armazenamento' ? $this->situacaoArmazenamento() : null;
        $siteDoPovo = $aba === 'povo' ? ($this->povos->sitesPorPovo()[$povo] ?? null) : null;
        $abas = self::ABAS;
        $povos = Config::povos();
        $padrao = Config::padrao();
        $gravado = RedeRepository::ler();
        $personalizado = $aba === 'povo' ? isset($gravado['povos'][$povo]) : (bool) array_intersect_key($gravado, array_flip(self::CHAVES[$aba]));
        $feito = is_string($_GET['feito'] ?? null) && !$erros ? sanitize_key($_GET['feito']) : '';
        $nonce = self::NONCE . $aba . $povo;
        require PS_CORE_DIR . 'views/admin/rede-configuracao.php';
    }

    public function gravar(): void
    {
        $this->autorizar();
        $e = wp_unslash($_POST);
        [$aba, $povo] = $this->onde($e);
        check_admin_referer(self::NONCE . $aba . $povo, '_ps_rede');
        $erros = match ($aba) {
            'email' => ConfiguracaoRede::validarEmail($e),
            'armazenamento' => [],
            default => ConfiguracaoRede::validar($this->regras($aba), $e),
        };
        $segredos = $this->alteracoes($aba, $e);
        $erros += array_filter(array_map(static fn(AlteracaoSegredo $a): string => $a->erro, $segredos));
        if (!$erros) {
            $erros = $this->conferirSegredos($aba, $e, $segredos);
        }
        if (!$erros) {
            $antes = $this->valores($aba, $povo);
            $this->aplicar($segredos);
            match ($aba) {
                'povo' => $this->rede->gravarPovo($povo, ConfiguracaoRede::povo($e, array_keys(Config::todosTiposLink()))),
                'links' => $this->rede->gravar(ConfiguracaoRede::links($e, array_keys(Config::todosTiposLink()))),
                'acesso' => $this->rede->gravar(ConfiguracaoRede::acesso($e) + ConfiguracaoRede::sessao($e)),
                'envio' => $this->rede->gravar(ConfiguracaoRede::envio($e)),
                'pedidos' => $this->rede->gravar(ConfiguracaoRede::pedidos($e)),
                'email' => $this->rede->gravar(ConfiguracaoRede::email($e)),
                'ajuda' => $this->rede->gravar(ComoFazer::de($e)),
                'armazenamento' => null,
            };
            Config::recarregar();
            $senhas = [];
            foreach ($segredos as $nome => $a) {
                if ($a->acao !== AlteracaoSegredo::MANTER) {
                    $senhas[] = $nome . ($a->acao === AlteracaoSegredo::TROCAR ? ':trocada' : ':apagada');
                }
            }
            $mudou = [...Diferenca::campos($antes, $this->valores($aba, $povo)), ...$senhas];
            if ($mudou) {
                RegistroAlteracoes::avisar($this->area($aba, $povo), 'salvou', $mudou);
            }
            $this->ir($aba, $povo, ['feito' => 'salvo']);
        }
        // As senhas nunca voltam para a tela: só a escolha de "Não informar"
        $chaves = array_diff(array_keys($this->regras($aba)), array_keys(self::SEGREDOS[$aba] ?? []));
        $chaves = [...$chaves, ...array_map(static fn(string $c): string => $c . Regra::RECUSA, array_keys(self::SEGREDOS[$aba] ?? [])), ...array_map(static fn(string $c): string => $c . Regra::RECUSA, $chaves), ...$this->caixas($aba)];
        $valores = array_intersect_key($e, array_flip($chaves));
        // Senha com erro volta com o campo aberto para digitar (sem "Não informar"), para a mensagem aparecer
        foreach (array_intersect_key($erros, self::SEGREDOS[$aba] ?? []) as $nome => $_) {
            unset($valores[$nome . Regra::RECUSA]);
        }
        // Só a marcação em cada campo, sem aviso geral (a tela rola até o primeiro erro)
        set_transient($this->chave($aba, $povo), ['erros' => $erros, 'valores' => $valores, 'voltou' => true], 300);
        $this->ir($aba, $povo);
    }

    public function voltarAoPadrao(): void
    {
        $this->autorizar();
        [$aba, $povo] = $this->onde($_POST);
        check_admin_referer(self::NONCE . 'padrao_' . $aba . $povo, '_ps_rede');
        $this->rede->desfazer(self::CHAVES[$aba] ?? [], $aba === 'povo' ? $povo : '');
        RegistroAlteracoes::avisar($this->area($aba, $povo), 'padrao');
        $this->ir($aba, $povo, ['feito' => 'padrao']);
    }

    /** Manda um e-mail de teste para quem está no painel, com o envio configurado agora. */
    public function testarEmail(): void
    {
        $this->autorizar();
        check_admin_referer(self::NONCE . 'email_teste', '_ps_rede');
        $chave = 'ps_rede_teste_' . get_current_user_id();
        if (get_transient($chave)) {
            $this->guardarFlash('erro', 'Espere alguns segundos antes de mandar outro e-mail de teste.');
        } else {
            set_transient($chave, 1, self::TESTE_INTERVALO);
            $para = (string) wp_get_current_user()->user_email;
            $falha = $this->email->testar($para);
            RegistroAlteracoes::avisar('rede:email', 'email_teste');
            $this->guardarFlash($falha === '' ? 'ok' : 'erro', $falha === '' ? "E-mail de teste enviado para $para. Confira a caixa de entrada e a pasta de spam." : $falha);
        }
        $this->ir('email', '');
    }

    /** Aviso de uma vez só, sem parâmetro no endereço. */
    private function guardarFlash(string $tipo, string $texto): void
    {
        set_transient('ps_rede_flash_' . get_current_user_id(), ['tipo' => $tipo, 'texto' => $texto], 60);
    }

    /** @return array{tipo:string,texto:string}|null */
    private function flash(): ?array
    {
        $chave = 'ps_rede_flash_' . get_current_user_id();
        $f = get_transient($chave);
        delete_transient($chave);
        return is_array($f) ? $f : null;
    }

    /** @return array<string,Regra> */
    private function regras(string $aba): array
    {
        return match ($aba) {
            'povo' => ConfiguracaoRede::regrasPovo(array_keys(Config::todosTiposLink())),
            'links' => ConfiguracaoRede::regrasLinks(array_keys(Config::todosTiposLink())),
            'acesso' => ConfiguracaoRede::regrasAcesso() + ConfiguracaoRede::regrasSessao(),
            'envio' => ConfiguracaoRede::regrasEnvio(),
            'pedidos' => ConfiguracaoRede::regrasPedidos(),
            'email' => ConfiguracaoRede::regrasEmail(),
            'ajuda' => ComoFazer::regras(),
            'armazenamento' => [],
        } + $this->regrasSegredos($aba);
    }

    /** Sem chave de cifra, a tela não oferece os campos de senha (nem as regras deles). @return array<string,Regra> */
    private function regrasSegredos(string $aba): array
    {
        if (!$this->cofre->disponivel()) {
            return [];
        }
        $r = [];
        foreach (self::SEGREDOS[$aba] ?? [] as $nome => $rotulo) {
            $r[$nome] = AlteracaoSegredo::regra($this->cofre->guardadoNaTela($nome), $rotulo);
        }
        return $r;
    }

    /** @return array<string,AlteracaoSegredo> */
    private function alteracoes(string $aba, array $e): array
    {
        if (!$this->cofre->disponivel()) {
            return [];
        }
        $a = [];
        foreach (self::SEGREDOS[$aba] ?? [] as $nome => $rotulo) {
            $a[$nome] = AlteracaoSegredo::de($e, $nome, $this->cofre->guardadoNaTela($nome), $rotulo);
        }
        return $a;
    }

    /** Valor que vai valer depois de salvar: o novo, o guardado, ou (ao apagar) o do ambiente. */
    private function valorFinal(string $nome, ?AlteracaoSegredo $a): string
    {
        return match ($a?->acao) {
            AlteracaoSegredo::TROCAR => $a->valor,
            AlteracaoSegredo::APAGAR => trim((string) (getenv(CofreSegredos::NOMES[$nome]) ?: '')),
            default => $this->cofre->valor($nome),
        };
    }

    /**
     * Regras que dependem do conjunto: usuário de e-mail precisa de senha; o armazenamento só aceita
     * chave e segredo que ele mesmo reconhece (testa antes de gravar, para as mídias não saírem do ar).
     * @param array<string,AlteracaoSegredo> $segredos
     * @return array<string,string>
     */
    private function conferirSegredos(string $aba, array $e, array $segredos): array
    {
        if ($aba === 'email' && $segredos && !Regra::recusado($e, 'usuario') && trim((string) ($e['usuario'] ?? '')) !== ''
            && $this->valorFinal('smtp_senha', $segredos['smtp_senha'] ?? null) === '') {
            return ['smtp_senha' => 'Com usuário, o servidor de envio precisa da senha.'];
        }
        if ($aba !== 'armazenamento' || !$segredos) {
            return [];
        }
        $base = S3Config::semCredenciais();
        $mudou = array_filter($segredos, static fn(AlteracaoSegredo $a): bool => $a->acao !== AlteracaoSegredo::MANTER);
        if (!$base || !$mudou) {
            return [];
        }
        $chave = $this->valorFinal('s3_chave', $segredos['s3_chave']);
        $segredo = $this->valorFinal('s3_segredo', $segredos['s3_segredo']);
        if ($chave === '' || $segredo === '') {
            return [($chave === '' ? 's3_chave' : 's3_segredo') => 'Sem chave e segredo, as fotos e arquivos do acervo saem do ar. Informe os dois.'];
        }
        $falha = (new S3Armazenamento($base->comCredenciais($chave, $segredo)))->diagnosticar();
        if ($falha !== '') {
            error_log('[portal-saberes] armazenamento recusou as credenciais novas: ' . $falha);
            return ['s3_segredo' => 'O armazenamento não aceitou essa chave e esse segredo. Nada foi trocado: o acervo continua com os dados anteriores.'];
        }
        return [];
    }

    /** @param array<string,AlteracaoSegredo> $segredos */
    private function aplicar(array $segredos): void
    {
        foreach ($segredos as $nome => $a) {
            match ($a->acao) {
                AlteracaoSegredo::TROCAR => $this->cofre->definir($nome, $a->valor),
                AlteracaoSegredo::APAGAR => $this->cofre->apagar($nome),
                default => null,
            };
        }
    }

    /** @return array{configurado:bool, bucket:string, endereco:string, falha:string} */
    private function situacaoArmazenamento(): array
    {
        $base = S3Config::semCredenciais();
        if (!$base) {
            return ['configurado' => false, 'bucket' => '', 'endereco' => '', 'falha' => ''];
        }
        $s3 = S3Config::doAmbiente($this->cofre);
        $falha = $s3 ? (new S3Armazenamento($s3))->diagnosticar() : 'sem credenciais';
        if ($falha !== '') {
            error_log('[portal-saberes] armazenamento indisponível: ' . $falha);
        }
        return ['configurado' => true, 'bucket' => $base->bucket, 'endereco' => $base->endpoint, 'falha' => $falha];
    }

    /** Caixas de marcar que voltam à tela com erro (não têm regra própria). @return list<string> */
    private function caixas(string $aba): array
    {
        return match ($aba) {
            'links' => array_map([ConfiguracaoRede::class, 'campoAtivo'], array_keys(Config::todosTiposLink())),
            'envio' => array_map([ConfiguracaoRede::class, 'campoTipoAtivo'], TipoArquivo::cases()),
            default => [],
        };
    }

    /** Valores em vigor (padrão do arquivo + o que a rede gravou), com os nomes dos campos do formulário. */
    private function valores(string $aba, string $povo): array
    {
        switch ($aba) {
            case 'povo':
                $p = Config::povos()[$povo] ?? [];
                $v = ['nome' => $p['nome'] ?? '', 'lingua' => $p['lingua'] ?? '', 'lingua_nome' => $p['lingua_nome'] ?? '', 'resumo' => $p['resumo'] ?? ''];
                foreach (array_keys(Config::todosTiposLink()) as $t) {
                    $v[ConfiguracaoPovo::campoLink($t)] = (string) ($p['links'][$t] ?? '');
                }
                return $v;
            case 'links':
                $v = [];
                $ativos = Config::tiposLink();
                foreach (Config::todosTiposLink() as $t => [$rotulo, $descricao]) {
                    $v += [ConfiguracaoRede::campoRotulo($t) => $rotulo, ConfiguracaoRede::campoDescricao($t) => $descricao, ConfiguracaoRede::campoAtivo($t) => isset($ativos[$t]) ? '1' : ''];
                }
                return $v;
            case 'acesso':
                $a = Config::acesso();
                $v = ['tentativas' => (string) $a['tentativas'], 'janela_minutos' => (string) $a['janela_minutos'], 'csp' => (string) $a['csp']];
                foreach (array_keys(ConfiguracaoRede::CONTEUDOS) as $c) {
                    $v['nivel_' . $c] = (string) ($a['tipos'][$c] ?? '');
                }
                $ses = Config::sessao();
                return $v + ['horas' => (string) $ses->horas, 'dias_lembrar' => (string) $ses->diasLembrar,
                    'senha_min' => (string) $ses->senhaMin, 'recuperacao_horas' => (string) $ses->recuperacaoHoras];
            case 'pedidos':
                $ped = Config::pedidos();
                return ['por_hora' => (string) $ped->porHora, 'guardar_dias' => (string) $ped->guardarDias];
            case 'email':
                return array_map('strval', Config::email());
            case 'armazenamento':
                return [];
            case 'ajuda':
                $v = [];
                foreach (ComoFazer::CHAVES as $tela) {
                    $id = ComoFazer::videoDe(Config::ajuda(), $tela);
                    $v[ComoFazer::campo($tela)] = $id === '' ? '' : 'https://www.youtube.com/watch?v=' . $id;
                }
                return $v;
            default:
                $pol = Config::envio();
                $v = ['arquivos_dia' => (string) $pol->arquivosDia, 'gb_dia' => (string) $pol->gbDia];
                foreach (TipoArquivo::cases() as $t) {
                    $v[ConfiguracaoRede::campoMb($t)] = (string) $pol->limiteMb($t);
                    $v[ConfiguracaoRede::campoTipoAtivo($t)] = $pol->aceita($t) ? '1' : '';
                }
                return $v;
        }
    }

    /** Aba e povo pedidos, sempre entre os válidos. @return array{0:string,1:string} */
    private function onde(array $e): array
    {
        $aba = is_string($e['aba'] ?? null) && isset(self::ABAS[$e['aba']]) ? $e['aba'] : 'povo';
        $slugs = array_map('strval', array_keys(Config::povos()));
        $povo = is_string($e['povo'] ?? null) && in_array($e['povo'], $slugs, true) ? $e['povo'] : ($slugs[0] ?? '');
        return [$aba, $aba === 'povo' ? $povo : ''];
    }

    private function autorizar(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die('Sem permissão.', 403);
        }
    }

    private function ir(string $aba, string $povo, array $args = []): never
    {
        wp_safe_redirect(self::url(['aba' => $aba] + ($povo !== '' ? ['povo' => $povo] : []) + $args));
        exit;
    }

    /** @return array{0:array<string,string>,1:array<string,mixed>,2:bool} erros, valores e se houve devolução (mesmo sem valores) */
    private function devolucao(string $aba, string $povo): array
    {
        $d = get_transient($this->chave($aba, $povo));
        delete_transient($this->chave($aba, $povo));
        return is_array($d) ? [(array) $d['erros'], (array) $d['valores'], true] : [[], [], false];
    }

    private function area(string $aba, string $povo): string
    {
        return 'rede:' . $aba . ($povo !== '' ? ':' . $povo : '');
    }

    private function chave(string $aba, string $povo): string
    {
        return 'ps_rede_' . get_current_user_id() . '_' . $aba . $povo;
    }
}
