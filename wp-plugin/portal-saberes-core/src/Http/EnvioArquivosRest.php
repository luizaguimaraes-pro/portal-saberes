<?php
declare(strict_types=1);

namespace PortalSaberes\Http;

use PortalSaberes\Domain\AccessPolicy;
use PortalSaberes\Envio\RecebimentoArquivos;
use PortalSaberes\Infrastructure\TenantRepository;
use PortalSaberes\Infrastructure\VisitanteAtual;
use PortalSaberes\Registrable;
use WP_REST_Request;
use WP_REST_Response;

/**
 * API do envio em partes (usada por assets/js/envio.js na página /enviar/):
 *   POST   /portal/v1/envios                 {nome, tamanho}  → {codigo, parte}
 *   POST   /portal/v1/envios/<codigo>?inicio=N   corpo = bytes da parte → {recebido} | 202 {estado: examinando}
 *   GET    /portal/v1/envios/<codigo>        → {estado: examinando | aprovado (formato) | recusado (motivo)}
 *   DELETE /portal/v1/envios/<codigo>
 * A inspeção (antivírus etc.) roda na fila, fora da requisição: o navegador acompanha pelo GET.
 * Exige sessão + nonce da REST (X-WP-Nonce): sem ele, o WordPress trata a chamada como anônima.
 * Só quem pode enviar a este povo (AccessPolicy::podeEnviar), e só no site de um povo.
 */
final class EnvioArquivosRest implements Registrable
{
    public const ROTA = 'portal/v1';

    public function __construct(
        private RecebimentoArquivos $recebimento,
        private AccessPolicy $politica,
        private VisitanteAtual $visitantes,
        private TenantRepository $povos,
    ) {}

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $pode = fn(): bool => $this->povos->atual() !== null && $this->politica->podeEnviar($this->visitantes->obter());
            register_rest_route(self::ROTA, '/envios', [
                'methods' => 'POST',
                'permission_callback' => $pode,
                'callback' => [$this, 'iniciar'],
                'args' => [
                    'nome' => ['type' => 'string', 'required' => true, 'maxLength' => 200],
                    'tamanho' => ['type' => 'integer', 'required' => true, 'minimum' => 1],
                ],
            ]);
            register_rest_route(self::ROTA, '/envios/(?P<codigo>[a-f0-9]{32})', [
                [
                    'methods' => 'POST',
                    'permission_callback' => $pode,
                    'callback' => [$this, 'parte'],
                    'args' => ['inicio' => ['type' => 'integer', 'required' => true, 'minimum' => 0]],
                ],
                [
                    'methods' => 'GET',
                    'permission_callback' => $pode,
                    'callback' => [$this, 'situacao'],
                ],
                [
                    'methods' => 'DELETE',
                    'permission_callback' => $pode,
                    'callback' => [$this, 'cancelar'],
                ],
            ]);
        });
    }

    /** O que o navegador precisa para enviar em partes (assets/js/envio.js): API, limites e extensões aceitas. */
    public static function configNavegador(int $maxArquivos): array
    {
        // Só os tipos que a rede aceita, com os limites dela (Rede → Vozes do Tempo → Envio de arquivos)
        $politica = \PortalSaberes\Infrastructure\Config::envio();
        $limites = [];
        foreach ($politica->tiposAceitos() as $t) {
            $limites[$t->value] = ['rotulo' => $t->rotulo(), 'mb' => $politica->limiteMb($t)];
        }
        $extensoes = [];
        foreach (\PortalSaberes\Domain\Arquivo\Formato::cases() as $f) {
            if (!$politica->aceita($f->tipo())) {
                continue;
            }
            foreach ($f->extensoes() as $e) {
                $extensoes[$e] = $f->tipo()->value;
            }
        }
        return [
            'extensoes' => $extensoes,
            'limites' => $limites,
            'maxArquivos' => $maxArquivos,
            'parte' => RecebimentoArquivos::PARTE,
            'api' => self::url(),
            'apiNonce' => wp_create_nonce('wp_rest'),
        ];
    }

    public static function url(string $caminho = ''): string
    {
        return rest_url(self::ROTA . '/envios' . $caminho);
    }

    public function iniciar(WP_REST_Request $r): WP_REST_Response
    {
        $res = $this->recebimento->iniciar(get_current_user_id(), get_current_blog_id(), (string) $r['nome'], (int) $r['tamanho']);
        return $this->resposta($res);
    }

    public function parte(WP_REST_Request $r): WP_REST_Response
    {
        if (($r->get_content_type()['value'] ?? '') !== 'application/octet-stream') {
            return new WP_REST_Response(['erro' => 'Formato da parte inválido.'], 415);
        }
        $res = $this->recebimento->parte(get_current_user_id(), (string) $r['codigo'], (int) $r['inicio'], (string) $r->get_body());
        return $this->resposta($res);
    }

    public function situacao(WP_REST_Request $r): WP_REST_Response
    {
        return $this->resposta($this->recebimento->situacao(get_current_user_id(), (string) $r['codigo']));
    }

    public function cancelar(WP_REST_Request $r): WP_REST_Response
    {
        return new WP_REST_Response(null, $this->recebimento->cancelar(get_current_user_id(), (string) $r['codigo']) ? 204 : 404);
    }

    private function resposta(array $res): WP_REST_Response
    {
        $status = (int) $res['status'];
        unset($res['status']);
        $resposta = new WP_REST_Response($res, $status);
        $resposta->header('Cache-Control', 'no-store');
        return $resposta;
    }
}
