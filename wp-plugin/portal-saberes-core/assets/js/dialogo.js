/* Diálogo do portal: substitui confirm(), alert() e prompt() do navegador, com a aparência do tema.
   Usa <dialog> (foco preso, Esc fecha, fundo inerte) e devolve uma Promise:
     await psDialogo.confirmar({ titulo, texto, confirmar: "Remover", perigo: true })  -> true/false
     await psDialogo.avisar({ titulo, texto })                                          -> undefined
   Formulário com data-confirmar="Título|Texto|Rótulo do botão" pede confirmação antes de enviar. */
(() => {
  "use strict";
  if (window.psDialogo) return;
  let seq = 0;

  function abrir({ titulo = "", texto = "", confirmar = "Confirmar", cancelar = "Cancelar", perigo = false, soAviso = false } = {}) {
    return new Promise((resolver) => {
      const id = `ps-dialogo-${++seq}`;
      const d = document.createElement("dialog");
      d.className = "ps-dialogo" + (perigo ? " perigo" : "");
      d.setAttribute("aria-labelledby", `${id}-titulo`);
      if (texto) d.setAttribute("aria-describedby", `${id}-texto`);
      d.innerHTML = `<form method="dialog" class="ps-dialogo-corpo">
          <h2 id="${id}-titulo"></h2>${texto ? `<p id="${id}-texto"></p>` : ""}
          <div class="ps-dialogo-acoes">
            ${soAviso ? "" : '<button type="submit" value="nao" class="button ps-dialogo-cancelar"></button>'}
            <button type="submit" value="sim" class="button button-primary ps-dialogo-confirmar"></button>
          </div></form>`;
      d.querySelector("h2").textContent = titulo;
      if (texto) d.querySelector(`#${id}-texto`).textContent = texto;
      d.querySelector(".ps-dialogo-confirmar").textContent = soAviso ? (confirmar === "Confirmar" ? "Entendi" : confirmar) : confirmar;
      d.querySelector(".ps-dialogo-cancelar")?.append(cancelar);
      const voltar = document.activeElement;
      // Clique no fundo fecha como "cancelar"
      d.addEventListener("click", (e) => { if (e.target === d) d.close("nao"); });
      d.addEventListener("close", () => {
        resolver(d.returnValue === "sim");
        d.remove();
        if (voltar && voltar.isConnected) voltar.focus();
      });
      document.body.append(d);
      d.showModal();
      // Ação que apaga: o foco começa em Cancelar (Enter não apaga sem querer)
      (perigo && !soAviso ? d.querySelector(".ps-dialogo-cancelar") : d.querySelector(".ps-dialogo-confirmar")).focus();
    });
  }

  window.psDialogo = {
    confirmar: (o) => abrir(o),
    avisar: (o) => abrir({ ...o, soAviso: true }).then(() => undefined),
  };

  // Formulários que pedem confirmação antes de enviar
  document.addEventListener("submit", async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirmar || form.dataset.confirmado) return;
    e.preventDefault();
    const [titulo, texto, botao] = form.dataset.confirmar.split("|");
    if (await abrir({ titulo, texto, confirmar: botao || "Confirmar", perigo: form.hasAttribute("data-perigo") })) {
      form.dataset.confirmado = "1";
      form.requestSubmit ? form.requestSubmit() : form.submit();
    }
  }, true);
})();
