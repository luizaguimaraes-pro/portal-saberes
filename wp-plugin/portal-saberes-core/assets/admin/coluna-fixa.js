/* Colunas que acompanham a rolagem sem ter rolagem própria (uma barra só na tela).
   Coluna que cabe na tela: gruda no topo. Mais alta que a tela: gruda pelo pé,
   então a página inteira rola e o fim da coluna fica alcançável. */
(() => {
  const SELETOR = ".ps-editor-lado, .ps-fe-previa";
  const TOPO = 48, FOLGA = 16;
  const ajustar = (el) => {
    const topo = Math.min(TOPO, window.innerHeight - el.offsetHeight - FOLGA);
    el.style.setProperty("--ps-fixa-topo", topo + "px");
  };
  const iniciar = () => {
    const cols = [...document.querySelectorAll(SELETOR)];
    if (!cols.length) return;
    const tudo = () => cols.forEach(ajustar);
    new ResizeObserver(tudo).observe(document.documentElement);
    cols.forEach((el) => new ResizeObserver(() => ajustar(el)).observe(el));
    tudo();
  };
  // A prévia dos formulários é montada por script: espera o conteúdo existir
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", () => setTimeout(iniciar));
  else setTimeout(iniciar);
})();
