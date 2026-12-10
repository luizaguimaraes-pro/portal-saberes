/* Botão "Como fazer" (Apresentacao\BotaoComoFazer): abre o vídeo da tela num diálogo.
   O vídeo só é carregado ao abrir e sai da página ao fechar (para de tocar). Vem do youtube-nocookie,
   o único endereço de vídeo permitido na política de conteúdo. Esc, o botão Fechar ou um clique fora fecham. */
(() => {
  "use strict";
  let dialogo = null, quadro = null, titulo = null, origem = null;
  const montar = () => {
    dialogo = document.createElement("dialog");
    dialogo.className = "ps-dialogo ps-como-fazer-dialogo";
    dialogo.setAttribute("aria-labelledby", "ps-como-fazer-titulo");
    dialogo.innerHTML = '<div class="ps-como-fazer-topo"><h2 id="ps-como-fazer-titulo"></h2>'
      + '<button type="button" class="ps-como-fazer-fechar" aria-label="Fechar o vídeo"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15"/></svg></button></div>'
      + '<div class="ps-como-fazer-video"></div>';
    document.body.append(dialogo);
    quadro = dialogo.querySelector(".ps-como-fazer-video");
    titulo = dialogo.querySelector("h2");
    dialogo.querySelector(".ps-como-fazer-fechar").addEventListener("click", () => dialogo.close());
    dialogo.addEventListener("click", (e) => { if (e.target === dialogo) dialogo.close(); }); // clique no fundo
    dialogo.addEventListener("close", () => { quadro.replaceChildren(); origem?.focus(); });
  };
  document.addEventListener("click", (e) => {
    const botao = e.target.closest("[data-como-fazer]");
    if (!botao) return;
    const id = botao.dataset.comoFazer;
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
    if (!dialogo) montar();
    origem = botao;
    titulo.textContent = botao.dataset.titulo || "Como fazer";
    const iframe = document.createElement("iframe");
    iframe.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1&cc_load_policy=1&hl=pt-BR`;
    iframe.title = titulo.textContent;
    iframe.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen";
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = "strict-origin-when-cross-origin";
    quadro.replaceChildren(iframe);
    dialogo.showModal();
  });
})();
