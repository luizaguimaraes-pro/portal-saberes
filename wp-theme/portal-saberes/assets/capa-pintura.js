/* Dados vindos do servidor (HomeViewModel::dadosDaCena), num bloco JSON da página */
const DADOS = JSON.parse(document.getElementById("dados-cena").textContent);
const ASSETS = DADOS.assets;
const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)");

const HOME = DADOS.home;
const urlAbs = (h) => /^(https?:)?\/\/|^\/|^#/.test(h) ? h : HOME + h;
const pad2 = (n) => String(n).padStart(2, "0");
const escHtml = (t) => String(t).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
const SETA = '<svg aria-hidden="true"><use href="#i-seta" /></svg>';
/* Mesma fonte dos cards renderizados no servidor (HomeRepository::areas) */
const SABERES = DADOS.saberes;

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
/* Tolerante: o editor pode apagar uma área no painel */
const porSlug = (slug) => SABERES.find((s) => s.slug === slug) || { foto: "", titulo: "", texto: "", rotulo: "" };


/* ==================== ANIMAÇÃO CONTÍNUA + CÂMERA VIEWBOX 4K SEM PERDA DE NITIDEZ ==================== */
const palco = $("#palco-aquarela");
const cenaSvg = $("#cena-svg");
const animalGrupo = $("#animal-andante");
const animalDir = $("#animal-direcao");
const quadrosAnimal = [$("#animal-q1"), $("#animal-q2"), $("#animal-q3"), $("#animal-q4")];
const porcoGrupo = $("#porco-cenario");
const quadrosPorco = [$("#porco-q1"), $("#porco-q2")];
const bandoEl = $("#bando-passaros");

const estadoAnimal = {
  x: 120,
  dir: 1,
  vel: 0.036,
  quadroIdx: 0,
  acumQuadro: 0,
  pausado: false,
  pausaAte: 0,
};

let porcoHover = false;
porcoGrupo.addEventListener("pointerenter", () => { porcoHover = true; });
porcoGrupo.addEventListener("pointerleave", () => { porcoHover = false; });

// Câmera SVG nativa (interpola viewBox para re-renderizar vetores e aquarela 4K com nitidez total no zoom!)
const cam = {
  x: 0, y: 0, w: 1600, h: 900,
  deX: 0, deY: 0, deW: 1600, deH: 900,
  paraX: 0, paraY: 0, paraW: 1600, paraH: 900,
  t0: 0, dur: 680, animando: false,
};

const easeOutForte = (t) => 1 - Math.pow(1 - t, 3.4);

function definirAlvoCamera(cx, cy, escala, dur = 680) {
  const nw = 1600 / escala;
  const nh = 900 / escala;
  const nx = Math.max(0, Math.min(1600 - nw, cx - nw / 2));
  const ny = Math.max(0, Math.min(900 - nh, cy - nh / 2));
  cam.deX = cam.x; cam.deY = cam.y; cam.deW = cam.w; cam.deH = cam.h;
  cam.paraX = nx; cam.paraY = ny; cam.paraW = nw; cam.paraH = nh;
  cam.t0 = performance.now();
  cam.dur = dur;
  cam.animando = true;
}

// Pássaros desenhados à mão voando e batendo asas no céu
const aves = [
  { x: 180, y: 122, vel: 0.032, escala: 1.0, fase: 0 },
  { x: 680, y: 92, vel: 0.025, escala: 0.82, fase: 2.1 },
  { x: 1120, y: 158, vel: 0.029, escala: 0.9, fase: 4.2 },
].map((a) => {
  const p = document.createElementNS("http://www.w3.org/2000/svg", "path");
  bandoEl.appendChild(p);
  return { ...a, el: p };
});

animalGrupo.addEventListener("pointerenter", () => { estadoAnimal.pausado = true; });
animalGrupo.addEventListener("pointerleave", () => { estadoAnimal.pausado = false; });
animalGrupo.addEventListener("focus", () => { estadoAnimal.pausado = true; });
animalGrupo.addEventListener("blur", () => { estadoAnimal.pausado = false; });

let zoomAtivo = null;
let timerPainel = 0;
let tAnterior = performance.now();

function trocarQuadro(lista, idxAtivo) {
  for (let i = 0; i < lista.length; i++) {
    lista[i].classList.toggle("ativo", i === idxAtivo);
  }
}

// Cena vertical (tablet em pé e celular): mesma media query do CSS
const CARROSSEL_ESTREITO = matchMedia("(max-width: 480px)");
const MODO_VERTICAL = matchMedia("(max-width: 767px), (max-width: 1024px) and (orientation: portrait)");

function animarCena(agora) {
  // Cena horizontal oculta: não gasta bateria animando o que ninguém vê
  if (MODO_VERTICAL.matches) { tAnterior = agora; setTimeout(() => requestAnimationFrame(animarCena), 400); return; }
  const dt = Math.min(64, agora - tAnterior);
  tAnterior = agora;

  // 1. Interpolação suave de câmera no viewBox (nitidez 4K nativa em qualquer zoom!)
  if (cam.animando) {
    const u = Math.min(1, (agora - cam.t0) / cam.dur);
    const k = easeOutForte(u);
    cam.x = cam.deX + (cam.paraX - cam.deX) * k;
    cam.y = cam.deY + (cam.paraY - cam.deY) * k;
    cam.w = cam.deW + (cam.paraW - cam.deW) * k;
    cam.h = cam.deH + (cam.paraH - cam.deH) * k;
    cenaSvg.setAttribute("viewBox", `${cam.x.toFixed(2)} ${cam.y.toFixed(2)} ${cam.w.toFixed(2)} ${cam.h.toFixed(2)}`);
    if (u >= 1) cam.animando = false;
  }

  // 2. Pássaros voando continuamente (mesmo durante o zoom, igual ao vídeo f_15!)
  for (const ave of aves) {
    ave.x += ave.vel * dt;
    if (ave.x > 1680) {
      ave.x = -80;
      ave.y = 80 + Math.random() * 110;
    }
    const batida = Math.sin(agora * 0.009 + ave.fase);
    const asaY = -8 * batida;
    const yVoo = ave.y + Math.sin(agora * 0.002 + ave.fase) * 5;
    const s = ave.escala;
    ave.el.setAttribute(
      "d",
      `M${(ave.x - 16 * s).toFixed(1)} ${(yVoo + asaY * s).toFixed(1)} Q${(ave.x - 7 * s).toFixed(1)} ${(yVoo - 7 * s).toFixed(1)} ${ave.x.toFixed(1)} ${yVoo.toFixed(1)} Q${(ave.x + 7 * s).toFixed(1)} ${(yVoo - 7 * s).toFixed(1)} ${(ave.x + 16 * s).toFixed(1)} ${(yVoo + asaY * s).toFixed(1)}`
    );
  }

  // 3. Animação viva do porquinho em aquarela (sorri/mexe orelha a cada ~3.5s ou no hover)
  const porcoFeliz = porcoHover || (agora % 4200 > 2900);
  trocarQuadro(quadrosPorco, porcoFeliz ? 1 : 0);

  // 4. Caminhada em 4 quadros reais pintados em aquarela do bicho amarelo
  if (!zoomAtivo) {
    const emPausaNatural = agora < estadoAnimal.pausaAte;
    if (!estadoAnimal.pausado && !emPausaNatural) {
      estadoAnimal.x += estadoAnimal.dir * estadoAnimal.vel * dt;
      estadoAnimal.acumQuadro += dt;
      if (estadoAnimal.acumQuadro >= 165) {
        estadoAnimal.acumQuadro = 0;
        estadoAnimal.quadroIdx = (estadoAnimal.quadroIdx + 1) % 4;
        trocarQuadro(quadrosAnimal, estadoAnimal.quadroIdx);
      }

      if (estadoAnimal.x > 650) {
        estadoAnimal.x = 650;
        estadoAnimal.dir = -1;
        estadoAnimal.pausaAte = agora + 1400;
        trocarQuadro(quadrosAnimal, 0);
      } else if (estadoAnimal.x < 135) {
        estadoAnimal.x = 135;
        estadoAnimal.dir = 1;
        estadoAnimal.pausaAte = agora + 1200;
        trocarQuadro(quadrosAnimal, 0);
      }
    } else {
      trocarQuadro(quadrosAnimal, 0);
    }

    const ySolo = 808 + Math.sin(estadoAnimal.x * 0.014) * 4;
    animalGrupo.setAttribute("transform", `translate(${estadoAnimal.x.toFixed(1)} ${ySolo.toFixed(1)})`);
    animalDir.setAttribute("transform", `scale(${estadoAnimal.dir} 1)`);
  }

  requestAnimationFrame(animarCena);
}
requestAnimationFrame(animarCena);

/* ==================== CENA VERTICAL: rótulos, raízes e paralaxe ==================== */
(() => {
  const cenaV = document.getElementById("cena-vertical");
  if (!cenaV) return;
  const movimento = !matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (movimento && "IntersectionObserver" in window) {
    cenaV.classList.add("v-anima");
    const io = new IntersectionObserver((itens) => {
      for (const it of itens) if (it.isIntersecting) { it.target.classList.add("visivel"); io.unobserve(it.target); }
    }, { rootMargin: "0px 0px -12% 0px" });
    cenaV.querySelectorAll(".v-ponto, .v-raizes").forEach((el) => io.observe(el));
  }
  if (!movimento) return;
  const camadas = [...cenaV.querySelectorAll(".v-paralaxe")];
  let visivel = false, pendente = false;
  const aplicar = () => {
    pendente = false;
    if (!visivel || !MODO_VERTICAL.matches) return;
    const r = cenaV.getBoundingClientRect();
    const unidades = Math.max(0, -r.top) * (720 / r.width); // px de rolagem → unidades do viewBox
    for (const c of camadas) c.style.transform = `translateY(${(unidades * Number(c.dataset.fator)).toFixed(1)}px)`;
  };
  new IntersectionObserver(([it]) => { visivel = it.isIntersecting; }).observe(cenaV);
  addEventListener("scroll", () => { if (!pendente) { pendente = true; requestAnimationFrame(aplicar); } }, { passive: true });
})();

/* ==================== HOVER SINCRONIZADO ENTRE MENU E PINTURA ==================== */
for (const btn of $$("[data-foco]")) {
  const alvo = $(`.ponto-cena[data-ponto="${btn.dataset.foco}"]`);
  if (!alvo) continue;
  btn.addEventListener("pointerenter", () => alvo.classList.add("destacado"));
  btn.addEventListener("pointerleave", () => alvo.classList.remove("destacado"));
  btn.addEventListener("focus", () => alvo.classList.add("destacado"));
  btn.addEventListener("blur", () => alvo.classList.remove("destacado"));
}

/* ==================== RETRATOS COMPLETOS DOS ANCIÕES (FIÉIS AO FRAME 00:26, SEM CABELO CORTADO) ==================== */
const RETRATO_FEMININO = `<svg viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">
  <!-- Cabelo longo completo repartido ao meio com fios grisalhos -->
  <path d="M80 22 C46 22 33 46 33 78 C33 102 31 120 27 135 C37 137 45 135 52 131 L108 131 C115 135 123 137 133 135 C129 120 127 102 127 78 C127 46 114 22 80 22 Z" fill="#2A2826" stroke="#1E1C1A" stroke-width="2.6" stroke-linejoin="round"/>
  <!-- Fios brancos/grisalhos da sabedoria acompanhando a risca do cabelo -->
  <path d="M77 25 C58 29 44 43 39 66 M74 31 C56 38 46 50 42 68 M83 25 C102 29 116 43 121 66 M86 31 C104 38 114 50 118 68 M37 98 C36 112 34 123 32 132 M123 98 C124 112 126 123 128 132" stroke="#E8E6E1" stroke-width="2" stroke-linecap="round"/>
  <!-- Pescoço, ombros e colar de contas -->
  <path d="M40 142 C46 131 58 127 80 127 C102 127 114 131 120 142" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.6" stroke-linecap="round"/>
  <path d="M67 112 V128 C67 133 93 133 93 128 V112" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.4"/>
  <g fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2">
    <circle cx="62" cy="131" r="2.6"/><circle cx="68" cy="134" r="2.6"/><circle cx="74" cy="136" r="2.6"/>
    <circle cx="80" cy="136.5" r="2.6"/><circle cx="86" cy="136" r="2.6"/><circle cx="92" cy="134" r="2.6"/><circle cx="98" cy="131" r="2.6"/>
  </g>
  <!-- Orelhas e brincos de pena -->
  <path d="M46 74 C40 74 39 88 46 90" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.4"/>
  <path d="M114 74 C120 74 121 88 114 90" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.4"/>
  <path d="M43 92 C39 102 39 114 43 121 C47 114 47 102 43 92 Z" fill="#E8E6E1" stroke="#1E1C1A" stroke-width="2"/>
  <line x1="43" y1="93" x2="43" y2="119" stroke="#1E1C1A" stroke-width="1.5"/>
  <path d="M117 92 C113 102 113 114 117 121 C121 114 121 102 117 92 Z" fill="#E8E6E1" stroke="#1E1C1A" stroke-width="2"/>
  <line x1="117" y1="93" x2="117" y2="119" stroke="#1E1C1A" stroke-width="1.5"/>
  <!-- Rosto -->
  <path d="M46 66 C46 46 62 40 80 40 C98 40 114 46 114 66 V84 C114 104 97 118 80 118 C63 118 46 104 46 84 Z" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.6"/>
  <!-- Franja repartida natural sobre a testa -->
  <path d="M46 66 C53 50 68 42 79 37 C91 42 107 50 114 66 C109 53 94 43 80 39 C66 43 51 53 46 66 Z" fill="#2A2826" stroke="#1E1C1A" stroke-width="2"/>
  <!-- Linhas de expressão na testa, sobrancelhas e olhos -->
  <path d="M66 51 Q80 48 94 51 M69 55 Q80 53 91 55" stroke="#1E1C1A" stroke-width="1.6" stroke-linecap="round"/>
  <path d="M56 64 Q64 60 72 63 M88 63 Q96 60 104 64" stroke="#1E1C1A" stroke-width="2.4" stroke-linecap="round"/>
  <circle cx="64" cy="72" r="3.2" fill="#1E1C1A"/><circle cx="96" cy="72" r="3.2" fill="#1E1C1A"/>
  <path d="M58 77 Q64 80 70 77 M90 77 Q96 80 102 77" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M54 71 L51 69 M54 74 L51 75 M106 71 L109 69 M106 74 L109 75" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
  <!-- Nariz, linhas do sorriso e boca -->
  <path d="M80 68 L77 84 Q80 87 84 84" stroke="#1E1C1A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M67 88 Q63 95 65 101 M93 88 Q97 95 95 101" stroke="#1E1C1A" stroke-width="1.7" stroke-linecap="round"/>
  <path d="M70 97 Q80 102 90 97" stroke="#1E1C1A" stroke-width="2.3" stroke-linecap="round"/>
  <path d="M76 103 Q80 105 84 103" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
  <!-- Pintura facial tradicional monocromática nas bochechas e queixo -->
  <path d="M48 81 L56 86 L48 91 M52 81 L60 86 L52 91" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M112 81 L104 86 L112 91 M108 81 L100 86 L108 91" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M75 110 V117 M80 110 V118 M85 110 V117" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round"/>
</svg>`;

const RETRATO_MASCULINO = `<svg viewBox="0 0 160 160" fill="none" xmlns="http://www.w3.org/2000/svg">
  <!-- Cabelo na altura dos ombros atrás das orelhas + topo completo -->
  <path d="M80 22 C49 22 39 40 39 64 L34 126 C42 128 50 127 56 124 L104 124 C110 127 118 128 126 126 L121 64 C121 40 111 22 80 22 Z" fill="#242220" stroke="#1E1C1A" stroke-width="2.6" stroke-linejoin="round"/>
  <line x1="80" y1="23" x2="80" y2="38" stroke="#E8E6E1" stroke-width="2"/>
  <path d="M41 96 L39 123 M46 100 L45 124 M119 96 L121 123 M114 100 L115 124" stroke="#E8E6E1" stroke-width="1.9" stroke-linecap="round"/>
  <!-- Orelhas com adorno circular -->
  <path d="M44 70 C36 70 36 89 44 91" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.5"/>
  <path d="M116 70 C124 70 124 89 116 91" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.5"/>
  <circle cx="42" cy="91" r="3.2" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2"/>
  <circle cx="118" cy="91" r="3.2" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2"/>
  <!-- Rosto do ancião -->
  <path d="M44 60 C44 45 60 40 80 40 C100 40 116 45 116 60 V86 C116 108 99 123 80 123 C61 123 44 108 44 86 Z" fill="#F4F2EE" stroke="#1E1C1A" stroke-width="2.6"/>
  <!-- Faixa tradicional na testa -->
  <path d="M42 48 C56 41 104 41 118 48 L119 39 C104 33 56 33 41 39 Z" fill="#ECEAE4" stroke="#1E1C1A" stroke-width="2.5" stroke-linejoin="round"/>
  <!-- Rugas de sabedoria, sobrancelhas e olhos -->
  <path d="M62 53 Q80 49 98 53 M66 57 Q80 54 94 57" stroke="#1E1C1A" stroke-width="1.7" stroke-linecap="round"/>
  <path d="M54 64 Q63 60 72 64 M88 64 Q97 60 106 64" stroke="#1E1C1A" stroke-width="2.6" stroke-linecap="round"/>
  <circle cx="64" cy="72" r="3.2" fill="#1E1C1A"/><circle cx="96" cy="72" r="3.2" fill="#1E1C1A"/>
  <path d="M57 77 Q64 81 71 77 M89 77 Q96 81 103 77" stroke="#1E1C1A" stroke-width="1.6" stroke-linecap="round"/>
  <path d="M53 71 L49 69 M53 74 L49 76 M107 71 L111 69 M107 74 L111 76" stroke="#1E1C1A" stroke-width="1.5" stroke-linecap="round"/>
  <!-- Nariz largo, sulcos do rosto, sorriso e queixo -->
  <path d="M77 68 L74 84 C74 88 86 88 86 84 L83 68" stroke="#1E1C1A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M64 87 C58 94 58 103 62 109 M96 87 C102 94 102 103 98 109" stroke="#1E1C1A" stroke-width="1.9" stroke-linecap="round"/>
  <path d="M67 99 Q80 105 93 99" stroke="#1E1C1A" stroke-width="2.4" stroke-linecap="round"/>
  <path d="M73 106 Q80 109 87 106 M73 115 Q80 119 87 115" stroke="#1E1C1A" stroke-width="1.7" stroke-linecap="round"/>
  <!-- Pintura facial tradicional monocromática nas bochechas -->
  <path d="M46 82 L54 87 L46 92 M50 82 L58 87 L50 92" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M114 82 L106 87 L114 92 M110 82 L102 87 L110 92" stroke="#1E1C1A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
</svg>`;

/* ==================== CONFIGURAÇÃO DOS PAINEIS FIEL AO VÍDEO ==================== */
/* Conteúdo editável em "Painéis da pintura" (PainelRepository); aqui fica só a câmera de cada ponto */
const CAMERA = {
  anciaos: { x: 1090, y: 272, s: 2.38 },
  comida: { x: 960, y: 465, s: 2.3 },
  cantigas: { x: 1080, y: 690, s: 2.35 },
  ervas: { x: 1380, y: 545, s: 2.35 },
  lutas: { x: 1208, y: 290, s: 2.25 },
  publico: { x: 681, y: 403, s: 2.3 },
};
// Links do povo (config/portal.php + Configurações → Povo deste site). Sem link = sem botão.
const SESSAO = DADOS.sessao;
// Envio e pedido agora são telas do próprio portal (validadas e examinadas), não formulários externos
const LINKS = DADOS.links;
const botaoLink = (tipo, classe, texto) => LINKS[tipo]
  ? `<a class="${classe}" href="${escHtml(LINKS[tipo])}">${escHtml(texto)}</a>`
  : "";
const CONTEUDO_PAINEIS = DADOS.paineis;
const PAINEIS = Object.fromEntries(
  Object.entries(CONTEUDO_PAINEIS)
    .filter(([chave]) => CAMERA[chave])
    .map(([chave, p]) => [chave, { ...p, foco: CAMERA[chave] }])
);

const zoomInterno = $("#zoom-interno");

function marcarPontoAtivo(chave) {
  for (const el of $$(".ponto-cena")) {
    el.classList.toggle("ativo", el.dataset.ponto === chave);
  }
}

function focarCamera(x, y, s) {
  clearTimeout(timerPainel);
  palco.classList.remove("painel-visivel");
  definirAlvoCamera(x, y, s, 660);
  timerPainel = setTimeout(() => {
    if (zoomAtivo) palco.classList.add("painel-visivel");
  }, 320);
}

function fecharZoom() {
  clearTimeout(timerPainel);
  zoomAtivo = null;
  marcarPontoAtivo(null);
  document.body.classList.remove("em-zoom-ativo");
  palco.classList.remove("painel-visivel");
  palco.classList.remove("em-zoom");
  definirAlvoCamera(800, 450, 1, 600);
}

function abrirPainel(chave) {
  if (document.activeElement && document.activeElement !== document.body) {
    document.activeElement.blur?.();
  }
  document.dispatchEvent(new Event("ps:fechar-menu"));
  if (scrollY > 80 && !MODO_VERTICAL.matches) window.scrollTo({ top: 0, behavior: "smooth" });
  zoomAtivo = chave;
  marcarPontoAtivo(chave);
  document.body.classList.add("em-zoom-ativo");
  palco.classList.add("em-zoom");

  // 1. Painel Memórias / Saberes (idêntico ao frame 00:15 do vídeo!)
  if (chave === "memorias") {
    const camX = Math.max(320, Math.min(900, estadoAnimal.x + 230));
    focarCamera(camX, 742, 2.05);
    zoomInterno.innerHTML = `
      <div class="painel-memorias">
        <div class="memorias-cabeca">
          <h2>Memórias/Saberes</h2>
          <button type="button" class="btn-voltar" data-voltar><svg aria-hidden="true"><use href="#i-seta" /></svg>Voltar</button>
        </div>
        <div class="memorias-centro">
          <div class="memorias-opcoes">
            <a class="opcao-midia" href="${escHtml(HOME)}saberes/audiovisual/">
              <svg viewBox="0 0 64 76" fill="none" stroke="#181613" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M8 6 H42 L56 20 V70 H8 Z" fill="#FFFFFF"/>
                <path d="M42 6 V20 H56"/>
                <polygon points="23,29 23,48 40,38.5" fill="#F5D35A"/>
                <line x1="16" y1="58" x2="48" y2="58"/>
                <circle cx="24" cy="58" r="2.2" fill="#181613"/>
              </svg>
              <span>VÍDEOS</span>
            </a>
            <a class="opcao-midia" href="${escHtml(HOME)}saberes/biblioteca/">
              <svg viewBox="0 0 64 76" fill="none" stroke="#181613" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M8 6 H42 L56 20 V70 H8 Z" fill="#FFFFFF"/>
                <path d="M42 6 V20 H56"/>
                <line x1="17" y1="30" x2="46" y2="30"/>
                <line x1="17" y1="39" x2="46" y2="39"/>
                <line x1="17" y1="48" x2="46" y2="48"/>
                <line x1="17" y1="57" x2="36" y2="57"/>
              </svg>
              <span>TEXTOS</span>
            </a>
            <a class="opcao-midia" href="${escHtml(HOME)}saberes/fotografias/">
              <svg viewBox="0 0 64 76" fill="none" stroke="#181613" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M8 6 H42 L56 20 V70 H8 Z" fill="#FFFFFF"/>
                <path d="M42 6 V20 H56"/>
                <circle cx="40" cy="33" r="4.5" fill="#F5D35A"/>
                <polygon points="15,58 27,42 36,53 43,46 50,58" fill="#B8D49C"/>
              </svg>
              <span>FOTOS</span>
            </a>
          </div>
          <div class="barra-busca">
            <label class="sr-only" for="campo-busca-mem">Buscar nas memórias</label>
            <input id="campo-busca-mem" type="search" placeholder="Buscar nas memórias..." autocomplete="off">
            <svg class="icone-lupa" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
              <circle cx="10.5" cy="10.5" r="6.5"/><line x1="15.5" y1="15.5" x2="21" y2="21"/>
            </svg>
          </div>
          <div class="resultados-memorias" id="resultados-memorias"></div>
        </div>
      </div>`;
    const inp = $("#campo-busca-mem", zoomInterno);
    const cont = $("#resultados-memorias", zoomInterno);
    inp.addEventListener("input", (e) => {
      const t = (e.target.value || "").trim().toLowerCase();
      if (!t) { cont.innerHTML = ""; return; }
      const filtrados = SABERES.filter((s) => (s.titulo + " " + s.texto + " " + s.rotulo).toLowerCase().includes(t));
      cont.innerHTML = filtrados.length
        ? filtrados.map((s) => `<a class="pilula-resultado" href="${s.caminho}">${s.titulo} →</a>`).join("")
        : `<span class="pilula-resultado">Nenhum resultado para "${escHtml(e.target.value)}"</span>`;
    });
    return;
  }

  // 2. Painel Área da Comunidade (botão Entrar / Porquinho rosa)
  if (chave === "comunidade") {
    focarCamera(868, 760, 2.3);
    zoomInterno.innerHTML = `
      <div class="painel-editorial">
        <div class="editorial-esq">
          <h2>Área da<br>comunidade</h2>
          <button type="button" class="btn-voltar" data-voltar><svg aria-hidden="true"><use href="#i-seta" /></svg>Voltar</button>
        </div>
        <div class="editorial-dir">
          <h3>Acesso e envio colaborativo de materiais</h3>
          <p class="editorial-texto">Memórias, saberes e registros de família alimentados pela oficina de digitalização. Envie novos materiais da cultura indígena de Santa Catarina ou solicite acesso autorizado pela comunidade a arquivos em alta resolução.</p>
          <p class="editorial-texto">${SESSAO.logado
            ? `Você entrou como <strong>${escHtml(SESSAO.nome)}</strong>.`
            : "Para ver os materiais guardados pela comunidade, entre com a conta dada pela curadoria."}</p>
          <div class="acoes-painel">
            ${SESSAO.logado
              ? `<a class="btn-acao-secundaria" href="${escHtml(SESSAO.urlSair)}">${escHtml(SESSAO.rotuloSair)}</a>`
              : `<a class="btn-acao-primaria" href="${escHtml(SESSAO.urlEntrar)}">${escHtml(SESSAO.rotuloEntrar)} →</a>`}
            ${botaoLink("envio", SESSAO.logado ? "btn-acao-primaria" : "btn-acao-secundaria", "Enviar material ao acervo →")}
            ${botaoLink("solicitacao", "btn-acao-secundaria", "Pedir material em alta resolução")}
          </div>
        </div>
      </div>`;
    return;
  }

  // 3. Painel Biografia dos anciões & Seções com Carrossel limpo (idêntico ao frame 00:26!)
  const cfg = PAINEIS[chave];
  if (!cfg) return;
  focarCamera(cfg.foco.x, cfg.foco.y, cfg.foco.s);

  let offset = 0;
  const total = cfg.itens.length;
  zoomInterno.innerHTML = `
    <div class="painel-editorial">
      <div class="editorial-esq">
        <h2>${escHtml(cfg.titulo)}</h2>
        <button type="button" class="btn-voltar" data-voltar><svg aria-hidden="true"><use href="#i-seta" /></svg>Voltar</button>
      </div>
      <div class="editorial-dir">
        <h3>${escHtml(cfg.subtitulo)}</h3>
        <p class="editorial-texto">${escHtml(cfg.texto)}</p>
        <p class="editorial-chamada">${escHtml(cfg.chamada)}</p>
        <div class="carrossel-pessoas">
          <button type="button" class="seta-carrossel" id="carr-ant" aria-label="Anterior">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 19 8 12 15 5"/></svg>
          </button>
          <div class="carrossel-palco" id="palco-carrossel">
            <div class="grade-pessoas" id="grade-carrossel"></div>
          </div>
          <button type="button" class="seta-carrossel" id="carr-prox" aria-label="Próximo">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 19 16 12 9 5"/></svg>
          </button>
        </div>
        <p class="carrossel-pos" aria-live="polite"></p>
      </div>
    </div>`;

  if (!total) {
    zoomInterno.querySelector(".editorial-chamada")?.remove();
    zoomInterno.querySelector(".carrossel-pessoas")?.remove();
  }
  const grade = $("#grade-carrossel", zoomInterno);
  const pos = $(".carrossel-pos", zoomInterno);
  /* Quantos cards cabem por vez: 2 em telas estreitas (nomes legíveis), 3 no resto. Mesma regra do CSS. */
  const porVez = () => (CARROSSEL_ESTREITO.matches ? 2 : 3);
  const setas = zoomInterno.querySelectorAll(".seta-carrossel");
  const cardHtml = (it) => `
    <a class="card-pessoa" href="${escHtml(urlAbs(it.href))}">
      <span class="card-pessoa-quadro">
        ${it.foto ? `<img src="${escHtml(it.foto)}" alt="" loading="lazy" decoding="async">` : (it.retrato === "masculino" ? RETRATO_MASCULINO : RETRATO_FEMININO)}
      </span>
      <span class="card-pessoa-legenda">
        <span class="card-pessoa-num">${pad2(cfg.itens.indexOf(it) + 1)}</span>
        <strong>${escHtml(it.nome)}</strong>
      </span>
      <span class="card-pessoa-ver">Ver ${SETA}</span>
    </a>`;

  let animFila = null;
  const renderRest = () => {
    grade.style.gridTemplateColumns = "";
    grade.style.transform = "";
    const visiveis = [];
    const n = porVez();
    for (let i = 0; i < Math.min(n, total); i++) visiveis.push(cfg.itens[(offset + i) % total]);
    grade.innerHTML = visiveis.map(cardHtml).join("");
    setas.forEach((b) => { b.hidden = total <= n; });
    if (pos) pos.textContent = total > n ? `${pad2(offset + 1)} / ${pad2(total)}` : "";
  };

  const moverFila = (dir) => {
    const prevOffset = offset;
    offset = (offset + dir + total) % total;

    const cols = getComputedStyle(grade).gridTemplateColumns.trim().split(/\s+/).length;
    if (reduzirMovimento.matches || total <= porVez() || cols < 2 || !grade.children.length) {
      renderRest();
      return;
    }

    if (animFila) {
      animFila.cancel();
      animFila = null;
      grade.style.gridTemplateColumns = "";
      grade.style.transform = "";
    }

    const cardW = grade.children[0].getBoundingClientRect().width;
    const gap = parseFloat(getComputedStyle(grade).columnGap || getComputedStyle(grade).gap) || 24;
    const passo = cardW + gap;
    const base = dir > 0 ? prevOffset : offset;
    const fila = [];
    const nFila = porVez() + 1;
    for (let i = 0; i < nFila; i++) fila.push(cfg.itens[(base + i) % total]);

    grade.style.gridTemplateColumns = `repeat(${nFila}, ${cardW}px)`;
    grade.innerHTML = fila.map(cardHtml).join("");

    const de = dir > 0 ? "translate3d(0, 0, 0)" : `translate3d(${-passo}px, 0, 0)`;
    const para = dir > 0 ? `translate3d(${-passo}px, 0, 0)` : "translate3d(0, 0, 0)";
    const anim = grade.animate(
      [{ transform: de }, { transform: para }],
      { duration: 520, easing: "cubic-bezier(0.16, 1, 0.3, 1)", fill: "forwards" }
    );
    animFila = anim;
    anim.finished
      .then(() => {
        if (animFila !== anim) return;
        animFila = null;
        anim.cancel();
        renderRest();
      })
      .catch(() => {});
  };

  renderRest();
  CARROSSEL_ESTREITO.onchange = () => { if (!animFila) renderRest(); };
  $("#carr-ant", zoomInterno).addEventListener("click", (ev) => { ev.currentTarget.blur(); moverFila(-1); });
  $("#carr-prox", zoomInterno).addEventListener("click", (ev) => { ev.currentTarget.blur(); moverFila(1); });
}

/* Eventos globais de clique e teclado (sem deixar retângulo de foco em cliques de mouse/toque) */
document.addEventListener("click", (e) => {
  const btnVoltar = e.target.closest("[data-voltar]");
  if (btnVoltar) { btnVoltar.blur(); fecharZoom(); return; }

  const btnAbrir = e.target.closest("[data-abrir]");
  if (btnAbrir) { btnAbrir.blur(); abrirPainel(btnAbrir.dataset.abrir); return; }

  const ponto = e.target.closest(".ponto-cena");
  if (ponto) { ponto.blur?.(); abrirPainel(ponto.dataset.ponto); return; }

  if (zoomAtivo && e.target.id === "camada-zoom") fecharZoom();
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    if (zoomAtivo) fecharZoom();
  }
  if (zoomAtivo && (e.key === "ArrowLeft" || e.key === "ArrowRight")) {
    const btn = e.key === "ArrowLeft" ? $("#carr-ant", zoomInterno) : $("#carr-prox", zoomInterno);
    if (btn) { e.preventDefault(); btn.click(); }
  }
  if ((e.key === "Enter" || e.key === " ") && document.activeElement?.classList.contains("ponto-cena")) {
    e.preventDefault();
    abrirPainel(document.activeElement.dataset.ponto);
  }
});

/* Seleção na pintura: segundo traço "à mão" ao lado de cada anel */
for (const anel of $$(".ponto-cena .anel-destaque")) {
  if (!anel.hasAttribute("filter")) anel.setAttribute("filter", "url(#traco-nanquim)");
  const caixa = anel.getBBox();
  const cx = caixa.x + caixa.width / 2, cy = caixa.y + caixa.height / 2;
  const eco = anel.cloneNode(false);
  eco.setAttribute("class", "anel-eco");
  eco.setAttribute("fill", "none");
  eco.setAttribute("transform", `${anel.getAttribute("transform") || ""} rotate(7 ${cx} ${cy}) translate(${cx} ${cy}) scale(1.06) translate(${-cx} ${-cy})`.trim());
  anel.after(eco);
}

/* Apresentação: na primeira visita, mostra um a um o que é clicável na pintura
   (essencial no celular, onde não existe hover). Para ao primeiro toque ou tecla. */
const pontosCena = $$(".ponto-cena");
if (pontosCena.length && !reduzirMovimento.matches && !sessionStorage.getItem("ps-tour")) {
  let passoTour = 0, timerTour = null;
  const limpar = () => pontosCena.forEach((p) => p.classList.remove("apresentando"));
  const encerrar = () => { clearTimeout(timerTour); limpar(); sessionStorage.setItem("ps-tour", "1"); };
  const avancar = () => {
    limpar();
    if (passoTour >= pontosCena.length || zoomAtivo) return encerrar();
    pontosCena[passoTour++].classList.add("apresentando");
    timerTour = setTimeout(avancar, 1150);
  };
  timerTour = setTimeout(avancar, 2200);
  for (const ev of ["pointerdown", "keydown", "wheel", "touchstart"]) addEventListener(ev, encerrar, { once: true, passive: true });
}

