(function () {
  var hamburger = document.getElementById("hamburger");
  var sidebar = document.getElementById("sidebar");
  var sidebarOverlay = document.getElementById("sidebarOverlay");
  var sidebarClose = document.getElementById("sidebarClose");

  function lockScroll(){ document.documentElement.style.overflow = "hidden"; }
  function unlockScroll(){ document.documentElement.style.overflow = ""; }

  // Busca la barra de selectores (debajo de la cual se abre el panel)
  function getSelectorsBar(){
    // Preferir el contenedor exacto del strip dentro del site-header__selectors
    var container = document.querySelector(".site-header__selectors .selector-container");
    if (container) return container;
    // Fallbacks
    return document.querySelector(".site-header__selectors") ||
           document.getElementById("selectorBar") ||
           document.querySelector(".selectorStrip") ||
           document.getElementById("selectorStrip") ||
           document.querySelector(".selector-strip") ||
           document.querySelector(".selectors-bar");
  }

  // Bottom de la barra en coordenadas de VIEWPORT (fijo)
  function getSelectorsBottom(){
    var bar = getSelectorsBar();
    if(!bar) return 0;
    var rect = bar.getBoundingClientRect();
    // IMPORTANTE: position:fixed => top relativo al viewport, no sumar scroll
    return rect.bottom;
  }

  // Posiciona sidebar/overlay por debajo de la barra (constante al scroll)
  function updateSidebarTop(){
    var top = getSelectorsBottom();
    if (sidebar){
      sidebar.style.top = top + "px";
      sidebar.style.height = "calc(100vh - " + top + "px)";
    }
    if (sidebarOverlay){
      sidebarOverlay.style.top = top + "px";
      sidebarOverlay.style.height = "calc(100vh - " + top + "px)";
    }
  }

  function openSidebar(){
    updateSidebarTop();
    if (sidebar) sidebar.classList.add("is-open");
    if (hamburger) hamburger.classList.add("is-open");
    if (sidebarOverlay) sidebarOverlay.classList.add("is-open");
    lockScroll();
  }

  function closeSidebar(){
    if (sidebar) sidebar.classList.remove("is-open");
    if (hamburger) hamburger.classList.remove("is-open");
    if (sidebarOverlay) sidebarOverlay.classList.remove("is-open");
    unlockScroll();
  }

  if (hamburger && sidebar){
    hamburger.addEventListener("click", function(){
      var isOpen = sidebar.classList.contains("is-open");
      isOpen ? closeSidebar() : openSidebar();
    });
  }

  if (sidebarOverlay) sidebarOverlay.addEventListener("click", closeSidebar);
  if (sidebarClose)   sidebarClose.addEventListener("click", closeSidebar);

  document.addEventListener("keydown", function(e){
    if (e && e.key === "Escape" && sidebar && sidebar.classList.contains("is-open")){
      closeSidebar();
    }
  });

  // Recalcular al redimensionar (p. ej., cambiar orientación)
  window.addEventListener("resize", function(){
    if (sidebar && sidebar.classList.contains("is-open")) updateSidebarTop();
  });

  // Inicial
  updateSidebarTop();
})();