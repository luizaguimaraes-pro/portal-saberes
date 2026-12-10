const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const reduzirMovimento = window.matchMedia("(prefers-reduced-motion: reduce)");
const painelMenu = $("#painel-menu");
const botaoMenu = $("#botao-menu");

// O que fica atrás do menu aberto: não rola, não recebe toque nem foco (inert)
const atrasDoMenu = Array.from(document.body.children)
  .filter((el) => el !== painelMenu && el.id !== "topo-acoes" && !["SCRIPT", "STYLE", "LINK"].includes(el.tagName));
// Trava a rolagem fixando o body onde está (o Safari antigo ignora overflow:hidden no toque) e devolve ao fechar
let yAntesDoMenu = 0;
function travarRolagem(travar) {
  const html = document.documentElement;
  if (travar === html.classList.contains("menu-movel-aberto")) return;
  if (travar) {
    yAntesDoMenu = scrollY;
    document.body.style.top = `-${yAntesDoMenu}px`;
  }
  html.classList.toggle("menu-movel-aberto", travar);
  if (!travar) {
    document.body.style.top = "";
    html.style.scrollBehavior = "auto"; // volta sem animar
    scrollTo(0, yAntesDoMenu);
    html.style.scrollBehavior = "";
  }
}
function abreMenuMovel(abrir) {
  if (!painelMenu || !botaoMenu) return;
  painelMenu.classList.toggle("aberto", abrir);
  botaoMenu.setAttribute("aria-expanded", String(abrir));
  botaoMenu.setAttribute("aria-label", abrir ? "Fechar menu" : "Abrir menu");
  travarRolagem(abrir);
  for (const el of atrasDoMenu) el.inert = abrir;
  if (abrir) painelMenu.querySelector("a, button")?.focus({ preventScroll: true });
}
// Girou o celular ou alargou a janela até o menu de desktop: não deixa a página travada
matchMedia("(min-width: 1025px)").addEventListener("change", (m) => { if (m.matches) abreMenuMovel(false); });
if (botaoMenu && painelMenu) {
  botaoMenu.addEventListener("click", () => abreMenuMovel(botaoMenu.getAttribute("aria-expanded") !== "true"));
  painelMenu.addEventListener("click", (e) => {
    if (e.target === painelMenu || e.target.hasAttribute("data-fechar-menu")) abreMenuMovel(false);
  });
}

document.addEventListener("ps:fechar-menu", () => abreMenuMovel(false));
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && painelMenu?.classList.contains("aberto")) abreMenuMovel(false);
});

/* Header: marca rolagem e recolhe ao descer (volta ao subir) */
const topoAcoes = $("#topo-acoes");
let ultimoY = scrollY;
const aoRolar = () => {
  const y = scrollY;
  topoAcoes?.classList.toggle("rolado", y > 24);
  if (Math.abs(y - ultimoY) < 6) return;
  const descendo = y > ultimoY && y > innerHeight * 0.6;
  topoAcoes?.classList.toggle("oculto", descendo && !painelMenu?.classList.contains("aberto"));
  ultimoY = y;
};
addEventListener("scroll", aoRolar, { passive: true });
aoRolar();

/* Revelação suave das seções ao rolar */
if ("IntersectionObserver" in window && !reduzirMovimento.matches) {
  document.documentElement.classList.add("revela-js");
  const io = new IntersectionObserver((entradas) => {
    for (const e of entradas) if (e.isIntersecting) { e.target.classList.add("visivel"); io.unobserve(e.target); }
  }, { rootMargin: "0px 0px -8% 0px" });
  for (const el of $$(".secoes-cabeca, .cartoes > li, .revelacao, .faq")) {
    if (el.matches(".cartoes > li")) el.style.setProperty("--d", `${([...el.parentNode.children].indexOf(el) % 5) * 60}ms`);
    io.observe(el);
  }
}
