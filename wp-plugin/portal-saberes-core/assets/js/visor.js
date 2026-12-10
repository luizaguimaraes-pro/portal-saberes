/* Visor de mídias do portal: igual no editor (cartões de arquivos) e no site (cards do acervo).
   Marque o bloco com [data-biblioteca] (opcional data-links: rota de links novos, MidiasDoConteudo)
   e cada mídia com um botão [data-abrir] (data-id, data-url, data-tipo, data-titulo, data-extensao,
   data-tamanho, data-miniatura). O visor cria a própria janela; o vídeo usa o reprodutor do portal.
   Atalhos: ← → passam de arquivo, Z zoom na imagem, F tela cheia, Esc fecha.
   No vídeo: espaço/K toca e pausa, J/L voltam e avançam 10 s, M tira o som, setas no reprodutor ±5 s.
   Os links do armazenamento são assinados e vencem (15 min): o visor pede links novos antes de
   vencerem e, se uma mídia falhar, renova e tenta mais uma vez. */
(() => {
  "use strict";
  const blocos = [...document.querySelectorAll("[data-biblioteca]")];
  if (!blocos.length || typeof HTMLDialogElement !== "function") return;

  const SVG = (d, extra = "") => `<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"${extra}>${d}</svg>`;
  const I = {
    zoom: SVG('<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M11 8v6M8 11h6"/>'),
    cheia: SVG('<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>'),
    sair: SVG('<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>'),
    baixar: SVG('<path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 20h14"/>'),
    fechar: SVG('<path d="M6 6l12 12M18 6 6 18"/>'),
    ant: SVG('<path d="m15 18-6-6 6-6"/>'),
    prox: SVG('<path d="m9 18 6-6-6-6"/>'),
    play: SVG('<path d="M7 4.5v15l12.5-7.5z" fill="currentColor" stroke="none"/>'),
    pausa: SVG('<rect x="6" y="4.5" width="4" height="15" rx="1" fill="currentColor" stroke="none"/><rect x="14" y="4.5" width="4" height="15" rx="1" fill="currentColor" stroke="none"/>'),
    som: SVG('<path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z" fill="currentColor"/><path d="M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11"/>'),
    mudo: SVG('<path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z" fill="currentColor"/><path d="m16 9.5 5 5M21 9.5l-5 5"/>'),
    pip: SVG('<rect x="3" y="5" width="18" height="14" rx="2"/><rect x="12" y="11.5" width="7" height="5.5" rx="1" fill="currentColor" stroke="none"/>'),
    voltar: SVG('<path d="M12 5a7 7 0 1 1-6.6 4.7"/><path d="M5 4v5h5"/>'),
  };
  const ROTULO = { imagem: "Imagem", video: "Vídeo", audio: "Áudio", pdf: "Documento PDF", outro: "Arquivo" };
  const VALIDADE = 12 * 60 * 1000; // folga antes dos 15 min do link assinado
  const criar = (tag, props = {}, html) => { const el = Object.assign(document.createElement(tag), props); if (html) el.innerHTML = html; return el; };
  const botao = (cls, rotulo, icone, dica) => { const b = criar("button", { type: "button", className: cls, title: dica || rotulo }, icone); b.setAttribute("aria-label", rotulo); return b; };
  const hms = (s) => {
    if (!isFinite(s)) return "0:00";
    s = Math.max(0, Math.floor(s));
    const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = String(s % 60).padStart(2, "0");
    return h ? `${h}:${String(m).padStart(2, "0")}:${x}` : `${m}:${x}`;
  };
  const telaCheiaAtual = () => document.fullscreenElement || document.webkitFullscreenElement;
  const alternarTelaCheia = (el) => {
    if (telaCheiaAtual()) return (document.exitFullscreen || document.webkitExitFullscreen).call(document);
    const pedir = el.requestFullscreen || el.webkitRequestFullscreen;
    return pedir ? Promise.resolve(pedir.call(el)).catch(() => {}) : null;
  };

  // ---------- janela ----------
  const visor = criar("dialog", { className: "ps-visor" });
  visor.setAttribute("aria-label", "Visualizar arquivo");
  visor.innerHTML = `
    <header class="ps-visor-topo">
      <div class="ps-visor-info"><strong class="ps-visor-titulo"></strong><span class="ps-visor-meta"></span></div>
      <span class="ps-visor-conta" aria-live="polite"></span>
      <div class="ps-visor-acoes"></div>
    </header>
    <div class="ps-visor-palco"><span class="ps-visor-carregando" aria-hidden="true"></span><div class="ps-visor-midia"></div></div>
    <nav class="ps-visor-tira" aria-label="Todos os arquivos"></nav>`;
  const $ = (s) => visor.querySelector(s);
  const palco = $(".ps-visor-palco"), midia = $(".ps-visor-midia"), tira = $(".ps-visor-tira");
  const titulo = $(".ps-visor-titulo"), meta = $(".ps-visor-meta"), conta = $(".ps-visor-conta");
  const bZoom = botao("ps-visor-botao", "Ver no tamanho real", I.zoom, "Zoom (Z)");
  const bCheia = botao("ps-visor-botao", "Tela cheia", I.cheia, "Tela cheia (F)");
  const bBaixar = criar("a", { className: "ps-visor-botao", title: "Baixar", download: "" }, I.baixar);
  bBaixar.setAttribute("aria-label", "Baixar");
  const bFechar = botao("ps-visor-botao", "Fechar", I.fechar, "Fechar (Esc)");
  $(".ps-visor-acoes").append(bZoom, bCheia, bBaixar, criar("span", { className: "ps-visor-divisor" }), bFechar);
  const bAnt = botao("ps-visor-seta anterior", "Arquivo anterior", I.ant, "Anterior (←)");
  const bProx = botao("ps-visor-seta proxima", "Próximo arquivo", I.prox, "Próximo (→)");
  palco.append(bAnt, bProx);
  document.body.append(visor);

  let bloco = null, atual = 0, origem = null, player = null;
  const itens = () => (bloco ? [...bloco.querySelectorAll("[data-abrir]")] : []);
  const linksEm = new WeakMap();

  const renovar = async () => {
    const rota = bloco?.dataset.links;
    if (!rota) return false;
    try {
      const j = await (await fetch(rota, { credentials: "same-origin", cache: "no-store" })).json();
      if (!j.success) return false;
      itens().forEach((b) => { if (j.data[b.dataset.id]) Object.assign(b.dataset, j.data[b.dataset.id]); });
      linksEm.set(bloco, Date.now());
      return true;
    } catch { return false; }
  };
  const vencidos = () => Date.now() - (linksEm.get(bloco) ?? 0) > VALIDADE;

  const carregando = (el, evento) => {
    palco.classList.add("carregando");
    const fim = () => palco.classList.remove("carregando");
    el.addEventListener(evento, fim, { once: true });
    el.addEventListener("error", fim, { once: true });
    return el;
  };

  // ---------- reprodutor de vídeo do portal ----------
  const reprodutor = (url, nome, capa) => {
    const raiz = criar("div", { className: "ps-player pausado", tabIndex: 0 });
    raiz.setAttribute("role", "region");
    raiz.setAttribute("aria-label", `Reprodutor: ${nome}`);
    const v = criar("video", { src: url, autoplay: true, playsInline: true, preload: "auto", poster: capa || "" });
    const grande = botao("ps-player-grande", "Tocar", I.play);
    const espera = criar("span", { className: "ps-player-espera" });
    const barra = criar("div", { className: "ps-player-barra" });
    const linha = criar("div", { className: "ps-player-linha", tabIndex: 0 });
    linha.setAttribute("role", "slider");
    linha.setAttribute("aria-label", "Posição do vídeo");
    linha.innerHTML = '<span class="ps-player-carregado"></span><span class="ps-player-feito"></span><span class="ps-player-pino"></span><span class="ps-player-dica"></span>';
    const [carregado, , , dica] = linha.children;
    const bPlay = botao("ps-player-botao", "Tocar", I.play, "Tocar (K)");
    const bVoltar = botao("ps-player-botao", "Voltar 10 segundos", I.voltar, "Voltar 10 s (J)");
    const bSom = botao("ps-player-botao", "Tirar o som", I.som, "Som (M)");
    const volume = criar("input", { type: "range", min: 0, max: 1, step: 0.05, value: 1, className: "ps-player-volume" });
    volume.setAttribute("aria-label", "Volume");
    const tempo = criar("span", { className: "ps-player-tempo", textContent: "0:00 / 0:00" });
    const vel = criar("button", { type: "button", className: "ps-player-botao ps-player-vel", textContent: "1×", title: "Velocidade" });
    vel.setAttribute("aria-label", "Velocidade: 1×");
    const bPip = botao("ps-player-botao", "Imagem no canto da tela", I.pip, "Imagem no canto");
    const bCheiaV = botao("ps-player-botao", "Tela cheia", I.cheia, "Tela cheia (F)");
    if (!document.pictureInPictureEnabled) bPip.hidden = true;
    const esq = criar("div", { className: "ps-player-grupo" }), dir = criar("div", { className: "ps-player-grupo" });
    esq.append(bPlay, bVoltar, bSom, volume, tempo);
    dir.append(vel, bPip, bCheiaV);
    const linhaBotoes = criar("div", { className: "ps-player-botoes" });
    linhaBotoes.append(esq, dir);
    barra.append(linha, linhaBotoes);
    raiz.append(v, espera, grande, barra);

    const tocar = () => (v.paused || v.ended ? v.play().catch(() => {}) : v.pause());
    const ir = (s) => { if (isFinite(v.duration)) v.currentTime = Math.min(Math.max(0, s), v.duration); };
    const pct = (s) => (isFinite(v.duration) && v.duration ? (s / v.duration) * 100 : 0);
    const pintar = () => {
      linha.style.setProperty("--p", `${pct(v.currentTime)}%`);
      tempo.textContent = `${hms(v.currentTime)} / ${hms(v.duration)}`;
      linha.setAttribute("aria-valuetext", `${hms(v.currentTime)} de ${hms(v.duration)}`);
    };
    const bufferizado = () => { const b = v.buffered; if (b.length) carregado.style.width = `${pct(b.end(b.length - 1))}%`; };
    const estado = () => {
      const p = v.paused || v.ended;
      raiz.classList.toggle("pausado", p);
      bPlay.innerHTML = p ? I.play : I.pausa;
      bPlay.setAttribute("aria-label", p ? "Tocar" : "Pausar");
      grande.innerHTML = v.ended ? I.voltar : I.play;
    };
    const som = () => {
      const mudo = v.muted || v.volume === 0;
      bSom.innerHTML = mudo ? I.mudo : I.som;
      bSom.setAttribute("aria-label", mudo ? "Ligar o som" : "Tirar o som");
      volume.value = mudo ? 0 : v.volume;
      volume.style.setProperty("--v", `${(mudo ? 0 : v.volume) * 100}%`);
    };
    let ocultar;
    const acordar = () => {
      raiz.classList.remove("quieto");
      clearTimeout(ocultar);
      ocultar = setTimeout(() => { if (!v.paused && !raiz.matches(":has(.ps-player-barra:hover)")) raiz.classList.add("quieto"); }, 2400);
    };

    v.addEventListener("play", () => { estado(); acordar(); });
    v.addEventListener("pause", () => { estado(); raiz.classList.remove("quieto"); });
    v.addEventListener("ended", estado);
    v.addEventListener("timeupdate", pintar);
    v.addEventListener("durationchange", pintar);
    v.addEventListener("progress", bufferizado);
    v.addEventListener("volumechange", som);
    v.addEventListener("waiting", () => raiz.classList.add("esperando"));
    ["playing", "canplay", "seeked"].forEach((e) => v.addEventListener(e, () => raiz.classList.remove("esperando")));
    v.addEventListener("click", tocar);
    v.addEventListener("dblclick", () => alternarTelaCheia(raiz));
    grande.addEventListener("click", tocar);
    bPlay.addEventListener("click", tocar);
    bVoltar.addEventListener("click", () => ir(v.currentTime - 10));
    bSom.addEventListener("click", () => { if (v.volume === 0) v.volume = 1; v.muted = !v.muted; });
    volume.addEventListener("input", () => { v.volume = +volume.value; v.muted = +volume.value === 0; });
    const VELOCIDADES = [1, 1.25, 1.5, 2, 0.5, 0.75];
    vel.addEventListener("click", () => {
      v.playbackRate = VELOCIDADES[(VELOCIDADES.indexOf(v.playbackRate) + 1) % VELOCIDADES.length];
      vel.textContent = `${v.playbackRate}×`;
      vel.setAttribute("aria-label", `Velocidade: ${v.playbackRate}×`);
    });
    bPip.addEventListener("click", () => (document.pictureInPictureElement ? document.exitPictureInPicture() : v.requestPictureInPicture()).catch(() => {}));
    bCheiaV.addEventListener("click", () => alternarTelaCheia(raiz));
    raiz.addEventListener("pointermove", acordar);
    raiz.addEventListener("focusin", acordar);

    // linha do tempo: clicar, arrastar e ver o tempo sob o ponteiro
    const posicao = (e) => { const r = linha.getBoundingClientRect(); return Math.min(1, Math.max(0, (e.clientX - r.left) / r.width)); };
    linha.addEventListener("pointermove", (e) => {
      const x = posicao(e);
      dica.textContent = hms(x * v.duration);
      linha.style.setProperty("--h", `${x * 100}%`);
    });
    linha.addEventListener("pointerdown", (e) => {
      linha.setPointerCapture(e.pointerId);
      raiz.classList.add("arrastando");
      const mover = (ev) => ir(posicao(ev) * v.duration);
      mover(e);
      linha.addEventListener("pointermove", mover);
      linha.addEventListener("pointerup", () => { linha.removeEventListener("pointermove", mover); raiz.classList.remove("arrastando"); }, { once: true });
    });

    raiz.addEventListener("keydown", (e) => {
      if (e.altKey || e.ctrlKey || e.metaKey || e.target === volume) return;
      const acao = {
        " ": tocar, k: tocar, K: tocar,
        j: () => ir(v.currentTime - 10), J: () => ir(v.currentTime - 10),
        l: () => ir(v.currentTime + 10), L: () => ir(v.currentTime + 10),
        m: () => (v.muted = !v.muted), M: () => (v.muted = !v.muted),
        f: () => alternarTelaCheia(raiz), F: () => alternarTelaCheia(raiz),
        ArrowLeft: () => ir(v.currentTime - 5), ArrowRight: () => ir(v.currentTime + 5),
        ArrowUp: () => (v.volume = Math.min(1, v.volume + 0.1)), ArrowDown: () => (v.volume = Math.max(0, v.volume - 0.1)),
        Home: () => ir(0), End: () => ir(v.duration),
      }[e.key];
      if (acao) { e.preventDefault(); e.stopPropagation(); acao(); acordar(); }
    });
    document.addEventListener("fullscreenchange", () => {
      const cheio = telaCheiaAtual() === raiz;
      bCheiaV.innerHTML = cheio ? I.sair : I.cheia;
      bCheiaV.setAttribute("aria-label", cheio ? "Sair da tela cheia" : "Tela cheia");
    });
    estado(); som();
    raiz.video = v;
    raiz.parar = () => { v.pause(); v.removeAttribute("src"); v.load(); clearTimeout(ocultar); };
    return raiz;
  };

  // ---------- conteúdo ----------
  const conteudo = ({ url, tipo, titulo: nome, extensao, download, capa }) => {
    switch (tipo) {
      case "imagem": return carregando(criar("img", { src: url, alt: nome, decoding: "async" }), "load");
      case "video": { const p = reprodutor(url, nome, capa); carregando(p.video, "loadeddata"); return p; }
      case "audio": return criar("audio", { src: url, controls: true, autoplay: true });
      case "pdf": return carregando(criar("iframe", { src: url, title: nome }), "load");
      default: {
        const box = criar("div", { className: "ps-visor-aviso" });
        box.append(criar("span", { className: "ps-visor-aviso-ext", textContent: extensao || "?" }),
          criar("strong", { textContent: "Este arquivo não tem pré-visualização" }),
          criar("p", { textContent: "Baixe para abrir no seu computador." }),
          criar("a", { className: "ps-visor-aviso-baixar", href: download || url, textContent: "Baixar arquivo" }));
        return box;
      }
    }
  };

  const parar = () => {
    player?.parar();
    player = null;
    midia.querySelectorAll("audio").forEach((m) => { m.pause(); m.removeAttribute("src"); m.load(); });
  };

  const montarTira = () => {
    tira.replaceChildren(...itens().map((b, i) => {
      const t = criar("button", { type: "button", className: `ps-visor-mini tipo-${b.dataset.tipo}`, title: b.dataset.titulo });
      t.setAttribute("aria-label", b.dataset.titulo);
      const src = b.dataset.miniatura || b.dataset.capa || b.querySelector("img")?.currentSrc || b.querySelector("img")?.src;
      if (src) t.append(criar("img", { src, alt: "", loading: "lazy" }));
      else t.innerHTML = (b.dataset.tipo === "video" ? I.play : "") + `<span>${b.dataset.extensao || ""}</span>`;
      t.addEventListener("click", () => mostrar(i));
      return t;
    }));
  };

  const desfazerZoom = () => { palco.classList.remove("ampliado"); bZoom.setAttribute("aria-pressed", "false"); palco.scrollTo(0, 0); };

  const mostrar = (i) => {
    const lista = itens();
    if (!lista.length) return;
    atual = (i + lista.length) % lista.length;
    const alvo = lista[atual];
    const d = alvo.dataset;
    parar();
    desfazerZoom();
    palco.classList.remove("carregando");
    palco.dataset.tipo = d.tipo;
    const el = conteudo(d);
    if (d.tipo === "video") player = el;
    const falha = el.video || el;
    falha.addEventListener?.("error", async () => {
      if (el.dataset.tentou || !(await renovar()) || itens()[atual] !== alvo || !midia.contains(el)) return;
      parar();
      const novo = conteudo(alvo.dataset);
      novo.dataset.tentou = "1";
      if (alvo.dataset.tipo === "video") player = novo;
      midia.replaceChildren(novo);
      bBaixar.href = alvo.dataset.download || alvo.dataset.url;
    }, { once: true });
    midia.replaceChildren(el);
    titulo.textContent = d.titulo;
    meta.textContent = [ROTULO[d.tipo] || ROTULO.outro, d.extensao, d.tamanho].filter(Boolean).join(" · ");
    conta.textContent = lista.length > 1 ? `${atual + 1} / ${lista.length}` : "";
    bBaixar.href = d.download || d.url; // o original, em altíssima qualidade (o que se vê é a versão web)
    bZoom.hidden = d.tipo !== "imagem";
    visor.classList.toggle("unico", lista.length < 2);
    [...tira.children].forEach((t, k) => t.toggleAttribute("aria-current", k === atual));
    tira.children[atual]?.scrollIntoView({ block: "nearest", inline: "center", behavior: "smooth" });
    if (d.tipo === "video") requestAnimationFrame(() => el.focus({ preventScroll: true }));
    if (vencidos()) renovar(); // a próxima troca já sai com link novo
    const prox = lista[(atual + 1) % lista.length]?.dataset;
    if (prox?.tipo === "imagem") new Image().src = prox.url; // troca instantânea
  };

  const alternarZoom = () => {
    if (palco.dataset.tipo !== "imagem") return;
    bZoom.setAttribute("aria-pressed", String(palco.classList.toggle("ampliado")));
  };
  // Tela cheia: o <dialog> modal não pode ir para tela cheia (o navegador recusa); vai o palco,
  // ou o próprio reprodutor quando é vídeo, para os controles irem junto.
  const telaCheia = () => alternarTelaCheia(player || palco);

  blocos.forEach((b) => {
    linksEm.set(b, Date.now());
    b.addEventListener("click", async (e) => {
      const alvo = e.target.closest("[data-abrir]");
      if (!alvo || !b.contains(alvo)) return;
      e.preventDefault();
      bloco = b;
      origem = alvo;
      if (vencidos()) await renovar();
      montarTira();
      document.documentElement.classList.add("ps-visor-aberto");
      visor.showModal();
      mostrar(itens().indexOf(alvo));
    });
  });

  bFechar.addEventListener("click", () => visor.close());
  bAnt.addEventListener("click", () => mostrar(atual - 1));
  bProx.addEventListener("click", () => mostrar(atual + 1));
  bCheia.addEventListener("click", telaCheia);
  bZoom.addEventListener("click", alternarZoom);
  midia.addEventListener("click", (e) => { if (e.target.tagName === "IMG") alternarZoom(); });
  visor.addEventListener("click", (e) => { if (e.target === visor) visor.close(); }); // fundo escuro
  visor.addEventListener("keydown", (e) => {
    if (e.target.closest(".ps-player, audio, iframe, input") || e.altKey || e.ctrlKey || e.metaKey) return;
    const acao = { ArrowLeft: () => mostrar(atual - 1), ArrowRight: () => mostrar(atual + 1), z: alternarZoom, Z: alternarZoom, f: telaCheia, F: telaCheia }[e.key];
    if (acao) { e.preventDefault(); acao(); }
  });
  // Esc com tela cheia ativa só sai da tela cheia; não fecha o visor junto
  visor.addEventListener("cancel", (e) => { if (telaCheiaAtual()) e.preventDefault(); });
  document.addEventListener("fullscreenchange", () => {
    const cheio = !!telaCheiaAtual();
    bCheia.innerHTML = cheio ? I.sair : I.cheia;
    bCheia.setAttribute("aria-label", cheio ? "Sair da tela cheia" : "Tela cheia");
    visor.classList.toggle("em-tela-cheia", cheio);
  });
  visor.addEventListener("close", () => {
    parar();
    midia.replaceChildren();
    if (telaCheiaAtual()) document.exitFullscreen?.().catch(() => {});
    if (document.pictureInPictureElement) document.exitPictureInPicture().catch(() => {});
    document.documentElement.classList.remove("ps-visor-aberto");
    origem?.focus({ preventScroll: true });
  });
})();
