/* Lista de opções própria (padrão ARIA "select-only combobox") por cima do <select> nativo.
   O <select> continua no formulário e é a fonte da verdade: o valor enviado, a validação do
   conta.js (eventos change/input) e o erro do servidor (aria-invalid) passam por ele. Sem JS, fica o nativo. */
(() => {
  "use strict";
  let seq = 0;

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

    // A primeira opção vazia vira o texto de "nada escolhido", não um item da lista
    const opcoes = [...select.options].filter((o) => o.value !== "");
    const vazio = [...select.options].find((o) => o.value === "")?.textContent || "Escolha uma opção";
    const itens = opcoes.map((o, i) => {
      const li = document.createElement("li");
      li.id = `${id}-op-${i}`;
      li.setAttribute("role", "option");
      li.dataset.valor = o.value;
      li.textContent = o.textContent;
      painel.append(li);
      return li;
    });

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
    const marcar = (i) => {
      ativo = Math.max(0, Math.min(itens.length - 1, i));
      itens.forEach((li, j) => li.classList.toggle("ativa", j === ativo));
      botao.setAttribute("aria-activedescendant", itens[ativo].id);
      itens[ativo].scrollIntoView({ block: "nearest" });
    };
    const aberto = () => !painel.hidden;
    const abrir = (i) => {
      if (!itens.length) return;
      painel.hidden = false;
      botao.setAttribute("aria-expanded", "true");
      // Abre para cima quando não cabe embaixo
      const sobra = window.innerHeight - botao.getBoundingClientRect().bottom;
      caixa.classList.toggle("para-cima", sobra < Math.min(painel.scrollHeight, 340) + 16);
      const atual = opcoes.findIndex((o) => o.value === select.value);
      marcar(i ?? (atual >= 0 ? atual : 0));
    };
    const fechar = () => {
      painel.hidden = true;
      botao.setAttribute("aria-expanded", "false");
      botao.removeAttribute("aria-activedescendant");
    };
    const escolher = (i) => {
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
      const achou = ordem.find((li) => li.textContent.toLocaleLowerCase("pt-BR").startsWith(busca));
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
      if (k === "ArrowDown") { e.preventDefault(); marcar(ativo + 1); }
      else if (k === "ArrowUp") { e.preventDefault(); marcar(ativo - 1); }
      else if (k === "Home" || k === "PageUp") { e.preventDefault(); marcar(0); }
      else if (k === "End" || k === "PageDown") { e.preventDefault(); marcar(itens.length - 1); }
      else if (k === "Enter" || k === " ") { e.preventDefault(); escolher(ativo); }
      else if (k === "Escape") { e.preventDefault(); fechar(); }
      else if (k === "Tab") { escolher(ativo); }
      else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) procurar(k);
    });
    painel.addEventListener("mousedown", (e) => e.preventDefault()); // não tira o foco do botão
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
  // Listas criadas depois (ex.: barra do editor de texto) chamam este mesmo componente
  window.psLista = (select) => { if (!select.closest(".lista-caixa") || !select.parentElement.querySelector(".lista-botao")) montar(select); };
})();
