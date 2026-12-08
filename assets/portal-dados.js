/* Base de conteúdos extraídos do Portal de Saberes Laklãnõ Xokleng
   Cada álbum preserva a estrutura original do portal: capa preta (.png) + slides internos. */
export const PORTAL_EXTERNO = "https://portaldesabereslak.wixsite.com/portaldesaberes";
export const FORM_ENVIAR = "https://docs.google.com/forms/d/e/1FAIpQLSfLuDjUyBYIzC82rAC3DHTnHwgbKJuY-0c3Hr7EeCORfgDaqg/viewform";
export const FORM_ALTA_RES = "https://docs.google.com/forms/d/e/1FAIpQLSewEoH32jibc45Q00YF-wXwaeA2lRuDl-H_6W9a26q63jZT2Q/viewform";

const wix = (id, ext = "png", w = 600, h = 600) =>
  `https://static.wixstatic.com/media/380868_${id}~mv2.${ext}/v1/fill/w_${w},h_${h},al_c,q_85/380868_${id}~mv2.${ext}`;

export const MENU_LATERAL = [
  { slug: "arqueologia", titulo: "Arqueologia", caminho: "saberes/arqueologia/" },
  {
    slug: "arte",
    titulo: "Arte",
    caminho: "saberes/arte/",
    subtopicos: [
      { id: "artesanato", titulo: "Artesanato", caminho: "saberes/arte/?sub=artesanato" },
      { id: "desenhos", titulo: "Desenhos", caminho: "saberes/arte/?sub=desenhos" },
      { id: "dancas", titulo: "Danças", caminho: "saberes/arte/?sub=dancas" },
    ],
  },
  { slug: "audiovisual", titulo: "Audiovisual", caminho: "saberes/audiovisual/" },
  {
    slug: "biblioteca",
    titulo: "Biblioteca",
    caminho: "saberes/biblioteca/",
    subtopicos: [
      { id: "livros", titulo: "Livros", caminho: "saberes/biblioteca/?sub=livros" },
      { id: "academicos", titulo: "Trabalhos acadêmicos", caminho: "saberes/biblioteca/?sub=academicos" },
      { id: "escolares", titulo: "Trabalhos escolares", caminho: "saberes/biblioteca/?sub=escolares" },
    ],
  },
  { slug: "comida", titulo: "Comida", caminho: "saberes/comida/" },
  { slug: "cura", titulo: "Cura", caminho: "saberes/cura/" },
  { slug: "fotografias", titulo: "Fotografias", caminho: "saberes/fotografias/" },
  { slug: "linguas", titulo: "Línguas", caminho: "saberes/linguas/" },
  { slug: "mapa", titulo: "Mapa", caminho: "saberes/mapa/" },
  { slug: "sons", titulo: "Sons", caminho: "saberes/sons/" },
  { slug: "quem-somos", titulo: "Quem somos", caminho: "quem-somos/" },
  { slug: "noticias", titulo: "Notícias", caminho: "noticias/" },
];

export const PAGINAS = {
  arqueologia: {
    titulo: "Arqueologia",
    etiqueta: "Copa · Acervo público",
    resumo: "Cada capa preta abre um mini álbum com fotografias de acampamentos, casas tradicionais, pontas de flechas, arcos e artefatos arqueológicos do povo Laklãnõ.",
    fonteUrl: `${PORTAL_EXTERNO}/arqueologia`,
    tags: ["Acampamento", "Casa tradicional", "Arco e flechas", "Pontas", "Artefatos", "Território Laklãnõ"],
    albuns: [
      {
        titulo: "Acampamentos antigos no Vale do Itajaí · Autoria desconhecida",
        totalOriginal: 30,
        slides: [
          "../../assets/capa-arqueologia.jpg",
          wix("ae88f48a6d464c86a631744e0f09c652", "png"),
          wix("be90296fc9ff413a8335c9fd503d5e29", "png"),
          wix("7af820beb60b4dfba11aa26973ede1aa", "png"),
          wix("72b68f28980f400c8213dc37faaa3775", "png"),
        ],
      },
      {
        titulo: "Arco, flechas e pontas (Série I)",
        totalOriginal: 8,
        slides: [
          wix("8b219afb11c94ee2b866b08e0555526b", "png"),
          wix("c3fce56cd4a44174b8ec44f0c0cc997c", "jpg"),
          wix("f21aafc164234650ac51f76dfb65aa40", "jpg"),
        ],
      },
      {
        titulo: "Arco, flechas e artefatos (Série II)",
        totalOriginal: 27,
        slides: [
          wix("2069b71bff714ec18757b7551fcb3bfa", "png"),
          wix("3876ff71be2f41eb9d810079b19901bb", "jpg"),
          wix("9e3490e9e8c84423b32e99e589b9e046", "jpg"),
        ],
      },
      {
        titulo: "Artefatos arqueológicos Laklãnõ",
        totalOriginal: 4,
        slides: [
          wix("6fed54acf1424a6fbdbf114cdd788f0d", "png"),
          wix("76719cf7af79416f80cefb4e3363a985", "jpg"),
          wix("49d0a191b5e04beebb2f62f6a8b87b6f", "jpg"),
        ],
      },
    ],
  },

  arte: {
    titulo: "Arte",
    etiqueta: "Copa · Artesanato, Desenhos e Danças",
    resumo: "Expressões artísticas do povo Laklãnõ Xokleng organizadas em mini álbuns: trançados em fibra de urtiga, cerâmica, colares, grafismos corporais, desenhos contemporâneos e danças.",
    fonteUrl: `${PORTAL_EXTERNO}/arte`,
    tags: ["Artesanato", "Trama de urtiga", "Cerâmica", "Grafismo", "Marcas familiares", "Danças e cantos"],
    abas: [
      {
        id: "artesanato",
        titulo: "Artesanato",
        descricao: "Colares, arcos e flechas, miçangas, mantas e cobertas tecidas em fibra de urtiga, cerâmica de argila e vestimentas tradicionais.",
        fonteUrl: `${PORTAL_EXTERNO}/artesanato`,
        albuns: [
          {
            titulo: "Artesanato exposto nos anos 2000 · Acervo Portal de Saberes Laklãnõ",
            totalOriginal: 6,
            slides: [
              "../../assets/capa-arte.png",
              wix("4daaab6428d14e1fb01fb9b9b5f3099e", "jpg"),
              wix("9f234d92dc3e4e52b7d365ef745ed51c", "jpg"),
            ],
          },
          {
            titulo: "Arcos, flechas e adornos",
            totalOriginal: 6,
            slides: [
              wix("0a66415abadb490bb432ecd32668c4a6", "png"),
              wix("096ef63d75034dad89c4ef45cbc2e9c8", "jpg"),
              wix("67526833680841fbb1d5885ff279e825", "jpg"),
            ],
          },
          {
            titulo: "Trama de urtiga, mantas e cobertas",
            totalOriginal: 8,
            slides: [
              wix("04d06635a9154995b9d8c7190b2fde13", "png"),
              wix("6739f1a522ab4fcea45a2408e7fa016e", "jpg"),
              wix("64416bc832f44346ad12a3d71bec2c47", "jpg"),
            ],
          },
          {
            titulo: "Tecidos antigos em fibra de urtiga",
            totalOriginal: 7,
            slides: [
              wix("5f1b8e75f3ca49bbbfa9c6b18f8a394b", "png"),
              wix("634086514e98475da595f5cc03c3d879", "jpg"),
              wix("efb9ea284d55435b9ed2e265e07dcdda", "jpg"),
            ],
          },
          {
            titulo: "Cerâmica, argila e utensílios",
            totalOriginal: 7,
            slides: [
              wix("3330f101a4544974b3fcb29dd1b89754", "png"),
              wix("826a8c3dce0240b1a7230be422a55a50", "jpg"),
              wix("f102fca3126d4000b290f3dad2bb4427", "jpg"),
            ],
          },
          {
            titulo: "Vestimentas tradicionais e tramas",
            totalOriginal: 11,
            slides: [
              wix("48c1bf76c007466cbfcc5ffce8e8e14f", "png"),
              wix("f32749be98a14f15a00acc2bd5032021", "jpg"),
              wix("b0bbfd9b72f042809ecd07c6d3ed54fe", "jpg"),
            ],
          },
        ],
      },
      {
        id: "desenhos",
        titulo: "Desenhos",
        descricao: "Arte contemporânea, desenho digital, pinturas corporais e grafismos que representam as marcas das famílias Laklãnõ.",
        fonteUrl: `${PORTAL_EXTERNO}/desenhos`,
        albuns: [
          {
            titulo: "Desenhos contemporâneos e digitais",
            totalOriginal: 7,
            slides: [
              wix("75c961a9c7c84a5f82b77a1be0669873", "png"),
              wix("470108f0ec08469381bf3dd265de243d", "png"),
              wix("c5bd5c4d09774bd8b8f6aabf7d1babcc", "png"),
            ],
          },
          {
            titulo: "Pinturas corporais e grafismos (Série I)",
            totalOriginal: 7,
            slides: [
              wix("f9ac3e8d88e64ba08509e21e754f4198", "png"),
              wix("57a71a76b6584438b713188b69b13d95", "jpg"),
              wix("332afeee41c3453eb763e4b9a19dcdec", "jpg"),
            ],
          },
          {
            titulo: "Marcas das famílias Laklãnõ (Série II)",
            totalOriginal: 6,
            slides: [
              wix("cb78e155c120439c966e2c8fec8f1491", "png"),
              wix("02cbbe6e128446729a69503870c3d5b6", "jpg"),
              wix("817a75f24c834003b930aedbba27172b", "jpg"),
            ],
          },
        ],
      },
      {
        id: "dancas",
        titulo: "Danças",
        descricao: "Registros em vídeo dos cantos, passos e danças tradicionais do povo Laklãnõ.",
        fonteUrl: `${PORTAL_EXTERNO}/dan%C3%A7as`,
        embedsYoutube: [
          { id: "RhLv15yNKbE", titulo: "Cantos e danças Laklãnõ (Registro I)" },
          { id: "by4T8l3i66g", titulo: "Cantos e danças Laklãnõ (Registro II)" },
        ],
      },
    ],
  },

  audiovisual: {
    titulo: "Audiovisual",
    etiqueta: "Copa · 15 Vídeos do Acervo",
    resumo: "Documentários históricos, cantigas infantis traduzidas, poesias, música contemporânea, mobilizações pelo território e paisagens das aldeias — todos reproduzíveis direto na página.",
    fonteUrl: `${PORTAL_EXTERNO}/v%C3%ADdeos`,
    tags: ["Documentários", "Hino Nacional em Laklãnõ", "Levante pela Terra", "Poesia indígena", "Ervas medicinais", "Música Laklãnõ"],
    embedsYoutube: [
      { id: "yu5BOK9THS4", titulo: "Documentário e registros antigos Laklãnõ (Gunther Plüschow)" },
      { id: "l_k-3BFHjzQ", titulo: "Hino Nacional traduzido para a língua Laklãnõ" },
      { id: "OvDRH1LVOMk", titulo: "Levante pela Terra e mobilização contra o Marco Temporal" },
      { id: "WEHiXT-RfXE", titulo: "História Xokleng Laklãnõ · Vale do Itajaí" },
      { id: "UBJXWvWlLLM", titulo: "Cantigas infantis traduzidas em Laklãnõ" },
      { id: "FypVTwpDImU", titulo: "Crianças indígenas · Cantigas em Laklãnõ" },
      { id: "WrukU0Ud4hk", titulo: "Memória e história indígena de Santa Catarina" },
      { id: "o-BQzKf5wKQ", titulo: "Poemas de João Adão Nunc Foônro de Almeida" },
      { id: "XzggCYLlPUk", titulo: "Dia da Árvore · Escola Indígena Vanhecu Patté" },
      { id: "4gK2TEbflyo", titulo: "Ervas medicinais e medicamentos tradicionais Laklãnõ" },
      { id: "iydamka-sNI", titulo: "Acampamento, arqueologia, arcos e flechas" },
      { id: "6OIfv9WOUI0", titulo: "Cantos Laklãnõ e defesa da Terra Indígena" },
      { id: "wAYTGYnk-jU", titulo: "Música indígena · Fernando Xokleng" },
      { id: "yh9Pt4s9nu8", titulo: "Mobilização em Brasília · Demarcação indígena" },
      { id: "V_8lqajx0_w", titulo: "Paisagens da Terra Indígena Laklãnõ e Sapopema" },
    ],
  },

  biblioteca: {
    titulo: "Biblioteca",
    etiqueta: "Copa · Livros, Pesquisas e Escolas",
    resumo: "Acervo de publicações, dissertações, teses e trabalhos produzidos por pesquisadores indígenas, estudantes e escolas da Terra Indígena Laklãnõ.",
    fonteUrl: `${PORTAL_EXTERNO}/biblioteca`,
    tags: ["Livros", "Trabalhos acadêmicos", "Trabalhos escolares", "História indígena", "Etnohistória", "Arqueologia"],
    abas: [
      {
        id: "livros",
        titulo: "Livros",
        descricao: "Obras publicadas sobre a história, cosmologia, língua e literatura do povo Laklãnõ Xokleng.",
        fonteUrl: `${PORTAL_EXTERNO}/livros`,
        itensLista: [
          { titulo: "História e memória do povo Laklãnõ Xokleng", tipo: "Livro digital", descricao: "Coletâneas organizadas com relatos dos anciões e pesquisadores das aldeias." },
          { titulo: "Literatura e poesia indígena de Santa Catarina", tipo: "Publicação cultural", descricao: "Textos autorais, poemas e narrativas tradicionais para leitura e sala de aula." },
          { titulo: "Materiais bilíngues Laklãnõ e Português", tipo: "Livro didático", descricao: "Cadernos ilustrados voltados ao ensino intercultural nas escolas indígenas." },
        ],
      },
      {
        id: "academicos",
        titulo: "Trabalhos acadêmicos",
        descricao: "TCCs, dissertações de mestrado, teses e artigos científicos produzidos por autores indígenas e parceiros.",
        fonteUrl: `${PORTAL_EXTERNO}/trabalhos-acad%C3%AAmicos`,
        itensLista: [
          { titulo: "Descrição gramatical da língua Laklãnõ (Família Jê Meridional)", tipo: "Pesquisa linguística", descricao: "Estudos de classes de palavras, sintaxe, morfossintaxe, alinhamento e modalidade." },
          { titulo: "História Indígena, Etnohistória e Arqueologia (UFSC / USP)", tipo: "Mestrado e Doutorado", descricao: "Pesquisas de Walderes Coctá Priprá e demais pesquisadores indígenas sobre o território." },
          { titulo: "Escritas, suportes e pesquisadores indígenas Laklãnõ", tipo: "Artigo científico", descricao: "Análises sobre autoria indígena, arquivos comunitários e preservação da memória." },
        ],
      },
      {
        id: "escolares",
        titulo: "Trabalhos escolares",
        descricao: "Produções das escolas indígenas da Terra Indígena Laklãnõ, incluindo a E.I.E.B. Vanhecu Patté.",
        fonteUrl: `${PORTAL_EXTERNO}/trabalhos-escolares`,
        itensLista: [
          { titulo: "Projetos sobre ervas medicinais e alimentação tradicional", tipo: "Trabalho escolar", descricao: "Pesquisas feitas por estudantes com os mais velhos das dez aldeias." },
          { titulo: "Cantigas, desenhos e história das marcas familiares", tipo: "Caderno pedagógico", descricao: "Atividades de fortalecimento da identidade e da língua Laklãnõ na infância." },
        ],
      },
    ],
  },

  comida: {
    titulo: "Comida",
    etiqueta: "Copa · Alimentação Tradicional",
    resumo: "Mini álbuns sobre a colheita, preparo e memória dos alimentos tradicionais Laklãnõ, como kapug, pag, tutol e zág do.",
    fonteUrl: `${PORTAL_EXTERNO}/comida`,
    tags: ["Kapug", "Pag", "Tutol", "Zág do", "Alimentos tradicionais", "Fotos antigas"],
    albuns: [
      {
        titulo: "Comida Laklãnõ na atualidade · Acervo Portal de Saberes Laklãnõ",
        totalOriginal: 14,
        slides: [
          "../../assets/capa-comida.jpg",
          wix("f7219a86123a4ac3a7b7e24f4945626c", "jpg", 600, 580),
          wix("a7782b04c0534bee84178f990b948eb3", "jpg", 600, 580),
        ],
      },
      {
        titulo: "Alimentação tradicional e fotos antigas",
        totalOriginal: 6,
        slides: [
          wix("98e68a25d7944884a807d374e403b15e", "png"),
          wix("4cddc5469187455ba7a74104643ff691", "jpg"),
          wix("c55440d4ffb64fd98bba29dd2fd851b3", "jpg"),
        ],
      },
    ],
  },

  cura: {
    titulo: "Cura",
    etiqueta: "Copa · Ervas e Práticas de Cuidado",
    resumo: "Mini álbuns com conhecimentos sobre plantas medicinais, medicamentos tradicionais, bebidas rituais como mõg e kakej e práticas de cuidado.",
    fonteUrl: `${PORTAL_EXTERNO}/c%C3%B3pia-comida`,
    tags: ["Ervas medicinais", "Medicamentos tradicionais", "Mõg", "Kakej", "Ritual", "Escola indígena"],
    albuns: [
      {
        titulo: "Apresentação de medicamentos Laklãnõ · Walderes Coctá Priprá",
        totalOriginal: 7,
        slides: [
          "../../assets/capa-cura.jpg",
          wix("8095276e8c1e42e8a2e8d0ce56d9becf", "jpg"),
          wix("8264dd0266034168937e87fa4bbb34ed", "jpg"),
        ],
      },
      {
        titulo: "Mõg, kakej e práticas de cura",
        totalOriginal: 7,
        slides: [
          wix("558e22a5356b43908ded0e547780f779", "png"),
          wix("56fad34c92e24451a4a3cab4453f80aa", "jpg"),
          wix("ae00201bd8444fb5add881f720f9cfa1", "jpg"),
        ],
      },
    ],
  },

  fotografias: {
    titulo: "Fotografias",
    etiqueta: "Copa · Acervo Fotográfico em Mini Álbuns",
    resumo: "Treze mini álbuns temáticos do acervo fotográfico comunitário. Navegue pelas setas em cada capa preta ou clique para abrir o álbum ampliado.",
    fonteUrl: `${PORTAL_EXTERNO}/fotografia`,
    tags: ["13 mini álbuns", "Retratos", "Memória familiar", "Aldeias", "Encontros culturais"],
    albuns: [
      { titulo: "Imagens antigas Laklãnõ · Autoria desconhecida", totalOriginal: 7, slides: ["../../assets/capa-fotografias.png", wix("9f56635d8bbb4aa3a1a482f891f7d7e8", "jpg"), wix("54e50b248b8f446590877b639e2f8efa", "jpg")] },
      { titulo: "Álbum 02", totalOriginal: 11, slides: [wix("cf5a32a90af646399e10b9c8729fe4bb", "png"), wix("709ae7c6e1754de2b74c2d2d7b6454c8", "jpg"), wix("47da22cbbf3441ad8a9f5fb029715485", "jpg")] },
      { titulo: "Álbum 03", totalOriginal: 8, slides: [wix("a690d32768bc4d08b99f207498cee522", "png"), wix("316f8b60b3a142758868c5334ac2f3a5", "jpg"), wix("af0fd0496f1e4c3e8af873081a7eec2f", "jpg")] },
      { titulo: "Álbum 04", totalOriginal: 10, slides: [wix("85751bce41ce4fd0ae5d65f04abcd3a0", "png"), wix("304b88987438465b8e7db14f92ff51f0", "jpg"), wix("451b8e2ffd4240e4999c50ef251d8e35", "jpg")] },
      { titulo: "Álbum 05", totalOriginal: 11, slides: [wix("dc92091fe9ca40beb601308781d53a73", "png"), wix("ecc2a96f77f043dbbfb6f8ca00f4631a", "jpg"), wix("92cf38fcacd240558dec9277b0f10c49", "jpg")] },
      { titulo: "Álbum 06", totalOriginal: 11, slides: [wix("b20575ab4ac34a1d85e197e39ac17855", "png"), wix("44824af25b4a4443aa0364019eecab93", "jpg"), wix("e5760cc5f9b243738b069657b2b447a1", "jpg")] },
      { titulo: "Álbum 07", totalOriginal: 5, slides: [wix("8fc9c694fc134e40871e369c03b4b70b", "png"), wix("7d5263c6b1564dc98e7478d56598835d", "jpg"), wix("39e066847e8946dfa4ba3ea9c7538f76", "jpg")] },
      { titulo: "Álbum 08", totalOriginal: 9, slides: [wix("e8c9bebf7e934c2fab79eb402f4e3776", "png"), wix("95cf612c29d64bacb6cd035fc844db75", "jpg"), wix("06fc375b1a1d4bacb86035c5dc6146f0", "png")] },
      { titulo: "Álbum 09", totalOriginal: 11, slides: [wix("e2614c944c394a7d97be775b637074e5", "png"), wix("eb74dec4f2014abc8424dabb960aeeac", "jpg"), wix("91e35492258e423fa893c6bf1b453c86", "jpg")] },
      { titulo: "Álbum 10", totalOriginal: 5, slides: [wix("24378826261d4525931b37c4cb449ccf", "png"), wix("e003b5babd78453c94b44e706089fd28", "png"), wix("f8f0fffda72845a6b02bd6f7e5546f49", "png")] },
      { titulo: "Álbum 11", totalOriginal: 7, slides: [wix("4da8855d2ad744729b712370c442e129", "png"), wix("84d727b948aa413dac79ad0066629723", "jpg"), wix("be526d82cce345ce9f40c1e5cb38072d", "jpg")] },
      { titulo: "Álbum 12", totalOriginal: 8, slides: [wix("ed7911c975b0456bad77e3f8773caab1", "png"), wix("6c1541d15a4f4d90869d3e73a9191358", "jpg"), wix("2463257f437f42ac8694e8b01f60e79c", "jpg")] },
      { titulo: "Álbum 13", totalOriginal: 20, slides: [wix("8bced08015d04e14ae21c03ed93371bb", "png"), wix("0f35fd3cdc03491ca361a34d0307209e", "jpg"), wix("fd0ffd234b7342a79d0433cb60e7be99", "png")] },
    ],
  },

  linguas: {
    titulo: "Línguas",
    etiqueta: "Copa · Língua Laklãnõ (Família Jê Meridional)",
    resumo: "Estudos gramaticais, traduções, escritas indígenas e registros audiovisuais dedicados à vitalidade e ao ensino da língua Laklãnõ.",
    fonteUrl: `${PORTAL_EXTERNO}/l%C3%ADnguas`,
    tags: ["Língua Laklãnõ", "Família Jê Meridional", "Gramática", "Morfossintaxe", "Tradução indígena", "Escritas"],
    embedsYoutube: [
      { id: "Zgxz7S5lpMM", titulo: "Hino Nacional e registros na língua Laklãnõ" },
    ],
    itensLista: [
      { titulo: "Descrição gramatical da língua Laklãnõ", tipo: "Estudo linguístico", descricao: "Classes de palavras, sintaxe, morfossintaxe, alinhamento, aspecto e modalidade da família Jê Meridional." },
      { titulo: "Escritas, suportes e pesquisadores indígenas", tipo: "Pesquisa histórica", descricao: "Trajetória dos registros escritos da língua Laklãnõ e protagonismo de pesquisadoras e pesquisadores da Terra Indígena." },
      { titulo: "Saudação de boas vindas: Mẽ a ka mũ te u tẽ", tipo: "Vocabulário vivo", descricao: "Expressão de acolhimento utilizada na abertura do Portal de Saberes." },
    ],
  },

  mapa: {
    titulo: "Mapa",
    etiqueta: "Copa · Terra Indígena Laklãnõ",
    resumo: "Localizada no Alto Vale do Itajaí (SC), entre José Boiteux, Vitor Meireles, Itaiópolis e Doutor Pedrinho, a Terra Indígena Laklãnõ reúne dez aldeias onde vivem os povos Laklãnõ, Guarani e Kaingang.",
    fonteUrl: `${PORTAL_EXTERNO}/mapa`,
    tags: ["Alto Vale do Itajaí", "10 Aldeias", "Laklãnõ", "Guarani", "Kaingang", "Santa Catarina"],
    mapaImagem: "https://static.wixstatic.com/media/380868_2bca86f43fcd4594bc01ca6cb1cb080e~mv2.png/v1/fill/w_1200,h_872,al_c,q_90/AUSDHUAHSDHUAS3.png",
    aldeias: [
      "Aldeia Takaty", "Aldeia Bugio", "Aldeia Sede", "Aldeia Pavão", "Aldeia Kóplág",
      "Aldeia Toldo", "Aldeia Coqueiro", "Aldeia Figueira", "Aldeia Palmeira", "Aldeia Plipatól",
    ],
  },

  sons: {
    titulo: "Sons",
    etiqueta: "Copa · Cantos, Vozes e Paisagens Sonoras",
    resumo: "Cinco registros sonoros e audiovisuais originais do acervo de Sons do Portal de Saberes Laklãnõ, incorporados diretamente nesta página.",
    fonteUrl: `${PORTAL_EXTERNO}/sons`,
    tags: ["Cantos tradicionais", "Narrativas orais", "Anciões", "Podcasts", "Paisagem sonora"],
    embedsYoutube: [
      { id: "KeQSEyAEfTg", titulo: "Acervo de Sons Laklãnõ · Faixa 01" },
      { id: "4bcIXfIylnw", titulo: "Acervo de Sons Laklãnõ · Faixa 02" },
      { id: "tLy6DyK4Urc", titulo: "Acervo de Sons Laklãnõ · Faixa 03" },
      { id: "wS2yKqgflZA", titulo: "Acervo de Sons Laklãnõ · Faixa 04" },
      { id: "Pabqclzh-q4", titulo: "Acervo de Sons Laklãnõ · Faixa 05" },
    ],
  },

  "quem-somos": {
    titulo: "Quem somos",
    etiqueta: "Mẽ a ka mũ te u tẽ · Boas vindas",
    resumo: "O Portal de Saberes compartilha registros e materiais sobre a história, identidade, cultura e produção científica do povo Laklãnõ Xokleng da Terra Indígena Laklãnõ.",
    fonteUrl: `${PORTAL_EXTERNO}/quem-somos`,
    paragrafos: [
      "A Terra Indígena Laklãnõ é composta por três povos indígenas: os Guarani, os Kaingang e os Laklãnõ, este último conhecido como Xokleng. Ela é dividida em dez aldeias: Aldeia Takaty, Aldeia Bugio, Aldeia Sede, Aldeia Pavão, Aldeia Kóplág, Aldeia Toldo, Aldeia Coqueiro, Aldeia Figueira, Aldeia Palmeira e Aldeia Plipatól. Cada aldeia possui um cacique eleito pelo povo e seu modo de organização interna, além do cacique presidente que representa a terra indígena nas questões externas.",
      "No passado, o povo Laklãnõ não usava sobrenome e se autorreconhecia pelas quatro marcas familiares: Vãnh mẽ vin, Vãnh mẽ topagke, Vãnh mẽ kunhken e Vãnh mẽ kalem. Depois do contato, passaram a adotar sobrenomes como Kouvi, Kamlem e Ingaclã para emissão de documentos, sendo fundamental que as crianças conheçam a qual grupo familiar pertencem.",
      "O portal apresenta patrimônio oral, artístico, cultural e produção científica do povo Laklãnõ Xokleng, com curadoria de Jucelino de Almeida Filho e Walderes Coctá Priprá e participação de todas as aldeias da TI Laklãnõ, no Alto Vale do Itajaí, Santa Catarina.",
    ],
    curadores: [
      {
        nome: "Jucelino de Almeida Filho (Juce Filho)",
        bio: "Estudante indígena de Jornalismo na UFSC, proponente e curador do Portal de Saberes. Ativista das causas indígenas, comunicador, fotógrafo e realizador em documentários como U TÕ DÉN TXI KABEL e VÃNH GÕ TÕ LAKLÃNÕ.",
      },
      {
        nome: "Walderes Coctá Priprá",
        bio: "Professora, licenciada em Letras e na Licenciatura Intercultural Indígena do Sul da Mata Atlântica (UFSC), Mestre em História (Prêmio de Excelência em Mestrado SAB 2021) e doutoranda em Arqueologia na USP. Primeira indígena no Sul do Brasil formada em Arqueologia.",
      },
    ],
    fichaTecnica: [
      ["Curadoria", "Jucelino de Almeida Filho e Walderes Coctá Priprá"],
      ["Pesquisa e curadoria adjunta", "Barbara Pettres, Caroline Marins e Gabi Bresola"],
      ["Produção", "Caroline Marins (Calêndula Filmes) e Gabi Bresola (Ombu Produção)"],
      ["Assistência de produção", "Luana Marins Caramori"],
      ["Coleta de materiais", "Barbara Pettres, Caroline Marins, Flávia Person, Gabi Bresola, Hans Denis, Jucelino de Almeida Filho e Walderes Coctá Priprá"],
      ["Preparação de arquivos", "Gabi Bresola, Leila Pessoa e Luana Marins Caramori"],
      ["Arquivos de vídeo", "Ismael Godoy"],
      ["Comunicação e revisão", "Barbara Marins Pettres"],
      ["Realização", "Prêmio Elisabete Anderle de Apoio à Cultura, Fundação Catarinense de Cultura e Governo do Estado de Santa Catarina"],
    ],
  },

  noticias: {
    titulo: "Notícias",
    etiqueta: "Portal de Notícias · Território Vivo",
    resumo: "Atualizações, notas públicas, cinema indígena e mobilizações em defesa da Terra Indígena Laklãnõ e dos direitos originários.",
    fonteUrl: `${PORTAL_EXTERNO}/noticias`,
    artigos: [
      {
        titulo: "Fechamento da Barragem Norte coloca em risco mais de 3 mil vidas indígenas na T.I. Laklãnõ",
        data: "8 de out. de 2023 · 3 min de leitura",
        resumo: "Relato sobre os impactos diretos na Terra Indígena Laklãnõ, entre José Boiteux, Vitor Meireles, Itaiópolis e Doutor Pedrinho.",
        imagem: "https://static.wixstatic.com/media/380868_1478cf95907545c5a7020fccc4794baff000.jpg/v1/fill/w_640,h_420,fp_0.50_0.50,q_90/380868_1478cf95907545c5a7020fccc4794baff000.webp",
        url: `${PORTAL_EXTERNO}/post/fechamento-da-barragem-norte-coloca-em-risco-mais-de-3-mil-vidas-ind%C3%ADgenas-na-t-i-lakl%C3%A3n%C3%B5`,
      },
      {
        titulo: "O povo Laklãnõ Xokleng e o cinema como ferramenta de luta",
        data: "17 de jul. de 2023 · 5 min de leitura",
        resumo: "Na última década, cresceu o protagonismo dos povos indígenas brasileiros no audiovisual como instrumento de memória e resistência.",
        imagem: "https://static.wixstatic.com/media/380868_0b00cb4193664c0d97b2a1d97bcd68b1~mv2.jpg/v1/fill/w_640,h_420,fp_0.50_0.50,q_90/380868_0b00cb4193664c0d97b2a1d97bcd68b1~mv2.webp",
        url: `${PORTAL_EXTERNO}/post/o-povo-lakl%C3%A3n%C3%B5-xokleng-e-o-cinema-como-ferramenta-de-luta`,
      },
      {
        titulo: "PL 490 aprovado na Câmara. E agora?",
        data: "2 de jun. de 2023 · 2 min de leitura",
        resumo: "Análise sobre a votação do Projeto de Lei 490 na Câmara dos Deputados e os próximos passos da mobilização indígena.",
        imagem: "https://static.wixstatic.com/media/380868_8c2f3ac289b646c882b5e388dab5b6bb~mv2.jpg/v1/fill/w_640,h_420,fp_0.50_0.50,q_90/380868_8c2f3ac289b646c882b5e388dab5b6bb~mv2.webp",
        url: `${PORTAL_EXTERNO}/post/pl-490-aprovado-na-c%C3%A2mara-e-agora`,
      },
      {
        titulo: "MARCO TEMPORAL NÃO",
        data: "17 de mai. de 2023 · 3 min de leitura",
        resumo: "Entenda o julgamento da tese do Marco Temporal no Supremo Tribunal Federal e por que ela ameaça os direitos originários.",
        imagem: "https://static.wixstatic.com/media/380868_79031fdade2d4ed6b278bd1cf629b9e1~mv2.jpg/v1/fill/w_640,h_420,fp_0.50_0.50,q_90/380868_79031fdade2d4ed6b278bd1cf629b9e1~mv2.webp",
        url: `${PORTAL_EXTERNO}/post/marco-temporal-n%C3%A3o`,
      },
    ],
  },
};
