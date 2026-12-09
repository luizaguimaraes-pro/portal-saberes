/* Áreas do acervo: capa pela esteira segura (envio.js) e prévia do cartão. */
(() => {
  "use strict";
  const form = document.querySelector(".ps-area-form");
  if (!form) return;
  const capa = form.querySelector(".ps-capa");
  const previa = form.querySelector("[data-previa]");
  const imagem = previa?.querySelector(".previa-imagem");
  const reduzido = matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Prévia do cartão: acompanha nome, rótulo, cartão claro e a imagem escolhida
  const espelhar = (nome, alvo, padrao = "") => {
    const campo = form.elements[nome];
    const el = previa?.querySelector(alvo);
    if (!campo || !el) return;
    const pintar = () => { el.textContent = campo.disabled ? padrao : campo.value.trim() || padrao; };
    campo.addEventListener("input", pintar);
    form.addEventListener("change", pintar);
  };
  espelhar("nome", ".previa-nome", "Nome da área");
  espelhar("rotulo", ".previa-rotulo");
  form.elements.claro?.addEventListener("change", (e) => previa?.classList.toggle("claro", e.target.checked));
  const fundoOriginal = imagem?.style.backgroundImage || "";
  let urlLocal = "";
  const mostrarArquivo = (arquivo) => {
    if (!imagem || !arquivo || !/^image\/(jpeg|png|webp)$/.test(arquivo.type)) return;
    if (urlLocal) URL.revokeObjectURL(urlLocal);
    urlLocal = URL.createObjectURL(arquivo);
    imagem.style.backgroundImage = `url("${urlLocal}")`;
  };
  if (!capa) return;
  // Captura: lê o arquivo antes de o envio.js limpar o seletor
  capa.addEventListener("change", (e) => { if (e.target.matches("[data-seletor]")) mostrarArquivo(e.target.files[0]); }, true);
  capa.addEventListener("drop", (e) => mostrarArquivo(e.dataTransfer?.files[0]), true);
  capa.addEventListener("envio:mudou", () => {
    const pronta = capa.querySelector(".ficha.pronta, .ficha.enviando, .ficha.examinando");
    if (!pronta && imagem) imagem.style.backgroundImage = fundoOriginal;
    if (pronta) limpar();
  });

  // "Não informar": sem capa (o envio fica desligado e nada vai ao servidor)
  const caixa = form.querySelector('[data-nao-informar="capa"]');
  const seletor = capa.querySelector("[data-seletor]");
  const erro = capa.querySelector("#erro-capa");
  const limpar = () => { erro.textContent = ""; capa.classList.remove("com-erro"); seletor?.removeAttribute("aria-invalid"); };
  const aplicar = () => {
    const off = caixa.checked;
    capa.classList.toggle("recusado", off);
    if (seletor) seletor.disabled = off;
    capa.querySelectorAll('.fichas input[type="hidden"]').forEach((i) => { i.disabled = off; });
    if (imagem) imagem.style.opacity = off ? ".25" : "";
    if (off) limpar();
  };
  caixa?.addEventListener("change", aplicar);
  if (caixa) aplicar();

  // Preencher ou "Não informar": sem imagem atual nem enviada, avisa no campo
  form.addEventListener("conta:antes-de-enviar", (e) => {
    if (e.defaultPrevented || caixa?.checked || capa.dataset.temCapa === "1" || capa.querySelector(".ficha.pronta, .ficha.enviando, .ficha.examinando")) return;
    e.preventDefault();
    erro.textContent = "Envie uma imagem de capa ou marque “Não informar”.";
    capa.classList.add("com-erro");
    seletor?.setAttribute("aria-invalid", "true");
    capa.scrollIntoView({ block: "center", behavior: reduzido ? "auto" : "smooth" });
    (seletor || caixa)?.focus({ preventScroll: true });
  });
})();

// Clique no começo do link (/saberes/) leva ao campo do endereço
document.querySelector(".ps-endereco")?.addEventListener("mousedown", (e) => {
  const campo = e.currentTarget.querySelector("input");
  if (e.target !== campo && !campo.disabled) { e.preventDefault(); campo.focus(); }
});
