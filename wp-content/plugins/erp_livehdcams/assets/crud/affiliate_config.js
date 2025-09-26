$(document).ready(function () {
  // Oculta elementos que no quieres
  $('#add_element, #crud_adnsy_info, #crud_adnsy_paginate').hide();

});
//DataTables deve aparecer desplegado y sin ordenación
(function ($) {
  // Índices de columnas a omitir en la transposición (0-based). Por ejemplo, para omitir "Acciones" al final:
  const SKIP_COLS = []; // p.ej. [9] si "Acciones" es la 10ª columna

  // Omitir por nombre de cabecera (alternativa más legible)
  const SKIP_BY_TITLE = ['']; // p.ej. ['Acciones']

  // Si quieres mover "Acciones" al final como última fila clave/valor, pon su título aquí:
  const ACTIONS_TITLE = 'Acciones';

  function transposeCrudToKeyValue() {
    const $table = $('#crud_adnsy');
    if (!$table.length) return;

    // 1) Si está inicializada como DataTable, destrúyela
    if ($.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
      $table.DataTable().destroy();
    }

    // 2) Tomar headers y la primera fila de datos desde el DOM actual
    const $ths = $table.find('thead th');
    const $row = $table.find('tbody tr:first');
    if (!$ths.length || !$row.length) return;

    const $tds = $row.find('td');

    // 3) Construir el nuevo <tbody> clave/valor, preservando eventos con .contents().detach()
    const $newTbody = $('<tbody/>');
    let $actionsKV = null;

    $ths.each(function (i) {
      const title = $(this).text().trim();
      if (SKIP_COLS.includes(i)) return;
      if (SKIP_BY_TITLE.includes(title)) return;

      const $td = $tds.eq(i);
      if (!$td.length) return;

      // Clona contenido preservando eventos (mismo nodo) con detach
      const $content = $td.contents().detach();

      // Fila clave/valor
      const $tr = $('<tr class="kv-row"/>');
      const $th = $('<th class="kv-key" style="white-space:nowrap; padding-right:12px;"/>').text(title);
      const $val = $('<td class="kv-val"/>').append($content);

      $tr.append($th, $val);

      if (title === ACTIONS_TITLE) {
        // Guarda acciones para ponerlas como última fila (opcional)
        $actionsKV = $tr;
      } else {
        $newTbody.append($tr);
      }
    });

    if ($actionsKV) $newTbody.append($actionsKV);

    // 4) Sustituir en la tabla: eliminar thead y el viejo tbody
    $table.find('tbody').remove();
    $table.find('thead').remove();
    $table.append($newTbody);

    // 5) Limpieza UI de DataTables (por si quedó wrapper)
    const $wrap = $table.closest('.dataTables_wrapper');
    $wrap.find('.dataTables_info, .dataTables_paginate, .dataTables_filter').hide();

    // 6) Estilos mínimos (opcional)
    $table.addClass('kv-table');
  }

  // Espera a que DataTables (del otro plugin) inicialice y pinte
  $(document).on('init.dt', function (e, settings) {
    if ($(settings.nTable).attr('id') === 'crud_adnsy') {
      // deja un tick por si el tema ajusta columnas
      setTimeout(transposeCrudToKeyValue, 0);
    }
  });

  // Si cuando carga este script la tabla ya estaba lista
  $(function () {
    const ready = () => $('#crud_adnsy tbody tr:first td').length > 0;
    if (ready()) {
      setTimeout(transposeCrudToKeyValue, 0);
    } else {
      // fallback: esperar hasta que pinte la fila
      const iv = setInterval(() => {
        if (ready()) { clearInterval(iv); transposeCrudToKeyValue(); }
      }, 50);
      setTimeout(() => clearInterval(iv), 5000);
    }
  });
})(jQuery);




