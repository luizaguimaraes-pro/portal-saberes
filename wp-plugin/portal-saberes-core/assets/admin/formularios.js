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
  const SVG = "http://www.w3.org/2000/svg";
  const ICONES = { subir: "M6 15l6-6 6 6", descer: "M6 9l6 6 6-6", remover: "M5 7h14M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2" };
  const icone = (nome) => {
    const svg = document.createElementNS(SVG, "svg");
    for (const [k, v] of Object.entries({ viewBox: "0 0 24 24", width: 18, height: 18, fill: "none", stroke: "currentColor", "stroke-width": 2, "stroke-linecap": "round", "stroke-linejoin": "round", "aria-hidden": "true", focusable: "false" })) svg.setAttribute(k, v);
    const path = document.createElementNS(SVG, "path");
    path.setAttribute("d", ICONES[nome]);
    svg.append(path);
    return svg;
  };
  // Botão só com ícone: nome para o leitor de tela e dica ao passar o mouse
  const botaoIcone = (nome, rotulo, attrs) => h("button", { type: "button", class: `ps-fe-icone${nome === "remover" ? " ps-fe-perigo" : ""}`, "aria-label": rotulo, "data-dica": rotulo, ...attrs }, icone(nome));
  let seq = 0;
  // Erro no próprio campo (em vez de alert): marca, rola até ele e foca
  const avisar = (alvo, msg) => {
    const campo = alvo?.closest(".campo");
    raiz.querySelectorAll(".ps-fe .campo.com-erro").forEach((c) => { c.classList.remove("com-erro"); c.querySelector(".campo-erro")?.remove(); c.querySelector("[aria-invalid]")?.removeAttribute("aria-invalid"); });
    if (campo) {
      campo.classList.add("com-erro");
      const p = h("p", { class: "campo-erro", id: `ps-fe-erro-${++seq}` }, msg);
      campo.append(p);
      alvo.setAttribute("aria-invalid", "true");
      alvo.setAttribute("aria-describedby", p.id);
      alvo.scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
      alvo.focus({ preventScroll: true });
    }
    avisoBarra.textContent = msg;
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
  const avisoBarra = h("span", { class: "ps-fe-aviso", role: "alert" });
  const barra = h("div", { class: "ps-fe-barra" },
    contador,
    avisoBarra,
    h("span", { class: "ps-fe-pendente" }, "Há mudanças não salvas"),
    h("button", { type: "submit", class: "button button-primary" }, "Salvar formulário"));
  raiz.replaceChildren(
    h("div", { class: "ps-fe" },
      h("div", { class: "ps-fe-editor" }, lista,
        h("button", { type: "button", class: "button ps-fe-nova-etapa", "data-foco": "nova-etapa", onclick: () => mudar(() => {
          estado.etapas.push({ titulo: "Nova etapa", campos: [] });
        }, `etapa-${estado.etapas.length}-titulo`) }, "Adicionar etapa")),
      h("aside", { class: "ps-fe-previa", "aria-label": "Prévia do formulário" }, h("h2", {}, "Prévia"), h("p", { class: "ps-fe-previa-dica" }, "Como a pessoa vê o formulário no site."), prev)),
    barra);

  function desenhar() {
    lista.replaceChildren(...estado.etapas.map(desenharEtapa));
    const n = todos().length;
    contador.textContent = `${estado.etapas.length} de ${MAX_ETAPAS} etapas, ${n} de ${MAX_CAMPOS} campos`;
    // Limites: o botão some de uso (com o motivo), em vez de um alerta depois do clique
    const novaEtapa = raiz.querySelector(".ps-fe-nova-etapa");
    novaEtapa.disabled = estado.etapas.length >= MAX_ETAPAS;
    novaEtapa.title = novaEtapa.disabled ? `O formulário pode ter até ${MAX_ETAPAS} etapas.` : "";
    raiz.querySelectorAll(".ps-fe-adicionar .button").forEach((b) => { b.disabled = n >= MAX_CAMPOS; b.title = b.disabled ? `O formulário pode ter até ${MAX_CAMPOS} campos.` : ""; });
    raiz.querySelectorAll(".ps-fe select").forEach((sel) => window.psLista?.(sel)); // seletor do portal
    previa();
  }

  function desenharEtapa(etapa, i) {
    const temEssencial = etapa.campos.some(trava);
    return h("section", { class: "ps-fe-etapa", "aria-labelledby": `ps-fe-etapa-${i}` },
      h("header", { class: "ps-fe-etapa-topo" },
        h("span", { class: "ps-fe-num", id: `ps-fe-etapa-${i}` }, `Etapa ${i + 1}`),
        h("div", { class: "campo ps-fe-etapa-titulo" }, h("input", { type: "text", value: etapa.titulo, maxlength: 80, placeholder: "Informe o título da etapa", "aria-label": `Título da etapa ${i + 1}`, "data-foco": `etapa-${i}-titulo`,
          oninput: (e) => { etapa.titulo = e.target.value; marcar(); } })),
        h("span", { class: "ps-fe-acoes" },
          botaoIcone("subir", `Subir etapa ${i + 1}`, { disabled: i === 0, "data-foco": `etapa-${i}-subir`, onclick: () => mudar(() => mover(estado.etapas, i, -1), `etapa-${i - 1}-subir`) }),
          botaoIcone("descer", `Descer etapa ${i + 1}`, { disabled: i === estado.etapas.length - 1, "data-foco": `etapa-${i}-descer`, onclick: () => mudar(() => mover(estado.etapas, i, 1), `etapa-${i + 1}-descer`) }),
          botaoIcone("remover", temEssencial ? "Tem campos essenciais: mova-os antes de remover" : `Remover etapa ${i + 1}`, { disabled: temEssencial || estado.etapas.length === 1,
            onclick: async () => {
              if (etapa.campos.length && !(await psDialogo.confirmar({ titulo: "Remover esta etapa?", texto: `A etapa “${etapa.titulo || "sem título"}” e os campos dela saem do formulário quando você salvar.`, confirmar: "Remover etapa", perigo: true }))) return;
              mudar(() => estado.etapas.splice(i, 1), "nova-etapa");
            } }))),
      h("ol", { class: "ps-fe-campos" }, etapa.campos.map((c, j) => desenharCampo(c, i, j))),
      adicionarCampo(etapa, i));
  }

  function adicionarCampo(etapa, i) {
    const sel = h("select", { "aria-label": `Tipo do novo campo na etapa ${i + 1}`, "data-lista": "compacta" }, Object.entries(cfg.criaveis).map(([v, r]) => h("option", { value: v }, r)));
    return h("div", { class: "ps-fe-adicionar" }, sel,
      h("button", { type: "button", class: "button", "data-foco": `etapa-${i}-add`, onclick: () => {
        const t = sel.value;
        const rotulo = cfg.tipos[t].rotulo;
        const campo = { chave: chaveLivre(rotulo), tipo: t, rotulo, dica: "", obrigatorio: false, _novo: true };
        if (cfg.tipos[t].opcoes) campo.opcoes = [{ valor: "opcao-1", rotulo: "Opção 1", _novo: true }, { valor: "opcao-2", rotulo: "Opção 2", _novo: true }];
        if (t === "aceite") campo.rotulo = "Concordo com…";
        mudar(() => { etapa.campos.push(campo); abertos.add(campo.chave); }, `campo-${campo.chave}-rotulo`);
      } }, "Adicionar campo"));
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
          h("span", { class: "ps-fe-tipo" }, tipo(c).rotulo),
          c.obrigatorio || t?.obrigatorio ? h("span", { class: "ps-fe-selo ps-fe-selo-obrig" }, "Obrigatório") : null,
          t ? h("span", { class: "ps-fe-selo", title: "O portal depende deste campo: dá para mudar o texto, não remover nem mudar o tipo." }, "Essencial") : null),
        h("span", { class: "ps-fe-acoes" },
          botaoIcone("subir", `Subir ${c.rotulo}`, { disabled: primeiro, "data-foco": `campo-${c.chave}-subir`, onclick: () => deslocar(-1) }),
          botaoIcone("descer", `Descer ${c.rotulo}`, { disabled: ultimo, "data-foco": `campo-${c.chave}-descer`, onclick: () => deslocar(1) }),
          t ? h("span", { class: "ps-fe-icone-vazio", "aria-hidden": "true" }) : botaoIcone("remover", `Remover ${c.rotulo}`, { onclick: async () => {
            if (!(await psDialogo.confirmar({ titulo: "Remover este campo?", texto: `“${c.rotulo || "Sem nome"}” sai do formulário quando você salvar. As respostas já recebidas continuam guardadas.`, confirmar: "Remover campo", perigo: true }))) return;
            mudar(() => etapa.campos.splice(j, 1), `etapa-${i}-add`);
          } }))),
      aberto ? painelCampo(c, t, id) : null);
  }

  // Mesmo desenho dos outros formulários: rótulo, controle e ajuda abaixo
  function linhaCampo(rotulo, controle, ajuda) {
    const id = `ps-fe-f-${++seq}`;
    const alvo = controle.matches?.("input, select, textarea") ? controle : controle.querySelector?.("input, select, textarea");
    if (alvo) alvo.id = id;
    return h("div", { class: "campo ps-fe-linha" }, h("label", { for: id }, rotulo), controle,
      ajuda ? h("div", { class: "campo-ajuda" }, h("p", {}, ajuda)) : null);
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
    // Número como texto (sem setas do navegador): só dígitos, dentro da faixa; o erro aparece no campo
    const numero = (prop, { min = null, max = null, placeholder = "", negativo = false } = {}) => h("input", {
      type: "text", inputmode: negativo ? "text" : "numeric", autocomplete: "off", maxlength: 7, value: c[prop] || "", placeholder: placeholder !== "" ? String(placeholder) : "Informe um número",
      "data-numero": prop, "data-min": min ?? "", "data-max": max ?? "", "data-negativo": negativo ? "1" : "",
      oninput: (e) => {
        const v = e.target.value.trim();
        const msg = conferirNumero(e.target);
        if (!msg) { c[prop] = v === "" ? 0 : parseInt(v, 10); marcar(); }
        else marcarNumero(e.target, msg);
      },
      onblur: (e) => { const msg = conferirNumero(e.target); if (msg) marcarNumero(e.target, msg); },
    });
    const partes = [
      linhaCampo("Nome do campo", texto("rotulo", c.tipo === "aceite" ? 300 : 160, { "data-foco": `campo-${c.chave}-rotulo`, placeholder: "Informe o nome do campo" }), "Como a pergunta aparece para quem preenche."),
      linhaCampo("Ajuda", texto("dica", 300, { placeholder: "Informe a ajuda" }), "Texto curto que aparece abaixo do campo para orientar a resposta."),
    ];
    if (!t && c.tipo !== "arquivos") {
      partes.push(linhaCampo("Tipo", h("div", { class: "lista-caixa" }, h("select", { onchange: (e) => mudar(() => {
        c.tipo = e.target.value;
        if (cfg.tipos[c.tipo].opcoes && !c.opcoes?.length) c.opcoes = [{ valor: "opcao-1", rotulo: "Opção 1", _novo: true }];
        c.min = 0; c.max = 0;
      }, `campo-${c.chave}-rotulo`) }, Object.entries(cfg.criaveis).map(([v, r]) => h("option", { value: v, selected: v === c.tipo }, r))))));
    }
    if (!["aceite", "arquivos"].includes(c.tipo)) {
      partes.push(h("label", { class: "ps-fe-marcar" },
        h("input", { type: "checkbox", checked: !!(c.obrigatorio || t?.obrigatorio), disabled: !!t?.obrigatorio, onchange: (e) => { c.obrigatorio = e.target.checked; marcar(); desenharResumo(); } }),
        t?.obrigatorio ? "Obrigatório (o portal exige este campo)" : "Obrigatório"));
    }
    if (tp.tamanho) {
      const piso = t?.piso || 0, teto = t?.teto || tp.teto;
      partes.push(h("div", { class: "ps-fe-par" },
        linhaCampo("Mínimo de caracteres", numero("min", { min: piso, max: teto, placeholder: piso || 0 }), piso ? `Pelo menos ${piso}.` : "Deixe vazio para não exigir."),
        linhaCampo("Máximo de caracteres", numero("max", { min: 1, max: teto, placeholder: teto }), `No máximo ${teto}.`)));
    } else if (tp.faixa) {
      partes.push(h("div", { class: "ps-fe-par" }, linhaCampo("Menor valor", numero("min", { negativo: true })), linhaCampo("Maior valor", numero("max", { negativo: true }))));
    } else if (c.tipo === "multipla") {
      partes.push(linhaCampo("Máximo de marcadas", numero("max", { min: 0, max: MAX_OPCOES }), "Deixe 0 para não limitar."));
    }
    if (tp.opcoes) partes.push(t?.fonte ? h("p", { class: "ps-fe-fonte" }, `Opções: ${cfg.fontes[t.fonte]}. Elas mudam pelo painel próprio, não aqui.`) : editorOpcoes(c));
    if (!t) partes.push(h("p", { class: "ps-fe-chave" }, "Código interno: ", h("code", {}, c.chave)));
    return h("div", { class: "ps-fe-painel", id }, partes);
  }

  // Valida um campo numérico: formato, faixa e mínimo não maior que o máximo (o servidor confere de novo)
  function conferirNumero(el) {
    const v = el.value.trim();
    limparNumero(el);
    if (v === "") return "";
    if (!(el.dataset.negativo ? /^-?\d{1,6}$/ : /^\d{1,6}$/).test(v)) return el.dataset.negativo ? "Use só números inteiros, como 10 ou -5." : "Use só números, sem pontos nem letras.";
    const n = parseInt(v, 10);
    if (el.dataset.min !== "" && n < Number(el.dataset.min)) return `Use ${el.dataset.min} ou mais.`;
    if (el.dataset.max !== "" && n > Number(el.dataset.max)) return `Use no máximo ${el.dataset.max}.`;
    const painel = el.closest(".ps-fe-par");
    const minEl = painel?.querySelector('[data-numero="min"]'), maxEl = painel?.querySelector('[data-numero="max"]');
    if (minEl && maxEl && minEl.value.trim() !== "" && maxEl.value.trim() !== "" && /^-?\d+$/.test(minEl.value.trim()) && /^-?\d+$/.test(maxEl.value.trim())
      && parseInt(minEl.value, 10) > parseInt(maxEl.value, 10)) return "O mínimo não pode ser maior que o máximo.";
    return "";
  }
  function marcarNumero(el, msg) {
    const campo = el.closest(".campo");
    campo.classList.add("com-erro");
    el.setAttribute("aria-invalid", "true");
    let p = campo.querySelector(".campo-erro");
    if (!p) { p = h("p", { class: "campo-erro", id: `ps-fe-erro-${++seq}` }); campo.append(p); el.setAttribute("aria-describedby", p.id); }
    p.textContent = msg;
  }
  function limparNumero(el) {
    const campo = el.closest(".campo");
    campo?.classList.remove("com-erro");
    campo?.querySelector(".campo-erro")?.remove();
    el.removeAttribute("aria-invalid");
  }

  // Atualiza só o resumo do campo aberto (sem redesenhar, para não perder o foco)
  function desenharResumo() { previa(); }

  function editorOpcoes(c) {
    c.opcoes ||= [];
    const linhas = c.opcoes.map((o, k) => h("li", {},
      h("span", { class: "campo" }, h("input", { type: "text", value: o.rotulo, maxlength: 120, placeholder: "Informe a opção", "aria-label": `Opção ${k + 1}`, "data-foco": `op-${c.chave}-${k}`, oninput: (e) => {
        o.rotulo = e.target.value;
        if (o._novo) o.valor = valorLivre(c, e.target.value || "opcao", o.valor);
        marcar();
      } })),
      botaoIcone("subir", `Subir opção ${k + 1}`, { disabled: k === 0, onclick: () => mudar(() => mover(c.opcoes, k, -1), `op-${c.chave}-${k - 1}`) }),
      botaoIcone("descer", `Descer opção ${k + 1}`, { disabled: k === c.opcoes.length - 1, onclick: () => mudar(() => mover(c.opcoes, k, 1), `op-${c.chave}-${k + 1}`) }),
      botaoIcone("remover", `Remover opção ${o.rotulo}`, { disabled: c.opcoes.length === 1, onclick: () => mudar(() => c.opcoes.splice(k, 1), `op-${c.chave}-add`) })));
    return h("fieldset", { class: "ps-fe-opcoes" }, h("legend", {}, "Opções"),
      h("ol", {}, linhas),
      h("button", { type: "button", class: "button", "data-foco": `op-${c.chave}-add`, disabled: c.opcoes.length >= MAX_OPCOES, onclick: () => mudar(() => {
        const n = c.opcoes.length + 1;
        c.opcoes.push({ valor: valorLivre(c, `opcao ${n}`), rotulo: `Opção ${n}`, _novo: true });
      }, `op-${c.chave}-${c.opcoes.length}`) }, "Adicionar opção"));
  }

  // ---- prévia: os mesmos componentes do site (campo, "Não informar", ajuda, seletor) ----
  function previa() {
    prev.replaceChildren(...estado.etapas.filter((e) => e.campos.length).map((e, i, arr) => h("fieldset", { class: "ps-fp-etapa" },
      h("legend", {}, arr.length > 1 ? h("span", { class: "ps-fp-num" }, String(i + 1)) : null, e.titulo || "(sem título)"),
      e.campos.map(previaCampo))));
  }
  const inerte = { tabindex: "-1", "aria-hidden": "true" };
  function previaCampo(c) {
    const t = trava(c);
    const obrig = c.obrigatorio || t?.obrigatorio;
    const ajuda = c.dica ? h("div", { class: "campo-ajuda" }, h("p", {}, c.dica)) : null;
    const recusa = obrig ? null : h("span", { class: "nao-informar" }, h("input", { type: "checkbox", ...inerte }), "Não informar");
    const linha = h("div", { class: "campo-linha" }, h("span", { class: "ps-fp-rotulo" }, c.rotulo || "(sem nome)"), recusa);
    const opcoes = t?.fonte ? [{ rotulo: cfg.fontes[t.fonte] }] : (c.opcoes || []);
    let controle;
    switch (c.tipo) {
      case "textarea": controle = h("textarea", { rows: 3, readonly: true, ...inerte }); break;
      case "lista": controle = h("div", { class: "lista-caixa" }, h("span", { class: "lista-botao vazio" }, "Escolha uma opção")); break;
      case "escolha": case "multipla":
        controle = h("div", { class: "ps-fp-opcoes" }, opcoes.map((o) => h("label", {}, h("input", { type: c.tipo === "escolha" ? "radio" : "checkbox", ...inerte }), o.rotulo)));
        break;
      case "aceite": return h("div", { class: "campo ps-fp-aceite" }, h("label", {}, h("input", { type: "checkbox", ...inerte }), h("span", {}, c.rotulo, c.dica ? h("small", {}, c.dica) : null)));
      case "arquivos": return h("div", { class: "campo" }, h("span", { class: "soltar" }, h("span", { class: "soltar-texto" }, h("strong", {}, "Escolher arquivos"), " ou arraste para cá")), ajuda);
      default: controle = h("input", { type: "text", readonly: true, placeholder: { email: "nome@provedor.com", telefone: "(47) 99999-0000", data: "dd/mm/aaaa", numero: "0" }[c.tipo] || "", ...inerte });
    }
    return h("div", { class: "campo" }, linha, controle, ajuda);
  }

  // ---- salvar ----
  form.addEventListener("submit", (e) => {
    const limpo = { etapas: estado.etapas.map((et) => ({ titulo: et.titulo.trim(), campos: et.campos.map(({ _novo, ...c }) => ({ ...c, opcoes: c.opcoes?.map(({ _novo: _, ...o }) => o) })) })) };
    const vazio = todos().find((c) => !String(c.rotulo || "").trim());
    if (vazio) {
      e.preventDefault();
      abertos.add(vazio.chave);
      desenhar();
      avisar(raiz.querySelector(`[data-foco="campo-${vazio.chave}-rotulo"]`), "Dê um nome a este campo antes de salvar.");
      return;
    }
    const numeroRuim = [...raiz.querySelectorAll("[data-numero]")].find((el) => conferirNumero(el));
    if (numeroRuim) { e.preventDefault(); const msg = conferirNumero(numeroRuim); marcarNumero(numeroRuim, msg); avisar(numeroRuim, msg); return; }
    const etapaVazia = estado.etapas.findIndex((et) => !et.titulo.trim());
    if (etapaVazia >= 0) { e.preventDefault(); avisar(raiz.querySelector(`[data-foco="etapa-${etapaVazia}-titulo"]`), "Dê um título a esta etapa antes de salvar."); return; }
    saida.value = JSON.stringify(limpo);
    alterado = false;
  });
  // Sair por um link do painel com mudanças não salvas: pergunta com o diálogo do portal.
  // (Fechar a aba ou recarregar só o navegador consegue avisar: ali fica o aviso dele.)
  document.addEventListener("click", async (e) => {
    const a = e.target.closest("a[href]");
    if (!alterado || !a || a.target === "_blank" || e.ctrlKey || e.metaKey || e.shiftKey || a.getAttribute("href").startsWith("#")) return;
    e.preventDefault();
    if (await psDialogo.confirmar({ titulo: "Sair sem salvar?", texto: "As mudanças neste formulário ainda não foram salvas e serão perdidas.", confirmar: "Sair sem salvar", cancelar: "Continuar editando", perigo: true })) {
      alterado = false;
      location.href = a.href;
    }
  }, true);
  window.addEventListener("beforeunload", (e) => { if (alterado) e.preventDefault(); });

  // Escreveu no campo marcado: o erro sai
  raiz.addEventListener("input", (e) => {
    const campo = e.target.closest(".campo.com-erro");
    if (!campo || e.target.dataset.numero) return;
    campo.classList.remove("com-erro");
    campo.querySelector(".campo-erro")?.remove();
    e.target.removeAttribute("aria-invalid");
    avisoBarra.textContent = "";
  });

  desenhar();
})();
