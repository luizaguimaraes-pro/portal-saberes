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
        contador.textContent = n === 1 ? "1 palavra" : `${n} palavras`;
      }
    }
    if (!area.innerHTML.trim()) area.innerHTML = "<p><br></p>";

    // Barra
    const seletor = document.createElement("select");
    seletor.className = "editor-bloco";
    seletor.setAttribute("aria-label", "Tipo de bloco");
    Object.entries(BLOCOS).forEach(([v, r]) => seletor.append(new Option(r, v)));
    seletor.addEventListener("change", () => exec("formatBlock", `<${seletor.value}>`));
    barra.prepend(seletor);
    seletor.dataset.lista = "compacta"; // lista própria do portal (assets/js/seletor.js), igual às outras
    window.psLista?.(seletor);
    const botoes = [...barra.querySelectorAll("[data-cmd]")];
    barra.addEventListener("mousedown", (e) => { if (e.target.closest("button")) e.preventDefault(); }); // mantém a seleção
    barra.addEventListener("click", (e) => {
      const b = e.target.closest("[data-cmd]");
      if (!b) return;
      const cmd = b.dataset.cmd;
      if (cmd === "link") return link();
      exec(cmd);
    });

    function link() {
      const sel = window.getSelection();
      if (!sel.rangeCount || sel.isCollapsed) { alert("Selecione o texto que vai virar link."); return; }
      const atual = sel.anchorNode?.parentElement?.closest("a")?.getAttribute("href") || "https://";
      const url = prompt("Endereço do link (https://… ou mailto:…)", atual);
      if (url === null) return;
      if (url.trim() === "") return exec("unlink");
      if (!/^(https?:\/\/|mailto:)[^\s"<>]+$/i.test(url.trim())) { alert("Use um endereço que comece com https:// ou mailto:"); return; }
      exec("createLink", url.trim());
    }

    // Botões refletem o texto selecionado
    function estado() {
      if (!area.contains(window.getSelection().anchorNode)) return;
      botoes.forEach((b) => {
        if (["bold", "italic", "insertUnorderedList", "insertOrderedList"].includes(b.dataset.cmd)) b.setAttribute("aria-pressed", String(document.queryCommandState(b.dataset.cmd)));
      });
      const bloco = String(document.queryCommandValue("formatBlock")).toLowerCase().replace(/[<>]/g, "");
      const valor = BLOCOS[bloco] ? bloco : "p";
      if (seletor.value !== valor) { seletor.value = valor; seletor.dispatchEvent(new Event("lista:pintar")); }
    }
    document.addEventListener("selectionchange", estado);

    area.addEventListener("input", sincronizar);
    area.addEventListener("keydown", (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") { e.preventDefault(); link(); }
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
