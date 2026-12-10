<?php
declare(strict_types=1);

namespace PortalSaberes\Domain\Ajuda;

use PortalSaberes\Domain\Formulario\Regra;
use PortalSaberes\Domain\YouTubeId;

/**
 * Vídeos "Como fazer": um vídeo curto do YouTube por tela, escolhido pela rede. Puro PHP.
 * Guarda só o ID do vídeo (11 caracteres), nunca o endereço digitado.
 */
final class ComoFazer
{
    /** Telas que podem ter vídeo, na ordem da tela de configuração. */
    public const CHAVES = ['acervo', 'pedidos', 'pessoas', 'formularios', 'povo', 'entrar', 'enviar', 'pedir'];
    /** Telas do painel (as demais são do site). Chaves fixas: o agrupamento não depende do texto traduzido. */
    public const DO_PAINEL = ['acervo', 'pedidos', 'pessoas', 'formularios', 'povo'];

    /** @return array<string,array{0:string,1:string}> tela => [título do vídeo, onde a tela fica] */
    public static function telas(): array
    {
        return [
            'acervo' => [__('Escrever e publicar um saber', 'portal-saberes-core'), __('Painel · Acervo', 'portal-saberes-core')],
            'pedidos' => [__('Responder um pedido de material', 'portal-saberes-core'), __('Painel · Pedidos recebidos', 'portal-saberes-core')],
            'pessoas' => [__('Convidar pessoas e trocar o papel', 'portal-saberes-core'), __('Painel · Pessoas do povo', 'portal-saberes-core')],
            'formularios' => [__('Mudar os formulários do site', 'portal-saberes-core'), __('Painel · Formulários', 'portal-saberes-core')],
            'povo' => [__('Configurar o site do povo', 'portal-saberes-core'), __('Painel · Povo deste site', 'portal-saberes-core')],
            'entrar' => [__('Entrar no portal', 'portal-saberes-core'), __('Site · Entrar', 'portal-saberes-core')],
            'enviar' => [__('Enviar material para o acervo', 'portal-saberes-core'), __('Site · Enviar material', 'portal-saberes-core')],
            'pedir' => [__('Pedir material em alta resolução', 'portal-saberes-core'), __('Site · Pedir material', 'portal-saberes-core')],
        ];
    }

    private const PREFIXO = 'video_';
    /** Endereço de vídeo do YouTube (watch, youtu.be, embed ou shorts) ou o ID puro. */
    public const ENDERECO = '^(https?:\\/\\/(www\\.|m\\.)?(youtube\\.com\\/(watch\\?(.*&)?v=|embed\\/|shorts\\/)|youtu\\.be\\/)[A-Za-z0-9_-]{11}([?&#][^\\s<>"]*)?|[A-Za-z0-9_-]{11})$';

    public static function campo(string $tela): string
    {
        return self::PREFIXO . $tela;
    }

    /** @return array<string,Regra> */
    public static function regras(): array
    {
        $r = [];
        foreach (self::CHAVES as $tela) {
            $r[self::campo($tela)] = new Regra(max: 200, padrao: self::ENDERECO, naoInformar: true,
                msg: ['invalido' => __('Use o endereço de um vídeo do YouTube, como https://www.youtube.com/watch?v=…', 'portal-saberes-core'), 'longo' => __('Use no máximo 200 caracteres.', 'portal-saberes-core')]);
        }
        return $r;
    }

    /** @return array{ajuda:array<string,string>} tela => ID do vídeo (sem as telas sem vídeo) */
    public static function de(array $e): array
    {
        $v = [];
        foreach (self::CHAVES as $tela) {
            $n = self::campo($tela);
            $id = Regra::recusado($e, $n) ? '' : self::id(Regra::texto($e[$n] ?? ''));
            if ($id !== '') {
                $v[$tela] = $id;
            }
        }
        return ['ajuda' => $v];
    }

    /** ID do vídeo a partir do endereço ('' = não é vídeo do YouTube). Inclui os Shorts. */
    public static function id(string $endereco): string
    {
        $endereco = trim($endereco);
        if (!preg_match('/' . self::ENDERECO . '/u', $endereco)) {
            return '';
        }
        // v= em qualquer posição (links de playlist trazem list= antes), youtu.be, embed e shorts
        return preg_match('~(?:[?&]v=|youtu\.be/|/embed/|/shorts/)([A-Za-z0-9_-]{11})~', $endereco, $m) ? $m[1] : YouTubeId::from($endereco);
    }

    /** Vídeo de uma tela, só se for um ID válido (o que vem da opção pode ter sido mexido). */
    public static function videoDe(array $ajuda, string $tela): string
    {
        $id = (string) ($ajuda[$tela] ?? '');
        return in_array($tela, self::CHAVES, true) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : '';
    }
}
