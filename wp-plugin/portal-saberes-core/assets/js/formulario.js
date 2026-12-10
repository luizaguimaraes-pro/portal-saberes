/* Validação das telas de conta no navegador.
   As regras e mensagens vêm do servidor (data-regras, montadas no plugin a partir do Domain),
   então front e back dizem exatamente a mesma coisa. O servidor SEMPRE valida de novo.
   Formato da regra: { aparar, obrigatorio, min, max, padrao, email, emailSeArroba, opcoes, igual: "<campo>", diferente: "<campo>", msg: {...} }
   Campos: input, textarea, select, grupo de rádio e caixa de marcar (vale "" quando desmarcada). */
(() => {
  const tamanho = (s) => [...s].length; // conta como o mb_strlen do PHP
  // Valor como o servidor recebe: caixa desmarcada não envia nada
  const valorDe = (el) => {
    if (!el) return "";
    if (el instanceof RadioNodeList) return el.value;
    if (el.type === "checkbox") return el.checked ? el.value : "";
    return el.value;
  };
  const elementoDe = (el) => (el instanceof RadioNodeList ? el[0] : el);
  const cadaElemento = (el) => (el instanceof RadioNodeList ? [...el] : [el]);

  // Várias escolhas: a lista das marcadas (como o PHP recebe nome[])
  const marcadas = (el) => (el ? cadaElemento(el).filter((c) => c.checked).map((c) => c.value) : []);
  const validar = (form, regra, bruto) => {
    const m = regra.msg || {};
    if (regra.multipla) {
      if (regra.obrigatorio && !bruto.length) return m.vazio || "";
      if (bruto.some((x) => !regra.opcoes.includes(x))) return m.invalido || "Escolha entre as opções da lista.";
      if (regra.max && bruto.length > regra.max) return m.longo || `Marque no máximo ${regra.max}.`;
      return "";
    }
    const v = regra.aparar ? bruto.trim() : bruto;
    const outro = (nome) => valorDe(form.elements[nome]);
    if (regra.obrigatorio && v === "") return m.vazio || "";
    if (v === "") return "";
    // Número: min/max são o menor e o maior valor; data: precisa existir no calendário
    if (regra.valor === "numero") {
      if (!/^-?\d{1,12}$/.test(v)) return m.invalido || "Digite só números inteiros.";
      if (regra.min && Number(v) < regra.min) return m.curto || `Use um número a partir de ${regra.min}.`;
      if (regra.max && Number(v) > regra.max) return m.longo || `Use um número até ${regra.max}.`;
      return "";
    }
    if (regra.valor === "data") {
      const d = new Date(`${v}T12:00:00Z`);
      return /^\d{4}-\d{2}-\d{2}$/.test(v) && !isNaN(d) && d.toISOString().slice(0, 10) === v ? "" : (m.invalido || "Use uma data que exista, no formato dia/mês/ano.");
    }
    if (regra.min && tamanho(v) < regra.min) return m.curto;
    if (regra.max && tamanho(v) > regra.max) return m.longo;
    if (regra.opcoes && !regra.opcoes.includes(v)) return m.invalido || "Escolha uma das opções.";
    if (regra.padrao && !new RegExp(regra.padrao, "u").test(v)) return m.invalido;
    // emailSeArroba: o campo aceita usuário ou e-mail; o formato de e-mail só vale quando há "@"
    if (regra.email && (!regra.emailSeArroba || v.includes("@")) && !new RegExp(regra.email, "u").test(v)) return m.email || "Este e-mail parece incompleto. Ele deve ser como nome@provedor.com";
    if (regra.diferente && outro(regra.diferente) && v.trim().toLowerCase() === outro(regra.diferente).toLowerCase()) return m.diferente;
    if (regra.igual && v !== outro(regra.igual)) return m.igual;
    return "";
  };

  document.querySelectorAll("[data-form-conta]").forEach((form) => {
    const regras = JSON.parse(form.dataset.regras || "{}");
    const geral = form.querySelector("#erro-geral");
    const botao = form.querySelector('[type="submit"]');
    const rotulo = botao ? botao.textContent : "";
    const nomes = Object.keys(regras).filter((n) => form.elements[n]);
    const tocado = {};
    let rascunho = false;
    form.noValidate = true; // com JS, mensagens próprias; sem JS, vale a validação nativa do HTML

    // Campo de número: só aceita algarismos (e o sinal de menos no começo, se a regra permite negativos),
    // ao digitar, colar ou preencher automático. O servidor valida de novo.
    nomes.filter((n) => regras[n].valor === "numero").forEach((nome) => {
      const el = elementoDe(form.elements[nome]);
      const negativo = (regras[nome].min || 0) < 0;
      const limpo = (v) => (negativo ? v.replace(/[^\d-]/g, "").replace(/(?!^)-/g, "") : v.replace(/\D/g, ""));
      el.setAttribute("inputmode", "numeric");
      el.closest(".ps-unidade")?.addEventListener("click", () => el.focus()); // a unidade faz parte do campo
      el.addEventListener("beforeinput", (e) => {
        if (e.inputType === "insertText" && e.data && limpo(e.data) !== e.data && !(negativo && e.data === "-")) e.preventDefault();
      });
      el.addEventListener("input", () => {
        const antes = el.value;
        const depois = limpo(antes);
        if (depois === antes) return;
        const pos = Math.max(0, (el.selectionStart ?? depois.length) - (antes.length - depois.length));
        el.value = depois;
        el.setSelectionRange(pos, pos);
      });
    });

    const mostrar = (nome, msg) => {
      const lista = form.elements[nome];
      const campo = elementoDe(lista).closest(".campo");
      campo.classList.toggle("com-erro", !!msg);
      campo.classList.toggle("valido", !msg && valorDe(lista) !== "" && tocado[nome]);
      cadaElemento(lista).forEach((el) => { if (msg) el.setAttribute("aria-invalid", "true"); else el.removeAttribute("aria-invalid"); });
      const alvo = document.getElementById("erro-" + nome);
      if (alvo) alvo.textContent = msg;
    };
    const valorRegra = (nome) => (regras[nome].multipla ? marcadas(form.elements[nome]) : valorDe(form.elements[nome]));
    // "Não informar" (campo opcional): marcado, o campo fica desabilitado e não vai ao servidor;
    // desmarcado, o campo precisa ser preenchido. Mesma regra do Regra::naoInformar no PHP.
    const recusa = (nome) => form.elements[nome.replace(/\[\]$/, "") + "__nao"];
    const vazio = (v) => (Array.isArray(v) ? !v.length : !String(v).trim());
    const checar = (nome) => {
      const regra = regras[nome];
      const caixa = regra.naoInformar ? recusa(nome) : null;
      const v = valorRegra(nome);
      // Botão de rascunho (data-rascunho): opcional vazio não precisa da escolha; o que foi escrito ainda é conferido
      const msg = caixa?.checked || (rascunho && regra.naoInformar && vazio(v)) ? "" : (regra.naoInformar && vazio(v) ? (regra.msg?.recusa || "Preencha ou marque “Não informar”.") : validar(form, regra, v));
      mostrar(nome, msg);
      return msg;
    };
    form.querySelectorAll("[data-nao-informar]").forEach((caixa) => {
      const base = caixa.dataset.naoInformar;
      const nome = regras[base] ? base : base + "[]";
      const alvo = form.elements[nome];
      if (!alvo) return;
      const aplicar = () => {
        cadaElemento(alvo).forEach((el) => { el.disabled = caixa.checked; });
        elementoDe(alvo).closest(".campo")?.classList.toggle("recusado", caixa.checked);
        if (caixa.checked) mostrar(nome, ""); else if (tocado[nome]) checar(nome);
        if (geral && !geral.hidden && !form.querySelector('[aria-invalid="true"]')) geral.hidden = true;
      };
      caixa.addEventListener("change", () => { aplicar(); if (!caixa.checked) elementoDe(alvo).focus(); });
      aplicar();
    });

    // Primeiro campo com erro na página (ordem do documento): rola até ele, no centro, e põe o foco
    const irParaErro = () => {
      const campo = form.querySelector(".campo.com-erro, [aria-invalid=\"true\"]");
      if (!campo) return false;
      const alvo = campo.matches("input, select, textarea, [contenteditable]") ? campo
        : campo.querySelector(".lista-botao, [contenteditable=\"true\"], input:not([type=\"hidden\"]):not(:disabled), select, textarea") || campo;
      campo.scrollIntoView({ block: "center", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
      if (alvo.tabIndex < 0 && !alvo.matches("input, select, textarea, [contenteditable], button")) alvo.tabIndex = -1;
      alvo.focus({ preventScroll: true });
      return true;
    };
    form.psIrParaErro = irParaErro; // outras validações da tela (ex.: editor do acervo) usam o mesmo caminho
    // Campos que dependem de outro (confirmação) são revalidados quando o outro muda
    const dependentes = (nome) => nomes.filter((n) => regras[n].igual === nome && tocado[n]);

    nomes.forEach((nome) => {
      const lista = form.elements[nome];
      if (elementoDe(lista).getAttribute("aria-invalid") === "true") tocado[nome] = true; // erro vindo do servidor
      const escolha = lista instanceof RadioNodeList || ["checkbox", "select-one"].includes(lista.type);
      cadaElemento(lista).forEach((input) => {
        // Escolhas (rádio, caixa, lista) validam ao mudar; texto, ao sair do campo
        input.addEventListener(escolha ? "change" : "blur", () => {
          if (escolha || valorDe(lista) !== "" || tocado[nome]) { tocado[nome] = true; checar(nome); }
        });
        // Depois do primeiro aviso, o erro some assim que a pessoa corrige (sem acusar enquanto digita)
        input.addEventListener("input", () => {
          if (tocado[nome]) checar(nome);
          dependentes(nome).forEach(checar);
          if (geral && !geral.hidden && !form.querySelector('[aria-invalid="true"]')) geral.hidden = true;
        });
      });
    });

    // Contador de caracteres em textos longos (área de texto com máximo)
    nomes.filter((n) => regras[n].max && form.elements[n]?.tagName === "TEXTAREA").forEach((nome) => {
      const area = form.elements[nome];
      // O servidor já desenha o contador (CampoPainel), para a página não pular ao carregar; senão, cria aqui
      let conta = area.closest(".campo").querySelector(".campo-contador");
      if (!conta) {
        conta = document.createElement("p");
        conta.className = "campo-contador"; conta.setAttribute("aria-hidden", "true");
        area.closest(".campo").querySelector(".campo-erro").before(conta);
      }
      const atualizar = () => {
        const n = tamanho(area.value);
        conta.textContent = `${n} de ${regras[nome].max}`;
        conta.classList.toggle("passou", n > regras[nome].max);
      };
      area.addEventListener("input", atualizar); atualizar();
    });

    // Medidor de tamanho para senha nova (regra com mínimo)
    nomes.filter((n) => regras[n].min && form.elements[n]?.type === "password").forEach((nome) => {
      const input = form.elements[nome];
      let medidor = input.closest(".campo").querySelector(".medidor");
      if (!medidor) {
        medidor = document.createElement("div");
        medidor.className = "medidor"; medidor.setAttribute("aria-hidden", "true"); medidor.innerHTML = "<span></span>";
        input.closest(".campo").querySelector(".campo-erro").before(medidor);
      }
      const atualizar = () => {
        const pct = Math.min(100, (tamanho(input.value) / regras[nome].min) * 100);
        medidor.firstChild.style.width = pct + "%";
        medidor.classList.toggle("pronto", pct >= 100);
      };
      input.addEventListener("input", atualizar);
    });

    // Mostrar/ocultar senha (botões só aparecem com JS)
    form.querySelectorAll("[data-ver-senha]").forEach((ver) => {
      const alvo = document.getElementById(ver.getAttribute("aria-controls"));
      ver.hidden = false;
      ver.addEventListener("click", () => {
        const mostrando = alvo.type === "text";
        alvo.type = mostrando ? "password" : "text";
        ver.setAttribute("aria-pressed", String(!mostrando));
        ver.textContent = mostrando ? "Mostrar" : "Ocultar";
        alvo.focus();
      });
    });

    // Aviso de Caps Lock em campos de senha
    form.querySelectorAll(".senha-caixa input").forEach((input) => {
      const caps = document.getElementById("caps-" + input.id);
      if (!caps) return;
      const ver = (e) => { if (e.getModifierState) caps.hidden = !e.getModifierState("CapsLock"); };
      input.addEventListener("keydown", ver);
      input.addEventListener("keyup", ver);
      input.addEventListener("blur", () => { caps.hidden = true; });
    });

    let enviando = false;
    form.addEventListener("submit", (e) => {
      if (enviando) { e.preventDefault(); return; } // evita duplo envio
      rascunho = !!e.submitter?.hasAttribute("data-rascunho");
      const erros = nomes.filter((nome) => { tocado[nome] = true; return checar(nome); });
      if (erros.length) {
        e.preventDefault();
        if (geral) geral.hidden = true;
        form.classList.remove("tremer"); void form.offsetWidth; form.classList.add("tremer");
        irParaErro();
        return;
      }
      // Etapa própria da tela (ex.: arquivos ainda enviando) pode segurar o envio
      const extra = new CustomEvent("conta:antes-de-enviar", { cancelable: true });
      if (!form.dispatchEvent(extra)) { e.preventDefault(); return; }
      enviando = true;
      // Com vários botões (Salvar rascunho / Publicar), o clicado é o que mostra o andamento e manda seu valor
      const alvo = e.submitter || botao;
      if (alvo) { alvo.dataset.rotuloOriginal = alvo.textContent; alvo.setAttribute("aria-busy", "true"); alvo.textContent = alvo.dataset.rotuloEnviando || alvo.textContent; }
    });

    // Voltou pelo histórico (bfcache): libera o botão
    addEventListener("pageshow", () => { enviando = false; form.querySelectorAll('[aria-busy="true"]').forEach((b) => { b.removeAttribute("aria-busy"); b.textContent = b.dataset.rotuloOriginal || b.textContent; }); });

    // Erro vindo do servidor: foco no campo com problema ou no aviso (leitor de tela anuncia)
    // Voltou do servidor com erro: vai ao primeiro campo marcado; sem campo marcado, ao aviso geral
    if (!irParaErro() && geral && !geral.hidden) geral.focus();
  });
})();
