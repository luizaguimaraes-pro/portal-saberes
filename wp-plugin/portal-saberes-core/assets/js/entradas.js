/* Campo de várias entradas (ex.: e-mails de aviso) por cima de um <textarea data-entradas='{...}'>.
   O textarea continua no formulário e é a fonte da verdade: guarda uma entrada por linha, vai ao servidor
   e passa pela validação de formulario.js (eventos input/blur) e do Domain. Sem JS, fica o textarea.
   Com JS: campo + "Adicionar"; Enter, vírgula, ponto e vírgula ou espaço também adicionam; colar vários de uma vez
   separa sozinho. Cada entrada pode ser editada ou removida. Passando de "visiveis", a lista mostra "Ver mais".
   Configuração (Apresentacao\Entradas): { max, visiveis, maxItem, singular, plural, placeholder, tipo, padrao }. */
(() => {
  "use strict";
  const SEPARA = /[\s,;]+/;
  const ICONE = {
    mais: '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 4v12M4 10h12"/></svg>',
    editar: '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M12.5 4.5l3 3L7 16H4v-3z"/><path d="M11 6l3 3"/></svg>',
    remover: '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg>',
    seta: '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 8l5 5 5-5"/></svg>',
  };
  const el = (tag, classe, attrs = {}) => {
    const n = document.createElement(tag);
    if (classe) n.className = classe;
    Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, v));
    return n;
  };

  function montar(area) {
    const c = JSON.parse(area.dataset.entradas || "{}");
    const max = c.max || 10, visiveis = c.visiveis || 3, maxItem = c.maxItem || 190;
    const singular = c.singular || "item", plural = c.plural || "itens";
    const email = c.tipo === "email";
    const padrao = c.padrao ? new RegExp(c.padrao, "u") : null;
    const nome = area.name;
    const campoEl = area.closest(".campo");
    const rotulo = document.querySelector(`label[for="${area.id}"]`);
    const normal = (v) => (email ? v.trim().toLowerCase() : v.trim());

    let itens = area.value.split(SEPARA).map(normal).filter(Boolean).filter((v, i, a) => a.indexOf(v) === i);
    let aberto = false;

    // ---- Montagem ----
    const raiz = el("div", "entradas");
    const linha = el("div", "entradas-novo");
    const input = el("input", "", {
      type: email ? "email" : "text", id: `${area.id}-novo`, autocomplete: "off", spellcheck: "false", autocapitalize: "none",
      enterkeyhint: "done", maxlength: String(maxItem), placeholder: c.placeholder || "",
    });
    if (email) input.setAttribute("inputmode", "email");
    const desc = [area.getAttribute("aria-describedby"), `${area.id}-aviso`].filter(Boolean).join(" ");
    input.setAttribute("aria-describedby", desc);
    const adicionar = el("button", "entradas-adicionar", { type: "button" });
    adicionar.innerHTML = `${ICONE.mais}<span>Adicionar</span>`;
    linha.append(input, adicionar);

    const aviso = el("p", "entradas-aviso", { id: `${area.id}-aviso` });
    const lista = el("ul", "entradas-lista", { id: `${area.id}-lista`, "aria-label": `${plural[0].toUpperCase()}${plural.slice(1)} adicionados` });
    const rodape = el("div", "entradas-rodape");
    const mais = el("button", "entradas-mais", { type: "button", "aria-controls": lista.id, "aria-expanded": "false" });
    const conta = el("span", "entradas-conta", { "aria-hidden": "true" });
    rodape.append(mais, conta);
    const anuncio = el("p", "entradas-anuncio", { "aria-live": "polite" });
    raiz.append(linha, aviso, lista, rodape, anuncio);

    area.hidden = true;
    // Troca a prévia do servidor (mesmo desenho, inerte) pela versão viva no mesmo quadro: nada pisca
    const previa = area.parentElement.querySelector(":scope > .entradas-previa");
    if (previa) previa.replaceWith(raiz); else area.after(raiz);
    if (rotulo) rotulo.htmlFor = input.id; // o rótulo passa a apontar para o campo visível
    campoEl?.classList.add("com-entradas");

    // ---- Estado → tela ----
    const valida = (v) => !padrao || padrao.test(v);
    const falar = (t) => { anuncio.textContent = ""; requestAnimationFrame(() => { anuncio.textContent = t; }); };
    const avisar = (t) => {
      aviso.textContent = t;
      raiz.classList.toggle("com-aviso", !!t);
      if (t) input.setAttribute("aria-invalid", "true"); else input.removeAttribute("aria-invalid");
    };
    const qtd = (n) => `${n} ${n === 1 ? singular : plural}`;

    // Sincroniza o textarea e avisa o validador (formulario.js): blur marca o campo como tocado, input revalida
    const sincronizar = () => {
      area.value = itens.join("\n");
      area.dispatchEvent(new Event("input", { bubbles: true }));
      area.dispatchEvent(new Event("blur"));
    };

    const pintar = () => {
      lista.replaceChildren(...itens.map((v, i) => {
        const li = el("li", "entrada" + (valida(v) ? "" : " invalida"));
        li.hidden = !aberto && i >= visiveis;
        const marca = el("span", "entrada-marca", { "aria-hidden": "true" });
        marca.textContent = v[0].toUpperCase();
        const texto = el("span", "entrada-texto");
        texto.textContent = v;
        if (!valida(v)) texto.append(Object.assign(el("span", "entrada-erro"), { textContent: email ? "E-mail incompleto" : "Confira" }));
        const editar = el("button", "entrada-acao", { type: "button", "aria-label": `Editar ${v}`, title: "Editar", "data-acao": "editar", "data-i": String(i) });
        editar.innerHTML = ICONE.editar;
        const remover = el("button", "entrada-acao remover", { type: "button", "aria-label": `Remover ${v}`, title: "Remover", "data-acao": "remover", "data-i": String(i) });
        remover.innerHTML = ICONE.remover;
        editar.disabled = remover.disabled = area.disabled;
        li.append(marca, texto, editar, remover);
        return li;
      }));
      const escondidos = Math.max(0, itens.length - visiveis);
      mais.hidden = escondidos === 0;
      mais.setAttribute("aria-expanded", String(aberto));
      mais.innerHTML = aberto ? `<span>Ver menos</span>${ICONE.seta}` : `<span>Ver mais ${qtd(escondidos)}</span>${ICONE.seta}`;
      conta.textContent = `${itens.length} de ${max} ${plural}`;
      rodape.hidden = itens.length === 0;
      raiz.classList.toggle("vazia", itens.length === 0);
      const cheio = itens.length >= max;
      input.disabled = adicionar.disabled = cheio || area.disabled;
      input.placeholder = cheio ? `Você já colocou ${qtd(max)}, o máximo` : (c.placeholder || "");
    };

    // ---- Ações ----
    // Adiciona o texto do campo (pode ter vários, colados juntos). O que não entra fica no campo, com o motivo.
    const incluir = (bruto, { silencioso = false } = {}) => {
      const partes = bruto.split(SEPARA).map(normal).filter(Boolean);
      if (!partes.length) { avisar(""); return true; }
      const novos = [], sobra = [];
      let motivo = "";
      for (const v of partes) {
        if (itens.includes(v) || novos.includes(v)) { motivo ||= `${v} já está na lista.`; continue; }
        if ([...v].length > maxItem) { sobra.push(v); motivo ||= `Use no máximo ${maxItem} caracteres.`; continue; }
        if (!valida(v)) { sobra.push(v); motivo ||= email ? `${v} parece incompleto. Ele deve ser como nome@provedor.com` : `Confira ${v}.`; continue; }
        if (itens.length + novos.length >= max) { sobra.push(v); motivo ||= `Você já colocou ${qtd(max)}, o máximo. Remova um para colocar outro.`; continue; }
        novos.push(v);
      }
      if (novos.length) {
        itens = [...itens, ...novos];
        if (itens.length > visiveis) aberto = true; // mostra o que acabou de entrar
        pintar(); sincronizar();
        falar(`${novos.length === 1 ? novos[0] + " adicionado" : qtd(novos.length) + " adicionados"}. ${itens.length} de ${max}.`);
      }
      input.value = sobra.join(", ");
      if (!silencioso || sobra.length) avisar(motivo); else avisar("");
      return sobra.length === 0;
    };
    const tirar = (i, focar) => {
      const [v] = itens.splice(i, 1);
      if (itens.length <= visiveis) aberto = false;
      pintar(); sincronizar();
      falar(`${v} removido. ${itens.length} de ${max}.`);
      if (focar) (lista.querySelectorAll(".entrada:not([hidden]) .remover")[Math.min(i, itens.length - 1)] || input).focus();
      return v;
    };

    adicionar.addEventListener("click", () => { incluir(input.value); input.focus(); });
    input.addEventListener("keydown", (e) => {
      if (e.key === "Enter") { e.preventDefault(); incluir(input.value); }
      else if (e.key === "Escape" && input.value) { e.preventDefault(); input.value = ""; avisar(""); }
    });
    input.addEventListener("input", () => {
      if (raiz.classList.contains("com-aviso")) avisar("");
      // Separador digitado no fim fecha a entrada (vírgula, ponto e vírgula ou espaço)
      if (/[\s,;]$/.test(input.value) && input.value.trim()) incluir(input.value);
    });
    input.addEventListener("paste", (e) => {
      const t = e.clipboardData?.getData("text") || "";
      if (!SEPARA.test(t.trim())) return;
      e.preventDefault();
      incluir(`${input.value} ${t}`);
    });
    // Saiu do campo com algo válido digitado: entra na lista, para ninguém perder o que digitou
    input.addEventListener("blur", () => { if (input.value.trim()) incluir(input.value, { silencioso: true }); });

    lista.addEventListener("click", (e) => {
      const b = e.target.closest("[data-acao]");
      if (!b || area.disabled) return;
      const i = Number(b.dataset.i);
      if (b.dataset.acao === "remover") { tirar(i, true); return; }
      const v = tirar(i, false);
      input.value = v; avisar(""); input.focus(); input.select();
    });
    mais.addEventListener("click", () => {
      aberto = !aberto; pintar();
      if (aberto) lista.querySelectorAll(".entrada")[visiveis]?.querySelector(".entrada-acao")?.focus();
    });

    // Enviar com algo digitado e ainda não adicionado: adiciona; se não der, segura o envio no campo
    area.form?.addEventListener("submit", (e) => {
      if (area.disabled || !input.value.trim() || incluir(input.value)) return;
      e.preventDefault(); e.stopImmediatePropagation();
      raiz.scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
      input.focus({ preventScroll: true });
    }, true);

    // "Não informar" desabilita o textarea e o erro do validador vem nele: o componente acompanha
    const espelhar = () => {
      raiz.classList.toggle("desabilitada", area.disabled);
      if (area.disabled) { input.value = ""; avisar(""); }
      pintar();
      raiz.classList.toggle("invalida", area.getAttribute("aria-invalid") === "true");
    };
    new MutationObserver(espelhar).observe(area, { attributes: true, attributeFilter: ["disabled", "aria-invalid"] });
    // O validador foca o controle com erro: o foco vai para o campo visível
    area.addEventListener("focus", () => input.focus());
    pintar();
    espelhar();
  }

  document.querySelectorAll("textarea[data-entradas]").forEach(montar);
})();
