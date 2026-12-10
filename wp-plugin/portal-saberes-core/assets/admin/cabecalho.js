/* Monta o cabeçalho padrão do portal em volta do título nativo das listas do WordPress
   (estrutura igual à de Cabecalho::html no PHP): título + frase à esquerda, ação principal à direita.
   Carrega no <head> e monta assim que o título é lido, antes do primeiro desenho da tela:
   nada pula ao recarregar. Sem JS, a frase e o botão aparecem acima do título e tudo funciona. */
(() => {
  const raiz = document.documentElement;
  raiz.classList.add("ps-cab-montando"); // painel.css esconde o título até ficar pronto (sem piscar)

  const montar = () => {
    const wrap = document.querySelector("#wpbody-content > .wrap");
    const fim = wrap && wrap.querySelector(":scope > .wp-header-end"); // título e botão nativos já lidos
    const dados = document.querySelector("[data-ps-cabecalho]");
    if (!fim || !dados) return false;
    const titulo = wrap.querySelector(":scope > h1");
    if (titulo && !wrap.querySelector(".ps-cabecalho")) {
      const cab = document.createElement("div"); cab.className = "ps-cabecalho";
      const texto = document.createElement("div"); texto.className = "ps-cabecalho-texto";
      const acoes = document.createElement("div"); acoes.className = "ps-cabecalho-acoes";
      titulo.before(cab);
      texto.append(titulo, ...dados.querySelectorAll(".ps-descricao"));
      const busca = wrap.querySelector(":scope > .subtitle"); // "Resultados para: …"
      if (busca) texto.append(busca);
      wrap.querySelectorAll(":scope > .page-title-action").forEach((a) => acoes.append(a));
      dados.querySelectorAll("[data-ps-acao-titulo]").forEach((a) => acoes.append(a));
      cab.append(texto);
      if (acoes.children.length) cab.append(acoes);
      dados.remove();
    }
    raiz.classList.remove("ps-cab-montando");
    return true;
  };

  const vigia = new MutationObserver(() => { if (montar()) vigia.disconnect(); });
  vigia.observe(raiz, { childList: true, subtree: true });
  document.addEventListener("DOMContentLoaded", () => { vigia.disconnect(); montar(); raiz.classList.remove("ps-cab-montando"); });
})();
