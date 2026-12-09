<?php
declare(strict_types=1);

namespace PortalSaberes\Domain;

/**
 * Painéis que abrem ao clicar nos desenhos da pintura.
 * A chave liga o painel ao ponto da cena (posição da câmera fica no front-end, pois depende da arte).
 * Valores padrão = conteúdo atual. Imagem do item: "area" (capa da área do link), "retrato" ou URL própria.
 */
final class PaineisPadrao
{
    public const MAX_ITENS = 8;

    /** chave => rótulo do ponto na pintura (exibido no painel do WordPress) */
    public const PONTOS = [
        'anciaos'  => 'Medalhão na copa da araucária',
        'comida'   => 'Pinhas no galho da araucária',
        'cantigas' => 'Passarinho azul na colina',
        'ervas'    => 'Círculo no alto da serra',
        'lutas'    => 'Sol',
        'publico'  => 'Oval verde à esquerda da copa',
    ];

    public static function todos(): array
    {
        $area = static fn(string $nome, string $link): array => ['nome' => $nome, 'link' => $link, 'modo' => 'area', 'imagem' => ''];
        $retrato = static fn(string $nome, string $link): array => ['nome' => $nome, 'link' => $link, 'modo' => 'retrato', 'imagem' => ''];

        return [
            'anciaos' => [
                'titulo' => 'Biografia dos anciões',
                'subtitulo' => 'Texto de introdução',
                'texto' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Quis ipsum suspendisse ultrices gravida. Risus commodo viverra maecenas.',
                'chamada' => 'Escolha uma imagem abaixo para ler as biografias:',
                'itens' => [
                    $retrato('Pessoa 1', 'saberes/biblioteca/'), $retrato('Pessoa 2', 'saberes/audiovisual/'),
                    $retrato('Pessoa 3', 'saberes/fotografias/'), $retrato('Pessoa 4', 'saberes/sons/'),
                ],
            ],
            'comida' => [
                'titulo' => 'Alimentação tradicional',
                'subtitulo' => 'Colheita do pinhão, preparo tradicional e memória alimentar',
                'texto' => 'A araucária e o pinhão estão no centro da alimentação e do calendário cultural Laklãnõ Xokleng, ao lado das receitas de família, do preparo tradicional e da memória alimentar das aldeias.',
                'chamada' => 'Escolha uma imagem abaixo para explorar os registros:',
                'itens' => [
                    $area('Comida Laklãnõ', 'saberes/comida/'), $area('Ervas e Cuidado', 'saberes/cura/'),
                    $area('Mapa e Coleta', 'saberes/mapa/'), $area('Memória em Fotos', 'saberes/fotografias/'),
                ],
            ],
            'cantigas' => [
                'titulo' => 'Cantigas',
                'subtitulo' => 'Cantos tradicionais, língua viva e paisagens sonoras',
                'texto' => 'Cantigas entoadas pelos mais velhos, histórias narradas em Laklãnõ, danças e paisagens sonoras gravadas nas aldeias e escolas da Terra Indígena Laklãnõ.',
                'chamada' => 'Escolha uma imagem abaixo para ouvir e explorar:',
                'itens' => [
                    $area('Sons e Cantigas', 'saberes/sons/'), $area('Língua Laklãnõ', 'saberes/linguas/'),
                    $area('Danças e Arte', 'saberes/arte/?sub=dancas'), $area('Registros em Vídeo', 'saberes/audiovisual/'),
                ],
            ],
            'ervas' => [
                'titulo' => 'Ervas tradicionais',
                'subtitulo' => 'Medicamentos Laklãnõ e saberes da serra',
                'texto' => 'Saberes de cuidado passados entre gerações sobre o reconhecimento, o preparo e o uso respeitoso das ervas medicinais da Mata Atlântica e das encostas da serra.',
                'chamada' => 'Escolha uma imagem abaixo para conhecer o acervo:',
                'itens' => [
                    $area('Medicamentos Laklãnõ', 'saberes/cura/'), $area('Alimentação', 'saberes/comida/'),
                    $area('Biblioteca', 'saberes/biblioteca/'), $area('Território e Mata', 'saberes/mapa/'),
                ],
            ],
            'lutas' => [
                'titulo' => 'Trabalho sobre nossas lutas',
                'subtitulo' => 'Território, história e oficina de digitalização',
                'texto' => 'Dos acampamentos antigos no Vale do Itajaí à defesa do território diante da barragem, da educação escolar indígena e das oficinas comunitárias de digitalização.',
                'chamada' => 'Escolha uma imagem abaixo para acessar os registros:',
                'itens' => [
                    $area('Arqueologia', 'saberes/arqueologia/'), $area('Mapa do Território', 'saberes/mapa/'),
                    $area('Audiovisual', 'saberes/audiovisual/'), $area('Livros e Pesquisas', 'saberes/biblioteca/'),
                ],
            ],
            'publico' => [
                'titulo' => 'Conteúdos públicos',
                'subtitulo' => 'Materiais pedagógicos e culturais abertos',
                'texto' => 'Materiais pedagógicos e culturais abertos a todo público: arte, artesanato, desenhos, danças, língua Laklãnõ, livros, vídeos e fotografias compartilhados pela comunidade.',
                'chamada' => 'Escolha uma imagem abaixo para explorar as seções:',
                'itens' => [
                    $area('Arte e Desenhos', 'saberes/arte/'), $area('Língua Laklãnõ', 'saberes/linguas/'),
                    $area('Biblioteca', 'saberes/biblioteca/'), $area('Fotografias', 'saberes/fotografias/'),
                ],
            ],
        ];
    }
}
