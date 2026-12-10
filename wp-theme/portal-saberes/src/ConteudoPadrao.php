<?php
declare(strict_types=1);

namespace PortalSaberesTema;

/**
 * Textos e menus padrão da apresentação. "{povo}" vira o nome do povo do site.
 * São só valores iniciais: tudo é editável em Personalizar e em Menus.
 */
final class ConteudoPadrao
{
    private const TEXTOS = [
        'hero_titulo'      => 'Saberes do Passado, Palavras do Presente',
        'hero_subtitulo'   => 'Saberes {povo}',
        'secoes_etiqueta'  => 'Seções da copa',
        'secoes_titulo'    => 'Por onde você quer começar?',
        'secoes_apoio'     => 'Áreas de conhecimento com áudio, vídeo, textos, mapas e fotografias compartilhados pelo portal Vozes do Tempo.',
        'revelacao_titulo' => 'Saberes do passado, palavras do presente.',
        'revelacao_lingua' => '',
        'revelacao_apoio'  => 'Memória viva do povo {povo}',
        'faq_titulo'       => 'Perguntas sobre o portal',
        'marca'            => 'Saberes {povo}',
        'todos_povos'      => 'Todos os povos',
        'rodape_texto'     => 'Projeto realizado com a comunidade {povo}.',
        'rodape_contato'   => 'Fale com a curadoria:',
        // Capa: atalho e texto da raiz da pintura
        'capa_explorar'      => 'Explorar todas as seções',
        'capa_raiz_apoio'    => 'Memórias reservadas da comunidade',
        // Páginas do acervo (cada saber)
        'acervo_enviar'      => 'Enviar material ao acervo',
        'acervo_pedir'       => 'Pedir arquivo em alta resolução',
        'acervo_vazio_titulo'=> 'Este acervo ainda está sendo organizado',
        'acervo_vazio_apoio' => 'A comunidade {povo} está reunindo fotos, áudios, vídeos e documentos para esta seção. Os primeiros materiais aparecem aqui assim que passarem pela curadoria.',
        'acervo_herdado'     => 'Conteúdo herdado do portal anterior.',
        'acervo_videos'      => 'Para ver e ouvir',
        'acervo_mapa_legenda'=> 'Mapa desenhado à mão do território.',
        'colab_etiqueta'     => 'Este portal é vivo',
        'colab_titulo'       => 'Guarde aqui a memória da sua família.',
        'colab_apoio'        => 'Envie fotografias, áudios, vídeos ou documentos. Tudo passa pela curadoria da comunidade antes de ser publicado.',
        // Página não encontrada
        'erro404_titulo'     => 'Este galho não foi encontrado',
        'erro404_apoio'      => 'A página que você procurou pode ter mudado de endereço ou ainda está em revisão pela comunidade.',
        'erro404_voltar'     => 'Voltar para a árvore',
        'botao_entrar'     => 'Entrar',
        'botao_sair'       => 'Sair',
        // Portal comum (site principal da rede)
        'portal_etiqueta'       => 'Rede de acervos indígenas',
        'portal_titulo'         => 'Saberes do passado, palavras do presente',
        'portal_apoio'          => 'Um acervo para cada povo, cuidado pela própria comunidade. Arte, língua, memória e território contados por quem vive esses saberes.',
        'portal_lista_titulo'   => 'Escolha um povo',
        'portal_entrar'         => 'Entrar no acervo',
        'portal_sobre_etiqueta' => 'Como a rede funciona',
        'portal_sobre_titulo'   => 'Cada povo conta a própria história.',
        'portal_p1_titulo'      => 'Um acervo por povo',
        'portal_p1_texto'       => 'Cada povo tem o seu espaço, com endereço, curadoria e equipe próprios. Os conteúdos não se misturam.',
        'portal_p2_titulo'      => 'A comunidade decide',
        'portal_p2_texto'       => 'Fotos, áudios e documentos só ficam abertos ao público com autorização da comunidade e dos autores. O restante fica na área reservada.',
        'portal_p3_titulo'      => 'Para escolas e famílias',
        'portal_p3_texto'       => 'Os materiais públicos podem ser usados em sala de aula, sempre com o crédito das aldeias, dos autores e dos narradores.',
        'portal_rodape'         => 'Vozes do Tempo é uma rede de acervos digitais construída com as comunidades indígenas de Santa Catarina.',
        // Telas de conta (/entrar/, /sair/, senha). {usuario} vira o nome de quem entrou
        'conta_etiqueta' => 'Área da comunidade',
        'entrar_titulo' => 'Entrar no acervo {povo}',
        'entrar_apoio' => 'Com sua conta, você vê o que a comunidade guardou e envia novos registros ao acervo.',
        'entrar_passo_1' => 'Quem cria as contas é a curadoria do seu povo.',
        'entrar_passo_2' => 'Professores indígenas também veem o material pedagógico.',
        'entrar_passo_3' => 'O acervo público segue aberto a todos, sem conta.',
        'entrar_cartao' => 'Entre com sua conta',
        'entrar_lembrar' => 'Não marque em computador de escola ou telecentro.',
        'entrar_sem_conta' => 'Ainda não tem conta? Peça à curadoria do seu povo.',
        'restrito_titulo' => 'Este material tem acesso restrito',
        'restrito_apoio' => 'Você entrou como {usuario}, mas esta conta ainda não pode ver este material.',
        'restrito_ajuda' => 'Quem libera o acesso é a curadoria do acervo. Fale com a equipe da sua aldeia ou escola.',
        'restrito_cartao' => 'O que fazer agora',
        'fora_titulo' => 'Você entrou, mas ainda não faz parte deste povo',
        'fora_apoio' => 'Sua conta, {usuario}, vale em toda a rede, mas o acervo restrito daqui é só para quem faz parte do povo {povo}.',
        'fora_ajuda' => 'O acervo público continua aberto. Para fazer parte deste povo, fale com a curadoria daqui.',
        'fora_cartao' => 'Para onde você quer ir?',
        'sair_titulo' => 'Sair da sua conta?',
        'sair_apoio' => 'Você está conectado como {usuario}.',
        'sair_ajuda' => 'Em computador de escola ou telecentro, sempre saia ao terminar.',
        'sair_cartao' => 'Confirme a saída',
        'saiu_titulo' => 'Você saiu da sua conta',
        'saiu_apoio' => 'O acervo restrito está fechado neste aparelho.',
        'saiu_ajuda' => 'Em computador compartilhado, feche também o navegador.',
        'saiu_cartao' => 'Tudo certo',
        'saiu_todos_titulo' => 'Você saiu de todos os aparelhos',
        'saiu_todos_apoio' => 'Sua conta foi desconectada aqui e em qualquer outro computador ou celular onde estava aberta.',
        'saiu_todos_ajuda' => 'Se achar que alguém usou sua conta, peça à curadoria do seu povo para trocar a senha.',
        'saiu_todos_cartao' => 'Tudo certo',
        'enviar_titulo' => 'Enviar material ao acervo',
        'enviar_apoio' => 'Fotos, gravações, vídeos e documentos entram como rascunho. A curadoria do povo confere tudo antes de publicar.',
        'enviar_ajuda' => 'Os arquivos começam a subir assim que você os escolhe; dá para preencher o resto enquanto isso.',
        'enviar_cartao' => 'O que você vai enviar',
        'enviar_rodape' => 'Dúvidas sobre o que pode ser compartilhado? Fale com a curadoria antes de enviar.',
        'enviado_material_titulo' => 'Material recebido',
        'enviado_material_apoio' => 'Ele entrou como rascunho. A curadoria do povo vai conferir e decidir quem pode ver antes de publicar.',
        'enviado_material_cartao' => 'Obrigado por cuidar da memória do povo',
        'envio_sem_povo_titulo' => 'Só quem é do povo envia aqui',
        'envio_sem_povo_apoio' => 'Para enviar material a este acervo, a sua conta precisa fazer parte deste povo.',
        'envio_sem_povo_cartao' => 'Onde você pode enviar',
        'pedir_titulo' => 'Pedir material em alta resolução',
        'pedir_apoio' => 'Para pesquisa, escola, publicação ou exposição. A comunidade decide cada pedido e a curadoria responde por e-mail.',
        'pedir_ajuda' => 'Quanto mais claro o uso, mais rápida a resposta.',
        'pedir_cartao' => 'Seu pedido',
        'pedir_rodape' => 'Seus dados servem só para responder a este pedido.',
        'pedido_ok_titulo' => 'Pedido enviado',
        'pedido_ok_apoio' => 'A curadoria vai ler e responder no e-mail que você informou.',
        'pedido_ok_cartao' => 'Recebemos o seu pedido',
        'recuperar_titulo' => 'Recuperar o acesso',
        'recuperar_apoio' => 'Digite seu usuário ou e-mail. Enviamos um link para você criar uma senha nova.',
        'recuperar_cartao' => 'Pedir link por e-mail',
        'recuperar_sem_email' => 'Não tem e-mail cadastrado? Peça uma senha nova à curadoria do seu povo.',
        'enviado_titulo' => 'Confira seu e-mail',
        'enviado_apoio' => 'Se existir uma conta com esses dados, o link chega em alguns minutos no e-mail cadastrado.',
        'enviado_ajuda' => 'O link vale por 24 horas e só pode ser usado uma vez.',
        'enviado_cartao' => 'O e-mail não chegou?',
        'enviado_item_1' => 'Olhe a caixa de spam ou de lixo eletrônico.',
        'enviado_item_2' => 'Confira se digitou o usuário certo e peça de novo.',
        'enviado_item_3' => 'Continua sem e-mail? Fale com a curadoria do seu povo.',
        'nova_titulo' => 'Crie uma senha nova',
        'nova_apoio' => 'Escolha uma senha que só você sabe. Depois, entre com ela no acervo.',
        'nova_cartao' => 'Senha nova',
        'nova_dica' => 'Pelo menos 10 caracteres. Uma frase curta é fácil de lembrar e difícil de adivinhar.',
        'nova_ok_titulo' => 'Senha nova salva',
        'nova_ok_apoio' => 'Pronto. A partir de agora, entre com a senha nova.',
        'nova_ok_cartao' => 'Tudo certo',
        'invalido_titulo' => 'Este link não vale mais',
        'invalido_apoio' => 'Links de senha nova valem por 24 horas e só podem ser usados uma vez.',
        'invalido_ajuda' => 'Peça outro link: ele chega no mesmo e-mail.',
        'invalido_cartao' => 'O que fazer agora',
    ];

    /** Ajustes que só valem para um povo (conteúdo original de cada acervo). */
    private const POR_POVO = [
        'xokleng' => [
            'acervo_mapa_legenda' => 'Mapa desenhado à mão. Legenda: estradas principais, rios, escola (EIEB Laklãnõ) e bifurcações de estradas.',
            'hero_subtitulo'   => 'Saberes Laklãnõ-Xokleng',
            'revelacao_lingua' => 'Mẽ a ka mũ te u tẽ',
            'revelacao_apoio'  => 'Memória viva dos povos Laklãnõ, Guarani e Kaingang na Terra Indígena Laklãnõ',
            'rodape_texto'     => 'Projeto realizado com a comunidade Laklãnõ Xokleng e recursos do Prêmio Elisabete Anderle de Apoio à Cultura, Fundação Catarinense de Cultura e Governo de Santa Catarina.',
        ],
    ];

    public const CHAVES = [
        'hero_titulo', 'hero_subtitulo', 'botao_entrar', 'botao_sair', 'secoes_etiqueta', 'secoes_titulo', 'secoes_apoio',
        'revelacao_titulo', 'revelacao_lingua', 'revelacao_apoio', 'faq_titulo', 'marca', 'todos_povos', 'rodape_texto', 'rodape_contato',
    ];

    /** Telas de conta: chave => rótulo no Personalizar (seção "Página de entrada", em todos os sites). */
    /** Aparência → Personalizar → "Páginas do acervo" (sites de povo) e "Página não encontrada" (todos). */
    public const CHAVES_ACERVO = [
        'capa_explorar' => 'Capa: atalho para todas as seções',
        'capa_raiz_apoio' => 'Capa: texto da raiz na pintura',
        'acervo_enviar' => 'Botão de enviar material',
        'acervo_pedir' => 'Botão de pedir arquivo',
        'acervo_vazio_titulo' => 'Seção sem material: título',
        'acervo_vazio_apoio' => 'Seção sem material: texto',
        'acervo_herdado' => 'Aviso de conteúdo do portal anterior',
        'acervo_videos' => 'Título dos vídeos',
        'acervo_mapa_legenda' => 'Legenda do mapa',
        'colab_etiqueta' => 'Chamada para colaborar: etiqueta',
        'colab_titulo' => 'Chamada para colaborar: título',
        'colab_apoio' => 'Chamada para colaborar: texto',
    ];
    public const CHAVES_404 = [
        'erro404_titulo' => 'Título',
        'erro404_apoio' => 'Texto',
        'erro404_voltar' => 'Botão de voltar',
    ];

    public const CHAVES_CONTA = [
        'conta_etiqueta' => 'Etiqueta acima dos títulos',
        'entrar_titulo' => 'Entrar: título',
        'entrar_apoio' => 'Entrar: texto de apoio',
        'entrar_passo_1' => 'Entrar: ponto 1',
        'entrar_passo_2' => 'Entrar: ponto 2',
        'entrar_passo_3' => 'Entrar: ponto 3',
        'entrar_cartao' => 'Entrar: título do formulário',
        'entrar_lembrar' => 'Entrar: aviso de "Manter conectado"',
        'entrar_sem_conta' => 'Entrar: texto abaixo do botão',
        'restrito_titulo' => 'Restrito: título',
        'restrito_apoio' => 'Restrito: texto ({usuario} = nome de quem entrou)',
        'restrito_ajuda' => 'Restrito: como pedir acesso',
        'restrito_cartao' => 'Restrito: título do cartão',
        'fora_titulo' => 'Fora do povo: título',
        'fora_apoio' => 'Fora do povo: texto ({usuario} = nome de quem entrou)',
        'fora_ajuda' => 'Fora do povo: como pedir para fazer parte',
        'fora_cartao' => 'Fora do povo: título do cartão',
        'sair_titulo' => 'Sair: título',
        'sair_apoio' => 'Sair: texto ({usuario} = nome)',
        'sair_ajuda' => 'Sair: dica',
        'sair_cartao' => 'Sair: título do cartão',
        'saiu_titulo' => 'Saiu: título',
        'saiu_apoio' => 'Saiu: texto',
        'saiu_ajuda' => 'Saiu: dica',
        'saiu_cartao' => 'Saiu: título do cartão',
        'saiu_todos_titulo' => 'Saiu de todos os aparelhos: título',
        'saiu_todos_apoio' => 'Saiu de todos os aparelhos: texto',
        'saiu_todos_ajuda' => 'Saiu de todos os aparelhos: dica',
        'saiu_todos_cartao' => 'Saiu de todos os aparelhos: título do cartão',
        'enviar_titulo' => 'Enviar: título',
        'enviar_apoio' => 'Enviar: texto',
        'enviar_ajuda' => 'Enviar: dica',
        'enviar_cartao' => 'Enviar: título do cartão',
        'enviar_rodape' => 'Enviar: rodapé',
        'enviado_material_titulo' => 'Material enviado: título',
        'enviado_material_apoio' => 'Material enviado: texto',
        'enviado_material_cartao' => 'Material enviado: título do cartão',
        'envio_sem_povo_titulo' => 'Envio sem povo: título',
        'envio_sem_povo_apoio' => 'Envio sem povo: texto',
        'envio_sem_povo_cartao' => 'Envio sem povo: título do cartão',
        'pedir_titulo' => 'Pedir: título',
        'pedir_apoio' => 'Pedir: texto',
        'pedir_ajuda' => 'Pedir: dica',
        'pedir_cartao' => 'Pedir: título do cartão',
        'pedir_rodape' => 'Pedir: rodapé',
        'pedido_ok_titulo' => 'Pedido enviado: título',
        'pedido_ok_apoio' => 'Pedido enviado: texto',
        'pedido_ok_cartao' => 'Pedido enviado: título do cartão',
        'recuperar_titulo' => 'Recuperar: título',
        'recuperar_apoio' => 'Recuperar: texto',
        'recuperar_cartao' => 'Recuperar: título do formulário',
        'recuperar_sem_email' => 'Recuperar: texto abaixo do botão',
        'enviado_titulo' => 'E-mail enviado: título',
        'enviado_apoio' => 'E-mail enviado: texto',
        'enviado_ajuda' => 'E-mail enviado: dica',
        'enviado_cartao' => 'E-mail enviado: título do cartão',
        'enviado_item_1' => 'E-mail enviado: item 1',
        'enviado_item_2' => 'E-mail enviado: item 2',
        'enviado_item_3' => 'E-mail enviado: item 3',
        'nova_titulo' => 'Senha nova: título',
        'nova_apoio' => 'Senha nova: texto',
        'nova_cartao' => 'Senha nova: título do formulário',
        'nova_dica' => 'Senha nova: dica do campo',
        'nova_ok_titulo' => 'Senha salva: título',
        'nova_ok_apoio' => 'Senha salva: texto',
        'nova_ok_cartao' => 'Senha salva: título do cartão',
        'invalido_titulo' => 'Link vencido: título',
        'invalido_apoio' => 'Link vencido: texto',
        'invalido_ajuda' => 'Link vencido: dica',
        'invalido_cartao' => 'Link vencido: título do cartão',
    ];

    /** Tela (EstadoConta do plugin) => prefixo das chaves de texto. */
    public const PREFIXO_TELA = [
        'entrar' => 'entrar', 'sem-acesso' => 'restrito', 'fora-do-povo' => 'fora', 'sair' => 'sair', 'saiu' => 'saiu', 'saiu-todos' => 'saiu_todos',
        'recuperar' => 'recuperar', 'enviado' => 'enviado', 'nova-senha' => 'nova',
        'nova-senha-ok' => 'nova_ok', 'link-invalido' => 'invalido',
        'enviar' => 'enviar', 'material-enviado' => 'enviado_material', 'envio-sem-povo' => 'envio_sem_povo',
        'pedir' => 'pedir', 'pedido-enviado' => 'pedido_ok',
    ];

    /** Chaves do portal comum (só aparecem no Personalizar do site principal). */
    public const CHAVES_PORTAL = [
        'portal_etiqueta', 'portal_titulo', 'portal_apoio', 'portal_lista_titulo', 'portal_entrar',
        'portal_sobre_etiqueta', 'portal_sobre_titulo', 'portal_p1_titulo', 'portal_p1_texto',
        'portal_p2_titulo', 'portal_p2_texto', 'portal_p3_titulo', 'portal_p3_texto', 'portal_rodape',
    ];

    public static function texto(string $chave, ?array $povo): string
    {
        $slug = $povo['slug'] ?? '';
        $valor = self::POR_POVO[$slug][$chave] ?? self::TEXTOS[$chave] ?? '';
        return str_replace('{povo}', $povo['nome'] ?? 'Vozes do Tempo', $valor);
    }

    /**
     * Menus de reserva (quando nenhum foi configurado em Aparência → Menus). Caminhos relativos ao site.
     * O rodapé acrescenta os links do povo (config/painel), rotulados por $rotulos (tipo => rótulo).
     */
    public static function menu(string $local, ?array $povo, array $rotulos = []): array
    {
        if ($local === 'principal') {
            return [['Saberes', '#secoes'], ['Mapa', 'saberes/mapa/'], ['Notícias', 'noticias/'], ['Quem somos', 'quem-somos/']];
        }
        $itens = [['Quem somos', 'quem-somos/'], ['Notícias', 'noticias/']];
        foreach ((array) ($povo['links'] ?? []) as $tipo => $url) {
            if (isset($rotulos[$tipo])) {
                $itens[] = [$rotulos[$tipo], $url];
            }
        }
        return $itens;
    }
}
