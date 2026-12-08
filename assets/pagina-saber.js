import { MENU_LATERAL, PAGINAS, FORM_ENVIAR, FORM_ALTA_RES } from "./portal-dados.js";

const slug = document.body.dataset.slug || "arqueologia";
const base = document.body.dataset.base || "../../";
const assetsBase = document.body.dataset.assets || `${base}assets/`;
const dados = PAGINAS[slug] || PAGINAS.arqueologia;
const params = new URLSearchParams(location.search);
const wpItens = Array.isArray(window.PS_WP_ITENS) ? window.PS_WP_ITENS : [];

const resolveSrc = (src) => (src.startsWith("../../assets/") ? assetsBase + src.slice("../../assets/".length) : src);

document.title = `${dados.titulo} · Saberes Laklãnõ Xokleng`;

const iconeAraucaria = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22V7M12 15c-3 0-6-1.5-7-6M12 15c3 0 6-1.5 7-6M12 11c-2 0-3.5-1-4-4M12 11c2 0 3.5-1 4-4M3 9h4M17 9h4M6 7h4M14 7h4M10 5h4"/></svg>`;

let albunsAtivos = [];

function renderSidebar() {
  const itens = MENU_LATERAL.map((item) => {
    const ativo = item.slug === slug;
    const sub = item.subtopicos
      ? `<div class="sidebar-sub">${item.subtopicos
          .map((s) => `<a href="${base}${s.caminho}" ${ativo && params.get("sub") === s.id ? 'aria-current="page"' : ""}>${s.titulo}</a>`)
          .join("")}</div>`
      : "";
    return `<li><a href="${base}${item.caminho}" ${ativo && !params.get("sub") ? 'aria-current="page"' : ""}><span>${item.titulo}</span></a>${sub}</li>`;
  }).join("");

  return `
    <aside class="sidebar" id="sidebar" aria-label="Menu do portal">
      <div>
        <a class="sidebar-marca" href="${base}">${iconeAraucaria}<span>Saberes Laklãnõ</span></a>
        <p class="sidebar-saudacao" lang="xok">Mẽ a ka mũ te u tẽ</p>
      </div>
      <a class="voltar-arvore" href="${base}">← Voltar para a árvore</a>
      <nav aria-label="Seções do portal"><ul class="sidebar-nav">${itens}</ul></nav>
      <div class="sidebar-rodape">
        <span>Este portal é vivo.</span>
        <a href="${FORM_ENVIAR}" target="_blank" rel="noopener noreferrer">Enviar material ao acervo</a>
        <a href="${dados.fonteUrl}" target="_blank" rel="noopener noreferrer">Ver página original (2020)</a>
      </div>
    </aside>`;
}

function renderAlbuns(albuns) {
  albunsAtivos = albuns.map((al) => ({ ...al, slides: al.slides.map(resolveSrc) }));
  return `<div class="grade-albuns">${albunsAtivos
    .map(
      (al, idx) => `<article class="album-card" data-album="${idx}" data-slide="0">
        <div class="album-palco">
          <button class="album-img-btn" type="button" data-abrir-album="${idx}" aria-label="Abrir mini álbum ${al.titulo}">
            <img src="${al.slides[0]}" alt="${al.titulo}" loading="lazy">
          </button>
          <button class="album-seta ant" type="button" data-dir="-1" aria-label="Foto anterior">‹</button>
          <button class="album-seta prox" type="button" data-dir="1" aria-label="Próxima foto">›</button>
          <span class="album-contador">1 / ${al.slides.length}</span>
        </div>
        <div class="album-info">
          <h3>${al.titulo}</h3>
          <span class="album-total">${al.totalOriginal} itens</span>
        </div>
      </article>`
    )
    .join("")}</div>`;
}

function renderListaCards(itens) {
  return `<div class="grade-cards">${itens
    .map(
      (it) => `<article class="card">
        <span class="card-meta">${it.tipo}</span>
        <h3>${it.titulo}</h3>
        <p>${it.descricao}</p>
      </article>`
    )
    .join("")}</div>`;
}

function renderEmbeds(embeds) {
  return `<div class="grade-embeds">${embeds
    .map(
      (e) => `<article class="embed-card">
        <div class="embed-quadro">
          <iframe src="https://www.youtube.com/embed/${e.id}" title="${e.titulo}" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
        </div>
        <div class="embed-info">
          <h3>${e.titulo}</h3>
          <a href="https://www.youtube.com/watch?v=${e.id}" target="_blank" rel="noopener noreferrer">YouTube →</a>
        </div>
      </article>`
    )
    .join("")}</div>`;
}

function renderCorpoAba(aba) {
  let html = `<div class="bloco"><h2>${aba.titulo}</h2><p class="bloco-desc">${aba.descricao}</p>`;
  if (aba.albuns) html += renderAlbuns(aba.albuns);
  if (aba.embedsYoutube) html += renderEmbeds(aba.embedsYoutube);
  if (aba.itensLista) html += renderListaCards(aba.itensLista);
  html += `</div>`;
  return html;
}

function renderConteudo() {
  let corpo = "";

  // Conteúdos publicados pela comunidade diretamente no painel do WordPress (CPT "saber")
  if (wpItens.length) {
    corpo += `<section class="bloco">
      <h2>Publicados pela comunidade</h2>
      <div class="grade-cards">${wpItens
        .map(
          (it) => `<article class="card">
            ${it.youtubeId ? `<div class="embed-quadro" style="border-radius:8px;overflow:hidden;margin-bottom:8px"><iframe src="https://www.youtube.com/embed/${it.youtubeId}" title="${it.titulo}" loading="lazy" allowfullscreen></iframe></div>` : ""}
            ${!it.youtubeId && it.thumb ? `<img class="card-img" src="${it.thumb}" alt="${it.titulo}" loading="lazy">` : ""}
            <span class="card-meta">${it.tipo}</span>
            <h3>${it.titulo}</h3>
            <p>${it.descricao}</p>
            ${it.pdfUrl ? `<a class="card-link" href="${it.pdfUrl}" target="_blank" rel="noopener noreferrer">Abrir PDF →</a>` : ""}
          </article>`
        )
        .join("")}</div>
    </section>`;
  }

  if (dados.abas) {
    const subAtual = params.get("sub") || dados.abas[0].id;
    const abaAtiva = dados.abas.find((a) => a.id === subAtual) || dados.abas[0];
    corpo += `<div class="abas" role="tablist" aria-label="Subtópicos de ${dados.titulo}">${dados.abas
      .map(
        (a) =>
          `<button class="aba-btn" type="button" role="tab" data-aba="${a.id}" aria-selected="${a.id === abaAtiva.id}">${a.titulo}</button>`
      )
      .join("")}</div><div id="painel-aba">${renderCorpoAba(abaAtiva)}</div>`;
  }

  if (dados.albuns) {
    corpo += `<section class="bloco">
      <h2>Mini álbuns do acervo</h2>
      <p class="bloco-desc">Cada capa preta representa um mini álbum temático. Use as setas no cartão para folhear ou clique na imagem para ampliar.</p>
      ${renderAlbuns(dados.albuns)}
    </section>`;
  }

  if (dados.embedsYoutube) {
    corpo += `<section class="bloco">
      <h2>Vídeos e áudios incorporados</h2>
      ${renderEmbeds(dados.embedsYoutube)}
    </section>`;
  }

  if (dados.videos) {
    corpo += `<section class="bloco"><h2>Acervo audiovisual</h2><div class="grade-cards">${dados.videos
      .map(
        (v) => `<article class="card">
          ${v.thumb ? `<img class="card-img" src="${v.thumb}" alt="${v.titulo}" loading="lazy">` : ""}
          <span class="card-meta">${v.categoria}</span>
          <h3>${v.titulo}</h3>
          <p>${v.descricao}</p>
          <a class="card-link" href="${v.url}" target="_blank" rel="noopener noreferrer">Assistir no YouTube →</a>
        </article>`
      )
      .join("")}</div></section>`;
  }

  if (dados.itensLista) {
    corpo += `<section class="bloco"><h2>Registros e materiais</h2>${renderListaCards(dados.itensLista)}</section>`;
  }

  if (dados.mapaImagem) {
    corpo += `<section class="bloco">
      <h2>Cartografia da Terra Indígena Laklãnõ</h2>
      <div class="mapa-quadro"><img src="${dados.mapaImagem}" alt="Mapa da Terra Indígena Laklãnõ"></div>
      <h2 style="margin-top:32px">As dez aldeias</h2>
      <ul class="lista-aldeias">${dados.aldeias.map((a) => `<li class="aldeia-item">${a}</li>`).join("")}</ul>
    </section>`;
  }

  if (dados.paragrafos) {
    corpo += `<section class="bloco texto-bloco">${dados.paragrafos.map((p) => `<p>${p}</p>`).join("")}</section>`;
  }

  if (dados.curadores) {
    corpo += `<section class="bloco"><h2>Curadoria</h2><div class="grade-cards">${dados.curadores
      .map((c) => `<article class="card"><span class="card-meta">Curadoria</span><h3>${c.nome}</h3><p>${c.bio}</p></article>`)
      .join("")}</div></section>`;
  }

  if (dados.fichaTecnica) {
    corpo += `<section class="bloco"><h2>Ficha técnica</h2><div class="ficha">${dados.fichaTecnica
      .map(([k, v]) => `<div class="ficha-linha"><strong>${k}</strong><span>${v}</span></div>`)
      .join("")}</div></section>`;
  }

  if (dados.artigos) {
    corpo += `<section class="bloco"><h2>Publicações recentes</h2><div class="grade-cards">${dados.artigos
      .map(
        (a) => `<article class="card">
          <img class="card-img" src="${a.imagem}" alt="${a.titulo}" loading="lazy">
          <span class="card-meta">${a.data}</span>
          <h3>${a.titulo}</h3>
          <p>${a.resumo}</p>
          <a class="card-link" href="${a.url}" target="_blank" rel="noopener noreferrer">Ler matéria completa →</a>
        </article>`
      )
      .join("")}</div></section>`;
  }

  return `
    <main class="conteudo" id="conteudo">
      <header class="cabecalho">
        <span class="etiqueta">${dados.etiqueta}</span>
        <h1>${dados.titulo}</h1>
        <p class="resumo">${dados.resumo}</p>
        ${dados.tags ? `<div class="tags">${dados.tags.map((t) => `<span class="tag">${t}</span>`).join("")}</div>` : ""}
      </header>
      ${corpo}
      <section class="caixa-colaboracao" aria-label="Colaboração com o portal">
        <div>
          <h2>Este portal é vivo</h2>
          <p>Envie fotografias, áudios, vídeos ou documentos para revisão da comunidade, ou solicite arquivos em alta resolução para pesquisa e sala de aula.</p>
        </div>
        <div class="acoes">
          <a class="btn btn-primario" href="${FORM_ENVIAR}" target="_blank" rel="noopener noreferrer">Enviar material</a>
          <a class="btn btn-secundario" href="${FORM_ALTA_RES}" target="_blank" rel="noopener noreferrer">Solicitar alta resolução</a>
        </div>
      </section>
    </main>`;
}

document.body.innerHTML = `
  <div class="topo-movel">
    <a class="sidebar-marca" href="${base}" style="color:var(--tinta)">${iconeAraucaria}<span>Saberes Laklãnõ</span></a>
    <button class="aba-btn" id="btn-menu-movel" type="button" aria-expanded="false" aria-controls="sidebar">Menu</button>
  </div>
  <div class="sidebar-fundo" id="sidebar-fundo" aria-hidden="true"></div>
  <div class="layout">
    ${renderSidebar()}
    ${renderConteudo()}
  </div>
  <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Mini álbum ampliado">
    <button class="lightbox-fechar" id="lightbox-fechar" type="button" aria-label="Fechar álbum">×</button>
    <button class="lightbox-nav ant" id="lb-ant" type="button" aria-label="Foto anterior">‹</button>
    <img id="lightbox-img" alt="">
    <button class="lightbox-nav prox" id="lb-prox" type="button" aria-label="Próxima foto">›</button>
    <div class="lightbox-legenda" id="lb-legenda"></div>
  </div>
`;

// Menu móvel (gaveta lateral com fundo, Esc, clique fora e bloqueio de rolagem)
const sidebar = document.getElementById("sidebar");
const sidebarFundo = document.getElementById("sidebar-fundo");
const btnMovel = document.getElementById("btn-menu-movel");
function alternaMenu(abrir) {
  sidebar.classList.toggle("aberto", abrir);
  sidebarFundo?.classList.toggle("aberto", abrir);
  document.body.classList.toggle("menu-aberto", abrir);
  btnMovel?.setAttribute("aria-expanded", String(abrir));
  if (btnMovel) btnMovel.textContent = abrir ? "Fechar" : "Menu";
}
btnMovel?.addEventListener("click", () => alternaMenu(!sidebar.classList.contains("aberto")));
sidebarFundo?.addEventListener("click", () => alternaMenu(false));
sidebar.addEventListener("click", (e) => { if (e.target.closest("a") && matchMedia("(max-width: 900px)").matches) alternaMenu(false); });
document.addEventListener("keydown", (e) => { if (e.key === "Escape" && sidebar.classList.contains("aberto")) alternaMenu(false); });
matchMedia("(min-width: 901px)").addEventListener("change", (e) => { if (e.matches) alternaMenu(false); });

// Gesto de deslizar (swipe) para folhear álbuns no toque
function ligaSwipe(el, aoDeslizar) {
  let x0 = 0, y0 = 0, ativo = false;
  el.addEventListener("touchstart", (e) => { const t = e.changedTouches[0]; x0 = t.clientX; y0 = t.clientY; ativo = true; }, { passive: true });
  el.addEventListener("touchend", (e) => {
    if (!ativo) return; ativo = false;
    const t = e.changedTouches[0], dx = t.clientX - x0, dy = t.clientY - y0;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.4) aoDeslizar(dx < 0 ? 1 : -1);
  }, { passive: true });
}

// Lightbox de mini álbum com navegação por setas e teclado
const lightbox = document.getElementById("lightbox");
const lightboxImg = document.getElementById("lightbox-img");
const lbLegenda = document.getElementById("lb-legenda");
let lbAlbumIdx = -1, lbSlideIdx = 0;

function atualizaLightbox() {
  const al = albunsAtivos[lbAlbumIdx];
  if (!al) return;
  lightboxImg.src = al.slides[lbSlideIdx];
  lightboxImg.alt = `${al.titulo} (${lbSlideIdx + 1}/${al.slides.length})`;
  lbLegenda.textContent = `${al.titulo} · ${lbSlideIdx + 1} / ${al.slides.length}`;
}

function abreLightbox(albumIdx, slideIdx = 0) {
  lbAlbumIdx = albumIdx;
  lbSlideIdx = slideIdx;
  atualizaLightbox();
  lightbox.classList.add("aberto");
  document.body.classList.add("menu-aberto");
}

function navegaLightbox(dir) {
  const al = albunsAtivos[lbAlbumIdx];
  if (!al) return;
  lbSlideIdx = (lbSlideIdx + dir + al.slides.length) % al.slides.length;
  atualizaLightbox();
}

const fechaLightbox = () => { lightbox.classList.remove("aberto"); document.body.classList.remove("menu-aberto"); lbAlbumIdx = -1; };
document.getElementById("lightbox-fechar")?.addEventListener("click", fechaLightbox);
document.getElementById("lb-ant")?.addEventListener("click", () => navegaLightbox(-1));
document.getElementById("lb-prox")?.addEventListener("click", () => navegaLightbox(1));
lightbox.addEventListener("click", (e) => { if (e.target === lightbox) fechaLightbox(); });
ligaSwipe(lightbox, navegaLightbox);
document.addEventListener("keydown", (e) => {
  if (!lightbox.classList.contains("aberto")) return;
  if (e.key === "Escape") fechaLightbox();
  if (e.key === "ArrowLeft") navegaLightbox(-1);
  if (e.key === "ArrowRight") navegaLightbox(1);
});

// Carrossel embutido em cada mini álbum
function ligaAlbuns() {
  document.querySelectorAll(".album-card").forEach((card) => {
    const idx = Number(card.dataset.album);
    const al = albunsAtivos[idx];
    if (!al) return;
    const img = card.querySelector("img");
    const cont = card.querySelector(".album-contador");

    const vai = (dir) => {
      const novo = (Number(card.dataset.slide) + dir + al.slides.length) % al.slides.length;
      card.dataset.slide = String(novo);
      img.src = al.slides[novo];
      cont.textContent = `${novo + 1} / ${al.slides.length}`;
    };

    card.querySelectorAll(".album-seta").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.stopPropagation();
        vai(Number(btn.dataset.dir));
      });
    });
    ligaSwipe(card.querySelector(".album-palco"), vai);

    card.querySelector("[data-abrir-album]")?.addEventListener("click", () => {
      abreLightbox(idx, Number(card.dataset.slide));
    });
  });
}
ligaAlbuns();

// Troca de abas (Arte e Biblioteca)
if (dados.abas) {
  const painel = document.getElementById("painel-aba");
  document.querySelectorAll("[data-aba]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const id = btn.dataset.aba;
      const aba = dados.abas.find((a) => a.id === id);
      if (!aba) return;
      document.querySelectorAll("[data-aba]").forEach((b) => b.setAttribute("aria-selected", String(b === btn)));
      painel.innerHTML = renderCorpoAba(aba);
      history.replaceState(null, "", `?sub=${id}`);
      ligaAlbuns();
    });
  });
}
