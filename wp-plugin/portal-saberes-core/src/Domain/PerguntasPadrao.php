<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Perguntas frequentes iniciais de um site. Usado só para popular.
 * "{povo}" vira o nome do povo; "{link:tipo}" vira o link do povo (config/portal.php ou painel).
 * Pergunta que cita um link que o povo não tem é omitida.
 */
final class PerguntasPadrao
{
    private const ANCORA = '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>';

    /** [pergunta, resposta] na ordem original */
    private const LISTA = [
        ['Quem decide o que é publicado na copa?',
            'A própria comunidade {povo}, junto à curadoria do acervo. Todo material enviado passa por revisão antes de ficar aberto ao público.'],
        ['O que fica guardado na área reservada da comunidade?',
            'Registros familiares, histórias reservadas e arquivos em alta resolução cuja circulação depende de autorização da comunidade e dos autores.'],
        ['Como pedir materiais em alta resolução ou falar com a autoria?',
            'Para uso educacional, pesquisa ou contato com quem produziu cada material, preencha o [solicitacao|formulário de solicitação].'],
        ['Posso usar os conteúdos do portal em sala de aula?',
            'Sim. Os materiais públicos são abertos para estudo e ensino, respeitando sempre os créditos das aldeias, autores e narradores indicados em cada seção.'],
        ['Como envio fotos, áudios ou documentos da minha família?',
            'Basta enviar pelo [envio|formulário colaborativo do portal]. O material passa pela curadoria antes da publicação.'],
        ['O portal original continua disponível?',
            'Sim, todas as seções, notícias e acervos seguem ativos no [portal_antigo|Portal de Saberes {povo}].'],
    ];

    /** @return array<string,string> pergunta => resposta */
    public static function para(Povo $povo): array
    {
        $saida = [];
        foreach (self::LISTA as [$pergunta, $resposta]) {
            $texto = self::renderizar($resposta, $povo);
            if ($texto !== null) {
                $saida[$pergunta] = $texto;
            }
        }
        return $saida;
    }

    /** Troca "[tipo|texto]" por âncora e "{povo}" pelo nome; null se faltar algum link. */
    private static function renderizar(string $resposta, Povo $povo): ?string
    {
        $faltou = false;
        $html = preg_replace_callback('/\[([a-z_]+)\|([^\]]+)\]/', static function (array $m) use ($povo, &$faltou): string {
            $url = $povo->link($m[1]);
            if ($url === '') {
                $faltou = true;
                return '';
            }
            return sprintf(self::ANCORA, esc_url($url), $m[2]);
        }, $resposta);
        return $faltou ? null : str_replace('{povo}', esc_html($povo->nome), (string) $html);
    }
}
