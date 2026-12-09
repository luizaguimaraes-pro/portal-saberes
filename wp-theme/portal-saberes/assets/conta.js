/* Validação das telas de conta no navegador.
   As regras e mensagens vêm do servidor (data-regras, montadas no plugin a partir do Domain),
   então front e back dizem exatamente a mesma coisa. O servidor SEMPRE valida de novo.
   Formato da regra: { aparar, obrigatorio, min, max, padrao, email, igual: "<campo>", diferente: "<campo>", msg: {...} } */
(() => {
  const tamanho = (s) => [...s].length; // conta como o mb_strlen do PHP

  const validar = (form, regra, bruto) => {
    const v = regra.aparar ? bruto.trim() : bruto;
    const outro = (nome) => (form.elements[nome] ? form.elements[nome].value : "");
    const m = regra.msg || {};
    if (regra.obrigatorio && v === "") return m.vazio || "";
    if (v === "") return "";
    if (regra.min && tamanho(v) < regra.min) return m.curto;
    if (regra.max && tamanho(v) > regra.max) return m.longo;
    if (regra.padrao && !new RegExp(regra.padrao).test(v)) return m.invalido;
    if (regra.email && v.includes("@") && !new RegExp(regra.email).test(v)) return m.email;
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
    form.noValidate = true; // com JS, mensagens próprias; sem JS, vale a validação nativa do HTML

    const mostrar = (nome, msg) => {
      const input = form.elements[nome];
      const campo = input.closest(".campo");
      campo.classList.toggle("com-erro", !!msg);
      campo.classList.toggle("valido", !msg && input.value !== "" && tocado[nome]);
      if (msg) input.setAttribute("aria-invalid", "true"); else input.removeAttribute("aria-invalid");
      const alvo = document.getElementById("erro-" + nome);
      if (alvo) alvo.textContent = msg;
    };
    const checar = (nome) => { const msg = validar(form, regras[nome], form.elements[nome].value); mostrar(nome, msg); return msg; };
    // Campos que dependem de outro (confirmação) são revalidados quando o outro muda
    const dependentes = (nome) => nomes.filter((n) => regras[n].igual === nome && tocado[n]);

    nomes.forEach((nome) => {
      const input = form.elements[nome];
      if (input.getAttribute("aria-invalid") === "true") tocado[nome] = true; // erro vindo do servidor
      input.addEventListener("blur", () => { if (input.value !== "" || tocado[nome]) { tocado[nome] = true; checar(nome); } });
      // Depois do primeiro aviso, o erro some assim que a pessoa corrige (sem acusar enquanto digita)
      input.addEventListener("input", () => {
        if (tocado[nome]) checar(nome);
        dependentes(nome).forEach(checar);
        if (geral && !geral.hidden && !form.querySelector('[aria-invalid="true"]')) geral.hidden = true;
      });
    });

    // Medidor de tamanho para senha nova (regra com mínimo)
    nomes.filter((n) => regras[n].min).forEach((nome) => {
      const input = form.elements[nome];
      const medidor = document.createElement("div");
      medidor.className = "medidor"; medidor.setAttribute("aria-hidden", "true"); medidor.innerHTML = "<span></span>";
      input.closest(".campo").querySelector(".campo-erro").before(medidor);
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
      const erros = nomes.filter((nome) => { tocado[nome] = true; return checar(nome); });
      if (erros.length) {
        e.preventDefault();
        if (geral) { geral.textContent = erros.length > 1 ? "Preencha os campos marcados." : "Confira o campo marcado."; geral.hidden = false; }
        form.classList.remove("tremer"); void form.offsetWidth; form.classList.add("tremer");
        form.elements[erros[0]].focus();
        return;
      }
      enviando = true;
      if (botao) { botao.setAttribute("aria-busy", "true"); botao.textContent = botao.dataset.rotuloEnviando || rotulo; }
    });

    // Voltou pelo histórico (bfcache): libera o botão
    addEventListener("pageshow", () => { enviando = false; if (botao) { botao.removeAttribute("aria-busy"); botao.textContent = rotulo; } });

    // Erro vindo do servidor: foco no campo com problema ou no aviso (leitor de tela anuncia)
    if (geral && !geral.hidden) (form.querySelector('[aria-invalid="true"]') || geral).focus();
  });
})();
