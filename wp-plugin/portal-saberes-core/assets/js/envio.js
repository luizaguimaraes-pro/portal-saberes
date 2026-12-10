/* Envio de arquivos ao acervo, em partes, pela API portal/v1/envios.
   O navegador só faz a triagem rápida (extensão, tamanho, assinatura dos primeiros bytes) para poupar
   a espera de quem errou de arquivo. Quem decide é o servidor: estrutura completa, conteúdo, antivírus.
   Cada arquivo vira uma "ficha"; só fichas prontas levam o código (arquivos[]) no formulário. */
(() => {
  "use strict";
  const zona = document.querySelector("[data-envio]");
  if (!zona) return;
  const cfg = JSON.parse(zona.dataset.envio);
  const form = zona.closest("form");
  const seletor = zona.querySelector("[data-seletor]");
  const lista = zona.querySelector("[data-fichas]");
  const erro = zona.querySelector("[data-erro-arquivos]");
  const soltar = zona.querySelector(".soltar");

  // Assinaturas: o começo do arquivo precisa bater com a extensão (um .jpg que é .exe para aqui)
  const bytes = (b, ...v) => v.every((x, i) => x === null || b[i] === x);
  const texto = (b, ini, s) => [...s].every((ch, i) => b[ini + i] === ch.charCodeAt(0));
  const ASSINATURA = {
    jpg: (b) => bytes(b, 0xff, 0xd8, 0xff),
    png: (b) => bytes(b, 0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a),
    webp: (b) => texto(b, 0, "RIFF") && texto(b, 8, "WEBP"),
    mp3: (b) => texto(b, 0, "ID3") || (b[0] === 0xff && (b[1] & 0xe0) === 0xe0),
    m4a: (b) => texto(b, 4, "ftyp"),
    wav: (b) => texto(b, 0, "RIFF") && texto(b, 8, "WAVE"),
    ogg: (b) => texto(b, 0, "OggS"),
    mp4: (b) => texto(b, 4, "ftyp"),
    webm: (b) => bytes(b, 0x1a, 0x45, 0xdf, 0xa3),
    pdf: (b) => texto(b, 0, "%PDF-"),
    docx: (b) => texto(b, 0, "PK\x03\x04"), // pacote ZIP: o conteúdo é conferido no servidor
    odt: (b) => texto(b, 0, "PK\x03\x04"),
    doc: (b) => bytes(b, 0xd0, 0xcf, 0x11, 0xe0, 0xa1, 0xb1, 0x1a, 0xe1),
  };
  Object.assign(ASSINATURA, { jpeg: ASSINATURA.jpg, oga: ASSINATURA.ogg, opus: ASSINATURA.ogg, m4v: ASSINATURA.mp4 });

  const tamanhoLegivel = (n) => {
    const u = ["bytes", "KB", "MB", "GB"]; let i = 0;
    while (n >= 1024 && i < u.length - 1) { n /= 1024; i++; }
    return `${i ? n.toFixed(n < 10 ? 1 : 0).replace(".", ",") : n} ${u[i]}`;
  };
  const extensao = (nome) => (nome.includes(".") ? nome.split(".").pop().toLowerCase() : "");

  async function triagem(arquivo) {
    const ext = extensao(arquivo.name);
    const tipo = cfg.extensoes[ext];
    if (!tipo) return cfg.recusaTipo || "Este tipo de arquivo não é aceito. Envie imagem (JPG, PNG, WebP), áudio (MP3, M4A, WAV, OGG), vídeo (MP4, WebM) ou PDF.";
    const limite = cfg.limites[tipo];
    if (arquivo.size === 0) return "O arquivo está vazio.";
    if (arquivo.size > limite.mb * 1024 * 1024) return `${limite.rotulo} podem ter até ${limite.mb >= 1024 ? limite.mb / 1024 + " GB" : limite.mb + " MB"}.`;
    const cabeca = new Uint8Array(await arquivo.slice(0, 16).arrayBuffer());
    if (!ASSINATURA[ext](cabeca)) return `O conteúdo não é de um arquivo .${ext}. Ele pode ter sido renomeado.`;
    return "";
  }

  // ---- API ----
  const chamar = async (url, opcoes = {}) => {
    const r = await fetch(url, { credentials: "same-origin", ...opcoes, headers: { "X-WP-Nonce": cfg.nonce, ...(opcoes.headers || {}) } });
    let corpo = null;
    try { corpo = r.status === 204 ? null : await r.json(); } catch { corpo = null; }
    return { status: r.status, corpo: corpo || {} };
  };
  const mensagem = (res) => res.corpo.motivo || res.corpo.erro || res.corpo.message || "Não foi possível enviar este arquivo. Tente de novo.";

  // ---- Fichas ----
  const fichas = () => [...lista.querySelectorAll(".ficha")];
  const ocupadas = () => fichas().filter((f) => !f.classList.contains("recusada")).length;

  function criarFicha(nome) {
    const li = document.createElement("li");
    li.className = "ficha";
    li.innerHTML = '<span class="ficha-nome"></span><span class="ficha-estado"></span><span class="ficha-linha" aria-hidden="true"></span>'
      + '<button class="ficha-tirar" type="button" data-tirar>Remover<span class="leitor"></span></button>';
    li.querySelector(".ficha-nome").textContent = nome;
    li.querySelector(".leitor").textContent = " " + nome;
    lista.append(li);
    return li;
  }
  const estado = (li, classe, rotulo, andamento) => {
    li.classList.remove("enviando", "examinando", "pronta", "recusada");
    if (classe) li.classList.add(classe);
    li.querySelector(".ficha-estado").textContent = rotulo;
    if (andamento !== undefined) li.style.setProperty("--andamento", String(andamento));
  };

  // ---- Envio em partes ----
  const fila = [];
  let trabalhando = false;

  async function enviar(li, arquivo) {
    li._controle = new AbortController();
    const sinal = li._controle.signal;
    estado(li, "enviando", "Preparando…", 0);
    const ini = await chamar(cfg.api, {
      method: "POST", signal: sinal, headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ nome: arquivo.name, tamanho: arquivo.size }),
    });
    if (ini.status !== 201) return estado(li, "recusada", "Recusado: " + mensagem(ini), 0);
    li.dataset.codigo = ini.corpo.codigo;
    const parte = ini.corpo.parte || cfg.parte;
    let inicio = 0;
    let tentativas = 0;
    while (inicio < arquivo.size) {
      const fim = Math.min(inicio + parte, arquivo.size);
      if (fim === arquivo.size) estado(li, "examinando", "Examinando com antivírus…", 1);
      let res;
      try {
        res = await chamar(`${cfg.api}/${li.dataset.codigo}?inicio=${inicio}`, {
          method: "POST", signal: sinal, headers: { "Content-Type": "application/octet-stream" }, body: arquivo.slice(inicio, fim),
        });
      } catch (e) {
        if (sinal.aborted) return;
        // Rede caiu: tenta de novo a mesma parte, esperando um pouco mais a cada vez
        if (++tentativas > 4) return estado(li, "recusada", "A conexão caiu. Remova e anexe de novo.", 0);
        estado(li, "enviando", "Conexão instável, tentando de novo…");
        await new Promise((ok) => setTimeout(ok, 1500 * tentativas));
        continue;
      }
      tentativas = 0;
      if (res.status === 409 && Number.isInteger(res.corpo.recebido)) { inicio = res.corpo.recebido; continue; } // retoma de onde o servidor parou
      if (res.status === 200 && res.corpo.estado === "recebendo") {
        inicio = res.corpo.recebido;
        const p = inicio / arquivo.size;
        estado(li, "enviando", `Enviando ${Math.floor(p * 100)}%`, p);
        continue;
      }
      // Chegou tudo: o exame roda na fila do servidor e aqui só se acompanha
      if (res.status === 202 && res.corpo.estado === "examinando") {
        document.dispatchEvent(new CustomEvent("ps:arquivos-enviados")); // o alerta de processamento do painel acompanha
        return acompanhar(li, arquivo, sinal);
      }
      return decidir(li, arquivo, res);
    }
  }

  // Resultado do exame: aprovado vira campo do formulário; recusado mostra o motivo
  function decidir(li, arquivo, res) {
    if (res.corpo.estado === "aprovado") {
      estado(li, "pronta", `Pronto (${tamanhoLegivel(arquivo.size)})`, 1);
      const campo = document.createElement("input");
      Object.assign(campo, { type: "hidden", name: cfg.campo || "arquivos[]", value: li.dataset.codigo });
      li.append(campo);
      limparErro();
      zona.dispatchEvent(new CustomEvent("envio:mudou", { bubbles: true }));
      return;
    }
    delete li.dataset.codigo; // recusado: o servidor já apagou da quarentena
    estado(li, "recusada", "Recusado: " + mensagem(res), 0);
  }

  // Pergunta ao servidor como está o exame: começa rápido e vai espaçando (até 5 s), por até 20 minutos.
  // Queda de rede não desiste: tenta de novo na próxima volta.
  const ESPERAS = [800, 1200, 1500, 2000, 3000, 4000, 5000];
  const LIMITE_EXAME = 20 * 60 * 1000;
  async function acompanhar(li, arquivo, sinal) {
    estado(li, "examinando", "Examinando com antivírus…", 1);
    const inicio = Date.now();
    for (let volta = 0; ; volta++) {
      await new Promise((ok) => setTimeout(ok, ESPERAS[Math.min(volta, ESPERAS.length - 1)]));
      if (sinal.aborted || !li.isConnected) return;
      if (Date.now() - inicio > LIMITE_EXAME) {
        return estado(li, "recusada", "O exame está demorando demais. Remova e anexe de novo daqui a pouco.", 0);
      }
      let res;
      try {
        res = await chamar(`${cfg.api}/${li.dataset.codigo}`, { method: "GET", signal: sinal });
      } catch (e) {
        if (sinal.aborted) return;
        continue;
      }
      if (res.status === 200 && res.corpo.estado === "examinando") {
        if (Date.now() - inicio > 60000) estado(li, "examinando", "Ainda examinando (arquivo grande leva alguns minutos)…", 1);
        continue;
      }
      if (res.status >= 500 || res.status === 429) continue; // servidor ocupado: tenta de novo
      return decidir(li, arquivo, res);
    }
  }

  async function andarFila() {
    if (trabalhando) return;
    trabalhando = true;
    while (fila.length) {
      const [li, arquivo] = fila.shift();
      if (!li.isConnected) continue;
      try { await enviar(li, arquivo); } catch (e) { if (li.isConnected && !li._controle?.signal.aborted) estado(li, "recusada", "Não foi possível enviar este arquivo. Tente de novo.", 0); }
    }
    trabalhando = false;
  }

  // Um arquivo só (ex.: capa): o novo toma o lugar do anterior
  const tirar = (li) => {
    li._controle?.abort();
    if (li.dataset.codigo) chamar(`${cfg.api}/${li.dataset.codigo}`, { method: "DELETE" }).catch(() => {});
    li.remove();
  };

  async function receber(arquivos) {
    if (zona.closest(".recusado")) return;
    if (cfg.max === 1 && arquivos.length) { arquivos = arquivos.slice(0, 1); fichas().forEach(tirar); }
    for (const arquivo of arquivos) {
      const li = criarFicha(arquivo.name);
      if (ocupadas() > cfg.max) { estado(li, "recusada", `Envie no máximo ${cfg.max} arquivos por vez.`, 0); continue; }
      const motivo = await triagem(arquivo);
      if (motivo) { estado(li, "recusada", motivo, 0); continue; }
      estado(li, "enviando", "Na fila", 0);
      fila.push([li, arquivo]);
    }
    andarFila();
  }

  // ---- Interações ----
  seletor.addEventListener("change", () => { receber([...seletor.files]); seletor.value = ""; });
  ["dragenter", "dragover"].forEach((ev) => soltar.addEventListener(ev, (e) => { e.preventDefault(); soltar.classList.add("sobre"); }));
  ["dragleave", "drop"].forEach((ev) => soltar.addEventListener(ev, () => soltar.classList.remove("sobre")));
  soltar.addEventListener("drop", (e) => { e.preventDefault(); receber([...e.dataTransfer.files]); });

  lista.addEventListener("click", (e) => {
    const botao = e.target.closest("[data-tirar]");
    if (!botao) return;
    const li = botao.closest(".ficha");
    // Pronto ou a meio caminho: avisa o servidor para apagar da quarentena
    const proxima = li.nextElementSibling?.querySelector("[data-tirar]") || li.previousElementSibling?.querySelector("[data-tirar]") || seletor;
    tirar(li);
    proxima.focus();
    zona.dispatchEvent(new CustomEvent("envio:mudou", { bubbles: true }));
  });

  const pendentes = () => fichas().some((f) => f.classList.contains("enviando") || f.classList.contains("examinando"));
  const prontas = () => fichas().filter((f) => f.classList.contains("pronta")).length;
  function mostrarErro(msg) {
    erro.textContent = msg;
    zona.classList.add("com-erro");
    seletor.setAttribute("aria-invalid", "true");
  }
  function limparErro() {
    erro.textContent = "";
    zona.classList.remove("com-erro");
    seletor.removeAttribute("aria-invalid");
  }

  // O resto do formulário já passou na validação; aqui só a parte dos arquivos
  form.addEventListener("conta:antes-de-enviar", (e) => {
    if (zona.closest(".recusado")) return; // "Não informar" marcado: nada a enviar
    let msg = "";
    if (pendentes()) msg = "Espere os arquivos terminarem de subir.";
    else if (!prontas() && cfg.minimo !== 0) msg = "Anexe pelo menos um arquivo."; // minimo 0: anexar é opcional (editor do acervo)
    if (!msg) return;
    e.preventDefault();
    mostrarErro(msg);
    zona.scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
    seletor.focus({ preventScroll: true });
  });

  window.addEventListener("beforeunload", (e) => { if (pendentes()) e.preventDefault(); });
})();
