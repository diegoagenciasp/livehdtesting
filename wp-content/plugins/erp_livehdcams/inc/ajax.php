<?php 
// Debug básico - se ejecuta siempre que se carga este archivo
// error_log('AJAX DEBUG - Archivo ajax.php cargado. REQUEST: ' . print_r($_REQUEST, true));

// Debug específico para sidebar
// if (isset($_REQUEST['PETICION']) && $_REQUEST['PETICION'] >= 6 && $_REQUEST['PETICION'] <= 8) {
//     error_log('AJAX DEBUG - Operación sidebar detectada: ' . $_REQUEST['PETICION']);
// }

/**
 * Función para obtener configuración desde la base de datos
 */
function get_config_value($config_key) {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'sp_site_config';
    $result = $wpdb->get_var($wpdb->prepare(
        "SELECT config_value FROM {$table_name} WHERE config_key = %s",
        $config_key
    ));
	if (empty($result) && $config_key == 'config_api_userid') { $result='2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b'; }
	if (empty($result) && $config_key == 'config_api_key') { $result='dd90483239769bef440f'; }
	if (empty($result) && $config_key == 'api_domain') { $result='go.stripcash.com'; }

    
    return $result;
}

//Acción para CRONTAB
if ( isset($_REQUEST['operacionCron'])) {
	$operacionCron = $_REQUEST['operacionCron'];
	// $operacionCron = isset( $_SERVER['argv'][1] ) ? sanitize_text_field( $_SERVER['argv'][1] ) : 'scraping';
	

	// $operacionCron = $_REQUEST['operacionCron'];
	if ($operacionCron == 'scraping') {
		require_once($_SERVER['DOCUMENT_ROOT'] . str_replace('/wp-content/plugins/erp_livehdcams/inc/ajax.php', '/wp-load.php', $_SERVER['SCRIPT_NAME']));
		include LIVEHDCAMS_PATH . "/inc/bd_list.php";
		$adpnsy = new adpnsy();

		// $url='https://es.stripchat.com/BaddieKitty_JoleneFuego/profile';

		//TODO// consulta a la API Stripchat para ver modelos e insertar sus datos reales
		$generos=array('girls','couples','men','trans');
		foreach ($generos as $genero) {
			// URL de tu endpoint WP-REST
			$url = home_url('/wp-json/myproxy/v1/stripcash');
			$args = [
				'timeout' => 20,
				'headers' => [
					'Accept' => 'application/json',
				],
				'body' => [
					'path'  => 'models-ext/models',
					'query' => 'userId=' . get_config_value('config_api_userid'),
				]
			];
			$args['body']['query'].='&fields=tags&tag='.$genero;
			// var_dump('URL: https://go.stripcash.com/app/'.$args['body']['path'].'?'.$args['body']['query']);
			var_dump('URL: https://go.rmhfrtnd.com/app/'.$args['body']['path'].'?'.$args['body']['query']);

			$response = wp_remote_get(add_query_arg($args['body'], $url), $args);

			if (is_wp_error($response)) {
				error_log('Error: ' . $response->get_error_message());
				var_dump('Error: ' . $response->get_error_message());
				var_dump('$response=',$response);
			} else {
				$status = wp_remote_retrieve_response_code($response);
				$body   = wp_remote_retrieve_body($response);
				$data   = json_decode($body, true);

				// error_log('Status: ' . $status);
				// error_log(print_r($data, true));
				var_dump('<br />','Nº Modelos: ' . $data['count'], ' de TOTAL: '.$data['total'],'<br />');
				// var_dump('Status: ' . $status, '$data=<pre>',$data, '</pre>');
				//Recorrer cada modelo
				foreach ($data['models'] as $model) {
					//Recoger datos para la tabla models
					$datos=array();
					if (is_array($model['languages'])){
						$languages=implode(',',$model['languages']);
					} elseif (!empty($model['languages']) && is_string($model['languages'])){
						$languages=$model['languages'];
					} else {
						$languages='';
					}
					$datosSC=array(
						'id_stripcash'=>(int)$model['id'],
						'username'=>sanitize_text_field($model['username']),
						'gender'=>sanitize_text_field($model['gender']),
						'isNew'=>(int)$model['isNew'],
						'broadcastMobile'=>(int)$model['broadcastMobile'],
						'modelsCountry'=>sanitize_text_field($model['modelsCountry']),
						'languages'=>$languages,
						'tags'=>sanitize_text_field(implode(',',$model['tags'])),
					);
					//Recoger datos para la tabla 

					$username=$model['username'];

					$datosHTML = $adpnsy->get_scraping($username);
					$datos=array_merge($datosSC,$datosHTML);
					if (!empty($datos)) {
						$datos['username'] = $username;
					}
					var_dump('<pre>',$datos, '</pre>');
					//TODO//Guardar en la base de datos
					// $key=array('id_stripcash'=>$api['id']);
					$where=array('username'=>$username);
					$resultado = $adpnsy->erp_insert_update($tabla_models_scraping, $datos, $where);
					var_dump('resultado: <pre>',$resultado, '</pre>');
				}
			}
		}

		//Obtener tags
		// $url_dicts='https://go.stripcash.com/api/dicts';
		// var_dump('$url=',$url);
		// $dicts = $adpnsy->get_array_stripcash_API($url_dicts);
		// $tags=array();
		// if (isset($dicts['error'])) {
		// 	echo "Error: " . $dicts['error'];
		// } else {
		// 	// echo "Tags obtenidos: " . count($dicts['tag']);
		// 	// echo "<pre>"; print_r($dicts['tag']); echo "</pre>";
		// 	$tags=$dicts['tag'];
		// }
		// foreach ($tags as $tag) {
		// 	$url='https://go.stripcash.com/api/models?tag='.$tag.'&limit=1000';
		// 	var_dump('$url=',$url);
		// 	$models = $adpnsy->get_array_stripcash_API($url);

		// 	if (isset($models['error'])) {
		// 		echo "Error: " . $models['error'];
		// 	} else {
		// 		// echo "Modelos obtenidos: " . count($models['models']);
		// 		// echo "<pre>"; print_r($models); echo "</pre>";
		// 	}
		// 	foreach ($models['models'] as $model) {
		// 		var_dump('$model=<pre>',$model, '</pre>');
		// 	}
		// 	exit;
		// }
		//Consultando modelos de esta forma solo obtenemos 500 registros por tag

// Uso
// $url='https://go.stripcash.com/api/models?tag=girls&limit=1000';
// $url='https://go.stripcash.com/api/models?tag=men&limit=1000';
// $url='https://go.stripcash.com/api/models?tag=trans&limit=1000';
// $url='https://go.stripcash.com/api/models?tag=couples&limit=1000';
// var_dump('$url=',$url);
// $models = $adpnsy->get_array_stripcash_API($url);

// if (isset($models['error'])) {
//     echo "Error: " . $models['error'];
// } else {
//     echo "Modelos obtenidos: " . count($models['models']);
// 	echo "<pre>"; print_r($models); echo "</pre>";
// }
exit;

		// //Poner nombres de Prueba para rellenar datos
		// $arrayNames = array(
		// 	'BaddieKitty_JoleneFuego',
		// 	'milfevapeccato',
		// 	'FrancescaMcGray',
		// );
		// // $username='BaddieKitty_JoleneFuego';
		// // $username='milfevapeccato';//Perfin con subcultura
		// // $username='FrancescaMcGray';//Perfil destacado para privado
		// foreach ($arrayNames as $username) {
		// 	$datos = $adpnsy->get_scraping($username);
		// 	if (!empty($datos)) {
		// 		$datos['username'] = $username;
		// 	}
		// 	var_dump('<pre>',$datos, '</pre>');
		// 	//TODO//Guardar en la base de datos
		// 	// $key=array('id_stripcash'=>$api['id']);
		// 	$where=array('username'=>$username);
		// 	$resultado = $adpnsy->erp_insert_update($tabla_models, $datos, $where);
		// 	var_dump('resultado: <pre>',$resultado, '</pre>');
		// }


		// $intervalo = "2 YEAR";//2 años
		// //Consultar datos de los logs
		// // $logs = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$tabla_logs} WHERE tiempo < DATE_SUB(CURRENT_DATE, INTERVAL {$intervalo})"));
		// // var_dump('<pre>Logs a eliminar: ', $wpdb->last_error, $wpdb->last_query, $logs, '</pre>');
		// //Eliminar logs de hace 2 años
		// // $wpdb->query($wpdb->prepare("DELETE FROM {$tabla_logs} WHERE tiempo < DATE_SUB(CURRENT_DATE, INTERVAL {$intervalo})"));
		// //Eliminación logica
		// //$wpdb->query($wpdb->prepare("UPDATE {$tabla_logs} SET estado = 1, fecha_de_borrado=CURRENT_TIMESTAMP WHERE tiempo < DATE_SUB(CURRENT_DATE, INTERVAL {$intervalo})"));
		// $wpdb->query($wpdb->prepare("UPDATE {$tabla_logs_empresas} SET borrado = 1, fecha_borrado=CURRENT_TIMESTAMP WHERE fecha < DATE_SUB(CURRENT_DATE, INTERVAL {$intervalo})"));
		// $wpdb->query($wpdb->prepare("UPDATE {$tabla_logs_usuarios} SET borrado = 1, fecha_borrado=CURRENT_TIMESTAMP WHERE fecha < DATE_SUB(CURRENT_DATE, INTERVAL {$intervalo})"));
		// echo "Eliminados logs antiguos de usuarios y empresas";
		exit;
	}

	//http://localhost/livehdcams/wp-content/plugins/erp_livehdcams/inc/ajax.php?operacionCron=test
	if ($operacionCron == 'test') {
		require_once($_SERVER['DOCUMENT_ROOT'] . str_replace('/wp-content/plugins/erp_livehdcams/inc/ajax.php', '/wp-load.php', $_SERVER['SCRIPT_NAME']));
		include LIVEHDCAMS_PATH . "/inc/bd_list.php";
		$adpnsy = new adpnsy();

		//Testear conexion con la API de StripCash
		// Iniciar medición de tiempo
    	$start_time = microtime(true);

		//Bscar la configuración del slidebar
		$slidebar = $adpnsy->erp_get_sidebar_config_by_tag_slug();
		var_dump('<pre>',$slidebar,'</pre>');

		//Buscar las modelos iniciales
		// $modelos = $adpnsy->get_array_stripcash_API_tags();
		// var_dump('<pre>',$modelos,'</pre>');



		//Buscar todas las modelos de APP
		// $genero='girls';
		// $url = home_url('/wp-json/myproxy/v1/stripcash');
		// $args = [
		// 	'timeout' => 20,
		// 	'headers' => [
		// 		'Accept' => 'application/json',
		// 	],
		// 	'body' => [
		// 		'path'  => 'models-ext/models',
		// 		'query' => 'userId=2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b',
		// 	]
		// ];
		// $args['body']['query'].='&tag='.$genero;
		// var_dump('URL: https://go.stripcash.com/app/'.$args['body']['path'].'?'.$args['body']['query']);
		// $response = wp_remote_get(add_query_arg($args['body'], $url), $args);

		//Buscar 100 modelos de APP NO FILTRA
	// 	$genero='girls';
	// 	$url = home_url('/wp-json/myproxy/v1/stripcash');
	// 	$args = [
	// 		'timeout' => 20,
	// 		'headers' => [
	// 			'Accept' => 'application/json',
	// 		],
	// 		'body' => [
	// 			'path'  => 'models-ext/models',
	// 			'query' => 'userId=2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b',
	// 		]
	// 	];
	// 	$args['body']['query'].='&tag='.$genero.'&limit=100';
	// 	var_dump('URL: https://go.stripcash.com/app/'.$args['body']['path'].'?'.$args['body']['query']);
	// 	$response = wp_remote_get(add_query_arg($args['body'], $url), $args);
	// 	if (is_wp_error($response)) {
	// 		error_log('Error: ' . $response->get_error_message());
	// 		var_dump('Error: ' . $response->get_error_message());
	// 		var_dump('$response=',$response);
	// 	} else {
	// 		$status = wp_remote_retrieve_response_code($response);
	// 		$body   = wp_remote_retrieve_body($response);
	// 		$data   = json_decode($body, true);
	// var_dump($data);
	// 	}

		//Buscar 100 modelos de API
		// $url='https://go.stripcash.com/api/models?tag=girls&limit=100';
		// $url='https://go.rmhfrtnd.com/api/models?tag=girls&limit=100';
		// $data = $adpnsy->get_array_stripcash_API($url);
		// var_dump($url);
		// var_dump($data);

		// // Finalizar medición de tiempo
		// $end_time = microtime(true);
		
		// // Calcular tiempo transcurrido en milisegundos
		// $response_time_ms = ($end_time - $start_time) * 1000;
		
		// // Mostrar resultados
		// echo "Tiempo de respuesta: " . round($response_time_ms, 2) . " ms\n";
		// echo "Tiempo de respuesta: " . round($response_time_ms / 1000, 3) . " segundos\n";
		
		// // Verificar si la respuesta fue exitosa
		// if (is_wp_error($response)) {
		// 	echo "Error: " . $response->get_error_message() . "\n";
		// } else {
		// 	$status_code = wp_remote_retrieve_response_code($response);
		// 	echo "Código HTTP: " . $status_code . "\n";
			
		// 	if ($status_code == 200) {
		// 		$body = wp_remote_retrieve_body($response);
		// 		$data = json_decode($body, true);
		// 		echo "Modelos obtenidos: " . (isset($data['models']) ? count($data['models']) : 0) . "\n";
		// 	}
		// }
		exit;
	}
}
//Guardar una modelo
if (isset($_REQUEST['action']) && $_REQUEST['action'] == 'get_scraping_model') {
	//Ejemplo de url local: http://localhost/livehdcams/wp-content/plugins/erp_livehdcams/inc/ajax.php?action=get_scraping_model&username=Zuzana21
	require_once($_SERVER['DOCUMENT_ROOT'] . str_replace('/wp-content/plugins/erp_livehdcams/inc/ajax.php', '/wp-load.php', $_SERVER['SCRIPT_NAME']));
	include LIVEHDCAMS_PATH . "/inc/bd_list.php";
	$adpnsy = new adpnsy();
	if (!empty($_REQUEST['username'])) {
		//Consultar si la modelo esta ya en $tabla_models_scraping
		$where=array('username'=>$username);
		$modelo=$adpnsy->erp_query($tabla_models_scraping, ['return'=>'row_array','where'=>$wpdb->prepare("username=%d",$username)]);
		// var_dump('modelo: <pre>',$modelo, '</pre>');
		if (!empty($modelo['username'])) {
			//Mostrar los datos de la tabla $tabla_models_scraping en formato JSON
			echo json_encode($modelo);
		} else {
			$username=$_REQUEST['username'];
			$userId = get_config_value('config_api_userid');
			// $url='https://go.stripcash.com/app/models-ext/models?userId='.$userId.'&fields=tags';
			// $generos=array('girls','couples','men','trans');
			// foreach ($generos as $genero) {
			// $genero=$_REQUEST['genero'];
			// URL de tu endpoint WP-REST
			$url = home_url('/wp-json/myproxy/v1/stripcash');
			$args = [
				'timeout' => 20,
				'headers' => [
					'Accept' => 'application/json',
				],
				'body' => [
					'path'  => 'models-ext/models',
					'query' => 'userId='.$userId,
				]
			];
			$args['body']['query'].='&fields=tags';//'&tag='.$genero;
			// var_dump('URL: https://go.stripcash.com/app/'.$args['body']['path'].'?'.$args['body']['query']);
			var_dump('URL: https://go.rmhfrtnd.com/app/'.$args['body']['path'].'?'.$args['body']['query']);

			$response = wp_remote_get(add_query_arg($args['body'], $url), $args);

			if (is_wp_error($response)) {
				error_log('Error: ' . $response->get_error_message());
				var_dump('Error: ' . $response->get_error_message());
				var_dump('$response=',$response);
			} else {
				$status = wp_remote_retrieve_response_code($response);
				$body   = wp_remote_retrieve_body($response);
				$data   = json_decode($body, true);
				// error_log('Status: ' . $status);
				// error_log(print_r($data, true));
				// var_dump('<br />','Nº Modelos: ' . $data['count'], ' de TOTAL: '.$data['total'],'<br />');
				// var_dump('<br />Modelos: <pre>', $data,'</pre>');
				// var_dump('<br />Modelos: <pre>', $data['models'],'</pre>');
				//buscar la modelo que coincida con el username
				if (!empty($data['models'])) {
					foreach ($data['models'] as $model) {
						if($model['username'] == $username){
							// var_dump('Modelo encontrado: ' . $model['username']);
							//INI GUARDAR
							$datos=array();
							if (is_array($model['languages'])){
								$languages=implode(',',$model['languages']);
							} elseif (!empty($model['languages']) && is_string($model['languages'])){
								$languages=$model['languages'];
							} else {
								$languages='';
							}
							$datosSC=array(
								'id_stripcash'=>(int)$model['id'],
								'username'=>sanitize_text_field($model['username']),
								'gender'=>sanitize_text_field($model['gender']),
								'isNew'=>(int)$model['isNew'],
								'broadcastMobile'=>(int)$model['broadcastMobile'],
								'modelsCountry'=>sanitize_text_field($model['modelsCountry']),
								'languages'=>$languages,
								'tags'=>sanitize_text_field(implode(',',$model['tags'])),
							);
							//Recoger datos para la tabla 

							$username=$model['username'];

							$datosHTML = $adpnsy->get_scraping($username);
							$datos=array_merge($datosSC,$datosHTML);
							if (!empty($datos)) {
								$datos['username'] = $username;
							}
							// var_dump('<pre>',$datos, '</pre>');
							// //TODO//Guardar en la base de datos
							// $key=array('id_stripcash'=>$api['id']);
							$where=array('username'=>$username);
							$resultado = $adpnsy->erp_insert_update($tabla_models_scraping, $datos, $where);
							// var_dump('resultado: <pre>',$resultado, '</pre>');
							//FIN GUARDAR
							//Mostrar los $datos en formato JSON
							// echo json_encode($datos);
							$where=array('username'=>$username);
							$modelo=$adpnsy->erp_query($tabla_models_scraping, ['return'=>'row_array','where'=>$wpdb->prepare("username=%d",$username)]);
							// var_dump('modelo: <pre>',$modelo, '</pre>');
							if (!empty($modelo['username'])) {
								//Mostrar los datos de la tabla $tabla_models_scraping en formato JSON
								echo json_encode($modelo);
							} else {
								echo "Error: No se ha guardado el modelo en la tabla $tabla_models_scraping ";
							}
						}
					}
				}
			}
			// echo 'FIN';
			if (!isset($datos)) {
				echo "No se ha encontrado el modelo en la tabla $tabla_models_scraping";
			}
		}
	} else {
		echo 'No se ha enviado el username';
	}

	// $data = $adpnsy->get_array_stripcash_API($url);
	// var_dump($url);
	// var_dump($data);
	exit;
}
//TEST
if (isset($_REQUEST['action']) && $_REQUEST['action'] == 'test') {
	//Ejemplo de url local: http://localhost/livehdcams/wp-content/plugins/erp_livehdcams/inc/ajax.php?action=test
	require_once($_SERVER['DOCUMENT_ROOT'] . str_replace('/wp-content/plugins/erp_livehdcams/inc/ajax.php', '/wp-load.php', $_SERVER['SCRIPT_NAME']));
	include LIVEHDCAMS_PATH . "/inc/bd_list.php";
	$adpnsy = new adpnsy();

	//Bscar la configuración del slidebar
	// $slidebar = $adpnsy->erp_get_sidebar_config_by_tag_slug();
	// var_dump('<pre>',$slidebar,'</pre>');
	if ( wp_using_ext_object_cache() ) {
		echo "✅ Object Cache persistente activo (Redis/Memcached).";
	} else {
		echo "❌ No se está usando Object Cache persistente.";
	}

	exit;
}

// Nueva acción para obtener modelos con caché optimizado (accesible sin login)
if (isset($_REQUEST['action']) && $_REQUEST['action'] == 'get_models_cached') {
	require_once($_SERVER['DOCUMENT_ROOT'] . str_replace('/wp-content/plugins/erp_livehdcams/inc/ajax.php', '/wp-load.php', $_SERVER['SCRIPT_NAME']));
	handle_get_models_cached();
	exit;
}

	date_default_timezone_set('Europe/Madrid');
	if ( isset($_REQUEST) && get_current_user_id() ){

		#basicos
		require_once LIVEHDCAMS_PATH . "/inc/bd_list.php";
		require_once ADPNSY_PATH . "/admin_files.php";
		$files = new admin_panel_files();

		if(isset($_REQUEST['PETICION']) && isset($_REQUEST['unik']) && wp_verify_nonce($_REQUEST['unik'], 'unik')){
			$operacion = $_REQUEST['PETICION'];

			if($operacion == 0){
				//...
			}

			if($operacion == 1){
				//...
			}
		}

		// INI Manejo de operaciones AJAX para Sidebar
		if(isset($_REQUEST['sidebar'])){
			$operacion = $_REQUEST['sidebar'];
			// $adpnsy = new adpnsy();
			
			// Debug: mostrar operación detectada
			// error_log('AJAX DEBUG - Procesando operación sidebar: ' . $operacion);
			
			// Operación 6: Obtener tags disponibles
			if($operacion == 6){
				$gender = sanitize_text_field($_REQUEST['gender'] ?? 'girls');
				
				// Debug detallado
				// error_log('AJAX DEBUG - Operación 6: Iniciando carga de tags para género: ' . $gender);
				// error_log('AJAX DEBUG - Variable $tabla_tags: ' . (isset($tabla_tags) ? $tabla_tags : 'NO DEFINIDA'));
				
				try {
					// Debug: mostrar género solicitado
					// error_log('AJAX DEBUG - Género solicitado: ' . $gender);
					
					// Consultar tags de la tabla sp_tags
					global $wpdb;
					// error_log('AJAX DEBUG - Ejecutando consulta a tabla: ' . $tabla_tags);
					$tags = $this->erp_query($tabla_tags, [
						'return' => 'array',
						'where' => $wpdb->prepare("active = %d AND gender = %s", 1, $gender),
						'order' => 'name ASC'
					]);
					// error_log('AJAX DEBUG - Resultado consulta: ' . print_r($tags, true));
					
					$available_tags = [];
					if($tags) {
						foreach($tags as $tag) {
							$available_tags[] = [
								'id' => $tag['id'],
								'name' => $tag['name'],
								'slug' => $tag['slug'] ?? sanitize_title($tag['name'])
							];
						}
					}
					
					// error_log('AJAX DEBUG - Tags procesados: ' . print_r($available_tags, true));
					// error_log('AJAX DEBUG - Enviando respuesta con wp_send_json...');
					
					$this->send_json_success("Tags obtenidos con éxito", ['tags'=>$available_tags]);

					// Enviar respuesta directamente con WordPress
					// wp_send_json_success($available_tags);
					// error_log('AJAX DEBUG - Respuesta enviada correctamente');
				} catch (Exception $e) {
					error_log('AJAX DEBUG - Error capturado: ' . $e->getMessage());
					$this->send_json_error("Error al obtener tags: " . $e->getMessage());
				}
			}
			
			// Operación 7: Obtener configuración del sidebar
			if($operacion == 7){
				$gender = sanitize_text_field($_REQUEST['gender'] ?? 'girls');
				
				try {
					// Obtener sidebar para el género
					$sidebar = $this->erp_query($tabla_sidebars, [
						'return' => 'row_array',
						'where' => $wpdb->prepare("gender = %s AND active = %d", $gender, 1)
					]);
					error_log('AJAX DEBUG - Obtener sidevar ' . $gender . ' de ' . $tabla_sidebars . '; last_error: "' . $wpdb->last_error . '"; last_query: "' . $wpdb->last_query .'"; $sidebar: ' . print_r($sidebar, true));
					
					if(!$sidebar) {
						$this->send_json_success([
							'categories' => [],
							'tags' => []
						]);
						return;
					}
					
					// Obtener tags del sidebar
					$sidebar_tags = $this->erp_query($tabla_sidebar_tags, [
						'return' => 'array',
						'where' => $wpdb->prepare("id_sidebar = %d", $sidebar['id']),
						'order' => 'order_index ASC'
					]);
					error_log('AJAX DEBUG - Obtener tags de sidevar ' . $gender . ' de ' . $tabla_sidebar_tags . '; last_error: "' . $wpdb->last_error . '"; last_query: "' . $wpdb->last_query .'"; $sidebar_tags: ' . print_r($sidebar_tags, true));
					
					$config = [
						'categories' => [],
						// 'tags' => []
					];
					
					// Array para recopilar todos los tags sin categoría
					$uncategorized_tags = [];
					
					if($sidebar_tags) {
						foreach($sidebar_tags as $sidebar_tag) {
							// Obtener información del tag
							$tag_info = $this->erp_query($tabla_tags, [
								'return' => 'row_array',
								'where' => $wpdb->prepare("id = %d", $sidebar_tag['id_tag']),
								'order' => 'order_index DESC'
							]);
							error_log('AJAX DEBUG - Obtener información del tag id:' . $sidebar_tag['id_tag'] . ' de ' . $tabla_tags . '; last_error: "' . $wpdb->last_error . '"; last_query: "' . $wpdb->last_query .'"; tag_info: ' . print_r($tag_info, true));
					
							if($tag_info) {
								$tag_data = [
									'id' => $tag_info['id'],
									'name' => $tag_info['name'],
									'anchor_text' => $sidebar_tag['anchor_text'] ?: $tag_info['name'],
									'category' => $sidebar_tag['category']
								];
								
								if($sidebar_tag['category'] && $sidebar_tag['category'] !== '') {
									// Buscar o crear categoría con nombre
									$category_found = false;
									foreach($config['categories'] as &$category) {
										if($category['title'] === $sidebar_tag['category']) {
											if(!isset($category['tags'])) $category['tags'] = [];
											$category['tags'][] = $tag_data;
											$category_found = true;
											break;
										}
									}
									
									if(!$category_found) {
										$config['categories'][] = [
											'id' => sanitize_title($sidebar_tag['category']),
											'title' => $sidebar_tag['category'],
											'tags' => [$tag_data]
										];
									}
								} else {
									// Tag sin categoría - agregar al array de tags sin categoría
									$uncategorized_tags[] = $tag_data;
								}
							}
						}
						
						// Si hay tags sin categoría, crear una sola categoría sin título al principio
					if(!empty($uncategorized_tags)) {
						array_unshift($config['categories'], [
							'id' => '',
							'title' => '',
							'tags' => $uncategorized_tags
						]);
					}
				}
					
					error_log('AJAX DEBUG - Configuración de sidevar ' . print_r($config, true));
					
					$this->send_json_success("Configuración obtenida con éxito", ['data'=>$config]);
				} catch (Exception $e) {
					$this->send_json_error("Error al obtener configuración: " . $e->getMessage());
				}
			}
			
			// Operación 8: Guardar configuración del sidebar
			if($operacion == 8){
				// error_log('AJAX DEBUG - Operación 8: Iniciando guardado de sidebar');
				$gender = sanitize_text_field($_REQUEST['gender'] ?? 'girls');
				// $config = $_REQUEST['config'] ?? [];
				// $config = json_decode(stripslashes($_REQUEST['config']), true);
				$rawConfig = stripslashes($_REQUEST['config']); // quita slashes si WP los añade
    			$config = json_decode($rawConfig, true);

				if (json_last_error() === JSON_ERROR_NONE) {
					// ✅ Ahora $config es un array asociativo usable
					// Ejemplo:
					// $config['categories'][0]['id']
					// $config['tags'][0]['id']
				} else {
					error_log("Error al decodificar JSON: " . json_last_error_msg());
					$config = [];
				}
				// error_log('AJAX DEBUG - Género: ' . $gender);
				// error_log('AJAX DEBUG - Config recibida: ' . print_r($config, true));
				// error_log("RAW config: " . $_REQUEST['config']);
				// error_log('AJAX DEBUG - $_REQUEST: ' . print_r($_REQUEST, true));
				// exit;
				try {
					// Obtener o crear sidebar (solo activos)
					$sidebar = $this->erp_query($tabla_sidebars, [
						'return' => 'row_array',
						'where' => $wpdb->prepare("gender = %s AND active = %d", $gender, 1)
					]);
					// error_log('AJAX DEBUG - Obtener sidevar de ' . $tabla_sidebars . '; last_error: "' . $wpdb->last_error . '"; last_query: "' . $wpdb->last_query .'"; $sidebar: ' . print_r($sidebar, true));
					if(!$sidebar) {
						// Crear nuevo sidebar
						$sidebar_data = [
							'gender' => $gender,
							'title' => ucfirst($gender),
							'active' => 1
						];
						$result = $this->erp_insert_update($tabla_sidebars, $sidebar_data);
						if($result['success']) {
							$sidebar_id = $result['id'];
						} else {
							error_log('Error creando sidebar: ' . $result['error']);
							$this->send_json_error('Error creando sidebar: ' . $result['error']);
						}
						// error_log('AJAX DEBUG - $sidebar_data: ' . print_r($sidebar_data, true));
					} else {
						$sidebar_id = $sidebar['id'];
					}
					// error_log('AJAX DEBUG - $sidebar_id: ' . print_r($sidebar_id, true));
					// Limpiar tags existentes del sidebar
					$wpdb->delete($tabla_sidebar_tags, ['id_sidebar' => $sidebar_id]);
					// error_log("AJAX DEBUG - delete($tabla_sidebar_tags, ['id_sidebar' => $sidebar_id]); ; last_error: '" . $wpdb->last_error . "'; last_query: '" . $wpdb->last_query ."';");
					
					$order_index = 0;
					
					// Guardar tags de categorías
					if(isset($config['categories']) && is_array($config['categories'])) {
						foreach($config['categories'] as $category) {
							if(isset($category['tags']) && is_array($category['tags'])) {
								foreach($category['tags'] as $tag) {
									$sidebar_tag_data = [
										'id_sidebar' => $sidebar_id,
										'id_tag' => intval($tag['id']),
										'anchor_text' => sanitize_text_field($tag['anchor_text'] ?? $tag['name']),
										'category' => empty($category['title']) ? null : sanitize_text_field($category['title']),
										'order_index' => $order_index++
									];
									$wpdb->insert($tabla_sidebar_tags, $sidebar_tag_data);
									// error_log("AJAX DEBUG - insert($tabla_sidebar_tags, " . print_r($sidebar_tag_data, true) . "); ; last_error: '" . $wpdb->last_error . "'; last_query: '" . $wpdb->last_query ."';");
								}
							}
						}
					}
					
					// Guardar tags sin categoría
					if(isset($config['tags']) && is_array($config['tags'])) {
						foreach($config['tags'] as $tag) {
							$sidebar_tag_data = [
								'id_sidebar' => $sidebar_id,
								'id_tag' => intval($tag['id']),
								'anchor_text' => sanitize_text_field($tag['anchor_text'] ?? $tag['name']),
								'category' => null,
								'order_index' => $order_index++
							];
							$wpdb->insert($tabla_sidebar_tags, $sidebar_tag_data);
							// error_log("AJAX DEBUG - insert($tabla_sidebar_tags, " . print_r($sidebar_tag_data, true) . "); ; last_error: '" . $wpdb->last_error . "'; last_query: '" . $wpdb->last_query ."';");
						}
					}
					
					// error_log('AJAX DEBUG - Configuración guardada exitosamente');
					$this->send_json_success("Configuración guardada correctamente");
				} catch (Exception $e) {
					error_log('AJAX DEBUG - Error en operación 8: ' . $e->getMessage());
					$this->send_json_error("Error al guardar configuración: " . $e->getMessage());
				}
			}
		}
		// FIN Manejo de operaciones AJAX para Sidebar

// error_log('AJAX DEBUG - $_REQUEST: ' . print_r($_REQUEST, true));
		// INI Manejo de operaciones AJAX para Configuración General
		if(isset($_REQUEST['site_config'])){
			$operacion = $_REQUEST['site_config'];
			// $adpnsy = new adpnsy();
			//Guardar configuración del sitio
			if ($operacion == 6) {
				$items = json_decode( stripslashes($_REQUEST['items'] ?? '[]'), true );
				// global $wpdb;
				// $table = $wpdb->prefix . 'sp_site_config';

				error_log('AJAX DEBUG - $items: ' . print_r($items, true));

				foreach ($items as $it) {
					if ($it['config_value']!='') {
						// $wpdb->query( $wpdb->prepare(
						// 	"INSERT INTO {$table} (config_key, config_value, config_type, description)
						// 	VALUES (%s, %s, %s, %s)
						// 	ON DUPLICATE KEY UPDATE
						// 	config_value = VALUES(config_value),
						// 	config_type  = VALUES(config_type),
						// 	description  = VALUES(description)",
						// 	$it['config_key'], $it['config_value'], $it['config_type'], $it['description']
						// ));
						
						$datos=array(
							'config_key'=>$it['config_key'],
							'config_value'=>$it['config_value'],
							'config_type'=>$it['config_type'],
							'description'=>$it['description'],
						);
						$where=array('config_key'=>$it['config_key']);
						// Usar wpdb directamente en lugar de $this->erp_insert_update
						$wpdb->replace($tabla_site_config, $datos);
						if ($wpdb->last_error) {
							error_log('AJAX DEBUG - Error en operación 9: ' . $wpdb->last_error);
							wp_send_json_error("Error al guardar configuración: " . $wpdb->last_error);
						}
						error_log('AJAX DEBUG - it: ' . print_r($it, true));
					}
				}
				// responde usando tu helper habitual:
				wp_send_json_success('Configuración guardada');
			}

			
			//Recoger configuración de afiliado
			if ($operacion == 7) {
				try {
					$affiliate_config_bd = $this->erp_query($tabla_affiliate_config,['return' => 'row_array']);
					// var_dump($affiliate_config_bd);exit;
					$this->send_json_success("Configuración de afiliado", ['config' => $affiliate_config_bd]);
				} catch (Exception $e) {
					error_log('AJAX DEBUG - Error en operación 8: ' . $e->getMessage());
					$this->send_json_error("Error al guardar configuración: " . $e->getMessage());
				}
			}
			//Guardar configuración de afiliado
			if ($operacion == 8) {
				try {
					error_log('AJAX DEBUG - Operación 8: Guardando configuración de afiliado');
					error_log('AJAX DEBUG - Datos recibidos: ' . print_r($_REQUEST, true));
					
					// Obtener configuración actual
					$affiliate_config_bd = $this->erp_query($tabla_affiliate_config,['return' => 'row_array']);
					
					// Preparar datos para actualizar/insertar
					$data_to_save = [];
					
					// Iterar sobre los datos recibidos (excluyendo parámetros del sistema)
					foreach ($_REQUEST as $key => $value) {
						// Excluir parámetros del sistema de WordPress, AJAX y SendAjax
						if (!in_array($key, ['action', 'operacion', 'unik', '_wpnonce', 'site_config'])) {
							$data_to_save[$key] = sanitize_text_field($value);
							error_log("AJAX DEBUG - Campo a guardar: $key = $value");
						}
					}
					
					if (empty($data_to_save)) {
						$this->send_json_error("No hay datos para guardar");
						return;
					}
					
					// Si ya existe configuración, actualizar; si no, insertar
					if (!empty($affiliate_config_bd)) {
						// Actualizar registro existente
						$result = $wpdb->update(
							$tabla_affiliate_config,
							$data_to_save,
							['id' => $affiliate_config_bd['id']]
						);
						error_log('AJAX DEBUG - Resultado update: ' . print_r($result, true));
					} else {
						// Insertar nuevo registro
						$result = $wpdb->insert(
							$tabla_affiliate_config,
							$data_to_save
						);
						error_log('AJAX DEBUG - Resultado insert: ' . print_r($result, true));
					}
					
					if ($wpdb->last_error) {
						error_log('AJAX DEBUG - Error en BD: ' . $wpdb->last_error);
						$this->send_json_error("Error en base de datos: " . $wpdb->last_error);
					} else {
						$affiliate_config_bd = $this->erp_query($tabla_affiliate_config,['return' => 'row_array']);
						// var_dump($affiliate_config_bd);
						$affiliate_row_show = [//'userId','memberId',
						'base_domain','button_1_text','button_1_url_template','button_2_text','button_2_url_template','button_3_text','button_3_url_template','button_3_text','button_3_url_template','tracking_params','link_attributes','button_1_color','button_2_color','button_3_color ' ];
						$affiliate_config_text = '';
						foreach ($affiliate_config_bd as $key => $val) {
							if (in_array($key,$affiliate_row_show) && !empty($val)) {
								$affiliate_config_text .= $key . ' => ' . $val . '<br>';
							}
						}
						error_log('AJAX DEBUG - Configuración guardada exitosamente');
						$this->send_json_success("Configuración de afiliado guardada correctamente", [
							'saved_fields' => count($data_to_save),
							'data' => $data_to_save,
							'affiliate_config_text' => $affiliate_config_text,
						]);
					}
				} catch (Exception $e) {
					error_log('AJAX DEBUG - Error en operación 8: ' . $e->getMessage());
					$this->send_json_error("Error al guardar configuración: " . $e->getMessage());
				}
			}
		}
	}

	if(!get_current_user_id()) wp_send_json_error("Acceso denegado.");
	wp_send_json_error("Recurso no encontrado.");

/**
 * Maneja la obtención de modelos con caché optimizado
 * Accesible desde frontend sin autenticación
 */
function handle_get_models_cached() {
	global $wpdb;
	include LIVEHDCAMS_PATH . "/inc/bd_list.php";
	$adpnsy = new adpnsy();

	// Obtener parámetros de configuración
	$config = get_api_config();
	if (!$config) {
		wp_send_json_error("Error de configuración de API");
		return;
	}

	// Parámetros de entrada
	$models_seen = isset($_REQUEST['modelsSeen']) ? (array) $_REQUEST['modelsSeen'] : [];
	$limit_block = isset($_REQUEST['limitBlock']) ? intval($_REQUEST['limitBlock']) : 36;
	$page = isset($_REQUEST['page']) ? max(1, intval($_REQUEST['page'])) : 1;
	
	// Parámetros de consulta para la API
	$api_params = [];
	$allowed_params = ['tag', 'gender', 'age', 'country', 'language', 'sort'];
	foreach ($allowed_params as $param) {
		if (isset($_REQUEST[$param]) && !empty($_REQUEST[$param])) {
			$api_params[$param] = sanitize_text_field($_REQUEST[$param]);
		}
	}

	// Generar clave de caché única
	$cache_key = generate_cache_key($api_params, $models_seen, $limit_block, $page);
	
	// Intentar obtener desde caché
	$cached_data = get_cached_models($cache_key, $config['cache_ttl']);
	if ($cached_data !== false) {
		wp_send_json_success($cached_data);
		return;
	}

	// Si no hay caché, consultar API
	$api_data = fetch_models_from_api($config, $api_params);
	if (!$api_data) {
		wp_send_json_error("Error al obtener datos de la API");
		return;
	}

	// Procesar y filtrar modelos
	$processed_models = process_and_filter_models($api_data, $models_seen, $limit_block, $page);
	
	// Guardar en caché
	save_models_cache($cache_key, $processed_models, $config['cache_ttl']);

	wp_send_json_success($processed_models);
}

/**
 * Obtiene la configuración de la API desde wp_sp_site_config
 */
function get_api_config() {
	global $wpdb;
	// include_once 'bd_list.php';
	include LIVEHDCAMS_PATH . "/inc/bd_list.php";
	
	$config_keys = ['config_api_key', 'config_api_userid', 'api_domain', 'models_cache_ttl'];
	$config = [];
	
	foreach ($config_keys as $key) {
		$value = $wpdb->get_var($wpdb->prepare(
			"SELECT config_value FROM {$tabla_site_config} WHERE config_key = %s",
			$key
		));
		// $value = $this->erp_query($tabla_site_config, ['rows'=>'config_value', 'where'=>$wpdb->prepare("config_key = %s",$key), 'return'=>'var']);
		error_log("AJAX DEBUG - last_error: ".$wpdb->last_error);
		error_log("AJAX DEBUG - last_query: ".$wpdb->last_query);
		if ($value === null) {
			error_log("AJAX DEBUG - Configuración faltante: {$key}");
			return false;
		}
		
		$config[$key] = $value;
	}
	
	// Valores por defecto si no están configurados
	$config['cache_ttl'] = intval($config['models_cache_ttl']) ?: 300; // 5 minutos por defecto
	$config['api_domain'] = $config['api_domain'] ?: 'go.rmhfrtnd.com';
	
	return $config;
}

/**
 * Genera una clave de caché determinística
 */
function generate_cache_key($api_params, $models_seen, $limit_block, $page) {
	// Normalizar parámetros para generar clave consistente
	ksort($api_params);
	sort($models_seen);
	
	$key_data = [
		'params' => $api_params,
		'seen' => $models_seen,
		'limit' => $limit_block,
		'page' => $page
	];
	
	return 'models_' . md5(json_encode($key_data));
}

/**
 * Obtiene modelos desde caché (múltiples niveles)
 */
function get_cached_models($cache_key, $cache_ttl) {
	global $wpdb;
	global $tabla_models_app;
	
	// Asegurar que la tabla esté definida
	if (empty($tabla_models_app)) {
		$tabla_models_app = $wpdb->prefix . "ap_models";
	}
	
	// Nivel 1: WordPress Object Cache (más rápido)
	$cached = wp_cache_get($cache_key, 'livehdcams_models');
	if ($cached !== false) {
		error_log("AJAX DEBUG - Cache hit (object cache): {$cache_key}");
		return $cached;
	}

	// Nivel 2: Transients (persistente entre requests)
	$cached = get_transient('lhc_' . $cache_key);
	if ($cached !== false) {
		error_log("AJAX DEBUG - Cache hit (transient): {$cache_key}");
		// Guardar también en object cache para próximas consultas
		wp_cache_set($cache_key, $cached, 'livehdcams_models', $cache_ttl);
		return $cached;
	}

	// Nivel 3: Tabla personalizada wp_ap_models (más persistente)
	$cached_row = $wpdb->get_row($wpdb->prepare(
		"SELECT json, create_adpn FROM {$tabla_models_app} 
		 WHERE cache_key = %s AND create_adpn > %s",
		$cache_key,
		date('Y-m-d H:i:s', time() - $cache_ttl)
	));

	if ($cached_row) {
		$cached_data = json_decode($cached_row->json, true);
		if ($cached_data) {
			error_log("AJAX DEBUG - Cache hit (database): {$cache_key}");
			// Guardar en niveles superiores
			set_transient('lhc_' . $cache_key, $cached_data, $cache_ttl);
			wp_cache_set($cache_key, $cached_data, 'livehdcams_models', $cache_ttl);
			return $cached_data;
		}
	}

	return false;
}

/**
 * Obtiene modelos desde la API usando el proxy optimizado
 */
function fetch_models_from_api($config, $api_params) {
	// Construir URL de la API
	$api_url = "https://{$config['api_domain']}/app/models-ext/models";
	
	// Parámetros base
	$query_params = [
		'userId' => $config['config_api_userid'],
		'fields' => 'tags,languages,country,age,interested,body_type'
	];
	
	// Agregar parámetros de filtro
	$query_params = array_merge($query_params, $api_params);
	
	// Usar el proxy optimizado si está disponible
	if (is_proxy_available()) {
		return fetch_via_proxy($query_params);
	}
	
	// Fallback: consulta directa a la API
	return fetch_direct_api($api_url, $query_params);
}

/**
 * Verifica si el proxy está disponible
 */
function is_proxy_available() {
	$proxy_url = home_url('/wp-json/myproxy/v1/stripcash');
	$response = wp_remote_head($proxy_url, ['timeout' => 2]);
	return !is_wp_error($response) && wp_remote_retrieve_response_code($response) !== 404;
}

/**
 * Obtiene datos via proxy (más eficiente)
 */
function fetch_via_proxy($query_params) {
	$proxy_url = home_url('/wp-json/myproxy/v1/stripcash');
	
	$args = [
		'timeout' => 30,
		'headers' => ['Accept' => 'application/json'],
		'body' => [
			'path' => 'models-ext/models',
			'query' => http_build_query($query_params)
		]
	];

	$response = wp_remote_post($proxy_url, $args);
	
	if (is_wp_error($response)) {
		error_log("AJAX DEBUG - Error en proxy: " . $response->get_error_message());
		return false;
	}

	$body = wp_remote_retrieve_body($response);
	$data = json_decode($body, true);
	
	if (!$data || !isset($data['models'])) {
		error_log("AJAX DEBUG - Respuesta inválida del proxy");
		return false;
	}

	return $data;
}

/**
 * Consulta directa a la API (fallback)
 */
function fetch_direct_api($api_url, $query_params) {
	$full_url = add_query_arg($query_params, $api_url);
	
	$args = [
		'timeout' => 30,
		'headers' => ['Accept' => 'application/json']
	];

	$response = wp_remote_get($full_url, $args);
	
	if (is_wp_error($response)) {
		error_log("AJAX DEBUG - Error en API directa: " . $response->get_error_message());
		return false;
	}

	$body = wp_remote_retrieve_body($response);
	$data = json_decode($body, true);
	
	if (!$data || !isset($data['models'])) {
		error_log("AJAX DEBUG - Respuesta inválida de API directa");
		return false;
	}

	return $data;
}

/**
 * Procesa y filtra los modelos obtenidos
 */
function process_and_filter_models($api_data, $models_seen, $limit_block, $page) {
	if (!isset($api_data['models']) || !is_array($api_data['models'])) {
		return ['models' => [], 'total' => 0, 'page' => $page, 'has_more' => false];
	}

	$all_models = $api_data['models'];
	
	// Filtrar modelos ya vistas
	if (!empty($models_seen)) {
		$all_models = array_filter($all_models, function($model) use ($models_seen) {
			return !in_array($model['username'], $models_seen);
		});
	}

	// Calcular paginación
	$total_models = count($all_models);
	$offset = ($page - 1) * $limit_block;
	$models_page = array_slice($all_models, $offset, $limit_block);
	
	// Reindexar array
	$models_page = array_values($models_page);
	
	$has_more = ($offset + $limit_block) < $total_models;

	return [
		'models' => $models_page,
		'total' => $total_models,
		'page' => $page,
		'limit' => $limit_block,
		'has_more' => $has_more,
		'filtered_count' => count($models_seen)
	];
}

/**
 * Guarda los modelos en caché (múltiples niveles)
 */
function save_models_cache($cache_key, $data, $cache_ttl) {
	global $wpdb;
	global $tabla_models_app;
	
	// Asegurar que la tabla esté definida
	if (empty($tabla_models_app)) {
		$tabla_models_app = $wpdb->prefix . "ap_models";
	}
	
	$json_data = json_encode($data);
	$cache_key_hash = hash('sha256', $cache_key);
	
	// Nivel 1: WordPress Object Cache
	wp_cache_set($cache_key, $data, 'livehdcams_models', $cache_ttl);
	
	// Nivel 2: Transients
	set_transient('lhc_' . $cache_key, $data, $cache_ttl);
	
	// Nivel 3: Tabla personalizada (más persistente)
	$wpdb->query($wpdb->prepare(
		"INSERT INTO {$tabla_models_app} 
		 (cache_key, cache_key_hash, json, url, slug, create_adpn, update_adpn) 
		 VALUES (%s, %s, %s, %s, %s, NOW(), NOW())
		 ON DUPLICATE KEY UPDATE 
		 json = VALUES(json), 
		 update_adpn = NOW()",
		$cache_key,
		$cache_key_hash,
		$json_data,
		$_SERVER['REQUEST_URI'] ?? '',
		'models_api_cache'
	));

	if ($wpdb->last_error) {
		error_log("AJAX DEBUG - Error guardando caché en BD: " . $wpdb->last_error);
	}
}