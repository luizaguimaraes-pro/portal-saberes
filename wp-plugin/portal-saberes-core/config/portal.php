<?php
/**
 * Configuração central do portal (sem segredos: estes ficam no .env).
 * Pode ser ajustada sem tocar no código pelo filtro "portal_saberes/config".
 *
 * links:  valores PADRÃO por povo. Cada site pode sobrescrever em Configurações → Povo deste site.
 */
return [
    // Tipos de link que todo povo pode ter: chave => [rótulo no menu, descrição no painel]
    'tipos_link' => [
        'portal_antigo' => ['Portal anterior', 'Endereço do portal anterior do acervo'],
        'envio'         => ['Enviar material', 'Formulário para enviar fotos, áudios e documentos'],
        'solicitacao'   => ['Pedir material', 'Formulário para pedir arquivos em alta resolução ou falar com a autoria'],
        'instagram'     => ['Instagram', 'Perfil no Instagram'],
        'youtube'       => ['YouTube', 'Canal no YouTube'],
        'privacidade'   => ['Política de privacidade', 'Documento da política de privacidade'],
    ],

    // slug => dados do povo (o slug é a rota do site: /xokleng/)
    'povos' => [
        'xokleng' => [
            'nome'    => 'Laklãnõ Xokleng',
            'lingua'  => 'xok',   // ISO 639-3
            'lingua_nome' => 'Laklãnõ',
            // Resumo padrão (portal comum e SEO). Cada site pode reescrever em Configurações → Povo deste site.
            'resumo'  => 'Memória, língua e território do povo Laklãnõ Xokleng, da Terra Indígena Laklãnõ, no Alto Vale do Itajaí, em Santa Catarina.',
            'pintura' => true,    // capa com a cena em aquarela
            'links'   => [
                'portal_antigo' => 'https://portaldesabereslak.wixsite.com/portaldesaberes',
                'envio'         => 'https://docs.google.com/forms/d/e/1FAIpQLSfLuDjUyBYIzC82rAC3DHTnHwgbKJuY-0c3Hr7EeCORfgDaqg/viewform',
                'solicitacao'   => 'https://docs.google.com/forms/d/e/1FAIpQLSewEoH32jibc45Q00YF-wXwaeA2lRuDl-H_6W9a26q63jZT2Q/viewform',
                'instagram'     => 'https://www.instagram.com/portaldesaberes/',
                'youtube'       => 'https://www.youtube.com/channel/UCgkMnKJ4myj13WGmxMz8v0Q/videos',
                'privacidade'   => 'https://drive.google.com/drive/u/7/folders/1MEw9a3ER3H98KoiL-UoSNyLmNsU6C_n9',
            ],
        ],
        'kaingang' => [
            'nome' => 'Kaingang', 'lingua' => 'kgp', 'lingua_nome' => 'Kaingang', 'pintura' => false, 'links' => [],
            'resumo' => 'Saberes do povo Kaingang, de língua da família Jê, presente no Sul do Brasil e em São Paulo.',
        ],
        'guarani' => [
            'nome' => 'Guarani', 'lingua' => 'gn', 'lingua_nome' => 'Guarani', 'pintura' => false, 'links' => [],
            'resumo' => 'Saberes do povo Guarani, de língua da família Tupi-Guarani, com aldeias no litoral e no interior do Sul do Brasil.',
        ],
    ],

    // Controle de acesso (regra em Domain/AccessPolicy; níveis em Domain/NivelAcesso)
    'acesso' => [
        // Conteúdo protegido => nível padrão quando ninguém escolheu outro
        'tipos' => ['saber' => 'publico', 'memoria_raiz' => 'povo'],
        // Papel dado pela curadoria a professores indígenas do povo
        'papel_professor' => 'professor_indigena',
        // Tentativas de entrada erradas por usuário + rede (IP) antes de esperar.
        // Por usuário + IP, e não só por IP: escolas e aldeias costumam dividir uma única conexão.
        // Ajustáveis por ambiente no .env (PS_LOGIN_TENTATIVAS, PS_LOGIN_JANELA_MINUTOS)
        'tentativas' => (int) (getenv('PS_LOGIN_TENTATIVAS') ?: 5),
        'janela_minutos' => (int) (getenv('PS_LOGIN_JANELA_MINUTOS') ?: 15),
        // Política de conteúdo (CSP) das páginas públicas: 'relatar' só avisa; 'bloquear' aplica (Domain/PoliticaConteudo)
        'csp' => 'relatar',
    ],

    // Sessão e senha (limites seguros em Domain/PoliticaSessao)
    'sessao' => ['horas' => 48, 'dias_lembrar' => 14, 'senha_min' => 10, 'recuperacao_horas' => 24],

    // Pedidos de material: por hora por conexão e dias que os concluídos ficam guardados (Domain/PoliticaPedidos)
    'pedidos' => ['por_hora' => 5, 'guardar_dias' => 730],

    // E-mail: vazio = envio padrão do servidor. A senha do servidor de e-mail fica só no .env (PS_SMTP_SENHA).
    'email' => ['nome' => '', 'remetente' => '', 'servidor' => '', 'porta' => 587, 'seguranca' => 'tls', 'usuario' => ''],
];
