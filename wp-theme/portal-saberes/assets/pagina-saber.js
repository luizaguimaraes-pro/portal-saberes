/* Página interna de saber: só melhoria progressiva sobre o HTML do servidor.
   Gaveta do índice (celular), folhear mini álbuns e lightbox. Nenhum conteúdo é gerado aqui. */
(() => {
  "use strict";
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];

  /* Foco preso dentro de um painel aberto */
  const prenderFoco = (painel, e) => {
    if (e.key !== "Tab") return;
    const focaveis = $$("a[href], button:not([disabled])", painel).filter((el) => el.offsetParent !== null);
    if (!focaveis.length) return;
    const [primeiro, ultimo] = [focaveis[0], focaveis[focaveis.length - 1]];
    if (e.shiftKey && document.activeElement === primeiro) { e.preventDefault(); ultimo.focus(); }
    else if (!e.shiftKey && document.activeElement === ultimo) { e.preventDefault(); primeiro.focus(); }
  };

  /* ---------- Gaveta do índice ---------- */
  const indice = $("#indice");
  const fundo = $(".indice-fundo");
  const botao = $("[data-abrir-indice]");
  const movel = matchMedia("(max-width: 960px)");
  let indiceAberto = false;

  const alternarIndice = (abrir) => {
    if (!indice || !botao) return;
    indiceAberto = abrir;
    indice.classList.toggle("aberto", abrir);
    botao.setAttribute("aria-expanded", String(abrir));
    document.body.classList.toggle("travado", abrir);
    if (fundo) {
      if (abrir) { fundo.hidden = false; requestAnimationFrame(() => fundo.classList.add("aberto")); }
      else { fundo.classList.remove("aberto"); setTimeout(() => { if (!indiceAberto) fundo.hidden = true; }, 200); }
    }
    if (abrir) ($("[aria-current='page']", indice) || $("a", indice))?.focus({ preventScroll: true });
    else botao.focus({ preventScroll: true });
  };

  botao?.addEventListener("click", () => alternarIndice(!indiceAberto));
  $$("[data-fechar-indice]").forEach((el) => el.addEventListener("click", () => alternarIndice(false)));
  indice?.addEventListener("keydown", (e) => { if (indiceAberto) prenderFoco(indice, e); });
  movel.addEventListener("change", (e) => { if (!e.matches && indiceAberto) alternarIndice(false); });

  /* ---------- Mini álbuns ---------- */
  const lerSlides = (fig) => { try { return JSON.parse(fig.dataset.slides || "[]"); } catch { return []; } };
  const albuns = $$(".album").map((fig) => ({ fig, slides: lerSlides(fig), titulo: fig.dataset.titulo || "", atual: 0 }));

  const mostrar = (al, i) => {
    al.atual = (i + al.slides.length) % al.slides.length;
    const img = $(".album-abrir img", al.fig);
    const cont = $(".album-contador", al.fig);
    img.classList.add("trocando");
    const nova = new Image();
    nova.onload = nova.onerror = () => { img.src = nova.src; img.classList.remove("trocando"); };
    nova.src = al.slides[al.atual];
    if (cont) cont.textContent = `${al.atual + 1} / ${al.slides.length}`;
  };

  const deslizar = (el, aoDeslizar) => {
    let x0 = 0, y0 = 0;
    el.addEventListener("touchstart", (e) => { x0 = e.changedTouches[0].clientX; y0 = e.changedTouches[0].clientY; }, { passive: true });
    el.addEventListener("touchend", (e) => {
      const dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.4) aoDeslizar(dx < 0 ? 1 : -1);
    }, { passive: true });
  };

  /* ---------- Lightbox ---------- */
  const lb = $("#lightbox");
  const lbImg = $("#lb-img");
  const lbLegenda = $("#lb-legenda");
  let lbAlbum = null, lbVoltar = null;

  const atualizarLb = () => {
    if (!lbAlbum) return;
    const n = lbAlbum.slides.length;
    lbImg.src = lbAlbum.slides[lbAlbum.atual];
    lbImg.alt = `${lbAlbum.titulo} (${lbAlbum.atual + 1} de ${n})`;
    lbLegenda.textContent = `${lbAlbum.titulo} · ${lbAlbum.atual + 1} / ${n}`;
    $$(".lb-ant, .lb-prox", lb).forEach((b) => { b.hidden = n < 2; });
  };

  const abrirLb = (al) => {
    lbAlbum = al; lbVoltar = document.activeElement;
    atualizarLb();
    lb.hidden = false;
    document.body.classList.add("travado");
    requestAnimationFrame(() => lb.classList.add("aberto"));
    $(".lb-fechar", lb).focus();
  };

  const fecharLb = () => {
    lb.classList.remove("aberto");
    document.body.classList.remove("travado");
    setTimeout(() => { lb.hidden = true; }, 180);
    if (lbAlbum) mostrar(lbAlbum, lbAlbum.atual);
    lbAlbum = null;
    lbVoltar?.focus({ preventScroll: true });
  };

  const navegarLb = (dir) => { if (!lbAlbum) return; lbAlbum.atual = (lbAlbum.atual + dir + lbAlbum.slides.length) % lbAlbum.slides.length; atualizarLb(); };

  albuns.forEach((al) => {
    if (!al.slides.length) return;
    $$("[data-dir]", al.fig).forEach((b) => b.addEventListener("click", () => mostrar(al, al.atual + Number(b.dataset.dir))));
    $(".album-abrir", al.fig)?.addEventListener("click", () => abrirLb(al));
    deslizar($(".album-palco", al.fig), (d) => mostrar(al, al.atual + d));
  });

  if (lb) {
    $$("[data-lb]", lb).forEach((b) => b.addEventListener("click", () => (b.dataset.lb === "fechar" ? fecharLb() : navegarLb(Number(b.dataset.lb)))));
    lb.addEventListener("click", (e) => { if (e.target === lb) fecharLb(); });
    lb.addEventListener("keydown", (e) => prenderFoco(lb, e));
    deslizar(lb, navegarLb);
  }

  /* ---------- Teclado ---------- */
  document.addEventListener("keydown", (e) => {
    if (lb && !lb.hidden) {
      if (e.key === "Escape") fecharLb();
      if (e.key === "ArrowLeft") navegarLb(-1);
      if (e.key === "ArrowRight") navegarLb(1);
      return;
    }
    if (e.key === "Escape" && indiceAberto) alternarIndice(false);
  });
})();
