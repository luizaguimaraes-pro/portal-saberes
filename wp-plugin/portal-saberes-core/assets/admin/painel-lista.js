/* Listagens do acervo: as listas de filtro e de ações em massa usam o componente de lista do portal
   (assets/js/seletor.js, que roda depois deste). Aqui só se marca quais listas e o tamanho compacto. */
document.querySelectorAll(".tablenav select, .search-box select").forEach((s) => { s.dataset.lista = "compacta"; });
