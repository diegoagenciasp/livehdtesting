// Acordeones de footer (columna -> responsive) + acordeón "Categorías" interno
(function () {
  var mq = window.matchMedia("(max-width: 1439px)");
  var cols, btns;

  function getEls() {
    cols = Array.prototype.slice.call(document.querySelectorAll(".site-footer .footer-col"));
    btns = Array.prototype.slice.call(document.querySelectorAll(".site-footer .js-acc-btn"));
  }

  function toggle(e) {
    var btn = e.currentTarget;
    var col = btn.closest(".footer-col");
    var panel = col && col.querySelector(".js-acc-panel");
    if (!panel) return;

    var expanded = btn.getAttribute("aria-expanded") === "true";
    btn.setAttribute("aria-expanded", String(!expanded));
    col.classList.toggle("is-open", !expanded);

    if (!expanded) {
      panel.hidden = false;
      panel.style.maxHeight = panel.scrollHeight + "px";
    } else {
      panel.style.maxHeight = panel.scrollHeight + "px";
      requestAnimationFrame(function(){ panel.style.maxHeight = "0px"; });
    }
  }

  function enable() {
    getEls();
    cols.forEach(function (col) {
      var btn = col.querySelector(".js-acc-btn");
      var panel = col.querySelector(".js-acc-panel");
      if (!btn || !panel) return;
      btn.setAttribute("aria-expanded", "false");
      col.classList.remove("is-open");
      panel.hidden = false;
      panel.style.maxHeight = "0px";
      if (!btn._boundToggle) { btn.addEventListener("click", toggle); btn._boundToggle = true; } 
    });
  }

  function disable() {
    getEls();
    cols.forEach(function (col) {
      var btn = col.querySelector(".js-acc-btn");
      var panel = col.querySelector(".js-acc-panel");
      if (!btn || !panel) return;
      btn.setAttribute("aria-expanded", "true");
      col.classList.add("is-open");
      panel.style.maxHeight = "";
      if (btn._boundToggle) { btn.removeEventListener("click", toggle); btn._boundToggle = false; } 
    });
  }

  function apply() { mq.matches ? enable() : disable(); }

  if (document.querySelector(".site-footer")) {
    apply();
    mq.addEventListener ? mq.addEventListener("change", apply) : mq.addListener(apply);
  }
})();

/* ===== Footer: acordeón "Categorías" con animación y ajuste de alto del padre ===== */
(function () {
  var triggers = document.querySelectorAll(".footer-accordion__trigger");
  if (!triggers.length) return;

  var mqMobile = window.matchMedia("(max-width: 1439px)");

  function adjustParent(panelEl) {
    if (!mqMobile.matches) return;
    var parentPanel = panelEl.closest(".footer-panel");
    if (!parentPanel) return;
    var mh = parentPanel.style.maxHeight || "";
    if (mh && mh !== "none") {
      // reflow
      // eslint-disable-next-line no-unused-expressions
      parentPanel.offsetHeight;
      parentPanel.style.maxHeight = parentPanel.scrollHeight + "px";
    }
  }

  function expand(panel, btn) {
    panel.hidden = false;
    panel.style.maxHeight = panel.scrollHeight + "px";
    btn.setAttribute("aria-expanded", "true");
    panel.addEventListener("transitionend", function te() {
      if (btn.getAttribute("aria-expanded") === "true") {
        panel.style.maxHeight = "none";
        adjustParent(panel);
      }
      panel.removeEventListener("transitionend", te);
    });
  }

  function collapse(panel, btn) {
    if (panel.style.maxHeight === "none") {
      panel.style.maxHeight = panel.scrollHeight + "px";
      // eslint-disable-next-line no-unused-expressions
      panel.offsetHeight;
    }
    panel.style.maxHeight = "0px";
    btn.setAttribute("aria-expanded", "false");
    panel.addEventListener("transitionend", function te() {
      if (btn.getAttribute("aria-expanded") === "false") {
        panel.hidden = false;
        adjustParent(panel);
      }
      panel.removeEventListener("transitionend", te);
    });
  }

  triggers.forEach(function (btn) {
    var panel = document.getElementById(btn.getAttribute("aria-controls"));
    if (!panel) return;
    btn.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = btn.getAttribute("aria-expanded") === "true";
      open ? collapse(panel, btn) : expand(panel, btn);
    });
  });
})();