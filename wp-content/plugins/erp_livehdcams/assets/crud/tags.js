//Variable global para almacenar el userId
var config_api_userid = '2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b';
var api_domain = 'go.stripcash.com';
var config_api_key = 'dd90483239769bef440f';

//Función para obtener config_api_userid desde la base de datos
function getConfigApiUserId() {
    return new Promise((resolve, reject) => {
        if (config_api_userid) {
            resolve(config_api_userid);
            return;
        }
        if (api_domain) {
            resolve(api_domain);
            return;
        }
        if (config_api_key) {
            resolve(config_api_key);
            return;
        }
        
        SendAjaxCrud(crud, unik, 11, {}).then(rsp => {
            if(rsp.r && rsp.config_api_userid){
                config_api_userid = rsp.config_api_userid;
                api_domain = rsp.api_domain;
                config_api_key = rsp.config_api_key;
                resolve(config_api_userid);
            } else {
                console.error('Error obteniendo config_api_userid:', rsp.m);
                reject(new Error('No se pudo obtener config_api_userid'));
            }
        }).catch(error => {
            console.error('Error en SendAjaxCrud:', error);
            reject(error);
        });
    });
}
getConfigApiUserId();
//Recojer datos de api/dicts
// var url = "https://go.stripcash.com/api/dicts";
// var url = "https://go.rmhfrtnd.com/api/dicts";
var url = "https://"+api_domain+"/api/dicts";
var api_dicts = {};
$.ajax({
    url: url, 
    type: "GET",
    dataType: "json",
    success: function(data){
        api_dicts = data;
        console.log(api_dicts);
    }
});


// Función para cargar opciones del select api_value
function loadApiValueOptions(selectElement, parameter = 'tag') {
    loading("Cargando tags");
    const $element = $(selectElement);
    let inputValue = ''; // Declarar variable para el valor original
    let $select; // Declarar variable para el select
    
    // Verificar si el elemento es un input y convertirlo en select
    if ($element.is('input')) {
        console.log('🔄 Convirtiendo input a select:', selectElement);
        
        // Obtener atributos del input
        const inputId = $element.attr('id');
        const inputName = $element.attr('name');
        const inputClass = $element.attr('class')+' browser-default';//browser-default adpnsy-select2 select2-hidden-accessible
        inputValue = $element.val(); // Guardar el valor del input
        
        // Crear nuevo select con los mismos atributos
        $select = $('<select></select>');
        if (inputId) $select.attr('id', inputId);
        if (inputName) $select.attr('name', inputName);
        if (inputClass) $select.attr('class', inputClass);
        
        // Reemplazar input con select
        $element.replaceWith($select);
        
        console.log('✅ Input convertido a select exitosamente');
    } else {
        $select = $element;
        inputValue = $element.val(); // Si ya es select, obtener su valor actual
    }
    
    // Limpiar select
    $select.html("");
    
    if (api_dicts[parameter] && api_dicts[parameter].length > 0) {
        if (parameter === 'tag') {
            // Para tags, usar valores únicos
            const uniqueOptions = new Set(api_dicts.tag.map(value => value.split('/')[0]));
            Array.from(uniqueOptions).forEach(text => {
                $select.append(`<option value="${text}">${text}</option>`);
            });
        }
        // Para otros parámetros, usar todos los valores
        $.each(api_dicts[parameter], function(key, value){
            $select.append(`<option value="${value}" data-num="${key}">${value}</option>`);
        });
        
        // Si había un valor en el input original, seleccionarlo en el select
        if (typeof inputValue !== 'undefined' && inputValue !== '') {
            $select.val(inputValue);
            console.log('✅ Valor del input aplicado al select:', inputValue);
        }
    } else {
        $select.append(`<option value="">No hay opciones para ${parameter}</option>`);
    }
    loading_end();
}

// Evento para add
$("body").on("click", "#add_element, .edit", function(e){
    e.preventDefault();
    console.log('Edit clickeado, esperando modal...');
    setTimeout(function() {
        if ($("#_cru_api_value_").length > 0) {
            // console.log('Select encontrado, cargando opciones');
            loadApiValueOptions("#_cru_api_value_", 'tag');
        } else {
            // console.log('Select no encontrado, reintentando...');
            setTimeout(function() {
                if ($("#_cru_api_value_").length > 0) {
                    loadApiValueOptions("#_cru_api_value_", 'tag');
                }
            }, 500);
        }
    }, 300);
});

// Evento para cambio de parámetro
$("body").on("change", "#_cru_api_parameter_", function(e){
    const parameter = $(this).val();
    console.log('Cambiando a parámetro:', parameter);
    
    if (parameter) {
        loadApiValueOptions("#_cru_api_value_", parameter);
    }
});

//al modificar slug ponerlo en canonical
// $("body").on("change", "#_cru_slug_", function(e){
//     const slug = $(this).val();
//     console.log('Cambiando a slug:', slug);
//     if (slug) {
//         $("#_cru_canonical_url_").focus();
//         $("#_cru_canonical_url_").val(slug);
//     }
// });

//Ordenacion drag and drop
$(document).ready(function() {
function update_ordenaminento() {
  loading("Ordenando Tags");
  // Sacamos IDs en el orden visual
  const ordenamiento = [];
  $('#crud_adnsy tbody tr').each(function(){
    ordenamiento.push( $(this).find('a.edit').data('id') );
  });
  // Info de paginado y orden de DataTables
  const pageInfo = crud_adnsy.page.info();
  const orderDir = crud_adnsy.order()[0][1]; // 'asc' o 'desc'
  const send = {
    ordenamiento: ordenamiento.join(','), // "3,7,2,5"
    offset: pageInfo.start,       // ej. 20
    length: pageInfo.length,       // ej. 10
    orderDir: orderDir          // 'asc' o 'desc'
  };
  SendAjaxCrud(crud, unik, 5, send)
   .then(rsp => {
    crud_adnsy.ajax.reload();
    loading_end();
    if (!rsp.r) alert(rsp.m);
   })
   .catch(error => {
    crud_adnsy.ajax.reload();
    loading_end();
    alert(error);
   });
}
function init_sortable_ordenamiento(){
  const el = $("#crud_adnsy tbody")[0];
  Sortable.create(el, {
    animation: 150,
    onEnd: update_ordenaminento
  });
}
init_sortable_ordenamiento();
});


//// INI SVG PARA AROVECHAR GALERIA WORDPRESS ////
// // === Uploader de SVG para el campo icon_svg ===
// function enhanceSvgUploader(inputSelector) {
//   const $input = $(inputSelector);
//   if (!$input.length || $input.data('svg-enhanced')) return;

//   // UI simple: input + botón
//   const $wrap = $('<div class="svg-uploader" style="display:flex;gap:8px;align-items:center;"></div>');
//   const $btn  = $('<button type="button" class="button button-primary">Subir SVG</button>');
//   const $prev = $('<span class="svg-preview" style="display:inline-flex;align-items:center;gap:6px;"></span>');

//   // Vista previa si ya hay valor
//   const renderPreview = (url) => {
//     if (!url) { $prev.empty(); return; }
//     // Preview rápida (img). Si prefieres inline, puedes fetchear el SVG y embebido.
//     $prev.html(`<img src="${url}" alt="SVG" style="width:24px;height:24px;display:inline-block;"/> <code style="font-size:11px">${url.split('/').pop()}</code>`);
//   };

//   renderPreview($input.val());

//   $btn.on('click', function(e){
//     e.preventDefault();

//     // Abre el Media Frame de WP
//     const frame = wp.media({
//       title: 'Seleccionar/ Subir SVG',
//       button: { text: 'Usar este SVG' },
//       multiple: false,
//       library: { type: 'image' } // WP no filtra por mimetype fino aquí; validamos extensión
//     });

//     frame.on('select', function(){
//       const attachment = frame.state().get('selection').first().toJSON();
//       const url = attachment?.url || '';

//       // Validación simple por extensión/mime
//       if (!url.toLowerCase().endsWith('.svg') && attachment?.mime !== 'image/svg+xml') {
//         alert('Por favor selecciona un archivo .svg');
//         return;
//       }

//       $input.val(url).trigger('change');
//       renderPreview(url);
//     });

//     frame.open();
//   });

//   $input.after($wrap);
//   $wrap.append($btn, $prev);
//   $input.data('svg-enhanced', true);
// }

// // Hook: cuando se abre el modal de crear/editar del autocrud
// $('body').on('click', '#add_element, .edit', function(e){
//   // El modal tarda un poco en pintar el input; reintenta
//   setTimeout(function(){
//     enhanceSvgUploader('#_cru_icon_svg_');
//   }, 300);
// });
//// FIN SVG PARA AROVECHAR GALERIA WORDPRESS ////

// Pequeño renderer para que la DataTable muestre la vista previa del SVG
window.TAG_SVG_PREVIEW = function(data){
  if (!data) return '';
  return `<img src="${data}" alt="svg" style="width:20px;height:20px;vertical-align:middle;">`;
};