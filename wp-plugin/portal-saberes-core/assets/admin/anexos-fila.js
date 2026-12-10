/* Editor: arquivos que ainda estão na fila do anexo (copiando para a biblioteca, miniaturas, armazenamento).
   Pergunta ao servidor de tempos em tempos (espaçando até 10 s) e marca cada um como pronto quando sai da fila.
   Não recarrega a página sozinho (o texto em edição se perderia): oferece um botão "Mostrar os arquivos". */
(() => {
  "use strict";
  const caixa = document.querySelector("[data-anexos-fila]");
  if (!caixa) return;
  const url = caixa.dataset.anexosFila;
  const aviso = caixa.querySelector("[data-anexos-aviso]");
  const ESPERAS = [2000, 3000, 4000, 6000, 8000, 10000];
  let volta = 0;

  const terminou = (falhas) => {
    aviso.textContent = "";
    const texto = document.createElement("span");
    texto.textContent = falhas.length
      ? "Terminou, mas um arquivo não pôde ser guardado. Recarregue para ver o motivo. "
      : "Arquivos prontos. ";
    const botao = document.createElement("button");
    botao.type = "button";
    botao.className = "button";
    botao.textContent = "Mostrar os arquivos";
    botao.addEventListener("click", () => {
      // Recarregar perde o que não foi salvo: o aviso nativo do navegador (beforeunload) cuida disso se houver mudança
      location.reload();
    });
    aviso.append(texto, botao);
  };

  async function perguntar() {
    let dados = null;
    try {
      const r = await fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" }, cache: "no-store" });
      if (r.status === 403) return; // sessão caiu ou sem permissão: para de perguntar
      const corpo = await r.json();
      dados = corpo && corpo.success ? corpo.data : null;
    } catch {
      dados = null; // rede oscilou: tenta na próxima volta
    }
    if (dados) {
      const pendentes = new Set(dados.pendentes || []);
      caixa.querySelectorAll(".ps-anexo-fila").forEach((li) => {
        if (pendentes.has(li.dataset.codigo) || li.classList.contains("pronto")) return;
        li.classList.add("pronto");
        li.querySelector("[data-anexo-estado]").textContent = "Pronto";
      });
      if (pendentes.size === 0) return terminou(dados.falhas || []);
    }
    setTimeout(perguntar, ESPERAS[Math.min(volta++, ESPERAS.length - 1)]);
  }
  setTimeout(perguntar, ESPERAS[0]);
})();
