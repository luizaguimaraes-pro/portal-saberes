/* Editor de formulários (Painel → Formulários).
   Edita a definição como dado (etapas → campos) e envia em JSON. Quem decide se vale é o servidor
   (Domain\Formulario\Definicao): aqui só se ajuda a montar e se mostra a prévia.
   Campos essenciais (travas) não podem ser removidos nem mudar de tipo. */
(() => {
  "use strict";
  const raiz = document.getElementById("ps-form-editor");
  if (!raiz) return;
  const cfg = JSON.parse(raiz.dataset.config);
  const form = document.getElementById("ps-form-editor-form");
  const saida = document.getElementById("ps-form-json");
  const estado = structuredClone(cfg.definicao);
  const MAX_ETAPAS = 8, MAX_CAMPOS = 40, MAX_OPCOES = 50;
  let alterado = false;
  const abertos = new Set();

  // ---- utilidades ----
  const h = (tag, attrs = {}, ...filhos) => {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (v === false || v == null) continue;
      if (k.startsWith("on")) el.addEventListener(k.slice(2), v);
      else if (k === "class") el.className = v;
      else el.setAttribute(k, v === true ? "" : v);
    }
    filhos.flat().forEach((f) => f != null && el.append(f));
    return el;
  };
  const slug = (t) => t.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().replace(/[^a-z0-9]+/g, "_").replace(/^_+|_+$/g, "").slice(0, 30) || "campo";
  const todos = () => estado.etapas.flatMap((e) => e.campos);
  const chaveLivre = (base, atual) => {
    const usadas = new Set(todos().map((c) => c.chave).filter((k) => k !== atual));
    let k = `c_${slug(base)}`.slice(0, 38), n = 2;
    while (usadas.has(k)) k = `c_${slug(base)}`.slice(0, 34) + `_${n++}`;
    return k;
  };
  const valorLivre = (campo, base, atual) => {
    const usados = new Set((campo.opcoes || []).map((o) => o.valor).filter((v) => v !== atual));
    let v = slug(base).replace(/_/g, "-").slice(0, 44) || "opcao", n = 2;
    while (usados.has(v)) v = slug(base).replace(/_/g, "-").slice(0, 40) + `-${n++}`;
    return v;
  };
  const trava = (c) => cfg.travas[c.chave] || null;
  const tipo = (c) => cfg.tipos[c.tipo];
  const mover = (lista, i, d) => { const j = i + d; if (j < 0 || j >= lista.length) return false; [lista[i], lista[j]] = [lista[j], lista[i]]; return true; };
  const marcar = () => { alterado = true; barra.classList.add("alterado"); previa(); };

  // Muda a estrutura: redesenha e devolve o foco ao controle equivalente
  const mudar = (fn, foco) => { fn(); marcar(); desenhar(); if (foco) raiz.querySelector(`[data-foco="${foco}"]`)?.focus(); };

  // ---- editor ----
  const lista = h("div", { class: "ps-fe-etapas" });
  const prev = h("div", { class: "ps-fe-previa-corpo" });
  const contador = h("span", { class: "ps-fe-contador" });
  const barra = h("div", { class: "ps-fe-barra" },
    contador,
    h("span", { class: "ps-fe-pendente" }, "Há mudanças não salvas"),
    h("button", { type: "submit", class: "button button-primary button-hero" }, "Salvar formulário"));
  raiz.replaceChildren(
    h("div", { class: "ps-fe" },
      h("div", { class: "ps-fe-editor" }, lista,
        h("button", { type: "button", class: "button ps-fe-nova-etapa", "data-foco": "nova-etapa", onclick: () => mudar(() => {
          if (estado.etapas.length >= MAX_ETAPAS) return alert(`O formulário pode ter até ${MAX_ETAPAS} etapas.`);
          estado.etapas.push({ titulo: "Nova etapa", campos: [] });
        }, `etapa-${estado.etapas.length}-titulo`) }, "+ Adicionar etapa")),
      h("aside", { class: "ps-fe-previa", "aria-label": "Prévia do formulário" }, h("h2", {}, "Prévia"), h("p", { class: "description" }, "Como aparece no site (sem as cores do tema)."), prev)),
    barra);

  function desenhar() {
    lista.replaceChildren(...estado.etapas.map(desenharEtapa));
    const n = todos().length;
    contador.textContent = `${estado.etapas.length} de ${MAX_ETAPAS} etapas · ${n} de ${MAX_CAMPOS} campos`;
    previa();
  }

  function desenharEtapa(etapa, i) {
    const temEssencial = etapa.campos.some(trava);
    return h("section", { class: "ps-fe-etapa", "aria-labelledby": `ps-fe-etapa-${i}` },
      h("header", { class: "ps-fe-etapa-topo" },
        h("span", { class: "ps-fe-num", id: `ps-fe-etapa-${i}` }, `Etapa ${i + 1}`),
        h("input", { type: "text", class: "ps-fe-etapa-titulo", value: etapa.titulo, maxlength: 80, "aria-label": `Título da etapa ${i + 1}`, "data-foco": `etapa-${i}-titulo`,
          oninput: (e) => { etapa.titulo = e.target.value; marcar(); } }),
        h("span", { class: "ps-fe-acoes" },
          h("button", { type: "button", class: "button-link", disabled: i === 0, "data-foco": `etapa-${i}-subir`, "aria-label": `Subir etapa ${i + 1}`, onclick: () => mudar(() => mover(estado.etapas, i, -1), `etapa-${i - 1}-subir`) }, "↑"),
          h("button", { type: "button", class: "button-link", disabled: i === estado.etapas.length - 1, "data-foco": `etapa-${i}-descer`, "aria-label": `Descer etapa ${i + 1}`, onclick: () => mudar(() => mover(estado.etapas, i, 1), `etapa-${i + 1}-descer`) }, "↓"),
          h("button", { type: "button", class: "button-link ps-fe-perigo", disabled: temEssencial || estado.etapas.length === 1,
            title: temEssencial ? "Esta etapa tem campos essenciais: mova-os antes de remover." : "",
            onclick: () => { if (!etapa.campos.length || confirm(`Remover a etapa "${etapa.titulo}" e seus campos?`)) mudar(() => estado.etapas.splice(i, 1), "nova-etapa"); } }, "Remover etapa"))),
      h("ol", { class: "ps-fe-campos" }, etapa.campos.map((c, j) => desenharCampo(c, i, j))),
      adicionarCampo(etapa, i));
  }

  function adicionarCampo(etapa, i) {
    const sel = h("select", { "aria-label": `Tipo do novo campo na etapa ${i + 1}` }, Object.entries(cfg.criaveis).map(([v, r]) => h("option", { value: v }, r)));
    return h("div", { class: "ps-fe-adicionar" }, sel,
      h("button", { type: "button", class: "button", "data-foco": `etapa-${i}-add`, onclick: () => {
        if (todos().length >= MAX_CAMPOS) return alert(`O formulário pode ter até ${MAX_CAMPOS} campos.`);
        const t = sel.value;
        const rotulo = cfg.tipos[t].rotulo;
        const campo = { chave: chaveLivre(rotulo), tipo: t, rotulo, dica: "", obrigatorio: false, _novo: true };
        if (cfg.tipos[t].opcoes) campo.opcoes = [{ valor: "opcao-1", rotulo: "Opção 1", _novo: true }, { valor: "opcao-2", rotulo: "Opção 2", _novo: true }];
        if (t === "aceite") campo.rotulo = "Concordo com…";
        mudar(() => { etapa.campos.push(campo); abertos.add(campo.chave); }, `campo-${campo.chave}-rotulo`);
      } }, "+ Adicionar campo"));
  }

  function desenharCampo(c, i, j) {
    const t = trava(c);
    const etapa = estado.etapas[i];
    const aberto = abertos.has(c.chave);
    const id = `ps-fe-c-${c.chave}`;
    // Subir no topo da etapa passa para a etapa anterior (e descer no fim, para a próxima)
    const deslocar = (d) => mudar(() => {
      if (mover(etapa.campos, j, d)) return;
      const destino = estado.etapas[i + d];
      if (!destino) return;
      etapa.campos.splice(j, 1);
      d < 0 ? destino.campos.push(c) : destino.campos.unshift(c);
    }, `campo-${c.chave}-${d < 0 ? "subir" : "descer"}`);
    const primeiro = i === 0 && j === 0;
    const ultimo = i === estado.etapas.length - 1 && j === etapa.campos.length - 1;
    return h("li", { class: `ps-fe-campo${t ? " essencial" : ""}${aberto ? " aberto" : ""}` },
      h("div", { class: "ps-fe-campo-linha" },
        h("button", { type: "button", class: "ps-fe-abrir", "aria-expanded": String(aberto), "aria-controls": id, "data-foco": `campo-${c.chave}-abrir`,
          onclick: () => { aberto ? abertos.delete(c.chave) : abertos.add(c.chave); desenhar(); raiz.querySelector(`[data-foco="campo-${c.chave}-abrir"]`)?.focus(); } },
          h("strong", {}, c.rotulo || "(sem nome)"),
          h("span", { class: "ps-fe-tipo" }, tipo(c).rotulo + (c.obrigatorio || t?.obrigatorio ? " · obrigatório" : "")),
          t ? h("span", { class: "ps-fe-selo", title: "O portal depende deste campo: dá para mudar o texto, não remover nem mudar o tipo." }, "Essencial") : null),
        h("span", { class: "ps-fe-acoes" },
          h("button", { type: "button", class: "button-link", disabled: primeiro, "data-foco": `campo-${c.chave}-subir`, "aria-label": `Subir ${c.rotulo}`, onclick: () => deslocar(-1) }, "↑"),
          h("button", { type: "button", class: "button-link", disabled: ultimo, "data-foco": `campo-${c.chave}-descer`, "aria-label": `Descer ${c.rotulo}`, onclick: () => deslocar(1) }, "↓"),
          t ? null : h("button", { type: "button", class: "button-link ps-fe-perigo", onclick: () => { if (confirm(`Remover o campo "${c.rotulo}"? As respostas já recebidas continuam guardadas.`)) mudar(() => etapa.campos.splice(j, 1), `etapa-${i}-add`); } }, "Remover"))),
      aberto ? painelCampo(c, t, id) : null);
  }

  function linhaCampo(rotulo, controle, ajuda) {
    return h("label", { class: "ps-fe-linha" }, h("span", {}, rotulo), controle, ajuda ? h("small", {}, ajuda) : null);
  }

  function painelCampo(c, t, id) {
    const tp = tipo(c);
    const texto = (prop, max, extra = {}) => h("input", { type: "text", value: c[prop] || "", maxlength: max, ...extra, oninput: (e) => {
      c[prop] = e.target.value;
      if (prop === "rotulo" && c._novo) c.chave = chaveLivre(e.target.value || "campo", c.chave);
      marcar();
      const resumo = e.target.closest(".ps-fe-campo").querySelector(".ps-fe-abrir strong");
      if (prop === "rotulo") resumo.textContent = e.target.value || "(sem nome)";
    } });
    const numero = (prop, extra = {}) => h("input", { type: "number", value: c[prop] || "", step: 1, ...extra, oninput: (e) => { c[prop] = e.target.value === "" ? 0 : parseInt(e.target.value, 10); marcar(); } });
    const partes = [
      linhaCampo("Nome do campo", texto("rotulo", c.tipo === "aceite" ? 300 : 160, { "data-foco": `campo-${c.chave}-rotulo` })),
      linhaCampo("Dica (aparece abaixo do nome)", texto("dica", 300)),
    ];
    if (!t && c.tipo !== "arquivos") {
      partes.push(linhaCampo("Tipo", h("select", { onchange: (e) => mudar(() => {
        c.tipo = e.target.value;
        if (cfg.tipos[c.tipo].opcoes && !c.opcoes?.length) c.opcoes = [{ valor: "opcao-1", rotulo: "Opção 1", _novo: true }];
        c.min = 0; c.max = 0;
      }, `campo-${c.chave}-rotulo`) }, Object.entries(cfg.criaveis).map(([v, r]) => h("option", { value: v, selected: v === c.tipo }, r)))));
    }
    if (!["aceite", "arquivos"].includes(c.tipo)) {
      partes.push(h("label", { class: "ps-fe-marcar" },
        h("input", { type: "checkbox", checked: !!(c.obrigatorio || t?.obrigatorio), disabled: !!t?.obrigatorio, onchange: (e) => { c.obrigatorio = e.target.checked; marcar(); desenharResumo(); } }),
        t?.obrigatorio ? "Obrigatório (o portal exige este campo)" : "Obrigatório"));
    }
    if (tp.tamanho) {
      const piso = t?.piso || 0, teto = t?.teto || tp.teto;
      partes.push(h("div", { class: "ps-fe-par" },
        linhaCampo("Mínimo de caracteres", numero("min", { min: piso, max: teto }), piso ? `Pelo menos ${piso}` : null),
        linhaCampo("Máximo de caracteres", numero("max", { min: 1, max: teto, placeholder: teto }), `Até ${teto}`)));
    } else if (tp.faixa) {
      partes.push(h("div", { class: "ps-fe-par" }, linhaCampo("Menor valor", numero("min")), linhaCampo("Maior valor", numero("max"))));
    } else if (c.tipo === "multipla") {
      partes.push(linhaCampo("Máximo de marcadas", numero("max", { min: 0, max: MAX_OPCOES }), "0 = sem limite"));
    }
    if (tp.opcoes) partes.push(t?.fonte ? h("p", { class: "ps-fe-fonte" }, `Opções: ${cfg.fontes[t.fonte]}. Elas mudam pelo painel próprio, não aqui.`) : editorOpcoes(c));
    if (!t) partes.push(h("p", { class: "ps-fe-chave" }, "Código interno: ", h("code", {}, c.chave)));
    return h("div", { class: "ps-fe-painel", id }, partes);
  }

  // Atualiza só o resumo do campo aberto (sem redesenhar, para não perder o foco)
  function desenharResumo() { previa(); }

  function editorOpcoes(c) {
    c.opcoes ||= [];
    const linhas = c.opcoes.map((o, k) => h("li", {},
      h("input", { type: "text", value: o.rotulo, maxlength: 120, "aria-label": `Opção ${k + 1}`, "data-foco": `op-${c.chave}-${k}`, oninput: (e) => {
        o.rotulo = e.target.value;
        if (o._novo) o.valor = valorLivre(c, e.target.value || "opcao", o.valor);
        marcar();
      } }),
      h("button", { type: "button", class: "button-link", disabled: k === 0, "aria-label": `Subir opção ${k + 1}`, onclick: () => mudar(() => mover(c.opcoes, k, -1), `op-${c.chave}-${k - 1}`) }, "↑"),
      h("button", { type: "button", class: "button-link", disabled: k === c.opcoes.length - 1, "aria-label": `Descer opção ${k + 1}`, onclick: () => mudar(() => mover(c.opcoes, k, 1), `op-${c.chave}-${k + 1}`) }, "↓"),
      h("button", { type: "button", class: "button-link ps-fe-perigo", disabled: c.opcoes.length === 1, "aria-label": `Remover opção ${o.rotulo}`, onclick: () => mudar(() => c.opcoes.splice(k, 1), `op-${c.chave}-add`) }, "×")));
    return h("fieldset", { class: "ps-fe-opcoes" }, h("legend", {}, "Opções"),
      h("ol", {}, linhas),
      h("button", { type: "button", class: "button", "data-foco": `op-${c.chave}-add`, disabled: c.opcoes.length >= MAX_OPCOES, onclick: () => mudar(() => {
        const n = c.opcoes.length + 1;
        c.opcoes.push({ valor: valorLivre(c, `opcao ${n}`), rotulo: `Opção ${n}`, _novo: true });
      }, `op-${c.chave}-${c.opcoes.length}`) }, "+ Adicionar opção"));
  }

  // ---- prévia ----
  function previa() {
    prev.replaceChildren(...estado.etapas.filter((e) => e.campos.length).map((e, i, arr) => h("fieldset", { class: "ps-fp-etapa" },
      h("legend", {}, arr.length > 1 ? h("span", { class: "ps-fp-num" }, String(i + 1)) : null, e.titulo || "(sem título)"),
      e.campos.map(previaCampo))));
  }
  function previaCampo(c) {
    const t = trava(c);
    const obrig = c.obrigatorio || t?.obrigatorio;
    const nome = h("span", { class: "ps-fp-rotulo" }, c.rotulo || "(sem nome)", obrig || c.tipo === "aceite" ? null : h("em", {}, " (se quiser)"));
    const dica = c.dica ? h("small", {}, c.dica) : null;
    const opcoes = t?.fonte ? [{ rotulo: cfg.fontes[t.fonte] }] : (c.opcoes || []);
    let controle;
    switch (c.tipo) {
      case "textarea": controle = h("span", { class: "ps-fp-caixa alta" }); break;
      case "lista": controle = h("span", { class: "ps-fp-caixa seta" }, "Escolha uma opção"); break;
      case "escolha": case "multipla": controle = h("span", { class: "ps-fp-opcoes" }, opcoes.map((o) => h("span", { class: c.tipo === "escolha" ? "radio" : "caixa" }, o.rotulo))); break;
      case "aceite": return h("div", { class: "ps-fp-campo ps-fp-aceite" }, h("span", { class: "caixa" }), h("span", {}, c.rotulo, dica));
      case "arquivos": controle = h("span", { class: "ps-fp-arquivos" }, c.rotulo || "Escolher arquivos", " ou arraste para cá"); return h("div", { class: "ps-fp-campo" }, controle, dica);
      default: controle = h("span", { class: "ps-fp-caixa" }, { email: "nome@provedor.com", telefone: "(47) 99999-0000", data: "dd/mm/aaaa", numero: "0" }[c.tipo] || "");
    }
    return h("div", { class: "ps-fp-campo" }, nome, dica, controle);
  }

  // ---- salvar ----
  form.addEventListener("submit", (e) => {
    const limpo = { etapas: estado.etapas.map((et) => ({ titulo: et.titulo.trim(), campos: et.campos.map(({ _novo, ...c }) => ({ ...c, opcoes: c.opcoes?.map(({ _novo: _, ...o }) => o) })) })) };
    const vazio = todos().find((c) => !String(c.rotulo || "").trim());
    if (vazio) { e.preventDefault(); alert("Há um campo sem nome. Dê um nome a ele antes de salvar."); return; }
    saida.value = JSON.stringify(limpo);
    alterado = false;
  });
  window.addEventListener("beforeunload", (e) => { if (alterado) e.preventDefault(); });

  desenhar();
})();
