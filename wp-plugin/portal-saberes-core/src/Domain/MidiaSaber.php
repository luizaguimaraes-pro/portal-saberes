<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

use PortalSaberes\Domain\Formulario\Regra;

/** Chaves de meta da mídia de um saber — fonte única para Controller e Repository. */
final class MidiaSaber
{
    public const YOUTUBE = '_ps_youtube_url';
    public const PDF     = '_ps_pdf_url';
    public const TIPO    = '_ps_tipo_midia';

    /** Campo do formulário => meta. */
    public const CAMPOS = ['ps_youtube_url' => self::YOUTUBE, 'ps_pdf_url' => self::PDF, 'ps_tipo_midia' => self::TIPO];

    /** Mesmas regras no navegador e no servidor (YouTubeId lê os formatos aceitos aqui). */
    public static function regras(): array
    {
        return [
            'ps_youtube_url' => new Regra(max: 300, padrao: '^([A-Za-z0-9_-]{11}|https?:\\/\\/(www\\.|m\\.)?(youtube\\.com\\/(watch\\?v=|embed\\/)|youtu\\.be\\/)[A-Za-z0-9_-]{11}\\S*)$',
                msg: ['invalido' => 'Use um link do YouTube, como youtube.com/watch?v=…', 'longo' => 'Link longo demais.'], naoInformar: true),
            'ps_pdf_url' => new Regra(max: 500, padrao: '^https?:\\/\\/[^\\s<>"]+$',
                msg: ['invalido' => 'Use um link completo, começando com https://', 'longo' => 'Link longo demais.'], naoInformar: true),
            'ps_tipo_midia' => new Regra(max: 40, msg: ['longo' => 'Use no máximo 40 caracteres.'], naoInformar: true),
        ];
    }

    /** @return array<string,string> campo => mensagem */
    public static function validar(array $entrada, bool $exigirEscolha = true): array
    {
        $erros = [];
        foreach (self::regras() as $campo => $regra) {
            // Só confere o que veio da tela: sem o campo e sem "Não informar", o quadro não estava nela
            $recusado = Regra::recusado($entrada, $campo) || (!$exigirEscolha && Regra::texto($entrada[$campo] ?? '') === '');
            if ((isset($entrada[$campo]) || $recusado) && ($m = $regra->validar(Regra::texto($entrada[$campo] ?? ''), $recusado))) {
                $erros[$campo] = $m;
            }
        }
        return $erros;
    }
}
