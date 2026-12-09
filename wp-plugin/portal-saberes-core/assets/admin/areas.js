/* Áreas do acervo: escolher a capa na biblioteca de mídia. */
document.addEventListener("click", (e) => {
  const botao = e.target.closest("[data-ps-escolher]");
  if (!botao || !window.wp?.media) return;
  const alvo = document.getElementById(botao.dataset.psEscolher);
  if (!alvo || alvo.disabled) return;
  const quadro = wp.media({ title: "Imagem de capa", button: { text: "Usar esta imagem" }, library: { type: "image" }, multiple: false });
  quadro.on("select", () => {
    alvo.value = quadro.state().get("selection").first().toJSON().url;
    alvo.dispatchEvent(new Event("input", { bubbles: true }));
    alvo.focus();
  });
  quadro.open();
});
