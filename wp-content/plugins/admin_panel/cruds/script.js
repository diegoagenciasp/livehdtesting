window.crudRenderers = {
	EUR,
	FECHA_FORMAT,
	FECHA_FORMAT_HORA
};
window.isInteger = Number.isInteger;
let crud_adnsy;
let table = $("#crud_adnsy");
let unik = table.data("unik");
let crud = table.data("crud");
let current_key = false;
let temp_data = null;
_table_.ajax = {
    url: `${AjaxUrl}${_table_.ajax.url}&crud_unik=${unik}&crud_adnsy=0&crud=${crud}`,
    data: function(d) {
        const urlParams = new URLSearchParams(window.location.search);
        d.filtros = Object.fromEntries(urlParams.entries());
    },
    dataSrc: function(json) {
		$.each(json._t, (k,v) => {
			const e = $(`.crud-totals-${k}`);
			if(v == null) v = '---';
			if(e.data("render")){
				const fnName = e.data("render");
				if (window.crudRenderers && typeof window.crudRenderers[fnName] === "function") {
					e.html(window.crudRenderers[fnName](v));
				} else {
					e.html(v);
				}
			}else{
				e.html(v);
			}
		})
        return json.aaData;
    }
};
_table_.language = datatablet_es;

jQuery(document).ready(function($){ crud_adnsy = table.DataTable(_table_); })

const load_crud = (_base) => {
	let contenido = $("<div />", {class: 'row'});
	current_key = _base? _base[crud_list.key] : false;
	$.each(crud_list.columns, (k,v) => {
		if(v.tipo == 8 && _base) _base[k] = _base[k].split(',');
		if(v.tipo == 13 && _base){
			if(_base[k]){
				_base[k] = JSON.parse(_base[k]);
			}else{
				v.default = [];
			}
		} 
		contenido.append(modalspElement(v.tipo, `${v.name}${v.required ? '(*)':''}`, v.icon, `_cru_${k}_`, (_base && _base[k] ? _base[k] : (v.default ?? '')), window[`adpnsy_${k}`] ?? null, v.size, {...v.attr_crud}));
	})
	return contenido;
}

const save_crud = (_element, _modal, _create) => {
	let _send = _element ?? {};
	let _file = [];
	let _required = false;
	let _valid = false;
	$.each(crud_list.columns, (k,v) => {
		if(v.tipo == 9 || v.tipo == 6){
			_file.push(`_cru_${k}_`);
			if(v.required == true && !$(`#_cru_${k}_`).val()) _required = true;
		}else if(v.tipo == 13){
			$(`._cru_${k}__class`).each((k2,v2) => {
				console.log(k2);
				_file.push($(v2).attr('id'));
			});
		}else if(v.tipo == 8){
			_send[k] = $(`#_cru_${k}_`).val().join(',');
			if(v.required == true && !_send[k]) _required = true;
		}else if(v.tipo == 11){
			const text = lqt('cru', k);
			if(text && !text.trim().length){
				_send[k] = "";
			}else{
				_send[k] = leq('cru', k);
			}
			if(v.required == true && !(text.trim().length)) _required = true;
		}else{
			_send[k] = $(`#_cru_${k}_`).val();
			if(v.required == true && !(_send[k]).trim()) _required = true;
			if(v.valid_save){
				const validationFn = window[v.valid_save];
				if (typeof validationFn === 'function') {
					if(!validationFn(_send[k])){
						_valid = "El campo " + v.name + " no es válido";
					}
				}
			}	
		}
		
	})
	if(_valid) return alert(_valid);
	if(_required) return alert("Por favor complete todo los campos con (*)");
	loading(_create ? "Creando" : "Actualizando");
	SendAjaxCrud(crud, unik, 1, {_data: JSON.stringify(_send), _create: _create ? 1 : 0 }, _file).then(rsp => {
        loading_end();
        if(rsp.r){
			if(_create) crud_adnsy.ajax.reload();
			else crud_adnsy.ajax.reload(null, false);
        	_modal.close();
        	$.each(rsp.list, (k,v) => {
        		window[`adpnsy_${k}`] = v;
        	})
			if(_create) alert(rsp.m, true);
        }else{
            alert(rsp.m);
        }                
    }).catch(error => {
        loading_end();
        alert(error);
    });
}

const img_crud = (_img) => {
	if(_img) return `<img loading="lazy" src="${_img}" class="img-crud" />`;
	return `<i class="material-symbols-outlined img-crud">broken_image</i>`;
}

const multi_img_crud = (_img) => {
	if(_img){
		//convertir en array de json y mostrar los 3 primero elemenros ecapando slashes
		//_img = _img.replace(/\\/g, '');
		_img = JSON.parse(_img);
		let contenido = $("<div />", {class: 'imagenes-multi'});
		let i = 0;
		$.each(_img, (k,v) => {
			if(i < 3){
				i++;
				contenido.append(img_crud(v));
			}
		})

		return $("<div />").append(contenido).html();
	}
	return `<i class="material-symbols-outlined img-crud-multi">broken_image</i>`;
}

const link_crud = (_url) => {
	if(_url) return `<a href="${_url}" class="material-symbols-outlined" target="_blank">download</a>`;
	return `<i class="material-symbols-outlined">cancel</i>`;
}

const multi_sel_crud = (_sel, loc) => {
	const _selects = _sel.split(',');
	let _p = [];
	$.each(_selects, (k,v) => _p.push(window[`adpnsy_${loc}`][v]))
	if(_p.length) return _p.join(", ");
	return "----";
}

$("#add_element").click(function(e){
	e.preventDefault();
	let modal = modalsp(
		crud_list.modal.create,
		load_crud(false),
		() => save_crud(null, modal, true),
		"Crear",
		crud_list.modal.size
	);
	modal.open();
})

$("#crud_adnsy").on('click', '.edit', function(e){
	e.preventDefault();
	loading("Cargando");
	SendAjaxCrud(crud, unik, 2, {_id: $(this).data('id') }).then(rsp => {
        loading_end();
        if(rsp.r){
			temp_data = rsp.data;
	        let modal = modalsp(
				crud_list.modal.edit,
				load_crud(temp_data),
				() => save_crud(temp_data, modal, false),
				"Guardar",
				crud_list.modal.size
			);
			modal.open();
        }else{
            alert(rsp.m);
        }                
    }).catch(error => {
        loading_end();
        alert(error);
    });
})

$("#crud_adnsy").on('click', '.delete', function(e){
	alert_confirm(crud_list.modal.delete, () => {
		loading("Borrando");
		SendAjaxCrud(crud, unik, 3, {_id: $(this).data('id') }).then(rsp => {
	        loading_end();
	        if(rsp.r){
	        	crud_adnsy.ajax.reload();
	        }else{
	            alert(rsp.m);
	        }                
	    }).catch(error => {
	        loading_end();
	        alert(error);
	    });
	})
})

$("#crud_adnsy").on('click', '[data-crud_action]', function(e){
	loading("Enviando");
	const action = $(this).data("crud_action");
	let send = {};
	$.each($(this).data(), (k,v) => {
		if(k != 'crud_action') send[`_${k}`] = v;
	})
	SendAjaxCrud(crud, unik, action, send).then(rsp => {
        loading_end();
        if(rsp.r){
        	crud_adnsy.ajax.reload();
        }else{
            alert(rsp.m);
        }                
    }).catch(error => {
        loading_end();
        alert(error);
    });
})

$(document).on('click', '.adpnsy-dropify-multi-img', function(e){
	e.preventDefault();
	const el = $(this);
	alert_confirm("¿Está seguro de borrar esta imagen?", () => {
		loading("Borrando");
		SendAjaxCrud(crud, unik, 'image_delete', {_key: current_key, _el: el.data('key'), _id: el.data('id') }).then(rsp => {
	        loading_end();
	        if(rsp.r){
				el.remove();
	        	crud_adnsy.ajax.reload(null, false);
	        }else{
	            alert(rsp.m);
	        }
		}).catch(error => {
	        loading_end();
	        alert(error);
	    });
	})
})

$(document).on('click', '.delete_file_crud', function(e){
	e.preventDefault();
	const el = $(this);
	alert_confirm("¿Está seguro de borrar este archivo?", () => {
		loading("Borrando");
		SendAjaxCrud(crud, unik, 'file_delete', {_key: current_key, _el: el.data('key') }).then(rsp => {
	        loading_end();
	        if(rsp.r){
				let key = el.data('key');
				key = key.replace(/^_cru_/, '').replace(/_$/, '');
				temp_data[key] = "";
				el.parents('.adpnsy-files').find('.adpnsy-file-text').val('Ninguno');
				el.parents('.posfix').remove();
	        	crud_adnsy.ajax.reload(null, false);
	        }else{
	            alert(rsp.m);
	        }
		}).catch(error => {
	        loading_end();
	        alert(error);
	    });
	})
})

$(document).ready(function(){
	if (typeof crud_sys_filter !== "undefined" && crud_sys_filter) {
		let contenido = $("<div />", {class: 'row row-auto'});
		const urlParams = new URLSearchParams(window.location.search);
		const filtros = Object.fromEntries(urlParams.entries());
		$.each(crud_sys_filter.data, (k,v) => {
			const optionsObj = window[`adpnsy_${k}`] || {};
			const options = {"": "Todos", ...optionsObj};
			console.log(options);
			if(v.filter_type == 'select')
				contenido.append(modalspElement(3, v.name, null, `_fil_${k}_`, filtros[k] ?? '', options, 1, {name: k}))
			else if(v.filter_type =='select2')
				contenido.append(modalspElement(2, v.name, null, `_fil_${k}_`, filtros[k] ?? '', options, 1, {name: k}))
			else if(v.filter_type =='date')
				contenido.append(modalspElement(4, v.name, null, `_fil_${k}_`, convertirFechaESaEN(filtros[k]) ?? '', null, 1, {name: k}))
			else if(v.filter_type == 'date_range'){
				contenido.append(modalspElement(4, "Desde " + v.name, null, `_fil_${k}_ini_`, convertirFechaESaEN(filtros[`${k}|ini`]) ?? '', null, 1, {name: `${k}|ini`}));
				contenido.append(modalspElement(4, "Hasta " + v.name, null, `_fil_${k}_end_`, convertirFechaESaEN(filtros[`${k}|end`]) ?? '', null, 1, {name: `${k}|end`}));	
			}
		})
		modalsp(
			null,
			contenido,
			() => {
				const params = {};
				// Collect all filter inputs by their name attribute
				contenido.find('input, select').each(function() {
					const name = $(this).attr('name');
					const value = $(this).val();
					if (name && value !== "" && value !== null) {
						params[name] = value;
					}
				});
				// Build query string
				const query = new URLSearchParams(params).toString();
				// Redirect to same URL with filters as GET parameters
				window.location = window.location.pathname + (query ? '?' + query : '');
			},
			crud_sys_filter.btn,
			"nomodal",
			"filters"
		).open();

	}
})