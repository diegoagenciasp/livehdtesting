<?php

	if(isset($_REQUEST['crud_adnsy']) && isset($_REQUEST['crud_unik']) && wp_verify_nonce( $_REQUEST['crud_unik'], $_REQUEST['crud'] )){
		global $wpdb;
		$operacion = $_REQUEST['crud_adnsy'];
		$crud = $_REQUEST['crud'];
		$archivo = ADPNSY_CRUD . "/{$crud}.json";
		$contenido = file_get_contents($archivo);
	    $data_crud = json_decode($contenido, true);
	    $db = $wpdb->prefix.$data_crud['data_base'];
	    $key = $data_crud["key"];
	    if (json_last_error() !== JSON_ERROR_NONE) $this->send_json_error(__( "Error al decodificar el archivo JSON de este CRUD: ", 'adpnsy') . json_last_error_msg());

	    #Extra Ajax
		if(file_exists(ADPNSY_CRUD . "/{$crud}.php")){
			include ADPNSY_CRUD . "/{$crud}.php";
		}

		#cambiar comntraseña
		if ($operacion == 'user_pass') {

			if (empty($data_crud["capability"]["user_system"])) 
				$this->send_json_error(__("No tienes permisos para cambiar la contraseña.", 'adpnsy'));

			$user_system = $data_crud["capability"]["user_system"];
			if (!isset($user_system['password_change']) || !$user_system['password_change']) {
				$this->send_json_error(__("No tienes permisos para cambiar la contraseña.", 'adpnsy'));
			}

			$user = get_user_by('id', get_current_user_id());
			if (!$user) $this->send_json_error(__("Usuario no encontrado.", 'adpnsy'));

			$data 	 = json_decode(stripcslashes($_POST['_data']), true);
			$current = $data['current'] ?? '';
			$new     = $data['new'] ?? '';
			$confirm = $data['confirm'] ?? '';

			if ($current === '' || $new === '' || $confirm === '') 
				$this->send_json_error(__("Por favor, complete todos los campos.", 'adpnsy'));

			// Decodificar primero
			$safe_decode = static function($v) {
				$v = str_replace('PS', '', (string)$v);
				$out = base64_decode($v, true);
				return $out === false ? '' : $out;
			};
			$current = $safe_decode($current);
			$new     = $safe_decode($new);
			$confirm = $safe_decode($confirm);

			if ($current === '' || $new === '' || $confirm === '') 
				$this->send_json_error(__("Datos de contraseña inválidos.", 'adpnsy'));

			if ($new !== $confirm) 
				$this->send_json_error(__("Las contraseñas nuevas no coinciden.", 'adpnsy'));

			if (!wp_check_password($current, $user->user_pass, $user->ID))
				$this->send_json_error(__("La contraseña actual es incorrecta.", 'adpnsy'));

			// Cambiar contraseña correctamente
			wp_set_password($new, $user->ID);

			// (Opcional) mantener la sesión tras el cambio
			wp_set_current_user($user->ID);
			wp_set_auth_cookie($user->ID);

			$this->send_json_success(__("Contraseña cambiada con éxito.", 'adpnsy'));
		}


	    #Listar crud
		if ($operacion == 0) {
		    // datatable
		    $draw = $_POST['draw'];
		    $row = $_POST['start'];
		    $rowperpage = $_POST['length'];
		    $columnIndex = $_POST['order'][0]['column'];
		    $columnName = $_POST['columns'][$columnIndex]['data'];
		    $columnSortOrder = $_POST['order'][0]['dir'];
		    $searchValue = esc_sql($_POST['search']['value']);

			$_t = [];
		    $_s = "";
		    $_l = "";
			$_f = "";

		    $extra = " ORDER BY {$columnName} {$columnSortOrder} LIMIT %d, %d";

		    if ($searchValue != "") {
		        $list_search = [];
		        $special_search = [];

				$column_types = [];
				$columns_info = $wpdb->get_results("SHOW COLUMNS FROM {$db}", ARRAY_A);
				foreach ($columns_info as $col_info) {
					$column_types[$col_info['Field']] = $col_info['Type'];
				}

		        foreach ($data_crud["columns"] as $_id => $columna) {
					if (isset($columna["db"]) && $columna["search"] == true) {
						if (isset($columna["search_rule"]) && $columna["search_rule"]) {
							$special_search[] = str_replace(["__ID__", "__DATA__", "__BD__"], [$_id, $searchValue, $wpdb->prefix], $columna["search_rule"]);
						} else {
							// Detectar si el tipo es numérico y hacer CAST si es necesario
							$type = $column_types[$_id] ?? '';
							if (preg_match('/^(int|bigint|smallint|decimal|float|double)/', $type)) {
								$list_search[] = "CAST({$_id} AS CHAR)";
							} else {
								$list_search[] = $_id;
							}
						}
					}
				}
				
		        if (!empty($list_search) && !empty($special_search)) {
		        	$_s = " AND (" . implode(" LIKE '%" . $searchValue . "%' OR ", $list_search) . " LIKE '%" . $searchValue . "%'";
		        	$_s .= " OR " . implode(" OR ", $special_search) . ")";
		        }elseif (!empty($list_search)) {
		            $_s = " AND (" . implode(" LIKE '%" . $searchValue . "%' OR ", $list_search) . " LIKE '%" . $searchValue . "%')";
		        }elseif (!empty($special_search)) {
		        	$_s = " AND (" . implode(" OR ", $special_search) . ($_s ? "" : ")");
		        }
		    }

			if(isset($_POST['filtros'])){
				$current_filtros = $_POST['filtros'];
				// Convert keys with '|' into multidimensional arrays
				foreach ($current_filtros as $k => $v) {
					if (strpos($k, '|') !== false) {
						list($main, $sub) = explode('|', $k, 2);
						if (!isset($current_filtros[$main]) || !is_array($current_filtros[$main])) {
							$current_filtros[$main] = [];
						}
						$current_filtros[$main][$sub] = $v;
						unset($current_filtros[$k]);
					}
				}
				
				foreach ($data_crud["columns"] as $_id => $_col) {
					#verifica si tiene el campo
					if (!isset($current_filtros[$_id]) || !isset($_col["filter"]))
						continue;
					#verifica si lo puede usar
					if($_col["filter"] !== true && !is_array($_col["filter"]) && !array_intersect(wp_get_current_user()->roles, $_col["filter"]))
						continue;
					#aplica el filtro
					if ($_col["filter_type"] === 'date_range') {
						if(isset($current_filtros[$_id]['ini'])){
							$dateObj = DateTime::createFromFormat('d/m/Y', $current_filtros[$_id]['ini']);
							if ($dateObj) {
								$_f .= " AND DATE({$_id}) >= '" . $dateObj->format('Y-m-d') . "'";
							}
						}
						if(isset($current_filtros[$_id]['end'])){
							$dateObj = DateTime::createFromFormat('d/m/Y', $current_filtros[$_id]['end']);
							if ($dateObj) {
								$_f.= " AND DATE({$_id}) <= '". $dateObj->format('Y-m-d'). "'";
							}
						}
					}elseif ($_col["filter_type"] === 'date') {
						$dateObj = DateTime::createFromFormat('d/m/Y', $current_filtros[$_id]);
						if ($dateObj) {
							$_f.= " AND DATE({$_id}) = '". $dateObj->format('Y-m-d'). "'";
						}
					}elseif ($_col["tipo"] === 8) {
						$_f .= " AND FIND_IN_SET('{$current_filtros[$_id]}', {$_id})";
					} else {
						$_f .= " AND {$_id} = '" . $current_filtros[$_id] . "'";
					}
				}
			}

		    if(isset($data_crud["limit"]) && isset($data_crud["limit"]["sql"])){
		    	if(isset($data_crud["limit"]["rol"])){
		    		$user = wp_get_current_user();
				    $current_roles = $user->roles;
				    $has_permission = array_intersect($data_crud["limit"]["rol"], $current_roles);
				    if($has_permission){
				    	$_l = " AND " . str_replace(["__CURRENT_USER_ID__", "__BD__"], [get_current_user_id(), $wpdb->prefix], $data_crud["limit"]["sql"]);
				    }
		    	}else{
		    		$_l = " AND " . str_replace(["__CURRENT_USER_ID__", "__BD__"], [get_current_user_id(), $wpdb->prefix], $data_crud["limit"]["sql"]);
		    	}
		    }

			//Columnas usables
			$columns = [];
			foreach ($data_crud["columns"] as $_id => $_col) {
		        if ((isset($_col["db"]) && (!isset($_col["in_bd"]) || $_col["in_bd"] == true)) || (isset($_col["in_bd"]) && $_col["in_bd"] == true)) {
		            $columns[] = $_id;
		        }
		    }
			if(isset($data_crud["capability"]["layout_system"])) $columns[] = "adpnsy_slug";
			$columns_string = "`" . implode("`, `", $columns) . "`";

		    // Reemplazar LIMIT en la consulta utilizando prepare
		    $extra_prepared = $wpdb->prepare($extra, $row, $rowperpage);

		    $totalRecords = $wpdb->get_var("SELECT count(*) FROM {$db} WHERE 1 = 1 {$_l} {$_f}");
		    $totalRecordwithFilter = $wpdb->get_var("SELECT count(*) FROM {$db} WHERE 1 = 1 {$_s} {$_f} {$_l}");

		    // Consulta preparada final
		    $consulta = "SELECT $columns_string FROM {$db} WHERE 1 = 1 {$_s} {$_l} {$_f} {$extra_prepared}";
		    $_res = $wpdb->get_results($consulta, ARRAY_A);

		    foreach ($data_crud["columns"] as $_id => $_col) {
		        if (isset($_col["render"]) && isset($_col["render_option"])) {
		            $elements = [];
		            foreach ($_col["render_option"] as $k => $v) {
						if (strpos($k, "data_bd") !== false) {
		                    $elements[] = $wpdb->prefix . $v;
		                } else {
		                    $elements[] = "$k = '_{$v}_'";
		                }
		            }
		            foreach ($_res as $key_val => $val) {
		                $elements_temp = $elements;
		                foreach ($elements_temp as &$element) {
		                    $element = preg_replace_callback(
		                        '/_(\w+)_/',
		                        function ($matches) use ($val) {
		                            $key_m = $matches[1];
		                            return isset($val[$key_m]) ? $val[$key_m] : $matches[0];
		                        },
		                        $element
		                    );
		                }
		                unset($element);

		                $consulta_final = vsprintf($_col["render"], $elements_temp);
		                $val[$_id] = $wpdb->get_var($consulta_final);
		                $val[$_id."|sql"] = $consulta_final;
		                $_res[$key_val] = $val;
		            }
		        }
		    }

			if(isset($data_crud["capability"]["totales"]) && is_array($data_crud["capability"]["totales"])){
				foreach ($data_crud["capability"]["totales"] as $type => $dts) {
					$_sql = str_replace(["__PREFIX__", "__BD__", "__WHERE__"], [$wpdb->prefix, $db, "1 = 1 {$_f} {$_l}"], $dts["sql"]);
					$_t[$type] = $wpdb->get_var($_sql);
				}
			}

		    $data = array(
		        "draw" => intval($draw),
		        "iTotalRecords" => intval($totalRecords),
		        "iTotalDisplayRecords" => intval($totalRecordwithFilter),
		        "aaData" => $_res,
		        "_q" => $consulta,
				"_t" => $_t
		    );

		    $this->send_json_success(__( "Completado", 'adpnsy'), $data);
		}

		#Crear o editar registro
		if ($operacion == 1) {
			$elemento = json_decode(stripcslashes($_REQUEST['_data']), true);
			$nuevo = ($_REQUEST['_create'] == 1) ? true : false;
			$files = $_FILES;

			#convierte los arrays de elemento a json_encode
			foreach ($elemento as $_id => $columna) {
				if (is_array($columna)) {
					$elemento[$_id] = json_encode($columna);
				}
			}

			#veifica los unicos, reglas, bunk de imagenes y fechas
			foreach ($data_crud["columns"] as $_id => $columna) {
				if(isset($columna["save_rule"])){
					if(is_array($columna["save_rule"])){
						foreach($columna["save_rule"] as $rule => $parent){
							if($rule == 'sanitize_title') $elemento[$_id] = sanitize_title($elemento[$parent]);
							elseif (method_exists($this, $rule)){
								if(is_array($parent)){
									$args = array_map(fn($key) => $elemento[$key] ?? null, $parent);
									$elemento[$_id] = call_user_func_array([$this, $rule], $args);
								}else{
									$elemento[$_id] = $this->$rule($elemento[$parent]);
								}
							} 
						}
					}elseif($columna["save_rule"] == "time"){
						$elemento[$_id] = time();
					}
				}
				if(isset($columna["unik"]) && $columna["unik"] == true){
					$existe = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT {$key} FROM {$db} WHERE {$_id} = %s",
							$elemento[$_id]
						)
					);
					if($nuevo && $existe) $this->send_json_error( sprintf(__( "Ya existe un registro con '%s' como '%s'", 'adpnsy'), $elemento[$_id], $columna["name"]), 329);
					elseif(!$nuevo && $existe && $existe != $elemento[$key]) $this->send_json_error( sprintf(__( "Ya existe un registro con '%s' como '%s'", 'adpnsy'), $elemento[$_id], $columna["name"]), 329);
				}
				if(isset($column["tipo"]) && $column["tipo"] == 13) unset($elemento[$_id]);
				if(isset($column["tipo"]) && $column["tipo"] == 4){
					$elemento[$_id] =DateTime::createFromFormat('d/m/Y', $elemento[$_id])->format('Y-m-d');
				}
			}

			#sistema de usuarios
			if (!empty($data_crud["capability"]["user_system"])) {

				$user_system   = $data_crud["capability"]["user_system"];
				$id            = $user_system["id"];
				$user          = $user_system["user"];
				$email         = $user_system["email"];
				$role          = $user_system["role"] ?? null;
				$password      = $user_system["password"] ?? null;
				$display_name  = $user_system["display_name"] ?? null;
				$img_perfil    = $user_system["img"] ?? null;
				$metas         = $user_system["metas"] ?? null;

				// Validar datos mínimos requeridos
				$required_fields = [$id, $user, $email];
				foreach ($required_fields as $field) {
					if (!isset($elemento[$field]) && (!$nuevo && $field != $id)) {
						$this->send_json_error(__("Faltan datos para el sistema de usuarios", 'adpnsy'), 329);
					}
				}
				if($role === null) $this->send_json_error(__("Faltan datos para el sistema de usuarios", 'adpnsy'), 329);

				if ($nuevo) {
					// Validar existencia de usuario/email
					if (get_user_by('login', $elemento[$user])) {
						$this->send_json_error(__("El usuario ya existe", 'adpnsy'), 329);
					}
					if (get_user_by('email', $elemento[$email])) {
						$this->send_json_error(__("El email ya existe", 'adpnsy'), 329);
					}

					// Crear usuario con password temporal (se actualizará después si aplica)
					$user_id = wp_create_user($elemento[$user], time(), $elemento[$email]);
					if (is_wp_error($user_id)) {
						$this->send_json_error(
							sprintf(__("Error al crear el usuario: %s", 'adpnsy'), $user_id->get_error_message()), 
							329
						);
					}

					// Asignar rol
					$wp_user = new WP_User($user_id);
					$wp_user->set_role($elemento[$role] ?? $role);

					// Actualizar display_name si existe
					$this->update_display_name($user_id, $display_name, $elemento);

					// Guardar id en $elemento
					$elemento[$id] = $user_id;

					// Actualizar password si fue enviado
					if ($password && !empty($elemento[$password])) {
						wp_set_password($elemento[$password], $user_id);
						$elemento[$password] = "";
					}

				} else {
					// --- Actualización ---
					$user_id = $elemento[$id];

					// Consultar usuario actual
					$datos = $wpdb->get_row(
						$wpdb->prepare("SELECT `$user` as user, `$email` as email FROM {$db} WHERE {$id} = %s", $user_id)
					);

					// Verificar cambio de username
					if ($datos && $datos->user !== $elemento[$user]) {
						if (get_user_by('login', $elemento[$user])) {
							$this->send_json_error(__("No se pudo actualizar, este nombre de usuario está en uso", 'adpnsy'), 329);
						}
						$this->cambiar_nombre_usuario($user_id, $elemento[$user]);
					}

					// Verificar cambio de email
					if ($datos && $datos->email !== $elemento[$email]) {
						if (get_user_by('email', $elemento[$email])) {
							$this->send_json_error(__("No se pudo actualizar, este correo está en uso", 'adpnsy'), 329);
						}
						wp_update_user(['ID' => $user_id, 'user_email' => $elemento[$email]]);
					}

					// Actualizar password si corresponde
					if ($password && !empty($elemento[$password])) {
						wp_set_password($elemento[$password], $user_id);
						$elemento[$password] = "";
					}

					// Actualizar display_name si corresponde
					$this->update_display_name($user_id, $display_name, $elemento);
				}

				if($metas){
					foreach ($metas as $meta) {
						if(isset($elemento[$meta])) update_user_meta($user_id, $meta, $elemento[$meta]);
					}
				}

				//basico
				update_user_meta($user_id, "__crud_system", [$db, $id, $crud]);
			}

			#sistema de layouts
			if (isset($data_crud["capability"]["layout_system"])) {
				$layout_system = $data_crud["capability"]["layout_system"];

				// Obtener el slug original desde el layout o usar el predeterminado
				$_slug = isset($layout_system["create"]["slug"])
					? ($elemento[$layout_system["create"]["slug"]] ?? '')
					: ($elemento["adpnsy_slug"] ?? '');

				// Sanitizar el slug
				$elemento["adpnsy_slug"] = sanitize_title($_slug);
				$slug_base = $elemento["adpnsy_slug"];

				// Verificar si el slug base ya existe en la base de datos
				$slug_existente = $wpdb->get_var(
					$wpdb->prepare(
						"SELECT {$key} FROM {$db} WHERE adpnsy_slug = %s",
						$slug_base
					)
				);

				// Si existe, generar uno único con sufijo numérico
				if ($slug_existente && $elemento[$key] != $slug_existente) {
					$this->send_json_error( sprintf(__( "Ya existe un registro con '%s' como '%s'", 'adpnsy'), $slug_base, __( 'enlace', 'adpnsy')), 329);
				}
			}

			#crear registro
			if($nuevo && $wpdb->insert($db, $elemento) === false)
				$this->send_json_error( __( "Lo siento, no se ha podido crear el registro", 'adpnsy'), 500);

			#guardar el id en caso de que sea nuevo
			if($nuevo) $elemento[$key] = $wpdb->insert_id;

			#actualizar el regsitros
			if(!$nuevo && $wpdb->update($db, $elemento, [$key => $elemento[$key]]) === false)
				$this->send_json_error( __( "Lo siento, no se ha podido editar el registro", 'adpnsy'), 500);
			
			#guardar/actualizar ficheros en caso de existir
			if (!empty($files)) {
				foreach ($data_crud["columns"] as $_id => $columna) {
					if (!isset($columna["tipo"])) continue;
			
					$column = sanitize_key($_id);
			
					if ($columna["tipo"] == 13) {
						// Archivos múltiples
						$new_files = [];
						foreach ($files as $key_file => $file) {
							$prefix = "_cru_{$column}__";
							if (strpos($key_file, $prefix) === 0 && isset($file['error']) && $file['error'] == 0) {
								$key_f = substr($key_file, strlen($prefix));
								$new_files[$key_f] = $file;
							}
						}
			
						if (empty($new_files)) continue;
			
						// Crear carpeta personalizada en /uploads
						$upload_dir = wp_upload_dir();
						$upload_base_path = trailingslashit($upload_dir['basedir']);
						$upload_base_url  = trailingslashit($upload_dir['baseurl']);
						$subfolder = "{$crud}-adpnsy/" . $elemento[$key];
						$upload_path = trailingslashit($upload_base_path . $subfolder);
						$upload_url  = trailingslashit($upload_base_url . $subfolder);
			
						if (!file_exists($upload_path)) {
							wp_mkdir_p($upload_path);
						}
			
						// Obtener contenido actual del campo
						$db = sanitize_key($db);
						$key_col = sanitize_key($key);
						$sql = $wpdb->prepare("SELECT $column FROM $db WHERE $key_col = %s", $elemento[$key]);
						$files_corrent = $wpdb->get_var($sql);
						$files_corrent = $files_corrent ? json_decode($files_corrent, true) : [];

						// Guardar nuevos archivos
						foreach ($new_files as $key_file => $file) {
							$file_name = sanitize_file_name($file['name']);
							$file_tmp = $file['tmp_name'];
							$file_path = $upload_path . $file_name;
			
							// Evitar sobrescribir
							$i = 2;
							$file_name_parts = pathinfo($file_name);
							while (file_exists($file_path)) {
								$file_name = $file_name_parts['filename'] . "-{$i}." . $file_name_parts['extension'];
								$file_path = $upload_path . $file_name;
								$i++;
							}
			
							if (move_uploaded_file($file_tmp, $file_path)) {
								$files_corrent[$key_file] = $upload_url . $file_name;
							}
						}
			
						// Actualizar base de datos
						$update_result = $wpdb->update($db, [$column => json_encode($files_corrent)], [$key_col => $elemento[$key]]);
						if ($update_result === false) {
							$this->send_json_error(sprintf(__( "Error al actualizar las imágenes de %s", 'adpnsy'), $columna['name']), 500);
						}else{
							$elemento[$column] = json_encode($files_corrent);
						}
			
					} elseif ($columna["tipo"] == 9 || $columna["tipo"] == 6) {
						// Archivos únicos
						$field_name = "_cru_{$column}_";
						if (!isset($files[$field_name])) continue;
			
						$file = $files[$field_name];
			
						// Validar error
						if (!isset($file['error']) || $file['error'] !== 0) continue;
			
						// Crear carpeta
						$upload_dir = wp_upload_dir();
						$upload_base_path = trailingslashit($upload_dir['basedir']);
						$upload_base_url  = trailingslashit($upload_dir['baseurl']);
						$subfolder = "{$crud}-adpnsy/" . $elemento[$key];
						$upload_path = trailingslashit($upload_base_path . $subfolder);
						$upload_url  = trailingslashit($upload_base_url . $subfolder);
			
						if (!file_exists($upload_path)) {
							wp_mkdir_p($upload_path);
						}
			
						// Eliminar archivo anterior si existe
						$sql = $wpdb->prepare("SELECT $column FROM $db WHERE $key = %s", $elemento[$key]);
						$old_file_url = $wpdb->get_var($sql);
						if ($old_file_url) {
							$old_file_path = str_replace($upload_url, $upload_path, $old_file_url);
							if (file_exists($old_file_path)) {
								unlink($old_file_path);
							}
						}
			
						// Guardar nuevo archivo
						$file_name = sanitize_file_name($file['name']);
						$file_tmp = $file['tmp_name'];
						$file_path = $upload_path . $file_name;
			
						// Evitar sobrescribir
						$i = 2;
						$file_name_parts = pathinfo($file_name);
						while (file_exists($file_path)) {
							$file_name = $file_name_parts['filename'] . "-{$i}." . $file_name_parts['extension'];
							$file_path = $upload_path . $file_name;
							$i++;
						}
			
						if (move_uploaded_file($file_tmp, $file_path)) {
							$new_file_url = $upload_url . $file_name;
							$update_result = $wpdb->update($db, [$column => $new_file_url], [$key => $elemento[$key]]);
							if(isset($img_perfil) && $img_perfil == $column){
								update_user_meta($user_id, "__adpn_img_", $new_file_url);
							}
							$elemento[$column] = $new_file_url;
							if ($update_result === false) {
								$this->send_json_error(sprintf(__( "Error al actualizar el fichero de %s", 'adpnsy'), $columna['name']), 500);
							}
						}
					}
				}
			}

			///Lista ajax
			$list = [];
			foreach($data_crud["columns"] as $_id => $columna){
				if($columna['tipo'] == 2 && isset($columna['option_list'])){
					$query = $columna['option_list'];
	        		if(isset($columna['option_list_render'])){
	        			foreach($columna['option_list_render'] as $_key => $_data){
	        				if(strpos($_key, "BD")) $query = str_replace($_key, $wpdb->prefix . $_data, $query);
	        				else $query = str_replace($_key, $_data, $query);
	        			}
	        		}
	        		$dts = $wpdb->get_results($query);
	        		if(isset($columna['option'])) $list[$_id] = $columna['option'] + $this->modo_list($dts);
	        		else $list[$_id] = $this->modo_list($dts);
				}
			}
			///enviar exito y pasar filtro
			$exito = apply_filters("adpnsy_{$crud}_create", __( "Actualizado", 'adpnsy'), $nuevo, $elemento);
			$this->send_json_success($exito, ["list" => $list]);
		}

		#enviar un registro
		if($operacion == 2){
			$id = $_REQUEST['_id'];
			$columns = [];
			foreach ($data_crud["columns"] as $_id => $_col) {
		        if ((isset($_col["db"]) && (!isset($_col["in_bd"]) || $_col["in_bd"] == true)) || (isset($_col["in_bd"]) && $_col["in_bd"] == true)) {
		            $columns[] = $_id;
		        }
		    }
			if (isset($data_crud["capability"]["layout_system"]["create"]) &&
				isset($data_crud["capability"]["layout_system"]["create"]["rol"]) &&
				($data_crud["capability"]["layout_system"]["create"]["rol"] === true || $this->validar_rol($data_crud["capability"]["layout_system"]["create"])) &&
				!isset($data_crud["capability"]["layout_system"]["create"]["slug"])) {
				$columns[] = "adpnsy_slug";
			}

			$columns_string = "`" . implode("`, `", $columns) . "`";
			$col = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT $columns_string FROM {$db} WHERE {$key} = %s",
					$id
				)
			);
			if($col) $this->send_json_success(__( "Registro encontrado", 'adpnsy'), ["data" => $col]);
			$this->send_json_error(__( "Registro no encontrado", 'adpnsy'), 500);
		}

		#borrar registro
		if($operacion == 3){

			#recoge el key
			$id = $_REQUEST['_id'];
			
			#borrra todo los elementos subidos
			$upload_dir = wp_upload_dir();
			$upload_base_path = trailingslashit($upload_dir['basedir']);
			$subfolder = "{$crud}-adpnsy/". $id;
			$upload_path = trailingslashit($upload_base_path. $subfolder);
			if (file_exists($upload_path)) {
				$files = glob($upload_path. '*');
				foreach ($files as $file) {
					if (is_file($file)) {
						unlink($file);
					}
				}
				rmdir($upload_path);
			}

			#borra el registro
			if($wpdb->delete($db, [$key => $id]) === false) 
				$this->send_json_error(__( "Error al eliminar el registro intente mas tarde", 'adpnsy'), 500);
			
			#borrra el usuarios si pertenece al sistema
			if (!empty($data_crud["capability"]["user_system"])) {
				$user_system   = $data_crud["capability"]["user_system"];
				$id_system     = $user_system["id"];
				$user_id       = $wpdb->get_var($wpdb->prepare("SELECT {$id_system} FROM {$db} WHERE {$key} = %s", $id));
				$result = wp_delete_user($user_id);
				if (!$result) {
					$this->send_json_error(__("Error al eliminar el usuario de WordPress", 'adpnsy'));
				}
			}

			#envia exito
			$this->send_json_success(__( "Registro eliminado", 'adpnsy'));
		}

		#borrar imagen
		if($operacion == 'image_delete'){
			//verificar el id
			if(!isset($_REQUEST['_id']) || !isset($_REQUEST['_key'])  || !isset($_REQUEST['_el'])) 
				$this->send_json_error(__( "Error al eliminar la imagen", 'adpnsy'));
			$_id = $_REQUEST['_id'];
			$_key = $_REQUEST['_key'];
			$_el = $_REQUEST['_el'];
			//extrae el key_element eliminado del inicio _cru_ y del final _
			$key_element = substr($_el, strlen("_cru_"), -1);
			//obtiene el registro
			$data = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT {$key_element} FROM {$db} WHERE {$key} = %s",
					$_key
				)
			);
			if($data === null)
				$this->send_json_error(__( "Error al eliminar la imagen, no se encuentra la columna", 'adpnsy'));
			$data = $data? json_decode($data, true) : [];
			//verifica si existe el elemento
			if(!isset($data[$_id]))
				$this->send_json_error(__( "Error al eliminar la imagen, no se encuentra en el registro", 'adpnsy'));

			//cambia la información de la imagen de url a path de upload
			$path = str_replace(home_url(), ABSPATH, $data[$_id]);

			//verifica si existe el archivo
			if(!file_exists($path)){
				//actualiza el registro
				unset($data[$_id]);
				if($wpdb->update($db, [$key_element => json_encode($data)], [$key => $_key])!== false)
					$this->send_json_success(__( "Imagen eliminada", 'adpnsy'));
				$this->send_json_error(__( "Error al actualizar el registro las imagenes", 'adpnsy'), 500);
			}

			//elimina el archivo
			if(unlink($path)){
				//elimina el elemento de la lista
				unset($data[$_id]);
				//actualiza el registro
				if($wpdb->update($db, [$key_element => json_encode($data)], [$key => $_key])!== false)
					$this->send_json_success(__( "Imagen eliminada", 'adpnsy'));
				$this->send_json_error(__( "Error al actualizar el registro las imagenes", 'adpnsy'), 500);
			}else{
				$this->send_json_error(__( "Error al eliminar la imagen", 'adpnsy'));
			}
			$this->send_json_error($path);

		}

		#borrar archivo
		if($operacion == 'file_delete'){
			//verificar el id
			if(!isset($_REQUEST['_key'])  ||!isset($_REQUEST['_el']))
				$this->send_json_error(__( "Error al eliminar el archivo", 'adpnsy'));
			$_key = $_REQUEST['_key'];
			$_el = $_REQUEST['_el'];
			//extrae el key_element eliminado del inicio _cru_ y del final _
			$key_element = substr($_el, strlen("_cru_"), -1);
			//obtiene el registro
			$data = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT {$key_element} FROM {$db} WHERE {$key} = %s",
					$_key
				)
			);
			if($data === null)
				$this->send_json_error(__( "Error al eliminar el archivo, no se encuentra la columna", 'adpnsy'));
			
			if(!$data)
				$this->send_json_error(__( "Error al eliminar el archivo, no se encuentra en el registro", 'adpnsy'));

			//cambia la información de la imagen de url a path de upload
			$path = str_replace(home_url(), ABSPATH, $data);

			//verifica si existe el archivo
			if(!file_exists($path)){
				//actualiza el registro
				if($wpdb->update($db, [$key_element => ""], [$key => $_key])!== false)
					$this->send_json_success(__( "Archivo eliminado", 'adpnsy'));
				$this->send_json_error(__( "Error al actualizar el registro el archivo", 'adpnsy'), 500);
			}
			//elimina el archivo
			if(unlink($path)){
				//actualiza el registro
				if($wpdb->update($db, [$key_element => ""], [$key => $_key])!== false)
					$this->send_json_success(__( "Archivo eliminado", 'adpnsy'));
				$this->send_json_error(__( "Error al actualizar el registro el archivo", 'adpnsy'), 500);
			}
		}

	}

if(!get_current_user_id()) $this->send_json_error(__( "Acceso denegado", 'adpnsy'));
$this->send_json_error(__( "Recurso inexistente", 'adpnsy'));