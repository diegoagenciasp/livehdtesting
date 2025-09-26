// Core mínimo: año de footer + API para actualizar el contador "Live" (sin JSON)
(function () {
  // -------- Año en footer --------
  var yearEl = document.getElementById("year");
  if (yearEl) {
    try { yearEl.textContent = new Date().getFullYear(); } catch(_) {}
  }

  // -------- Contador "Live" --------
  var liveCountEl = document.getElementById("liveCount");

  function formatCount(n) {
    try { return Number(n).toLocaleString(undefined); }
    catch (_) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ","); }
  }

  function setLiveCount(n) {
    if (!liveCountEl) return;
    var v = (typeof n === "number" && isFinite(n) && n >= 0) ? Math.floor(n) : 0;
    liveCountEl.textContent = formatCount(v);
  }

  // Exponer para que cualquier otra parte del sitio pueda actualizarlo.
  window.sp_setLiveCount = setLiveCount;
})();