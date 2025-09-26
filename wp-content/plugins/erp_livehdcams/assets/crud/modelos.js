//Recojer configuración de afiliado
var affiliate_config = {};
SendAjaxCrud(crud, unik, 5, affiliate_config).then(rsp => {
    if(rsp.r){
        // alert(rsp.m, true);
        affiliate_config = rsp;
        // console.log('affiliate_config', affiliate_config);
    } else {
        alert(rsp.m);
    }
}).catch(error => {
    loading_end();
    alert(error);
});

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
//Funcion llamada desde cada campo affiliate_url para generar el enlace
function render_affiliate_url(data, type, row) {
    // console.log('affiliate_config', affiliate_config);
    var username = row.username;
    var base_domain = affiliate_config.base_domain;
    var userId = affiliate_config.userId;
    var memberId = affiliate_config.memberId;
    var tracking_params = affiliate_config.tracking_params;
    var link_attributes = affiliate_config.link_attributes;
    var button_1_text = affiliate_config.button_1_text;
    var button_1_url_template = affiliate_config.button_1_url_template;
    var button_1_color = affiliate_config.button_1_color;
    //TODO//LLamar a función que responda los datos de afiliado
    // console.log('//TODO//LLamar a función que responda los datos de afiliado', row);
    //Reemplazar {username} por username en button_1_url_template
    if (button_1_url_template.length > 0 && button_1_url_template.indexOf('{username}')!=-1) {
        button_1_url_template = button_1_url_template.replace('{username}', username);
    } else if (button_1_url_template.length < 1) {
        button_1_url_template = base_domain+'/'+username+'/';
    }
    var url = button_1_url_template+'?';
    if (userId!='') {
        url +='userId='+userId+'';
    }
    if (memberId!='') {
        url +='&memberId='+memberId+'';
    }
    if (tracking_params!='') {
        url +='&'+tracking_params+'';
    }
    if (button_1_color!='') {
        link_attributes += ' style="background-color: '+button_1_color+';" ';
    }
    var html='<a href="'+url+'" '+link_attributes+' target="_blank">'+button_1_text+'</a>';
    return html;
}

//Conseguir el listado de las modelos online
var statusArray= {};
var models_online={};
// var url_models_online = 'https://go.stripcash.com/api/models/online';
// var url_models_online = 'https://go.rmhfrtnd.com/api/models/online';
var url_models_online = 'https://'+api_domain+'/api/models/online';
var qs = new URLSearchParams({}).toString();
fetch(url_models_online + qs, {
    method: 'GET',
    credentials: 'include' // opcional si tu WP usa cookies
    })
    .then(r => r.json())
    .then(data => {
        // console.log('OK', data, id, username);
        // let newStatus = 'OFFLINE';
        if (data.models) {
            models_online=data;
            // console.log('models_online CONSEGUIDOS', models_online);
        } else {
            models_online='no';
            console.log('models_online NO CONSEGUIDOS', models_online);
        }
    })
    .catch(err => console.error(err));
// console.log('models_onlineINI', models_online);
function comprobar_estado(row) {
    // console.log('models_online', models_online);
    // console.log('row', row);
    const searchText = 'SINCONEXION_' + row.id;
    var newStatus=searchText;
    if (models_online=='no') {
        newStatus='NO_CONNECTION';
    }
    if (models_online.models && models_online.models[row.id_stripcash]) {
        newStatus= models_online.models[row.id_stripcash].status.toUpperCase();
    }
    newStatus= 'OFFLINE';
    replaceTextInDOM(searchText, newStatus);
    return newStatus;
}

function render_state(data, type, row) {
    // Si models_online ya tiene datos, ejecutar inmediatamente
    if (models_online && 
        models_online !== '' && 
        models_online !== null && 
        models_online !== undefined &&
        models_online.models) {
        return comprobar_estado(row);
    }
    // Si no tiene datos, esperar y retornar un valor temporal
    const interval = setInterval(() => {
        // Verificar si models_online tiene datos válidos
        if (models_online && 
            models_online !== '' && 
            models_online !== null && 
            models_online !== undefined &&
            models_online.models) {
            
            clearInterval(interval);
            // console.log('Incluir estado ', row);
            return comprobar_estado(row);
        }
    }, 100); // Verificar cada 100ms
    // Timeout de seguridad (10 segundos)
    setTimeout(() => {
        clearInterval(interval);
        console.warn('Timeout: models_online no se cargó');
        return 'TIMEOUT';
    }, 10000);
    return 'SINCONEXION_'+row.id;

//////OTRAS FORMAS DE CONSEGUIR EL DATO//////
    //Al renderizar la labla llama 3 veces por cada item
    // if (statusArray[row.id]) {
    //     // console.log('Entra otra','data', data, 'type', type, 'row', row);
    //     // statusArray[row.id] = 'Prueba2';
    //     return statusArray[row.id];
    // } else {
    //     //TODO//No responde get_status_model()
    //     //Desde postman veo que devuelve todos los modelos, puedo encontrar el estatus en models[0].status, pero hay que vuescar la modelo especifica entre todo el JSON
    //     console.log('//TODO//get_status_model()','data', data, 'type', type, 'row', row);
    //     var resp = undefined;
    //     resp = get_status_model(row.id, row.username);
    //     console.log('resp', resp);
    //     statusArray[row.id] = 'SINCONEXION_'+row.id;
    //     if (resp!==undefined) {
    //         statusArray[row.id] = resp;
    //     }
    // }
    // return statusArray[row.id];
    
    // Preparar datos para enviar al backend usando el sistema admin_panel
    // const send = {
    //     username: row.username,
    //     action_type: 'get_model_status'
    // };
    
    // // Usar la función SendAjaxCrud del sistema admin_panel
    // SendAjaxCrud('modelos', $('#crud_adnsy').data('unik'), 5, send, function(response) {
    //     const stateSpan = document.getElementById(`state-${row.id}`);
        
    //     if (stateSpan) {
    //         if (response && response.success && response.data) {
    //             const data = response.data;
    //             if (data.model) {
    //                 // Modelo encontrado - está online
    //                 const status = data.model.status || 'online';
    //                 const badgeClass = getBadgeClass(status);
    //                 stateSpan.className = `badge ${badgeClass}`;
    //                 stateSpan.textContent = status.toUpperCase();
                    
    //                 // Actualizar otros campos si están disponibles
    //                 if (data.model.viewers) {
    //                     stateSpan.title = `Viewers: ${data.model.viewers}`;
    //                 }
    //             } else {
    //                 // Modelo no encontrado - está offline
    //                 stateSpan.className = 'badge badge-dark';
    //                 stateSpan.textContent = 'OFFLINE';
    //             }
    //         } else {
    //             // Error en la respuesta
    //             stateSpan.className = 'badge badge-warning';
    //             stateSpan.textContent = 'ERROR';
    //             stateSpan.title = response.message || 'Error al verificar estado';
    //         }
    //     }
    // }, function(error) {
    //     // Callback de error
    //     console.error('Error al obtener estado del modelo:', error);
    //     const stateSpan = document.getElementById(`state-${row.id}`);
    //     if (stateSpan) {
    //         stateSpan.className = 'badge badge-warning';
    //         stateSpan.textContent = 'ERROR';
    //         stateSpan.title = 'Error de conexión';
    //     }
    // });
}

function get_status_model(id, username) {
    // return get_status_model_APP(id, username);
    return get_status_model_API_online(id, username);
    // return get_status_model_API(id, username);
    //TODO//No responde get_status_model()
    //Desde postman veo que devuelve todos los modelos, puedo encontrar el estatus en models[0].status, pero hay que vuescar la modelo especifica entre todo el JSON
    // Consulta ajax a modelos.php

    // var data={'id':id};
    // SendAjaxCrud(crud, unik, 5, data).then(rsp => {
    //     // loading_end();
    //     console.log('rsp', rsp);
    //     console.log('SINCONEXION_'+data.id);
    //     if(rsp.r){
    //         alert(rsp.m, true);
    //         // let newStatus = data.estado == 1 ? 0 : 1;
    //         // let $button = $(this);
    //         // $button.html(newStatus == 1 ? 'toggle_on' : 'toggle_off').data('estado', newStatus);
    //         // let $row = $button.closest('tr');
    //         // let $estadoCell = $row.find('th:eq(4)'); // Ajusta el índice si tu columna Estado es diferente
    //         // let nuevoTextoEstado = newStatus == 1 ? 'Activo' : 'Inactivo';
    //         // $estadoCell.text(nuevoTextoEstado);
    //         // No recargar la tabla completa para mejor UX
    //     } else {
    //         alert(rsp.m);
    //     }
    // }).catch(error => {
    //     loading_end();
    //     alert(error);
    // });
}
function get_status_model_API(id, username) {
    const q = {
        modelsList:username,
        strict:1,
        shuffleList:'strictRandomBeforeLimit',
        limit:1
    }
    const qs = new URLSearchParams(q).toString();
    // const url = 'https://go.stripcash.com/api/models?' + qs;
    // const url = 'https://go.rmhfrtnd.com/api/models?' + qs;
    const url = 'https://'+api_domain+'/api/models?' + qs;
    const searchText = 'SINCONEXION_' + id;
    console.log('qs', qs, 'url', url);
    fetch(url, {
    method: 'GET',
    credentials: 'include' // opcional si tu WP usa cookies
    })
    .then(r => r.json())
    .then(data => {
        console.log('OK', data, id, username);
        let newStatus = 'OFFLINE';
        if (data.models) {
            // Buscar el modelo específico por ID
            // const model = data.models.find(m => m.id === id_stripcash);
            const model = data.models.find(m => m.username === username);
            // const model = data.models[id_stripcash];
            // const model = data.models[178626937];
            console.log('model', model);
            if (model) {
                // return model.status;
                newStatus = model.status.toUpperCase();
            }
        }
        // Reemplazar en el DOM usando múltiples métodos
        replaceTextInDOM(searchText, newStatus);
        
        return newStatus;
        // return 'SINCONEXION_'+id;
    // })
    // .catch(err => console.error(err));
    
    }).catch(error => {
        console.error('Error obteniendo userId:', error);
        // Fallback: usar valor por defecto si no se puede obtener desde la base de datos
        const fallbackUserId = '2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b';
        const qs = new URLSearchParams({ userId: fallbackUserId }).toString();
        const searchText = 'SINCONEXION_' + id;
        
        fetch('http://localhost/livehdcams/wp-json/myproxy/v1/stripcash?path=models-ext/models&query=' + qs, {
        method: 'GET',
        credentials: 'include'
        })
        .then(r => r.json())
        .then(data => {
            console.log('OK (fallback)', data, id, username);
            let newStatus = 'OFFLINE';
            if (data.models) {
                const model = data.models.find(m => m.username === username);
                if (model) {
                    newStatus = model.status.toUpperCase();
                }
            }
            replaceTextInDOM(searchText, newStatus);
            return newStatus;
        })
        .catch(err => console.error('Error en fallback:', err));
    });

    return ;
}
function get_status_model_API_online(id, username) {
    const qs = new URLSearchParams({ modelsList:username }).toString();
    const searchText = 'SINCONEXION_' + id;
    // fetch('https://go.stripcash.com/api/models/online?modelsList=' + qs, {
    // fetch('https://go.rmhfrtnd.com/api/models/online?modelsList=' + qs, {
    fetch('https://'+api_domain+'/api/models/online?modelsList=' + qs, {
    method: 'GET',
    credentials: 'include' // opcional si tu WP usa cookies
    })
    .then(r => r.json())
    .then(data => {
        console.log('OK', data, id, username);
        let newStatus = 'OFFLINE';
        if (data.models) {
            // Buscar el modelo específico por ID
            //Recibiendo id_stripcash
            // const model = data.models[id_stripcash];
            // // const model = data.models[178626937];
            // console.log('model', model);
            // if (model) {
            //     // return model.status;
            //     newStatus = model.status.toUpperCase();
            // }
            //Buscar por username
            const modelKey = Object.keys(data.models).find(key => 
                data.models[key].username === username
            );
            if (modelKey) {
                const model = data.models[modelKey];
                console.log('model found:', model);
                newStatus = model.status.toUpperCase();
            }
        }
        // Reemplazar en el DOM usando múltiples métodos
        replaceTextInDOM(searchText, newStatus);
        
        return newStatus;
        // return 'SINCONEXION_'+id;
    })
    .catch(err => console.error(err));

    return ;
}
function get_status_model_APP(id, username) {
    // Obtener userId dinámicamente desde la base de datos
    getConfigApiUserId().then(userId => {
        const qs = new URLSearchParams({ userId }).toString();
        const searchText = 'SINCONEXION_' + id;
        
        fetch('http://localhost/livehdcams/wp-json/myproxy/v1/stripcash?path=models-ext/models&query=' + qs, {
        method: 'GET',
        credentials: 'include' // opcional si tu WP usa cookies
        })
        .then(r => r.json())
        .then(data => {
            console.log('OK', data, id, username);
            let newStatus = 'OFFLINE';
            if (data.models) {
                // Buscar el modelo específico por ID
                // const model = data.models.find(m => m.id === id_stripcash);
                const model = data.models.find(m => m.username === username);
                console.log('model', model);
                if (model) {
                    // return model.status;
                    newStatus = model.status.toUpperCase();
                }
            }
            // Reemplazar en el DOM usando múltiples métodos
            replaceTextInDOM(searchText, newStatus);
            
            return newStatus;
            // return 'SINCONEXION_'+id;
        })
        .catch(err => console.error(err));

    return ;
    })
    .catch(err => console.error(err));
}
// Función robusta para reemplazar texto
function replaceTextInDOM(searchText, replaceText) {
    // Método 1: TreeWalker para nodos de texto
    const walker = document.createTreeWalker(
        document.body,
        NodeFilter.SHOW_TEXT,
        null,
        false
    );
    
    const textNodes = [];
    let node;
    
    while (node = walker.nextNode()) {
        if (node.textContent.includes(searchText)) {
            textNodes.push(node);
        }
    }
    
    textNodes.forEach(textNode => {
        textNode.textContent = textNode.textContent.replace(new RegExp(searchText, 'g'), replaceText);
    });
    
    // Método 2: Buscar en atributos data y value
    document.querySelectorAll('*').forEach(element => {
        // Verificar atributos comunes
        ['data-status', 'data-value', 'value', 'title', 'alt'].forEach(attr => {
            if (element.hasAttribute(attr) && element.getAttribute(attr).includes(searchText)) {
                element.setAttribute(attr, element.getAttribute(attr).replace(searchText, replaceText));
            }
        });
    });
    
    // console.log(`✅ Reemplazado '${searchText}' por '${replaceText}' en ${textNodes.length} elementos`);
}
// // Función para ejecutar verificación de estado del modelo
// function executeModelStatusCheck(row) {
//     // Verificar que tenemos las variables necesarias
//     if (typeof AjaxUrl === 'undefined') {
//         console.error('AjaxUrl no está definida');
//         return;
//     }
    
//     const apiKey='e664066408f3d5ef5301';
//     const userId='2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b';

//     // Preparar datos para enviar al backend
//     const formData = new FormData();
//     formData.append('action', 'admin_panel');
//     formData.append('crud', 'modelos');
//     formData.append('crud_unik', $('#crud_adnsy').data('unik'));
//     formData.append('crud_adnsy', '5');
//     formData.append('_data', JSON.stringify({
//         // username: row.username,
//         action_type: 'get_model_status',
//         domain: 'stripsex.chat',
//         apiKey: 'e664066408f3d5ef5301',
//         userId: '2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b'
//     }));
//     // console.log('AjaxUrl',AjaxUrl);
//     const url='https://go.stripcash.com/app/models-ext/models?userId='+userId;
//     // Realizar llamada AJAX a través del backend
//     fetch(AjaxUrl, {
//         method: 'POST',
//         mode: 'cors',
//         headers: {
//             'Content-Type': 'application/json',
//             'Authorization': 'Bearer '+apiKey // si procede
//             // evita cabeceras innecesarias que disparan preflight
//         },
//         body: formData
//     })
//     .then(response => response.json())
//     .then(function(response) {

//         console.log('response', response);
//         // const stateSpan = document.getElementById(`state-${row.id}`);
        
//         // if (stateSpan) {
//         //     if (response && response.success && response.data) {
//         //         const data = response.data;
//         //         if (data.model) {
//         //             // Modelo encontrado - está online
//         //             const status = data.model.status || 'online';
//         //             const badgeClass = getBadgeClass(status);
//         //             stateSpan.className = `badge ${badgeClass}`;
//         //             stateSpan.textContent = status.toUpperCase();
                    
//         //             // Actualizar otros campos si están disponibles
//         //             if (data.model.viewers) {
//         //                 stateSpan.title = `Viewers: ${data.model.viewers}`;
//         //             }
//         //         } else {
//         //             // Modelo no encontrado - está offline
//         //             stateSpan.className = 'badge badge-dark';
//         //             stateSpan.textContent = 'OFFLINE';
//         //         }
//         //     } else {
//         //         // Error en la respuesta
//         //         stateSpan.className = 'badge badge-warning';
//         //         stateSpan.textContent = 'ERROR';
//         //         stateSpan.title = response.message || 'Error al verificar estado';
//         //     }
//         // }
//     })
//     .catch(function(error) {
//         // Callback de error
//         console.error('Error al obtener estado del modelo:', error);
//         const stateSpan = document.getElementById(`state-${row.id}`);
//         if (stateSpan) {
//             stateSpan.className = 'badge badge-warning';
//             stateSpan.textContent = 'ERROR';
//             stateSpan.title = 'Error de conexión';
//         }
//     });
// }

// function get_status_model() {
//     //TODO//No responde get_status_model()
//     //Desde postman veo que devuelve todos los modelos, puedo encontrar el estatus en models[0].status, pero hay que vuescar la modelo especifica entre todo el JSON
//     // Usar setTimeout para ejecutar la llamada después del renderizado
//     setTimeout(function() {
//         executeModelStatusCheck();
//     }, 100);
    
//     return ;
// }

// // Función auxiliar para obtener la clase CSS del badge según el estado
// function getBadgeClass(status) {
//     switch(status.toLowerCase()) {
//         case 'online':
//         case 'public':
//             return 'badge-success';
//         case 'private':
//             return 'badge-primary';
//         case 'group':
//             return 'badge-info';
//         case 'offline':
//             return 'badge-dark';
//         case 'away':
//             return 'badge-warning';
//         default:
//             return 'badge-secondary';
//     }
// }


//Recojer datos de api/dicts
// var url = "https://go.stripcash.com/api/dicts";
// var url_dicts = "https://go.rmhfrtnd.com/api/dicts";
var url_dicts = "https://"+api_domain+"/api/dicts";
var api_dicts = {};
$.ajax({
    url: url_dicts, 
    type: "GET",
    dataType: "json",
    success: function(data){
        api_dicts = data;
        console.log('INI api_dicts',api_dicts);
    }
});
//Modal de tags
$("body").on("click", ".tags", function(e){
    e.preventDefault();
    // console.log(api_dicts);
    console.log('$(this).data("id")', $(this).data("id"));
    console.log('$(this).data("id_stripcash")', $(this).data("id_stripcash"));
    loading("Cargando");
    let sendData = {
        id: $(this).data("id"),
        id_stripchat: $(this).data("id_stripcash"),
        username: $(this).data("username")
    };
    //Si ya se ha cargado api_dicts.tag mostar el modal para seleccionar los tags de la modelo
    if (api_dicts.tag) {
        // Mostrar modal para seleccionar tags
        set_modal_tags(sendData);
        console.log('set_modal_tags');
    } else {
        // Esperar a que se cargue
        setTimeout(() => {
            set_modal_tags(sendData);
        console.log('set_modal_tags 1000');
        }, 1000);
    }


        // loading("Cargando");
        // SendAjaxCrud(crud, unik, 5, {id: $(this).data("id") }).then(rsp => {
        //     loading_end();
        //     if(rsp.r){
        //         rsp.opcionesTiempo={30: "1 mes", 365: "1 año"};
        //         rsp.id=$(this).data("id");
        //         let modal = modalsp(
        //             "Lista de licencias",
        //             load_lista_licencias(rsp.list_licencias_tabla, rsp.opcionesTiempo),
        //             () => load_nueva_licencia(rsp, modal),
        //             "Crear licencia",
        //             1,
        //             "",
        //             {
        //                 tablas: {
        //                     "_lista_licencias_": {
        //                         "pageLength": 10,
        //                         "order": [[ 0, 'desc' ]],
        //                         "language": datatablet_es
        //                     }
        //                 }
        //             },
        //         );
        //         modal.open();
        //     }else{
        //         alert(rsp.m);
        //     }
        // }).catch(error => {
        //     loading_end();
        //     alert(error);
        // });
})

function set_modal_tags(sendData) {
    console.log('crud',crud, 'unik', unik, 'sendData', sendData);
    console.log('api_dicts',api_dicts);
    // Mostrar modal para seleccionar tags
    SendAjaxCrud(crud, unik, 6, sendData).then(rsp => {
        console.log('rsp', rsp);
            loading_end();
            if(rsp.r){
                let modal = modalsp(
                    "Lista de tags de "+sendData.username,
                    load_modal_tags(rsp),
                    () => save_modal_tags(sendData,rsp, modal),
                    "Añadir tags",
                    1,
                    ""
                );
                modal.open();
            }else{
                alert(rsp.m);
                loading_end();
            }
        }).catch(error => {
            loading_end();
            alert(error);
        });
}
function load_modal_tags(rsp) {
    loading_end();
    let contenido = $("<div />", {class: 'row'});
    //Recoger tags de api_dicts.tag como un array con la misma clave que su valor
    let tags = {};
    if (api_dicts.tag) {
        api_dicts.tag.forEach(tag => {
            tags[tag] = tag;
        });
    }
    //Recojer value de rsp.tags y convertirlo en array para el valor del multiselect
    let tagsArray;
    if (rsp.tags) {
        if (Array.isArray(rsp.tags)) {
            tagsArray = rsp.tags;
        } else if (typeof rsp.tags === 'string') {
            tagsArray = rsp.tags.split(',').map(tag => tag.trim());
        } else if (typeof rsp.tags === 'object') {
            tagsArray = Object.values(rsp.tags);
        } else {
            tagsArray = [rsp.tags.toString()];
        }
    }
    console.log('rsp', rsp);
    console.log('tagsArray', tagsArray);
    contenido.append(modalspElement(8, "Tags", "tag", "_tags_", tagsArray, tags, 1));
    return contenido;
}
function save_modal_tags(data, rsp, modal) {
    let tags = $("#_tags_").val();
    let sendData = {
        //id: data.id,
        id_model: rsp.id_model,
        tags: tags,
        tagsSc: rsp.tagsSc,
        username: data.username
    };
    console.log('sendData', sendData);
    loading("Guardando tags de la modelo "+data.username);
    SendAjaxCrud(crud, unik, 7, sendData).then(rsp => {
            loading_end();
            if(rsp.r){
                alert(rsp.m, true);
                // modal.close();//Comentar para no recargar la tabla
                console.log('rsp',rsp);
                if (data.id > 0) {
                    //Actualizar fila existente - buscar por contenido del email ya que no hay data-id
                    // let $row = $("#_list_usuarios_tabla_ tbody tr").filter(function() {
                    //     return $(this).find("th:eq(1)").text().trim() === data.email;
                    // });
                    // if ($row.length > 0) {
                    //     var estadoTexto="Activo";
                    //     if (rsp.usuario.estado==0) {
                    //         estadoTexto= "Inactivo";
                    //     }
                    //     $row.find("th:eq(0)").text(sendData.nombre);
                    //     $row.find("th:eq(1)").text(sendData.email);
                    //     $row.find("th:eq(2)").text(sendData.rol);
                    //     $row.find("th:eq(3)").text(estadoTexto);

                    //     // Actualizar el botón con el nuevo estado usando .data() para actualizar el cache de jQuery
                    //     let newStatus = rsp.usuario.estado == 1 ? 1 : 0;
                    //     let $button = $row.find("th:eq(6) .activate_usuario");
                    //     console.log('$button',$button);
                    //     $button.html(newStatus == 1 ? 'toggle_on' : 'toggle_off').data('estado', newStatus);
                    // }
                } else {
                    // console.log('rsp',rsp);
                    // console.log('sendData',rsp);
                    //Añadir nueva fila 
                    // if ($('td.dataTables_empty').length > 0) {
                    //     $('td.dataTables_empty').closest('tr').remove();
                    // }
                    // var estadoTexto="Activo";
                    // if (rsp.usuario.estado==0) {
                    //     estadoTexto= "Inactivo";
                    // }
                    // var fechaActual = new Date().toLocaleDateString();
                    // var acciones = '<a href="#" data-id="'+rsp.usuario.id+'" data-estado="'+rsp.usuario.estado+'" data-crud_action="15" title="Desactivar" class="activate_usuario material-symbols-outlined">toggle_on</a>';
                    // acciones += '<a href="#" data-id="'+rsp.usuario.id+'" data-id_entidad="'+rsp.usuario.id_entidad+'" data-nombre="'+rsp.usuario.nombre+'" data-email="'+rsp.usuario.email+'" data-rol="'+rsp.usuario.rol+'" data-estado="'+rsp.usuario.estado+'" title="Edit" class="edit_usuario material-symbols-outlined">edit</a>';
                    // acciones += '<a href="#" data-id="'+rsp.usuario.id+'" title="Borrar" class="delete_usuario material-symbols-outlined">delete</a>';
                    // let newRow = $("<tr />");
                    // newRow.append($("<th />", {text: rsp.usuario.nombre}));
                    // newRow.append($("<th />", {text: rsp.usuario.email}));
                    // newRow.append($("<th />", {text: rsp.usuario.rol}));
                    // newRow.append($("<th />", {text: estadoTexto}));
                    // newRow.append($("<th />", {text: fechaActual}));
                    // newRow.append($("<th />", {text: fechaActual}));
                    // newRow.append($("<th />", {html: acciones}));
                    // $("#_list_usuarios_tabla_ tbody").append(newRow);
                }
                crud_adnsy.ajax.reload();
            } else {
                alert(rsp.m);
            }
        }).catch(error => {
            loading_end();
            alert(error);
        });

}

$("body").on("click", "#btn_add_by_scraping", function(e){
    e.preventDefault();
    loading("Cargando modelos scrapeadas");
    let sendData={};
    SendAjaxCrud(crud, unik, 8, sendData).then(rsp => {
        console.log('rsp', rsp);
            loading_end();
            if(rsp.r){
                let modal = modalsp(
                    "Lista de modelos scrapeadas ",
                    load_lista_modelos_scraping(rsp),
                    null,// () => load_nueva_modelo(sendData,rsp, modal),
                    "Añadir tags",
                    1,
                    "",
                    {
                        tablas: {
                            "_lista_modelos_scraping_": {
                                "pageLength": 10,
                                "order": [[ 0, 'desc' ]],
                                "language": datatablet_es
                            }
                        }
                    },
                );
                loading_end();
                modal.open();
            }else{
                alert(rsp.m);
                loading_end();
            }
        }).catch(error => {
            loading_end();
            alert(error);
        });

});

function load_lista_modelos_scraping(rsp){
    let contenido = $("<div />", {class: 'row'});
    contenido.append(modalspElement(12, null, null, "_lista_modelos_scraping_", rsp.modelos, ["Modelo", "Acciones"], 1));
    return contenido;
}
$("body").on("click", ".edit_scraping", function(e){
    let sendData = {
        id: $(this).data('id'),
        id_stripcash: $(this).data('id_stripcash'),
        username: $(this).data('username')
    };
    SendAjaxCrud(crud, unik, 9, sendData).then(rsp => {
        // console.log('rsp', rsp);
        if (rsp.r) {
            // alert("Modelo añadido");
            let modalE = modalsp(
                    "Añadir modelo",
                    load_insertar_modelo_scraping(rsp),
                    () => load_nueva_modelo(sendData,rsp, modalE),
                    "Añadir modelo",
                    1,
                    ""
                );
                modalE.open();
            // modal.close();
        } else {
            alert(rsp.m);
        }
    }).catch(error => {
        loading_end();
        alert(error);
    });
});
function load_insertar_modelo_scraping(rsp) {
    console.log(rsp);
    let no_si = { "0": "No", "1": "Sí" };
    let opt_gender = {
        "girls": "girls",
        "males": "males",
        "couples": "couples",
        "trans": "trans"
    };
    //En un bucle de las propiedades de rsp.modelo las cambio si estan mal
    for (let prop in rsp.modelo) {
        if (rsp.modelo[prop]==null) {
            rsp.modelo[prop]="";
        }
    }
    let contenido = $("<div />", {class: 'row'});
    contenido.append('<h2>'+rsp.modelo.username+'</h2>');
    contenido.append(modalspElement(7, "ID", "tag", "_id_stripcash_", rsp.modelo.id_stripcash, {}, 1));
    contenido.append(modalspElement(7, "Nombre de Usuario", "person", "_username_", rsp.modelo.username, {}, 1));
    contenido.append(modalspElement(1, "Nombre para mostrar", "person_2", "_display_name_", rsp.modelo.display_name, {}, 1));
    contenido.append(modalspElement(1, "País", "flag", "_country_", rsp.modelo.country, {}, 1));
    // contenido.append(modalspElement(1, "URL de Bandera", "flag_circle", "_flag_", rsp.modelo.flag, {}, 1));
    contenido.append(modalspElement(1, "Idiomas que habla (separados por comas)", "language", "_languages_names_", rsp.modelo.languages_names, {}, 1));
    // contenido.append(modalspElement(1, "Edad", "event", "_age_", rsp.modelo.age, {}, 1));
    // contenido.append(modalspElement(1, "Intereses del modelo", "favorite", "_interested_", rsp.modelo.interested, {}, 1));
    // contenido.append(modalspElement(1, "Tipo de cuerpo del modelo", "accessibility", "_body_type_", rsp.modelo.body_type, {}, 1));
    // contenido.append(modalspElement(1, "Detalles del modelo", "details", "_details_", rsp.modelo.details, {}, 1));
    // contenido.append(modalspElement(1, "Etnia", "diversity_2", "_ethnicity_", rsp.modelo.ethnicity, {}, 1));
    // contenido.append(modalspElement(1, "Color de cabello", "face_3", "_hair_color_", rsp.modelo.hair_color, {}, 1));
    // contenido.append(modalspElement(1, "Color de ojos", "visibility", "_eye_color_", rsp.modelo.eye_color, {}, 1));
    // contenido.append(modalspElement(1, "Subcultura", "diversity_1", "_subculture_", rsp.modelo.subculture, {}, 1));
    // contenido.append(modalspElement(1, "Intereses", "interests", "_interests_", rsp.modelo.interests, {}, 1));
    // contenido.append(modalspElement(1, "Redes sociales", "share", "_social_networks_", rsp.modelo.social_networks, {}, 1));
    contenido.append(modalspElement(2, "Destacado", "star", "_outstanding_", 0, no_si, 1));
    contenido.append(modalspElement(2, "Activo", "check_circle", "_active_", 1, no_si, 1));
    contenido.append(modalspElement(2, "Género", "transgender", "_gender_", rsp.modelo.gender, opt_gender, 1));
    contenido.append(modalspElement(11, "Texto SEO", "article", "_seo_text_", '', {}, 1));
    contenido.append(modalspElement(1, "Meta Title", "title", "_meta_title_", '', {}, 1));
    contenido.append(modalspElement(1, "Meta Description", "notes", "_meta_description_", '', {}, 1));
    return contenido;
}
function load_nueva_modelo(data,rsp, modal) {
    let id_stripcash = $("#_id_stripcash_").val();
    if (id_stripcash=="") {
        id_stripcash = rsp.modelo.id_stripcash;
    }
    let username = $("#_username_").val();
    if (username=="") {
        username = rsp.modelo.username;
    }
    let seo_text = $("#_seo_text_").val();
    if (seo_text=='') {
        const myEditor = new Quill('#_seo_text_', {});
        seo_text = myEditor.getSemanticHTML(0);
        // console.log(myEditor);
        // titulo = myEditor.getText(0, 10);
        //titulo = myEditor.root.innerHTML;
        //eliminar la etiqueta p que mete Quill para envolver el texto
        if (seo_text.slice(0,3)=='<p>') {
            seo_text = seo_text.slice(3, -4);
        }
    }
    let sendData = {
        //id: data.id,
        id_stripcash: $("#_id_stripcash_").val(),
        username: $("#_username_").val(),
        display_name: $("#_display_name_").val(),
        country: $("#_country_").val(),
        // flag: $("#_flag_").val(),
        languages_names: $("#_languages_names_").val(),
        // age: $("#_age_").val(),
        // interested: $("#_interested_").val(),
        // body_type: $("#_body_type_").val(),
        // details: $("#_details_").val(),
        // ethnicity: $("#_ethnicity_").val(),
        // hair_color: $("#_hair_color_").val(),
        // eye_color: $("#_eye_color_").val(),
        // subculture: $("#_subculture_").val(),
        // interests: $("#_interests_").val(),
        // social_networks: $("#_social_networks_").val(),
        outstanding: $("#_outstanding_").val(),
        active: $("#_active_").val(),
        gender: $("#_gender_").val(),
        seo_text: seo_text,
        meta_title: $("#_meta_title_").val(),
        meta_description: $("#_meta_description_").val(),
    };
    console.log('sendData', sendData);
    loading("Guardando modelo "+sendData.username);
    SendAjaxCrud(crud, unik, 10, sendData).then(rsp => {
            loading_end();
            if(rsp.r){
                alert(rsp.m, true);
                // modal.close();//Comentar para no recargar la tabla
                console.log('rsp',rsp);
                if (data.id > 0) {
                    //Actualizar fila existente - buscar por contenido del email ya que no hay data-id
                    // let $row = $("#_list_usuarios_tabla_ tbody tr").filter(function() {
                    //     return $(this).find("th:eq(1)").text().trim() === data.email;
                    // });
                    // if ($row.length > 0) {
                    //     var estadoTexto="Activo";
                    //     if (rsp.usuario.estado==0) {
                    //         estadoTexto= "Inactivo";
                    //     }
                    //     $row.find("th:eq(0)").text(sendData.nombre);
                    //     $row.find("th:eq(1)").text(sendData.email);
                    //     $row.find("th:eq(2)").text(sendData.rol);
                    //     $row.find("th:eq(3)").text(estadoTexto);

                    //     // Actualizar el botón con el nuevo estado usando .data() para actualizar el cache de jQuery
                    //     let newStatus = rsp.usuario.estado == 1 ? 1 : 0;
                    //     let $button = $row.find("th:eq(6) .activate_usuario");
                    //     console.log('$button',$button);
                    //     $button.html(newStatus == 1 ? 'toggle_on' : 'toggle_off').data('estado', newStatus);
                    // }
                } else {
                    // console.log('rsp',rsp);
                    // console.log('sendData',rsp);
                    //Añadir nueva fila 
                    // if ($('td.dataTables_empty').length > 0) {
                    //     $('td.dataTables_empty').closest('tr').remove();
                    // }
                    // var estadoTexto="Activo";
                    // if (rsp.usuario.estado==0) {
                    //     estadoTexto= "Inactivo";
                    // }
                    // var fechaActual = new Date().toLocaleDateString();
                    // var acciones = '<a href="#" data-id="'+rsp.usuario.id+'" data-estado="'+rsp.usuario.estado+'" data-crud_action="15" title="Desactivar" class="activate_usuario material-symbols-outlined">toggle_on</a>';
                    // acciones += '<a href="#" data-id="'+rsp.usuario.id+'" data-id_entidad="'+rsp.usuario.id_entidad+'" data-nombre="'+rsp.usuario.nombre+'" data-email="'+rsp.usuario.email+'" data-rol="'+rsp.usuario.rol+'" data-estado="'+rsp.usuario.estado+'" title="Edit" class="edit_usuario material-symbols-outlined">edit</a>';
                    // acciones += '<a href="#" data-id="'+rsp.usuario.id+'" title="Borrar" class="delete_usuario material-symbols-outlined">delete</a>';
                    // let newRow = $("<tr />");
                    // newRow.append($("<th />", {text: rsp.usuario.nombre}));
                    // newRow.append($("<th />", {text: rsp.usuario.email}));
                    // newRow.append($("<th />", {text: rsp.usuario.rol}));
                    // newRow.append($("<th />", {text: estadoTexto}));
                    // newRow.append($("<th />", {text: fechaActual}));
                    // newRow.append($("<th />", {text: fechaActual}));
                    // newRow.append($("<th />", {html: acciones}));
                    // $("#_list_usuarios_tabla_ tbody").append(newRow);
                }
                crud_adnsy.ajax.reload();
                modal.close();
            } else {
                alert(rsp.m);
            }
        }).catch(error => {
            loading_end();
            alert(error);
        });
}