/* Lista de opções própria (padrão ARIA "select-only combobox") por cima do <select> nativo.
   O <select> continua no formulário e é a fonte da verdade: o valor enviado, a validação do
   conta.js (eventos change/input) e o erro do servidor (aria-invalid) passam por ele. Sem JS, fica o nativo.
   Com mais de BUSCA_A_PARTIR opções, a lista ganha um campo de busca (sem diferenciar acentos).
   Opção desabilitada no <select> aparece na lista, apagada, e não pode ser escolhida (clique, teclado ou letra). */
(() => {
  "use strict";
  let seq = 0;
  const BUSCA_A_PARTIR = 6;
  const normalizar = (t) => t.normalize("NFD").replace(/\p{Diacritic}/gu, "").toLocaleLowerCase("pt-BR");

  function montar(select) {
    // Lista solta (ex.: filtros do painel, marcada com data-lista): ganha a caixa aqui; "compacta" = tamanho de barra
    if (!select.closest(".lista-caixa")) {
      const envolve = document.createElement("span");
      envolve.className = "lista-caixa" + (select.dataset.lista === "compacta" ? " compacta" : "");
      select.before(envolve);
      envolve.append(select);
    }
    const caixa = select.closest(".lista-caixa");
    const id = select.id || `lista-${++seq}`;
    const rotulo = document.querySelector(`label[for="${id}"]`);
    if (rotulo && !rotulo.id) rotulo.id = `rotulo-${id}`;

    const botao = document.createElement("button");
    botao.type = "button";
    botao.className = "lista-botao";
    botao.id = `${id}-botao`;
    botao.setAttribute("role", "combobox");
    botao.setAttribute("aria-haspopup", "listbox");
    botao.setAttribute("aria-expanded", "false");
    botao.setAttribute("aria-controls", `${id}-opcoes`);
    if (rotulo) botao.setAttribute("aria-labelledby", `${rotulo.id} ${botao.id}`);
    const desc = select.getAttribute("aria-describedby");
    if (desc) botao.setAttribute("aria-describedby", desc);

    const painel = document.createElement("ul");
    painel.className = "lista-opcoes";
    painel.id = `${id}-opcoes`;
    painel.setAttribute("role", "listbox");
    painel.tabIndex = -1;
    painel.hidden = true;
    if (rotulo) painel.setAttribute("aria-labelledby", rotulo.id);

    // A primeira opção vazia vira o texto de "nada escolhido", não um item da lista.
    // Em filtros (data-lista-todos) ela é uma escolha de verdade ("Todas as ações"): fica na lista e sem cor de vazio.
    const todos = select.hasAttribute("data-lista-todos");
    const opcoes = [...select.options].filter((o) => todos || o.value !== "");
    const vazio = [...select.options].find((o) => o.value === "")?.textContent || "Escolha uma opção";
    const itens = opcoes.map((o, i) => {
      const li = document.createElement("li");
      li.id = `${id}-op-${i}`;
      li.setAttribute("role", "option");
      li.dataset.valor = o.value;
      li.textContent = o.textContent;
      if (o.disabled) li.setAttribute("aria-disabled", "true");
      painel.append(li);
      return li;
    });

    // Busca: o campo assume o papel de combobox enquanto a lista está aberta
    const buscavel = itens.length >= BUSCA_A_PARTIR;
    let campo = null;
    let nada = null;
    if (buscavel) {
      const topo = document.createElement("li");
      topo.className = "lista-busca";
      topo.setAttribute("role", "presentation");
      campo = document.createElement("input");
      Object.assign(campo, { type: "search", placeholder: "Buscar", autocomplete: "off", spellcheck: false });
      campo.setAttribute("role", "combobox");
      campo.setAttribute("aria-autocomplete", "list");
      campo.setAttribute("aria-expanded", "true");
      campo.setAttribute("aria-controls", painel.id);
      campo.setAttribute("aria-label", `Buscar em ${rotulo?.textContent.trim() || "opções"}`);
      topo.append(campo);
      nada = document.createElement("li");
      nada.className = "lista-nada";
      nada.setAttribute("role", "presentation");
      nada.textContent = "Nenhuma opção encontrada.";
      nada.hidden = true;
      painel.prepend(topo);
      painel.append(nada);
    }

    select.classList.add("lista-nativa");
    select.tabIndex = -1;
    select.setAttribute("aria-hidden", "true");
    caixa.classList.add("com-lista");
    caixa.append(botao, painel);

    let ativo = -1;
    let busca = "";
    let relogio = 0;

    const pintar = () => {
      const i = opcoes.findIndex((o) => o.value === select.value);
      botao.textContent = i >= 0 ? opcoes[i].textContent : vazio;
      botao.classList.toggle("vazio", i < 0);
      itens.forEach((li, j) => li.setAttribute("aria-selected", String(j === i)));
    };
    const foco = () => (campo && !painel.hidden ? campo : botao);
    const livre = (li) => !!li && !li.hidden && li.getAttribute("aria-disabled") !== "true";
    const visiveis = () => itens.filter(livre); // só as que podem ser escolhidas
    const marcar = (i) => {
      ativo = livre(itens[i]) ? i : -1;
      itens.forEach((li, j) => li.classList.toggle("ativa", j === ativo));
      if (ativo < 0) { foco().removeAttribute("aria-activedescendant"); return; }
      foco().setAttribute("aria-activedescendant", itens[ativo].id);
      itens[ativo].scrollIntoView({ block: "nearest" });
    };
    // Andar só pelas opções que a busca deixou à vista
    const mover = (passo) => {
      const v = visiveis();
      if (!v.length) return;
      const p = v.indexOf(itens[ativo]);
      marcar(itens.indexOf(v[p < 0 ? 0 : Math.max(0, Math.min(v.length - 1, p + passo))]));
    };
    const extremo = (fim) => { const v = visiveis(); if (v.length) marcar(itens.indexOf(v[fim ? v.length - 1 : 0])); };
    const filtrar = () => {
      const q = normalizar(campo.value.trim());
      itens.forEach((li) => { li.hidden = q !== "" && !normalizar(li.textContent).includes(q); });
      const v = visiveis();
      nada.hidden = itens.some((li) => !li.hidden);
      const atual = itens.findIndex((li) => li.dataset.valor === select.value && !li.hidden);
      marcar(atual >= 0 && q === "" ? atual : v.length ? itens.indexOf(v[0]) : -1);
    };
    const aberto = () => !painel.hidden;
    const abrir = (i) => {
      if (!itens.length) return;
      painel.hidden = false;
      botao.setAttribute("aria-expanded", "true");
      // Abre para cima quando não cabe embaixo
      const sobra = window.innerHeight - botao.getBoundingClientRect().bottom;
      caixa.classList.toggle("para-cima", sobra < Math.min(painel.scrollHeight, 340) + 16);
      if (campo) { campo.value = ""; itens.forEach((li) => { li.hidden = false; }); nada.hidden = true; botao.removeAttribute("aria-activedescendant"); }
      const atual = opcoes.findIndex((o) => o.value === select.value);
      const primeira = itens.findIndex(livre);
      const pedida = i === 0 ? primeira : i;
      marcar(pedida ?? (livre(itens[atual]) ? atual : primeira));
      campo?.focus();
    };
    const fechar = () => {
      const devolver = campo && document.activeElement === campo;
      campo?.removeAttribute("aria-activedescendant");
      painel.hidden = true;
      if (devolver) botao.focus();
      botao.setAttribute("aria-expanded", "false");
      botao.removeAttribute("aria-activedescendant");
    };
    const escolher = (i) => {
      if (!opcoes[i] || opcoes[i].disabled) return;
      const valor = opcoes[i].value;
      if (select.value !== valor) {
        select.value = valor;
        select.dispatchEvent(new Event("input", { bubbles: true }));
        select.dispatchEvent(new Event("change", { bubbles: true }));
      }
      pintar();
      fechar();
      botao.focus();
    };
    // Digitar letras pula para a opção que começa assim (como no select nativo)
    const procurar = (letra) => {
      clearTimeout(relogio);
      busca += letra.toLocaleLowerCase("pt-BR");
      relogio = setTimeout(() => { busca = ""; }, 600);
      const ini = aberto() ? ativo : -1;
      const ordem = [...itens.slice(ini + 1), ...itens.slice(0, ini + 1)];
      const achou = ordem.filter(livre).find((li) => li.textContent.toLocaleLowerCase("pt-BR").startsWith(busca));
      if (!achou) return;
      const i = itens.indexOf(achou);
      if (aberto()) marcar(i); else escolher(i);
    };

    botao.addEventListener("click", () => (aberto() ? fechar() : abrir()));
    botao.addEventListener("keydown", (e) => {
      const k = e.key;
      if (!aberto()) {
        if (["ArrowDown", "ArrowUp", "Enter", " "].includes(k)) { e.preventDefault(); abrir(k === "ArrowUp" ? 0 : undefined); }
        else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) procurar(k);
        return;
      }
      if (k === "ArrowDown") { e.preventDefault(); mover(1); }
      else if (k === "ArrowUp") { e.preventDefault(); mover(-1); }
      else if (k === "Home" || k === "PageUp") { e.preventDefault(); extremo(false); }
      else if (k === "End" || k === "PageDown") { e.preventDefault(); extremo(true); }
      else if (k === "Enter" || k === " ") { e.preventDefault(); escolher(ativo); }
      else if (k === "Escape") { e.preventDefault(); fechar(); }
      else if (k === "Tab") { escolher(ativo); }
      else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) procurar(k);
    });
    if (campo) {
      // Letra digitada no botão fechado abre a lista já buscando
      botao.addEventListener("keydown", (e) => {
        if (aberto() || e.key.length !== 1 || e.key === " " || e.ctrlKey || e.metaKey || e.altKey) return;
        e.preventDefault(); e.stopImmediatePropagation();
        abrir(); campo.value = e.key; filtrar();
      }, true);
      campo.addEventListener("input", filtrar);
      campo.addEventListener("keydown", (e) => {
        const k = e.key;
        if (k === "ArrowDown") { e.preventDefault(); mover(1); }
        else if (k === "ArrowUp") { e.preventDefault(); mover(-1); }
        else if (k === "PageUp") { e.preventDefault(); extremo(false); }
        else if (k === "PageDown") { e.preventDefault(); extremo(true); }
        else if (k === "Enter") { e.preventDefault(); if (ativo >= 0) escolher(ativo); }
        else if (k === "Escape") { e.preventDefault(); e.stopPropagation(); fechar(); }
        else if (k === "Tab") { fechar(); }
      });
      campo.addEventListener("blur", () => setTimeout(() => { if (!caixa.contains(document.activeElement)) fechar(); }));
    }
    painel.addEventListener("mousedown", (e) => { if (e.target !== campo) e.preventDefault(); }); // não tira o foco do botão/busca
    painel.addEventListener("click", (e) => {
      const li = e.target.closest("[role=option]");
      if (li) escolher(itens.indexOf(li));
    });
    painel.addEventListener("mousemove", (e) => {
      const li = e.target.closest("[role=option]");
      if (li && itens.indexOf(li) !== ativo) marcar(itens.indexOf(li));
    });
    botao.addEventListener("blur", () => setTimeout(() => { if (!caixa.contains(document.activeElement)) fechar(); }));
    document.addEventListener("pointerdown", (e) => { if (aberto() && !caixa.contains(e.target)) fechar(); });

    // O validador foca o <select> no erro e o rótulo aponta para ele: o foco vai para o botão
    select.addEventListener("focus", () => botao.focus());
    // Erro marcado no <select> (pelo servidor ou pelo validador) aparece no botão
    const espelhar = () => {
      if (select.getAttribute("aria-invalid") === "true") botao.setAttribute("aria-invalid", "true");
      else botao.removeAttribute("aria-invalid");
      botao.disabled = select.disabled; // "Não informar" desabilita o <select>: o botão acompanha
      if (select.disabled && aberto()) fechar();
    };
    new MutationObserver(espelhar).observe(select, { attributes: true, attributeFilter: ["aria-invalid", "disabled"] });
    select.form?.addEventListener("reset", () => setTimeout(pintar));
    // Valor trocado por código (sem "change"): quem trocou avisa com "lista:pintar"
    select.addEventListener("lista:pintar", pintar);
    espelhar();
    pintar();
  }

  document.querySelectorAll(".lista-caixa > select, select[data-lista]:not([multiple])").forEach(montar);
  // Lista que vale na hora (ex.: "Por página"): escolher já envia o formulário dela
  document.addEventListener("change", (e) => {
    if (e.target instanceof HTMLSelectElement && e.target.matches("[data-enviar-ao-mudar]")) e.target.form?.requestSubmit();
  });
  // Listas criadas depois (ex.: barra do editor de texto) chamam este mesmo componente
  window.psLista = (select) => { if (!select.closest(".lista-caixa") || !select.parentElement.querySelector(".lista-botao")) montar(select); };
})();
