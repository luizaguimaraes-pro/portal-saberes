<?php
declare(strict_types=1);

namespace PortalSaberesTema;

/** Aparência → Personalizar → "Página inicial": textos editoriais da capa (por site da rede). */
final class HomeCustomizer
{
    private const ROTULOS = [
        'hero_titulo'      => 'Título principal',
        'hero_subtitulo'   => 'Subtítulo',
        'botao_entrar'     => 'Texto do botão Entrar',
        'botao_sair'       => 'Texto do botão Sair (quem já entrou)',
        'secoes_etiqueta'  => 'Seções: etiqueta',
        'secoes_titulo'    => 'Seções: título',
        'secoes_apoio'     => 'Seções: texto de apoio',
        'revelacao_titulo' => 'Faixa de destaque: título',
        'revelacao_lingua' => 'Faixa de destaque: frase na língua do povo',
        'revelacao_apoio'  => 'Faixa de destaque: complemento',
        'faq_titulo'       => 'Perguntas: título',
        'marca'            => 'Nome no rodapé',
        'todos_povos'      => 'Topo: link para a lista de povos',
        'rodape_texto'     => 'Rodapé: texto institucional',
        'rodape_contato'   => 'Rodapé: chamada antes do e-mail da curadoria',
    ];
    private const ROTULOS_PORTAL = [
        'portal_etiqueta'       => 'Etiqueta acima do título',
        'portal_titulo'         => 'Título principal',
        'portal_apoio'          => 'Texto de apresentação',
        'portal_lista_titulo'   => 'Lista de povos: título',
        'portal_entrar'         => 'Lista de povos: texto do link',
        'portal_sobre_etiqueta' => 'Como funciona: etiqueta',
        'portal_sobre_titulo'   => 'Como funciona: título',
        'portal_p1_titulo'      => 'Ponto 1: título',
        'portal_p1_texto'       => 'Ponto 1: texto',
        'portal_p2_titulo'      => 'Ponto 2: título',
        'portal_p2_texto'       => 'Ponto 2: texto',
        'portal_p3_titulo'      => 'Ponto 3: título',
        'portal_p3_texto'       => 'Ponto 3: texto',
        'portal_rodape'         => 'Rodapé: texto institucional',
    ];
    private const LONGOS = ['secoes_apoio', 'rodape_texto', 'revelacao_apoio', 'portal_apoio', 'portal_p1_texto', 'portal_p2_texto', 'portal_p3_texto', 'portal_rodape'];

    public function __construct(private ?array $povo) {}

    public function register(): void
    {
        add_action('customize_register', [$this, 'registrar']);
    }

    public function registrar(\WP_Customize_Manager $c): void
    {
        $c->add_section('ps_home', ['title' => 'Página inicial', 'priority' => 30]);
        // Site de povo: textos da capa. Site principal (sem povo): textos do portal comum.
        foreach ($this->povo ? self::ROTULOS : self::ROTULOS_PORTAL as $chave => $rotulo) {
            $longo = in_array($chave, self::LONGOS, true);
            $c->add_setting('ps_' . $chave, [
                'default' => ConteudoPadrao::texto($chave, $this->povo),
                'sanitize_callback' => $longo ? 'sanitize_textarea_field' : 'sanitize_text_field',
            ]);
            $c->add_control('ps_' . $chave, ['label' => $rotulo, 'section' => 'ps_home', 'type' => $longo ? 'textarea' : 'text']);
        }
        if ($this->povo) {
            $this->secao($c, 'ps_acervo', 'Páginas do acervo', 32, ConteudoPadrao::CHAVES_ACERVO);
        }
        $this->secao($c, 'ps_404', 'Página não encontrada', 33, ConteudoPadrao::CHAVES_404);
        // Página /entrar/: existe em todos os sites da rede
        $c->add_section('ps_entrar', ['title' => 'Página de entrada', 'priority' => 31]);
        foreach (ConteudoPadrao::CHAVES_CONTA as $chave => $rotulo) {
            $longo = (bool) preg_match('/_(apoio|ajuda|item_\d|dica|sem_)/', $chave);
            $c->add_setting('ps_' . $chave, [
                'default' => ConteudoPadrao::texto($chave, $this->povo),
                'sanitize_callback' => $longo ? 'sanitize_textarea_field' : 'sanitize_text_field',
            ]);
            $c->add_control('ps_' . $chave, ['label' => $rotulo, 'section' => 'ps_entrar', 'type' => $longo ? 'textarea' : 'text']);
        }
    }

    /** @param array<string,string> $chaves chave => rótulo; textos com _apoio ou _legenda ganham caixa de várias linhas */
    private function secao(\WP_Customize_Manager $c, string $id, string $titulo, int $prioridade, array $chaves): void
    {
        $c->add_section($id, ['title' => $titulo, 'priority' => $prioridade]);
        foreach ($chaves as $chave => $rotulo) {
            $longo = (bool) preg_match('/_(apoio|legenda)$/', $chave);
            $c->add_setting('ps_' . $chave, ['default' => ConteudoPadrao::texto($chave, $this->povo), 'sanitize_callback' => $longo ? 'sanitize_textarea_field' : 'sanitize_text_field']);
            $c->add_control('ps_' . $chave, ['label' => $rotulo, 'section' => $id, 'type' => $longo ? 'textarea' : 'text']);
        }
    }
}
