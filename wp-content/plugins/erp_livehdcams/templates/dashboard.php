<?php
// include  ERP_ANONIMARTE_PATH . "/inc/bd_list.php";
// $id_usuario = get_current_user_id();
// if($this->validar_rol("administrator"))  {
// 	$sql_where_entidad='';
// } else {
// 	$id_entidad = $wpdb->get_var("SELECT id_entidad FROM {$tabla_usuarios} WHERE id = {$id_usuario}");
// 	// var_dump($wpdb->last_error); var_dump($wpdb->last_query);
// 	$sql_where_entidad=" AND id_entidad = {$id_entidad}";
// }
// $num_usuarios_dados_de_alta = $wpdb->get_var("SELECT count(id) FROM {$tabla_usuarios} WHERE estado NOT LIKE '%inactivo%' {$sql_where_entidad}");

// $anio = date('Y');
// $num_usuarios_dados_de_alta_este_anio = $wpdb->get_var("SELECT count(id) FROM {$tabla_usuarios} WHERE estado NOT LIKE '%inactivo%' AND create_adpn LIKE '%{$anio}%' {$sql_where_entidad}");

// $fecha_hoy = date('Y-m-d'); 

// // $usuarios_proxima_renovacion = $wpdb->get_results("SELECT u.*
// // FROM {$tabla_usuarios} AS u, {$tabla_entidades} AS e
// // WHERE e.id=u.id_entidad 
// // AND e.fin BETWEEN '{$fecha_hoy}' AND DATE_ADD('{$fecha_hoy}', INTERVAL 30 DAY)
// // ", ARRAY_A);
// // var_dump('<pre>', $wpdb->last_query , $usuarios_proxima_renovacion ,'</pre>');

// $usuarios_inactivos = $wpdb->get_results("SELECT * FROM {$tabla_usuarios} WHERE estado != 1 {$sql_where_entidad}", ARRAY_A);
// // var_dump($wpdb->last_error); var_dump($wpdb->last_query);

// $num_empresas_dadas_de_alta = $wpdb->get_var("SELECT count(id) FROM {$tabla_empresas} WHERE 1=1 {$sql_where_entidad}");
// $num_empresas_dadas_de_alta_este_anio = $wpdb->get_var("SELECT count(id) FROM {$tabla_empresas} WHERE create_adpn LIKE '%{$anio}%' {$sql_where_entidad}");

// //Número de entidades activas
// $num_entidades_activas = $wpdb->get_var("SELECT count(id) FROM {$tabla_entidades} WHERE inicio <= '{$fecha_hoy}' AND fin >= '{$fecha_hoy}'");

// //Licencias a punto de caducar
// $caduca_licencia = $wpdb->get_results("SELECT fin, nombre FROM {$tabla_entidades} WHERE fin BETWEEN '{$fecha_hoy}' AND DATE_ADD('{$fecha_hoy}', INTERVAL 30 DAY) ".str_replace('id_entidad','id',$sql_where_entidad)."", ARRAY_A);
// // unset($_SESSION['alerta_licencia']);
// if(!$this->validar_rol("administrator") && !isset($_SESSION['alerta_licencia']))  {
// 	//Si no es administrador y su entidad esta a punto de caducar le mostramos una alerta, solo una vez por sesión
// 	$mensaje_alerta = '';
// 	foreach($caduca_licencia as $licencia){
// 		$mensaje_alerta .= "La licencia para '". $licencia["nombre"] . "' caduca el " . $licencia["fin"] . " por favor renuevela antes de que caduque.\n ";	
// 	}
// 	echo '<div class="row"><div class="col s12 l6"><div class="card margin_top_bottom recent-buyers-card animate fadeUp">';
// 	echo '<p style="color:red;"><span class="material-icons" style="vertical-align: top;">warning</span> <span style="vertical-align: top;">'.$mensaje_alerta.'</span></p>';
// 	echo '</div></div></div>';
// 	// var_dump($wpdb->last_error, $wpdb->last_query);
// 	// var_dump($mensaje_alerta);
// 	// echo '<script> $(document).ready(function(){ alert("'.$mensaje_alerta.'"); }); </script>';
// 	$_SESSION['alerta_licencia'] = true;
// }
// if(!$this->validar_rol("user"))  {

// }

// $empresasBD = $wpdb->get_results("SELECT id, nombre FROM {$tabla_empresas} WHERE 1=1 {$sql_where_entidad}", ARRAY_A);
// $empresas_opt=array();
// foreach ($empresasBD as $k => $v) {
// 	$empresas_opt[$v["id"]]=$v["nombre"];
// }
// //Comprobar permisos
// if($this->validar_rol("administrator"))  {
// 	//Administrador puede ver todo
	
// } elseif($this->validar_rol("subadministrator"))  {
// 	//Subadministrador solo puede ver las cosas de su entidad

// } else {
// 	//Usuario normal solo puede ver las cosas de su entidad y si tiene capacidades solo las que esten habilitadas
// 	$user_id = get_current_user_id();
// 	$capacidades_usuario = $wpbd->get_var("SELECT capacidades FROM {$tabla_usuarios} WHERE id = $user_id");
// 	if (!empty($user_capacidades)) {
// 		//Definir capacidades
// 		$capacidades_usuario = json_decode($capacidades_usuario, true);
// 		$empresas_opt_u=array();
// 		foreach ($capacidades_usuario as $k => $v) {
// 				$empresas_opt_u[$k]=$empresas_opt[$k];
// 		}
// 		$empresas_opt=$empresas_opt_u;
// 	} else {
// 		//Cuando no se definen capacidades tiene las mismas que el subadministrador
		
// 	}
// }
// //Datos totales de riesgos y avanzes por empresa (media wp_riesgos.riesgo_residual, numero de riesgos, wp_avances.porcentaje_registrado)
// // $riesgos_por_empresa = $wpdb->get_results("SELECT wp_riesgos.id_empresa, AVG(wp_riesgos.riesgo_residual) as media_riesgo, COUNT(wp_riesgos.id) as num_riesgos FROM wp_riesgos GROUP BY wp_riesgos.id_empresa");
// // $avances_por_empresa = $wpdb->get_results("SELECT wp_avances.id_empresa, AVG(wp_avances.porcentaje_registrado) as media_avance, COUNT(wp_avances.id) as num_avances FROM wp_avances GROUP BY wp_avances.id_empresa");

// if(!$this->validar_rol("administrator")) {
// 	//Calcular Totales por empresa de: Cantidad de riesgos, nivel de criticidad, porcentaje de completitud
//     $opt_riesgo_residual = array(
//         "0"=> "Muy Bajo",
//         "1"=> "Bajo",
//         "2"=> "Medio",
//         "3"=> "Alto",
//         "4"=> "Muy Alto"
//     );
// 	foreach ($empresas_opt as $id_empresa => $empresa) {
// 		// $riesgos_e[$id_empresa] = $wpdb->get_results($wpdb->prepare("SELECT wp_riesgos.id_empresa, AVG(wp_riesgos.riesgo_residual) as media_riesgo, COUNT(wp_riesgos.id) as num_riesgos FROM wp_riesgos WHERE id_empresa=%d GROUP BY wp_riesgos.id_empresa", $id_empresa));
// 		// $misiones_e[$id_empresa] = $wpdb->get_results($wpdb->prepare("SELECT m.*, COALESCE(a.porcentaje_completado, 0) as porcentaje_completado, COALESCE(a.excluido, 0) as excluido FROM {$tabla_riesgos_misiones} m LEFT JOIN {$tabla_avance} a ON m.id = a.id_mision WHERE a.id_empresa = %d ORDER BY m.id_subcategoria DESC, a.porcentaje_completado ASC", $id_empresa));
// 		$riesgos_e = $wpdb->get_row($wpdb->prepare("SELECT wp_riesgos.id_empresa, AVG(wp_riesgos.riesgo_residual) as media_riesgo, COUNT(wp_riesgos.id) as num_riesgos FROM wp_riesgos WHERE id_empresa=%d GROUP BY wp_riesgos.id_empresa", $id_empresa), ARRAY_A);
// 		// var_dump('<pre>',$wpdb->last_error, $wpdb->last_query, $riesgos_e,'</pre>');
// 		$misiones_e = $wpdb->get_row($wpdb->prepare("SELECT ROUND(AVG(COALESCE(a.porcentaje_completado, 0))) as media_completado FROM {$tabla_riesgos_misiones} m LEFT JOIN {$tabla_avance} a ON m.id = a.id_mision AND a.id_empresa = %d AND a.excluido!=1 ", $id_empresa), ARRAY_A);
// 		// var_dump('<pre>',$wpdb->last_error, $wpdb->last_query, $riesgos_e,'</pre>');

// 		$num_riesgos=$riesgos_e["num_riesgos"];
// 		if (empty($num_riesgos)) { $num_riesgos=0; }
// 		if (isset($opt_riesgo_residual[$riesgos_e["media_riesgo"]])) {
// 			$media_riesgo=$opt_riesgo_residual[$riesgos_e["media_riesgo"]];
// 		} else {
// 			$media_riesgo=$riesgos_e["media_riesgo"];
// 		}
// 		if (empty($media_riesgo)) { $media_riesgo='-'; }
// 		$media_completado=$misiones_e["media_completado"];
// 		if (empty($media_completado)) { $media_completado=0; }

#Validar rol y carcar el dashboard correspondinte
// if($this->validar_rol("administrator")) {
// 	include LIVEHDCAMS_PATH . "/templates/admin/dashboard.php";
// } elseif($this->validar_rol("subadministrator")) {
// 	include LIVEHDCAMS_PATH . "/templates/entidad/dashboard.php";
// } elseif($this->validar_rol("user")) {
// 	include LIVEHDCAMS_PATH . "/templates/user/dashboard.php";
// } else {
// 	echo "No tienes permisos para acceder a este recurso";
// }