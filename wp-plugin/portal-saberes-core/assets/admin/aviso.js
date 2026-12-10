/* Aviso de sucesso das telas do portal: some sozinho depois de alguns segundos.
   Pausa enquanto o mouse ou o foco estão nele (dá tempo de ler). Com "reduzir movimento", sai sem animação.
   Avisos de erro (.aviso-erro, role="alert") não somem: ficam até a pessoa corrigir. */
(() => {
  "use strict";
  const TEMPO = 6000;
  const reduzir = window.matchMedia("(prefers-reduced-motion: reduce)");

  function sair(aviso) {
    if (reduzir.matches) { aviso.remove(); return; }
    const altura = aviso.offsetHeight;
    aviso.style.overflow = "hidden";
    const animacao = aviso.animate(
      [
        { opacity: 1, transform: "translateY(0)", height: `${altura}px` },
        { opacity: 0, transform: "translateY(-4px)", height: `${altura}px`, offset: 0.6 },
        { opacity: 0, transform: "translateY(-4px)", height: "0px", marginTop: "0px", marginBottom: "0px", paddingTop: "0px", paddingBottom: "0px", borderWidth: "0px" },
      ],
      { duration: 320, easing: "cubic-bezier(.2, .8, .2, 1)", fill: "forwards" }
    );
    animacao.onfinish = () => aviso.remove();
  }

  document.querySelectorAll('.wrap .ps-alerta-ok[role="status"]').forEach((aviso) => {
    let restante = TEMPO;
    let inicio = Date.now();
    let relogio = setTimeout(() => sair(aviso), restante);
    const pausar = () => { clearTimeout(relogio); restante -= Date.now() - inicio; };
    const seguir = () => {
      if (aviso.matches(":hover, :focus-within")) return;
      inicio = Date.now();
      relogio = setTimeout(() => sair(aviso), Math.max(restante, 1500));
    };
    aviso.addEventListener("mouseenter", pausar);
    aviso.addEventListener("mouseleave", seguir);
    aviso.addEventListener("focusin", pausar);
    aviso.addEventListener("focusout", seguir);
  });
})();
