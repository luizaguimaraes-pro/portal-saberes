/* Painel: alerta no topo enquanto há arquivos sendo processados em segundo plano (fila do portal).
   Mostra as etapas (verificação de segurança, registro no acervo, otimização de mídia) com quantos arquivos
   há em cada uma, o progresso geral e o que está em processamento agora.
   Custo baixo: a página já chega sabendo se há algo na fila. Com trabalho, consulta a cada 4 s e espaça até
   10 s enquanto nada muda; em repouso, de 2 em 2 min. Aba oculta não consulta; ao voltar, consulta uma vez. */
(() => {
  "use strict";
  const cfg = window.psProcessamento;
  const ancora = document.querySelector("#wpbody-content");
  if (!cfg || !ancora) return;

  const ATIVO = 4000, ATIVO_MAX = 10000, REPOUSO = 120000, SOME = 7000;
  const plural = (n, um, varios) => `${n.toLocaleString("pt-BR")} ${n === 1 ? um : varios}`;
  const el = (tag, cls, texto) => { const e = document.createElement(tag); if (cls) e.className = cls; if (texto != null) e.textContent = texto; return e; };

  const raiz = el("section", "ps-processamento");
  raiz.setAttribute("role", "status");
  raiz.setAttribute("aria-live", "polite");
  raiz.hidden = true;
  const cab = el("div", "ps-proc-cab");
  const icone = el("span", "ps-proc-icone");
  icone.setAttribute("aria-hidden", "true");
  const textos = el("div", "ps-proc-textos");
  const titulo = el("strong", "ps-proc-titulo");
  const resumo = el("p", "ps-proc-resumo");
  textos.append(titulo, resumo);
  const alternar = el("button", "ps-proc-alternar", "Ocultar detalhes");
  alternar.type = "button";
  alternar.setAttribute("aria-expanded", "true");
  cab.append(icone, textos, alternar);
  const barra = el("div", "ps-proc-barra");
  barra.setAttribute("role", "progressbar");
  barra.setAttribute("aria-label", "Progresso do processamento");
  barra.append(el("span"));
  const detalhes = el("div", "ps-proc-detalhes");
  const etapas = el("ol", "ps-proc-etapas");
  const agora = el("p", "ps-proc-agora");
  detalhes.append(etapas, agora);
  raiz.append(cab, barra, detalhes);
  // Depois das abas do WordPress ("Opções da tela", "Ajuda"), que ficam presas ao topo da página
  const abas = ancora.querySelector(":scope > #screen-meta-links");
  abas ? abas.after(raiz) : ancora.prepend(raiz);

  const recolhido = () => sessionStorage.getItem("ps-proc-recolhido") === "1";
  const aplicarRecolhido = () => {
    const r = recolhido();
    detalhes.hidden = r;
    alternar.textContent = r ? "Ver etapas" : "Ocultar detalhes";
    alternar.setAttribute("aria-expanded", String(!r));
  };
  alternar.addEventListener("click", () => { sessionStorage.setItem("ps-proc-recolhido", recolhido() ? "0" : "1"); aplicarRecolhido(); });
  aplicarRecolhido();

  let timer = 0, sumir = 0, ultimas = [], intervalo = ATIVO, assinatura = "", emCurso = false;

  const pintarEtapas = (lista) => {
    etapas.replaceChildren(...lista.map((e, i) => {
      const estado = e.agora > 0 ? "ativa" : e.total > 0 ? "aguardando" : e.feitas > 0 ? "concluida" : "livre"; // contado no servidor
      const li = el("li", `ps-proc-etapa ${estado}`);
      const marca = el("span", "ps-proc-marca", estado === "concluida" ? "" : String(i + 1));
      marca.setAttribute("aria-hidden", "true");
      const corpo = el("div", "ps-proc-etapa-corpo");
      corpo.append(el("strong", null, e.etapa), el("small", null, e.descricao));
      const situacao = {
        ativa: `Em andamento · ${plural(e.total, "arquivo", "arquivos")}`,
        aguardando: `Aguardando · ${plural(e.total, "arquivo", "arquivos")}`,
        concluida: "Concluída",
        livre: "Sem pendências",
      }[estado];
      li.append(marca, corpo, el("span", "ps-proc-situacao", situacao));
      return li;
    }));
  };

  const mostrar = (d) => {
    clearTimeout(sumir);
    raiz.hidden = false;
    raiz.classList.remove("concluido");
    const lote = d.total + d.concluidas + d.falhas;
    const feitos = d.concluidas + d.falhas;
    const pct = lote ? Math.round((feitos / lote) * 100) : 0;
    titulo.textContent = "Processamento de arquivos em andamento";
    resumo.textContent = `${feitos.toLocaleString("pt-BR")} de ${plural(lote, "etapa concluída", "etapas concluídas")}`
      + (d.falhas ? ` · ${plural(d.falhas, "falha registrada", "falhas registradas")}` : "")
      + " · Você pode continuar trabalhando normalmente; o processamento segue em segundo plano.";
    barra.firstChild.style.width = `${Math.max(pct, 3)}%`;
    barra.setAttribute("aria-valuenow", String(pct));
    ultimas = d.etapas;
    pintarEtapas(d.etapas);
    agora.replaceChildren();
    if (d.agora.length) {
      agora.append(el("span", "ps-proc-agora-rotulo", "Em processamento agora"));
      d.agora.forEach((a) => {
        const item = el("span", "ps-proc-arquivo");
        item.append(el("strong", null, a.nome), el("small", null, a.etapa));
        agora.append(item);
      });
    }
  };

  const concluir = () => {
    raiz.classList.add("concluido");
    titulo.textContent = "Processamento concluído";
    resumo.textContent = "Todos os arquivos foram processados e já estão disponíveis no acervo.";
    barra.firstChild.style.width = "100%";
    barra.setAttribute("aria-valuenow", "100");
    agora.replaceChildren();
    pintarEtapas(ultimas.map((e) => ({ ...e, total: 0, agora: 0, feitas: e.feitas + e.total }))); // as que tiveram arquivos ficam "Concluída"
    sumir = setTimeout(() => { raiz.hidden = true; }, SOME);
  };

  const consultar = async () => {
    clearTimeout(timer);
    if (document.hidden || emCurso) return;
    emCurso = true; // nunca duas consultas ao mesmo tempo
    let ativo = false;
    try {
      const r = await fetch(cfg.url, { credentials: "same-origin", cache: "no-store" });
      const j = r.ok ? await r.json() : null;
      if (j?.success) {
        ativo = j.data.total > 0;
        const nova = JSON.stringify(j.data);
        intervalo = nova === assinatura ? Math.min(intervalo * 1.5, ATIVO_MAX) : ATIVO; // nada mudou: espaça
        assinatura = nova;
        if (ativo) mostrar(j.data);
        else if (!raiz.hidden && !raiz.classList.contains("concluido")) concluir();
      }
    } catch { /* rede instável: tenta de novo no próximo ciclo */ } finally {
      emCurso = false;
    }
    timer = setTimeout(consultar, ativo ? intervalo : REPOUSO);
  };

  document.addEventListener("visibilitychange", () => { if (!document.hidden) consultar(); });
  // Sem nada na fila ao abrir a página: só a consulta de repouso (o envio de arquivos novos acorda o ciclo)
  if (cfg.ativo) consultar(); else timer = setTimeout(consultar, REPOUSO);
  document.addEventListener("ps:arquivos-enviados", consultar);
})();
