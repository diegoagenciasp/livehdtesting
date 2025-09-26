// Selectores: usar los ya renderizados por PHP (sin JSON), clonarlos al sidebar móvil
// y mantener sincronizado el estado visual (aria-selected + iconos).
(function () {
  var selectorStrip = document.getElementById("selectorStrip");      // <ul id="selectorStrip" class="selector-strip">…
  var sidebarSelectors = document.getElementById("sidebarSelectors"); // contenedor en el menú móvil

  if (!selectorStrip || !sidebarSelectors) return;

  // --- util: obtiene lista de items clicables dentro del strip (anchors o buttons con .selector-item) ---
  function getMainItems() {
    var items = selectorStrip.querySelectorAll(".selector-item, a.selector-item, button.selector-item");
    if (items.length) return Array.prototype.slice.call(items);
    // Fallback: cualquier <a> directo en el strip
    items = selectorStrip.querySelectorAll("a");
    return Array.prototype.slice.call(items);
  }

  // --- util: devuelve el <img> de icono (si existe) dentro de un item ---
  function getIconEl(item) {
    return item.querySelector(".selector-item__icon, img");
  }

  // --- util: establece icono activo/normal según aria-selected ---
  function updateIconForItem(item) {
    var icon = getIconEl(item);
    if (!icon) return;
    var selected = item.getAttribute("aria-selected") === "true";
    var normal = icon.getAttribute("data-src-normal");
    var active = icon.getAttribute("data-src-active");

    // Si no hay data-attrs, intenta deducir el '-active' automáticamente
    if (!normal && icon.src) {
      normal = icon.src;
      icon.setAttribute("data-src-normal", normal);
    }
    if (!active && normal) {
      var dot = normal.lastIndexOf(".");
      if (dot > 0) {
        active = normal.slice(0, dot) + "-active" + normal.slice(dot);
        icon.setAttribute("data-src-active", active);
      }
    }

    if (selected && active) icon.src = active;
    else if (!selected && normal) icon.src = normal;
  }

  // --- Activa visualmente un item y desactiva sus hermanos ---
  function activateExclusive(item, container) {
    var siblings = container.querySelectorAll(".selector-item, a.selector-item, button.selector-item, a, button");
    for (var i = 0; i < siblings.length; i++) {
      siblings[i].setAttribute("aria-selected", "false");
      updateIconForItem(siblings[i]);
    }
    item.setAttribute("aria-selected", "true");
    updateIconForItem(item);
  }

  // --- Duplica los selectores del strip al contenedor del sidebar ---
  function duplicateToSidebar() {
    sidebarSelectors.innerHTML = "";
    var mainItems = getMainItems();

    mainItems.forEach(function (mainItem, idx) {
      var isAnchor = mainItem.tagName.toLowerCase() === "a";
      var clone = mainItem.cloneNode(true); // copiamos estructura visual

      // Asegurar que tenga la clase selector-item (para estilos móviles)
      if (!clone.classList.contains("selector-item")) clone.classList.add("selector-item");

      // Normalizamos aria-selected en el clone en base al main
      var selected = mainItem.getAttribute("aria-selected") === "true";
      clone.setAttribute("aria-selected", selected ? "true" : "false");
      updateIconForItem(clone);

      // Click en clone (móvil)
      clone.addEventListener("click", function (ev) {
        // Si es un <a> con href, navegamos directamente y cerramos sidebar
        if (isAnchor && clone.getAttribute("href")) {
          // No impedimos la navegación: la dejamos ocurrir
          if (typeof window.sp_closeSidebar === "function") window.sp_closeSidebar();
          // permitir comportamiento por defecto del enlace
          return;
        }
        // Si no es enlace, reflejamos en el principal y cerramos
        try { mainItem.click(); } catch(_) {}
        if (typeof window.sp_closeSidebar === "function") window.sp_closeSidebar();
      });

      sidebarSelectors.appendChild(clone);
    });
  }

  // --- Gestiona los clics en el strip principal (desktop): solo aspecto visual, no bloquea navegación ---
  function bindMainClicks() {
    var mainItems = getMainItems();
    mainItems.forEach(function (item) {
      item.addEventListener("click", function () {
        activateExclusive(item, selectorStrip);
        // Tras activar en desktop, sincronizamos el panel móvil por si se abre luego
        syncSidebarFromMain();
      });
      // Forzamos estado de icono inicial de cada uno
      updateIconForItem(item);
      if (!item.hasAttribute("aria-selected")) item.setAttribute("aria-selected", "false");
    });
  }

  // --- Sincroniza el aria-selected y el icono de cada clone con su correspondiente main ---
  function syncSidebarFromMain() {
    var mainItems = getMainItems();
    var sideItems = sidebarSelectors.querySelectorAll(".selector-item, a.selector-item, button.selector-item");
    for (var i = 0; i < sideItems.length && i < mainItems.length; i++) {
      var selected = mainItems[i].getAttribute("aria-selected") === "true";
      sideItems[i].setAttribute("aria-selected", selected ? "true" : "false");
      updateIconForItem(sideItems[i]);
    }
  }

  // Init
  bindMainClicks();
  duplicateToSidebar();
  syncSidebarFromMain();
})();