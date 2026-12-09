<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\AccessPolicy;
use PortalSaberes\Domain\Arquivo\Formato;
use PortalSaberes\Domain\Arquivo\TipoArquivo;
use PortalSaberes\Domain\Formulario\Definicao;
use PortalSaberes\Domain\Formulario\EnvioMaterial;
use PortalSaberes\Domain\NivelAcesso;
use PortalSaberes\Envio\PublicacaoEnvio;
use PortalSaberes\Envio\RecebimentoArquivos;
use PortalSaberes\Infrastructure\AreaRepository;
use PortalSaberes\Infrastructure\ArquivoRepository;
use PortalSaberes\Infrastructure\DefinicaoRepository;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Infrastructure\VisitanteAtual;

/**
 * /enviar/: formulário de envio de material ao acervo do povo.
 * Os arquivos já chegam inspecionados pela API (EnvioArquivosRest); aqui vêm os dados do material
 * e os códigos dos arquivos. Valida de novo TUDO no servidor (EnvioMaterial) e cria o saber pendente.
 */
final class EnviarController extends ControladorConta
{
    public const NONCE = 'ps_enviar';

    public function __construct(
        EstadoConta $estado,
        private AccessPolicy $politica,
        private VisitanteAtual $visitantes,
        private TenantRepository $povos,
        private ArquivoRepository $arquivos,
        private PublicacaoEnvio $publicacao,
        private DefinicaoRepository $definicoes,
    ) {
        parent::__construct($estado);
    }

    public static function rota(): string
    {
        return 'enviar';
    }

    protected function atender(): void
    {
        if (!is_user_logged_in()) {
            $this->irPara(wp_login_url(self::url()));
        }
        if (!empty($_GET['feito'])) {
            $this->tela(EstadoConta::ENVIADO_MATERIAL);
            return;
        }
        if ($this->povos->atual() === null || !$this->politica->podeEnviar($this->visitantes->obter())) {
            status_header(403);
            $this->tela(EstadoConta::ENVIO_SEM_POVO);
            $this->estado->povos = array_values(array_filter($this->povos->daPessoa(get_current_user_id()), static fn($p) => !$p['atual']));
            return;
        }
        $areas = (new AreaRepository())->todas();
        $this->tela(EstadoConta::ENVIAR);
        $definicao = $this->definicao($areas);
        $this->formulario(self::NONCE, $definicao->regrasNavegador());
        $this->estado->extra = $this->extra($definicao);
        $this->estado->valores['nivel'] = NivelAcesso::Povo->value;
        if (!$this->ehPost()) {
            return;
        }

        $post = $this->post();
        $envio = EnvioMaterial::deEnvio($definicao, $post);
        $this->estado->valores = $envio->valores;
        $this->estado->extra['recebidos'] = $this->recebidos($envio->codigos());
        if (!$this->postConfiavel($post, self::NONCE)) {
            return;
        }
        if ($erros = $envio->validar()) {
            $this->estado->erros = $erros;
            $this->falha(422, count($erros) > 1 ? 'Confira os campos marcados.' : 'Confira o campo marcado.');
            return;
        }
        $res = $this->publicacao->publicar($envio, get_current_user_id());
        if (isset($res['erros'])) {
            $this->estado->erros = array_diff_key($res['erros'], ['geral' => 1]);
            $this->falha(422, $res['erros']['geral'] ?? 'Confira os arquivos anexados.');
            return;
        }
        $this->irPara(self::url(['feito' => '1']));
    }

    /** Formulário deste povo (editável no painel), com as áreas do povo e os níveis de acesso como opções. */
    private function definicao(array $areas): Definicao
    {
        return $this->definicoes->efetiva('envio')->comFontes([
            'areas' => array_column($areas, 'titulo', 'slug'),
            'niveis' => array_map(static fn(array $n): string => $n['rotulo'], NivelAcesso::opcoes()),
        ]);
    }

    /** O que a página precisa para montar o formulário e o envio em partes. */
    private function extra(Definicao $definicao): array
    {
        $limites = [];
        foreach (TipoArquivo::cases() as $t) {
            $limites[$t->value] = ['rotulo' => $t->rotulo(), 'mb' => intdiv($t->maxBytes(), 1024 * 1024)];
        }
        $extensoes = [];
        foreach (Formato::cases() as $f) {
            foreach ($f->extensoes() as $e) {
                $extensoes[$e] = $f->tipo()->value;
            }
        }
        return [
            'formulario' => $definicao->paraTela(),
            // Texto de apoio de cada opção (aparece no cartão da escolha)
            'descricoes' => ['nivel' => array_map(static fn(array $n): string => $n['descricao'], NivelAcesso::opcoes())],
            'extensoes' => $extensoes,
            'limites' => $limites,
            'maxArquivos' => EnvioMaterial::MAX_ARQUIVOS,
            'parte' => RecebimentoArquivos::PARTE,
            'api' => EnvioArquivosRest::url(),
            'apiNonce' => wp_create_nonce('wp_rest'),
            'recebidos' => [],
        ];
    }

    /** Arquivos já aprovados que voltam à tela quando o formulário tem erro (não precisa reenviar). */
    private function recebidos(array $codigos): array
    {
        $lista = [];
        foreach ($codigos as $c) {
            if (!preg_match(EnvioMaterial::CODIGO, $c)) {
                continue;
            }
            $r = $this->arquivos->buscar($c);
            if ($r && (int) $r['usuario_id'] === get_current_user_id() && $r['estado'] === 'aprovado') {
                $lista[] = ['codigo' => $c, 'nome' => (string) $r['nome_original'], 'tamanho' => (int) $r['tamanho'], 'formato' => (string) $r['formato']];
            }
        }
        return $lista;
    }
}
