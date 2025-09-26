window.isInteger = Number.isInteger;
window.isFloat = (value) => {return !isNaN(parseFloat(value)) && isFinite(value);}
window.isEmail = (email) => { var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{2,4})+$/; return regex.test(email); };

const dataUser = $("<div />", {class: 'row'});
$.each(columnas, (key, val) => {
    dataUser.append(modalspElement(val.tipo, `${val.name}${val.required ? '(*)':''}`, val.icon, `_cru_${key}_`, val.value, window[`adpnsy_${key}`] ?? null, 1, val.attr_crud ?? {}));
})
modalsp(null, dataUser, () => save_user(), 'Guardar', 'nomodal', 'user_perfil_crud').open();

if(password_change){
    const dataPassword = $("<div />", {class: 'row'});
    dataPassword.append(`<div class='col-12'><h5>${password_change}</h5></div>`);
    dataPassword.append(modalspElement(1, 'Contraseña Actual(*)', 'key', '_pass_current_', '', null, 1, {type: 'password'}));
    dataPassword.append(modalspElement(1, 'Nueva Contraseña(*)', 'key', '_pass_new_', '', null, 1, {type: 'password'}));
    dataPassword.append(modalspElement(1, 'Confirmar Contraseña(*)', 'key', '_pass_confirm_', '', null, 1, {type: 'password'}));
    modalsp(null, dataPassword, () => save_password(), 'Guardar', 'nomodal', 'user_perfil_crud_password').open();
}

const save_user = () => {
	let _file = [];
	let _required = false;
	let _valid = false;
	$.each(columnas, (k,v) => {
		if(v.tipo == 9 || v.tipo == 6){
            delete _send[k];
			_file.push(`_cru_${k}_`);
			if(v.required == true && !$(`#_cru_${k}_`).val()) _required = true;
		}else if(v.tipo == 13){
            delete _send[k];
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
				}else{
                    _valid = "El campo " + v.name + " no se pudo comprobar";
                }
			}	
		}
		
	})
	if(_valid) return alert(_valid);
	if(_required) return alert("Por favor complete todo los campos con (*)");
	loading("Guardando");
	SendAjaxCrud(crud, unik, 1, {_data: JSON.stringify(_send), _create: 0 }, _file).then(rsp => {
        loading_end();
        if(rsp.r){
            window.location.reload();
        }else{
            alert(rsp.m);
        }          
    }).catch(error => {
        loading_end();
        alert(error);
    });
}

const save_password = () => {
    const _pass_current = $(`#_pass_current_`).val();
    const _pass_new = $(`#_pass_new_`).val();
    const _pass_confirm = $(`#_pass_confirm_`).val();
    if(!_pass_current) return alert("Por favor ingrese la contraseña actual");
    if(!_pass_new) return alert("Por favor ingrese la contraseña nueva");
    if(!_pass_confirm) return alert("Por favor confirme la contraseña nueva");
    if(_pass_new != _pass_confirm) return alert("Las contraseñas nuevas no coinciden");
    const _credenciales = {
        current: 'PS' + btoa(_pass_current),
        new: 'PS' + btoa(_pass_new),
        confirm: 'PS' + btoa(_pass_confirm)
    }
    loading("Guardando");
    SendAjaxCrud(crud, unik, 'user_pass', {_data: JSON.stringify(_credenciales) }).then(rsp => {
        loading_end();
        alert(rsp.m, rsp.r);
        if(rsp.r){
            $(`#_pass_current_`).val('').next('label').removeClass('active');
            $(`#_pass_new_`).val('').next('label').removeClass('active');
            $(`#_pass_confirm_`).val('').next('label').removeClass('active');
        }
    }).catch(error => {
        loading_end();
        alert(error);
    });
}
