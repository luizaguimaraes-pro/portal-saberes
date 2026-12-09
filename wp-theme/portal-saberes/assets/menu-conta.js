// Menu da conta (topo da capa): abre no clique, fecha com Esc, clique fora ou foco saindo do menu.
(() => {
  const raiz = document.querySelector("[data-menu-conta]");
  if (!raiz) return;
  const botao = raiz.querySelector("button[aria-controls]");
  const painel = raiz.querySelector(".menu-conta-painel");

  const abrir = (sim, devolverFoco = false) => {
    painel.hidden = !sim;
    botao.setAttribute("aria-expanded", String(sim));
    if (sim) painel.querySelector("a, button")?.focus({ preventScroll: true });
    else if (devolverFoco) botao.focus({ preventScroll: true });
  };

  botao.addEventListener("click", (e) => {
    e.stopPropagation(); // a capa trata cliques globais (painéis da pintura)
    abrir(painel.hidden);
  });
  document.addEventListener("click", (e) => {
    if (!painel.hidden && (!raiz.contains(e.target) || e.target.closest("[data-fechar-conta]"))) abrir(false);
  });
  raiz.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && !painel.hidden) {
      e.stopPropagation();
      abrir(false, true);
    }
  });
  raiz.addEventListener("focusout", (e) => {
    if (!painel.hidden && e.relatedTarget && !raiz.contains(e.relatedTarget)) abrir(false);
  });
})();
