<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * As 10 áreas da Copa: valores padrão usados na ativação do tema e como reserva
 * quando o termo ainda não tem os campos preenchidos no painel.
 * "foto" aceita URL absoluta ou caminho relativo a assets/ do tema.
 */
final class AreasSaber
{
    private const WIX = 'https://static.wixstatic.com/media/380868_%s~mv2.jpg/v1/fill/w_640,h_640,al_c,q_85/380868_%s~mv2.jpg';

    public static function todas(): array
    {
        return [
            'arqueologia' => ['nome' => 'Arqueologia', 'rotulo' => 'Copa', 'foto' => 'capa-arqueologia.jpg',
                'texto' => 'Acampamentos antigos no Vale do Itajaí, casas tradicionais, arcos, flechas e artefatos arqueológicos Laklãnõ.', 'subs' => []],
            'arte' => ['nome' => 'Arte', 'rotulo' => 'Artesanato · Desenhos · Danças', 'foto' => self::wix('4daaab6428d14e1fb01fb9b9b5f3099e'),
                'texto' => 'Artesanato, desenhos e danças produzidos pelas famílias, artistas e escolas das aldeias.',
                'subs' => ['artesanato' => 'Artesanato', 'desenhos' => 'Desenhos', 'dancas' => 'Danças']],
            'audiovisual' => ['nome' => 'Audiovisual', 'rotulo' => 'Copa · Vídeos',
                'foto' => 'https://static.wixstatic.com/media/380868_c880162b18e3428583439b93fa1a75d4~mv2.jpg/v1/fill/w_640,h_640,al_c,q_85/003_edited.jpg',
                'texto' => 'Filmes, entrevistas e registros em vídeo realizados na Terra Indígena Laklãnõ.', 'subs' => []],
            'biblioteca' => ['nome' => 'Biblioteca', 'rotulo' => 'Livros · Acadêmicos · Escolares', 'foto' => self::wix('57a71a76b6584438b713188b69b13d95'),
                'texto' => 'Livros, pesquisas acadêmicas e produções escolares sobre a história e os saberes Laklãnõ Xokleng.',
                'subs' => ['livros' => 'Livros', 'academicos' => 'Trabalhos acadêmicos', 'escolares' => 'Trabalhos escolares']],
            'comida' => ['nome' => 'Comida', 'rotulo' => 'Alimentação tradicional', 'foto' => 'capa-comida.jpg',
                'texto' => 'Comida Laklãnõ na atualidade, alimentos tradicionais, pinhão, modos de preparo, colheita e memória alimentar.', 'subs' => []],
            'cura' => ['nome' => 'Cura', 'rotulo' => 'Ervas tradicionais', 'foto' => 'capa-cura.jpg',
                'texto' => 'Apresentação de medicamentos Laklãnõ, ervas medicinais e práticas de cuidado compartilhadas pela comunidade.', 'subs' => []],
            'fotografias' => ['nome' => 'Fotografias', 'rotulo' => 'Memória visual', 'foto' => 'capa-fotografias.png',
                'texto' => 'Imagens antigas Laklãnõ, retratos, lugares e momentos históricos guardados pela comunidade.', 'subs' => []],
            'linguas' => ['nome' => 'Línguas', 'rotulo' => 'Língua Laklãnõ', 'foto' => self::wix('709ae7c6e1754de2b74c2d2d7b6454c8'),
                'texto' => 'Palavras, expressões, áudios e materiais didáticos para aprender e fortalecer a língua Laklãnõ.', 'subs' => []],
            'mapa' => ['nome' => 'Mapa', 'rotulo' => 'Copa · Território', 'claro' => true,
                'foto' => 'https://static.wixstatic.com/media/380868_2bca86f43fcd4594bc01ca6cb1cb080e~mv2.png/v1/fill/w_800,h_580,al_c,q_85/AUSDHUAHSDHUAS3.png',
                'texto' => 'Cartografia viva das aldeias, rios e lugares de memória na Terra Indígena Laklãnõ.', 'subs' => []],
            'sons' => ['nome' => 'Sons', 'rotulo' => 'Cantigas e Paisagens Sonoras',
                'foto' => 'https://static.wixstatic.com/media/380868_0b00cb4193664c0d97b2a1d97bcd68b1~mv2.jpg/v1/fill/w_640,h_640,al_c,q_85/380868_0b00cb4193664c0d97b2a1d97bcd68b1~mv2.webp',
                'texto' => 'Cantos, histórias orais e paisagens sonoras gravadas com os mais velhos e lideranças.', 'subs' => []],
        ];
    }

    /**
     * Padrões para popular um site: textos, rótulos e capas atuais são do acervo Xokleng;
     * os demais povos recebem só a estrutura (nomes e subtópicos) para a equipe local preencher.
     */
    public static function para(Povo $povo): array
    {
        $areas = self::todas();
        if ($povo->slug === 'xokleng') {
            return $areas;
        }
        return array_map(static fn(array $a) => ['nome' => $a['nome'], 'rotulo' => '', 'foto' => '', 'texto' => '', 'subs' => $a['subs']], $areas);
    }

    private static function wix(string $id): string
    {
        return sprintf(self::WIX, $id, $id);
    }
}
