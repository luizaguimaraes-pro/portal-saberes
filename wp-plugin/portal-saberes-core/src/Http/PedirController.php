<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\Formulario\PedidoMaterial;
use PortalSaberes\Infrastructure\DefinicaoRepository;
use PortalSaberes\Infrastructure\PedidoRepository;
use PortalSaberes\Infrastructure\TenantRepository;

/**
 * /pedir-material/: qualquer pessoa pede material em alta resolução; a curadoria decide e responde.
 * Sem arquivo, mas aberto à internet: além de nonce e campo-armadilha, um "relógio" assinado
 * (robô que preenche em menos de 3 segundos é recusado) e limite de pedidos por origem (IP resumido).
 * Validação: PedidoMaterial (servidor e navegador) e CHECK/ENUM na tabela ps_pedidos.
 */
final class PedirController extends ControladorConta
{
    public const NONCE = 'ps_pedir';
    public const RELOGIO = 'ps_relogio';
    public const MAX_POR_HORA = 5;
    private const MIN_SEGUNDOS = 3;
    private const MAX_SEGUNDOS = 4 * 3600;

    public function __construct(
        EstadoConta $estado,
        private PedidoRepository $pedidos,
        private TenantRepository $povos,
        private AccessGuard $guarda,
        private DefinicaoRepository $definicoes,
    ) {
        parent::__construct($estado);
    }

    public static function rota(): string
    {
        return 'pedir-material';
    }

    /** Link "pedir este material" a partir da página de um saber. */
    public static function paraSaber(int $saberId): string
    {
        return self::url(['saber' => (string) $saberId]);
    }

    protected function atender(): void
    {
        if (!empty($_GET['feito'])) {
            $this->tela(EstadoConta::PEDIDO_OK);
            return;
        }
        $this->tela(EstadoConta::PEDIR);
        $definicao = $this->definicoes->efetiva('pedido');
        $this->formulario(self::NONCE, $definicao->regrasNavegador());
        $saber = $this->saber(wp_unslash($_REQUEST['saber'] ?? ''));
        $this->estado->extra = [
            'formulario' => $definicao->paraTela(),
            'relogio' => self::relogio(),
            'saber' => $saber ? (int) $saber->ID : 0,
            'povo' => $this->povos->atual()?->nome ?? '',
        ];
        if ($saber) {
            $this->estado->valores['material'] = mb_substr($saber->post_title, 0, 300);
        }
        if (!$this->ehPost()) {
            return;
        }

        $post = $this->post();
        $pedido = PedidoMaterial::de($definicao, $post);
        $this->estado->valores = $pedido->valores;
        foreach ($pedido->recusados as $chave) { // a caixa "Não informar" volta marcada
            $this->estado->valores[$chave . \PortalSaberes\Domain\Formulario\Regra::RECUSA] = '1';
        }
        if (!$this->postConfiavel($post, self::NONCE)) {
            return;
        }
        if (!self::relogioOk((string) ($post[self::RELOGIO] ?? ''))) {
            $this->falha(400, 'Não foi possível concluir agora. Confira os campos e envie de novo.');
            return;
        }
        $ip = PedidoRepository::resumoIp();
        if ($this->pedidos->recentesDaOrigem($ip) >= self::MAX_POR_HORA) {
            header('Retry-After: 3600');
            $this->falha(429, 'Foram muitos pedidos desta conexão na última hora. Tente de novo mais tarde.');
            return;
        }
        if ($erros = $pedido->validar()) {
            $this->estado->erros = $erros;
            $this->falha(422, count($erros) > 1 ? 'Confira os campos marcados.' : 'Confira o campo marcado.');
            return;
        }
        $id = $this->pedidos->inserir($pedido, get_current_blog_id(), $saber ? (int) $saber->ID : null, $ip);
        if ($id === 0) {
            $this->falha(500, 'Não foi possível registrar o pedido agora. Tente de novo.');
            return;
        }
        do_action('portal_saberes/pedido_recebido', $id, $pedido);
        $this->irPara(self::url(['feito' => '1']));
    }

    /** Só um saber publicado e que esta pessoa pode ver (o título de material restrito não vaza). */
    private function saber(mixed $id): ?\WP_Post
    {
        $id = is_string($id) && ctype_digit($id) ? (int) $id : 0;
        $p = $id > 0 ? get_post($id) : null;
        return $p && $p->post_status === 'publish' && $p->post_type === 'saber' && $this->guarda->podeVer($p) ? $p : null;
    }

    /** Hora de abertura do formulário, assinada (não dá para forjar um formulário "antigo"). */
    public static function relogio(?int $agora = null): string
    {
        $t = (string) ($agora ?? time());
        return $t . '.' . substr(hash_hmac('sha256', $t, wp_salt('nonce')), 0, 32);
    }

    public static function relogioOk(string $valor, ?int $agora = null): bool
    {
        [$t, $assinatura] = array_pad(explode('.', $valor, 2), 2, '');
        if (!ctype_digit($t) || !hash_equals(substr(hash_hmac('sha256', $t, wp_salt('nonce')), 0, 32), $assinatura)) {
            return false;
        }
        $idade = ($agora ?? time()) - (int) $t;
        return $idade >= self::MIN_SEGUNDOS && $idade <= self::MAX_SEGUNDOS;
    }
}
