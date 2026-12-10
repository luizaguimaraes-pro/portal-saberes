/* Editor de texto do acervo: contenteditable com uma barra enxuta (o que o site sabe mostrar).
   O HTML vai num <textarea> escondido; o servidor limpa de novo com uma lista fechada de tags
   (Envio\SalvarConteudo). Colar entra como texto puro: nada de estilo trazido de outro lugar.
   Marcação: [data-editor-texto] > [data-barra] + [data-area] + textarea. */
(() => {
  "use strict";
  const BLOCOS = { p: "Parágrafo", h2: "Título", h3: "Subtítulo", blockquote: "Citação" };

  function montar(raiz) {
    const area = raiz.querySelector("[data-area]");
    const campo = raiz.querySelector("textarea");
    const barra = raiz.querySelector("[data-barra]");
    const contador = raiz.querySelector("[data-contador]");
    const exec = (cmd, valor = null) => { area.focus(); document.execCommand(cmd, false, valor); sincronizar(); estado(); };
    document.execCommand("defaultParagraphSeparator", false, "p");

    const escapar = (t) => t.replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]));
    function sincronizar() {
      campo.value = area.innerHTML.trim() === "<p><br></p>" ? "" : area.innerHTML;
      const vazio = !area.innerText.trim();
      area.classList.toggle("vazia", vazio);
      if (!vazio) marcar(raiz.closest(".campo"), "");
      if (contador) {
        const n = (area.innerText.trim().match(/\S+/g) || []).length;
        const min = Math.max(1, Math.round(n / 200));
        contador.textContent = n === 0 ? "" : `${n === 1 ? "1 palavra" : `${n} palavras`}, cerca de ${min} min de leitura`;
      }
    }
    if (!area.innerHTML.trim()) area.innerHTML = "<p><br></p>";

    // Barra
    const seletor = document.createElement("select");
    seletor.className = "editor-bloco";
    seletor.setAttribute("aria-label", "Tipo de bloco");
    Object.entries(BLOCOS).forEach(([v, r]) => seletor.append(new Option(r, v)));
    seletor.addEventListener("change", () => exec("formatBlock", `<${seletor.value}>`));
    const grupoBloco = document.createElement("span");
    grupoBloco.className = "editor-grupo editor-grupo-bloco";
    grupoBloco.append(seletor);
    barra.prepend(grupoBloco);
    seletor.dataset.lista = "compacta"; // lista própria do portal (assets/js/seletor.js), igual às outras
    window.psLista?.(seletor);
    const botoes = [...barra.querySelectorAll("[data-cmd]")];
    // Atalhos no formato do sistema (⌘ no Mac)
    const mac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
    botoes.forEach((b) => { if (mac && b.dataset.atalho) b.dataset.atalho = b.dataset.atalho.replace("Ctrl+", "⌘").replace("Shift+", "⇧"); });

    barra.addEventListener("mousedown", (e) => { if (e.target.closest("button") && !e.target.closest(".editor-link")) e.preventDefault(); }); // mantém a seleção
    barra.addEventListener("click", (e) => {
      const b = e.target.closest("[data-cmd]");
      if (!b || b.disabled) return;
      const cmd = b.dataset.cmd;
      if (cmd === "link") return abrirLink();
      if (cmd === "removeFormat") { exec("removeFormat"); exec("unlink"); return; }
      exec(cmd);
    });

    // Barra de ferramentas (padrão ARIA): Tab entra e sai; setas andam entre os controles
    const controles = () => [barra.querySelector(".lista-botao"), ...botoes].filter((c) => c && !c.disabled && !c.closest("[hidden]"));
    const ativar = (alvo) => controles().forEach((c) => { c.tabIndex = c === alvo ? 0 : -1; });
    ativar(controles()[0]);
    barra.addEventListener("focusin", (e) => { if (controles().includes(e.target)) ativar(e.target); });
    barra.addEventListener("keydown", (e) => {
      if (!["ArrowLeft", "ArrowRight", "Home", "End"].includes(e.key) || e.target.closest(".editor-link") || e.target.getAttribute("aria-expanded") === "true") return;
      const lista = controles();
      const i = lista.indexOf(e.target);
      if (i < 0) return;
      e.preventDefault();
      const prox = e.key === "Home" ? 0 : e.key === "End" ? lista.length - 1 : (i + (e.key === "ArrowRight" ? 1 : -1) + lista.length) % lista.length;
      lista[prox].focus();
    });

    // Link: painel próprio (em vez de prompt), com validação no campo
    const painelLink = document.createElement("div");
    painelLink.className = "editor-link";
    painelLink.hidden = true;
    painelLink.setAttribute("role", "group");
    painelLink.setAttribute("aria-label", "Link");
    const uid = (area.id || "editor") + "-link";
    painelLink.innerHTML = `<div class="editor-link-campos">
        <div class="campo editor-link-texto" hidden><label for="${uid}-texto">Texto do link</label><input type="text" id="${uid}-texto" maxlength="200" placeholder="Informe o texto" autocomplete="off"></div>
        <div class="campo"><label for="${uid}-url">Endereço</label><input type="text" inputmode="url" id="${uid}-url" maxlength="500" placeholder="Informe o endereço" autocomplete="off" spellcheck="false" aria-describedby="${uid}-erro"></div>
      </div>
      <p class="campo-erro" id="${uid}-erro"></p>
      <div class="editor-link-acoes"><button type="button" class="button button-primary" data-aplicar>Aplicar</button><button type="button" class="button" data-remover hidden>Remover link</button><button type="button" class="button-link" data-cancelar>Cancelar</button></div>`;
    barra.append(painelLink);
    const campoUrl = painelLink.querySelector(`#${uid}-url`);
    const campoTexto = painelLink.querySelector(`#${uid}-texto`);
    const blocoTexto = painelLink.querySelector(".editor-link-texto");
    const erroLink = painelLink.querySelector(".campo-erro");
    const botaoLink = botoes.find((b) => b.dataset.cmd === "link");
    let intervalo = null;
    let ancora = null;

    const erroNoLink = (msg, campo = campoUrl) => {
      erroLink.textContent = msg;
      painelLink.querySelectorAll(".campo").forEach((c) => c.classList.toggle("com-erro", !!msg && c.contains(campo)));
      [campoUrl, campoTexto].forEach((c) => (msg && c === campo ? c.setAttribute("aria-invalid", "true") : c.removeAttribute("aria-invalid")));
      if (msg) campo.focus();
    };
    // Aceita https://, http:// e mailto:; "www.exemplo.org" ganha https:// sozinho
    const normalizarUrl = (v) => {
      v = v.trim();
      if (/^[\w-]+(\.[\w-]+)+(\/\S*)?$/i.test(v)) v = "https://" + v;
      if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) v = "mailto:" + v;
      return /^(https?:\/\/[^\s"<>]+\.[^\s"<>]+|mailto:[^\s@"<>]+@[^\s@"<>]+\.[^\s"<>]+)$/i.test(v) ? v : "";
    };
    function abrirLink() {
      const sel = window.getSelection();
      if (!sel.rangeCount || !area.contains(sel.anchorNode)) { area.focus(); return; }
      intervalo = sel.getRangeAt(0).cloneRange();
      ancora = sel.anchorNode.nodeType === 1 ? sel.anchorNode.closest("a") : sel.anchorNode.parentElement?.closest("a");
      if (ancora && sel.isCollapsed) { intervalo.selectNodeContents(ancora); }
      blocoTexto.hidden = !intervalo.collapsed;
      campoTexto.value = "";
      campoUrl.value = ancora?.getAttribute("href") || "";
      painelLink.querySelector("[data-remover]").hidden = !ancora;
      erroNoLink("");
      painelLink.hidden = false;
      botaoLink.setAttribute("aria-expanded", "true");
      (blocoTexto.hidden ? campoUrl : campoTexto).focus();
    }
    function fecharLink(devolverFoco = true) {
      painelLink.hidden = true;
      botaoLink.setAttribute("aria-expanded", "false");
      if (devolverFoco && intervalo) { area.focus(); const sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(intervalo); }
    }
    function aplicarLink() {
      if (!blocoTexto.hidden && !campoTexto.value.trim()) return erroNoLink("Escreva o texto que vai aparecer no lugar do link.", campoTexto);
      const url = normalizarUrl(campoUrl.value);
      if (!campoUrl.value.trim()) return erroNoLink("Informe o endereço do link.");
      if (!url) return erroNoLink("Use um endereço completo, como https://www.exemplo.org, ou um e-mail.");
      fecharLink();
      if (!blocoTexto.hidden) exec("insertHTML", `<a href="${escapar(url)}">${escapar(campoTexto.value.trim())}</a>`);
      else exec("createLink", url);
    }
    painelLink.addEventListener("click", (e) => {
      if (e.target.closest("[data-aplicar]")) aplicarLink();
      else if (e.target.closest("[data-cancelar]")) fecharLink();
      else if (e.target.closest("[data-remover]")) { fecharLink(); exec("unlink"); }
    });
    painelLink.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && e.target.matches("input")) { e.preventDefault(); aplicarLink(); }
      else if (e.key === "Escape") { e.preventDefault(); fecharLink(); }
    });
    painelLink.addEventListener("input", () => { if (erroLink.textContent) erroNoLink(""); });

    // Botões refletem o texto selecionado; desfazer/refazer só quando há o que fazer
    function estado() {
      if (!area.contains(window.getSelection().anchorNode)) return;
      botoes.forEach((b) => {
        const cmd = b.dataset.cmd;
        if (b.hasAttribute("aria-pressed")) b.setAttribute("aria-pressed", String(document.queryCommandState(cmd)));
        if (cmd === "undo" || cmd === "redo") b.disabled = !document.queryCommandEnabled(cmd);
      });
      const noLink = !!window.getSelection().anchorNode?.parentElement?.closest("a");
      botaoLink.classList.toggle("ativo", noLink);
      const bloco = String(document.queryCommandValue("formatBlock")).toLowerCase().replace(/[<>]/g, "");
      const valor = BLOCOS[bloco] ? bloco : "p";
      if (seletor.value !== valor) { seletor.value = valor; seletor.dispatchEvent(new Event("lista:pintar")); }
    }
    document.addEventListener("selectionchange", estado);
    area.addEventListener("input", estado);

    area.addEventListener("input", sincronizar);
    area.addEventListener("keydown", (e) => {
      if (!(e.ctrlKey || e.metaKey)) return;
      const k = e.key.toLowerCase();
      if (k === "k") { e.preventDefault(); abrirLink(); }
      else if (e.shiftKey && (e.code === "Digit8" || k === "*")) { e.preventDefault(); exec("insertUnorderedList"); }
      else if (e.shiftKey && (e.code === "Digit7" || k === "&")) { e.preventDefault(); exec("insertOrderedList"); }
    });
    // Colar: só o texto, um parágrafo por bloco de linhas
    area.addEventListener("paste", (e) => {
      e.preventDefault();
      const texto = (e.clipboardData || window.clipboardData).getData("text/plain");
      const partes = texto.replace(/\r\n?/g, "\n").split(/\n{2,}/).map((p) => p.trim()).filter(Boolean);
      if (partes.length <= 1) document.execCommand("insertText", false, texto);
      else document.execCommand("insertHTML", false, partes.map((p) => `<p>${escapar(p).replace(/\n/g, "<br>")}</p>`).join(""));
      sincronizar();
    });
    // Arquivos não entram arrastados no texto: vão na seção de arquivos (passam pelo antivírus)
    area.addEventListener("drop", (e) => { if (e.dataTransfer?.files?.length) e.preventDefault(); });
    raiz.closest("form")?.addEventListener("submit", sincronizar);
    sincronizar();
  }

  // Erro ao lado do campo, no mesmo formato do validador das telas de conta
  function marcar(campo, msg) {
    if (!campo) return;
    campo.classList.toggle("com-erro", !!msg);
    const erro = campo.querySelector(".campo-erro");
    if (erro) erro.textContent = msg;
  }

  // Publicar (ou mandar para a curadoria) pede texto e área; o rascunho só pede título. O servidor confere de novo.
  function regrasDePublicacao(form) {
    let acao = "";
    form.addEventListener("click", (e) => { const b = e.target.closest('button[name="acao"]'); if (b) acao = b.value; });
    const area = form.querySelector("[data-area]");
    const areas = form.querySelector("[data-areas]");
    areas?.addEventListener("change", () => { if (areas.querySelector("input:checked")) marcar(areas, ""); });
    form.addEventListener("conta:antes-de-enviar", (e) => {
      if (acao === "rascunho") return;
      const problemas = [];
      if (area && !area.innerText.trim()) { marcar(area.closest(".campo"), "Escreva o texto antes de publicar."); problemas.push(area); }
      if (areas && areas.querySelector("input") && !areas.querySelector("input:checked")) { marcar(areas, "Escolha pelo menos uma área."); problemas.push(areas.querySelector("input")); }
      if (!problemas.length) return;
      e.preventDefault();
      form.psIrParaErro ? form.psIrParaErro() : problemas[0].focus();
    });
  }

  document.querySelectorAll("[data-editor-texto]").forEach(montar);
  document.querySelectorAll("form.ps-editor-form").forEach(regrasDePublicacao);
})();
