<?php
//Incluir el registro de tablas y rutas
include LIVEHDCAMS_PATH . "/inc/bd_list.php";

// Función auxiliar para obtener configuración API sin necesidad de $this
function get_api_config_static($key = false) {
    global $wpdb;
    include LIVEHDCAMS_PATH . "/inc/bd_list.php";
    
    $config_db = $wpdb->get_results(
        "SELECT config_value, config_key FROM {$tabla_site_config} 
         WHERE config_key IN ('api_domain', 'config_api_key', 'config_api_userid', 'models_cache_ttl')",
        ARRAY_A
    );
    
    $config = [];
    if (!empty($config_db)) {
        foreach ($config_db as $item) {
            $config[$item['config_key']] = $item['config_value'];
        }
    }
    
    // Valores por defecto
    if (empty($config['api_domain'])) {
        $config['api_domain'] = 'go.stripcash.com';
    }
    if (empty($config['config_api_key'])) {
        $config['config_api_key'] = 'dd90483239769bef440f';
    }
    if (empty($config['config_api_userid'])) {
        $config['config_api_userid'] = '2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b';
    }
    if (empty($config['models_cache_ttl'])) {
        $config['models_cache_ttl'] = 300;
    }
    
    // Si se especifica una clave específica, devolver solo esa clave
    if (!empty($key)) {
        return isset($config[$key]) ? $config[$key] : false;
    }
    
    return $config;
}

// var_dump('INI operacion',$operacion);
if ($operacion == 5) {
    // var_dump('operacion',$operacion);
    // var_dump('tabla_affiliate_config',$tabla_affiliate_config);
    // $this->send_json_success("operacion", $operacion);

    //Conseguir configuración de enlaces de asociado
    $affiliate_config=$this->erp_query($tabla_affiliate_config, ['return'=>'row_array','limit'=>1]);
    // var_dump('affiliate_config',$affiliate_config);
    $this->send_json_success("Configuración de afiliado", $affiliate_config);
}

//Consultar los tags de una modelo
if ($operacion == 6) {
    // var_dump('operacion',$operacion);
    // var_dump('$_REQUEST',$_REQUEST);
    // $elemento = json_decode(stripcslashes($_REQUEST['sendData']), true);
    // $id_stripchat=$elemento['id_stripchat'];
    $id_stripchat=isset($_REQUEST['id_stripchat']) ? sanitize_text_field($_REQUEST['id_stripchat']) : '';
    $username=sanitize_text_field($_REQUEST['username']);
    // var_dump('$elemento',$elemento);
    // var_dump('$id_stripchat',$id_stripchat);
    //Consultar los tags de la modelo
    $tagsRows=$this->erp_query($tabla_models_tags, ['return'=>'array','where'=>$wpdb->prepare("active=1 AND id_model = %d",$id_stripchat), 'rows'=>'slug']);
    //$tags=array_column($tags, 'slug');
    $tags=array();
    foreach($tagsRows as $tagRow){
        $tags[$tagRow['slug']]=$tagRow['slug'];
    }
    //TODO//Tecesitamos Recojer los que ya tiene y poner active=0 en los tags que ya tiene la APP y no quiere que salgan
    //Consultar los tags de app/models-ext/models con &fields=tags 
    $tagsSc=$this->erp_query($tabla_models_scraping, ['return'=>'var','where'=>$wpdb->prepare("username = %s",$username), 'rows'=>'tags']);
    $tagsScArray=array_filter(array_map('trim', explode(',', $tagsSc)));
    //Consultar los tags de la modelo con active=0
    $tagsRowsInactive=$this->erp_query($tabla_models_tags, ['return'=>'array','where'=>$wpdb->prepare("active=0 AND id_model = %d",$id_stripchat), 'rows'=>'slug']);
    $tagsInactive=array();
    foreach($tagsRowsInactive as $tagRow){
        $tagsInactive[$tagRow['slug']]=$tagRow['slug'];
    }
    //Incluir en los tags los del scraping que no estan inactivos
    foreach($tagsScArray as $tagSc){
        if(!isset($tagsInactive[$tagSc]) && !isset($tags[$tagSc])){
            $tags[$tagSc]=$tagSc;
        }
    }

    // var_dump($tagsScArray);
    // var_dump('tagsRows',$tagsRows);
    // var_dump('last_error',$wpdb->last_error, 'last_query',$wpdb->last_query);
    // var_dump('$tags',$tags);
    if (!empty($wpdb->last_error)) {
        $this->send_json_error("Error en la consulta de tags de la modelo $username", $wpdb->last_error);
    } else {
        // $this->send_json_success("operacion", $operacion);
        // $this->send_json_success("id_stripchat", $id_stripchat);
        // $this->send_json_success("tags de la modelo $username", ['tags'=>$tags,'id_model'=>$id_stripchat, 'tagsScArray'=>$tagsScArray, 'tagsInactive'=>$tagsInactive]);
        $this->send_json_success("tags de la modelo $username", ['tags'=>$tags,'id_model'=>$id_stripchat, 'tagsSc'=>$tagsSc, 'tagsInactive'=>$tagsInactive]);
    }
}

//Guardar tags de una modelo
if ($operacion == 7) {
    // var_dump('operacion',$operacion);
    // var_dump('$_REQUEST',$_REQUEST);
    // $elemento = json_decode(stripcslashes($_REQUEST['sendData']), true);
    // $id_model=$elemento['id_model'];
    // $tags=$elemento['tags'];
    $id_model=isset($_REQUEST['id_model']) ? sanitize_text_field($_REQUEST['id_model']) : '';
    $tags=explode(',', sanitize_text_field($_REQUEST['tags']));
    $tagsSc=$_REQUEST['tagsSc'];
    $username=sanitize_text_field($_REQUEST['username']);
    //Comprovar los que están en tagsSc y no están en tags por que tendremos que incluirlos como active=0
    $tagsScArray=array_filter(array_map('trim', explode(',', $tagsSc)));
    $tagsInactive=array();
    foreach($tagsScArray as $tagSc){
        if(!in_array($tagSc, $tags)){
            $tagsInactive[$tagSc]=$tagSc;
        }
    }
    var_dump('$tagsScArray',$tagsScArray);
    var_dump('$tags',$tags);
    var_dump('$tagsInactive',$tagsInactive);
    // var_dump('$elemento',$elemento);
    // var_dump('$id_model',$id_model);
    // var_dump('$tags',$tags);
    // die();
    //Convertir los tags en un string separado por comas
    // $tags=implode(',', $tags);
    // var_dump('$tags',$tags);
    //Actualizar los tags de la modelo
    // $this->erp_query($tabla_models_tags, ['where'=>$wpdb->prepare("id_model = %d",$id_stripchat), 'update'=>['tags'=>$tags]]);
    //Borrar los tags de la modelo que tengan active=1
    // $delete_tags=$wpdb->delete($tabla_models_tags, ['id_model'=>$id_model, 'active'=>'1']);
    $delete_tags=$wpdb->delete($tabla_models_tags, ['id_model'=>$id_model, 'active'=>'1']);

    // var_dump('$delete_tags',$delete_tags);
    foreach ($tags as $tag) {
        //gender es $tag hasta la primera barra
        $gender=substr($tag, 0, strpos($tag, '/'));
        $respuesta=$this->erp_insert_update($tabla_models_tags, ['id_model'=>$id_model, 'slug'=>$tag, 'gender'=>$gender, 'active'=>'1'], ['id_model'=>$id_model,'slug'=>$tag]);
        if ($respuesta['success']!==true) {
            $this->send_json_error("Error en la actualización del tag $tag de $username", $respuesta['error']);
        }
    }
    foreach ($tagsInactive as $tag) {
        //gender es $tag hasta la primera barra
        $gender=substr($tag, 0, strpos($tag, '/'));
        $respuesta=$this->erp_insert_update($tabla_models_tags, ['id_model'=>$id_model, 'slug'=>$tag, 'gender'=>$gender, 'active'=>'0'], ['id_model'=>$id_model,'slug'=>$tag]);
        if ($respuesta['success']!==true) {
            $this->send_json_error("Error en la desactivación del tag $tag de $username", $respuesta['error']);
        }
    }
    // $respuesta = $this->erp_insert_update($tabla_models_tags, ['id_model'=>$id_model], ['tags'=>$tags]);
    // var_dump('last_error',$wpdb->last_error, 'last_query',$wpdb->last_query);
    // if ($respuesta['success']!==true) {
    //     $this->send_json_error("Error en la actualización de tags de la modelo $id_model", $respuesta['error']);
    // } else {
        $this->send_json_success("Tags de la modelo $username actualizados", ['tags'=>$tags,'id_model'=>$id_model]);
    // }
}

//Recoger las modelos guardadas en el scraping que no estan en sp_models para crear nuevas a partir de estos datos
if ($operacion == 8) {
    // $numModelosNoModificados=$this->erp_query($tabla_models_scraping, ['return'=>'var','where'=>"username NOT IN (SELECT username FROM $tabla_models)", 'row'=>'COUNT(id)']);
    $params=[
        'return'=>'array',
        'where'=>"username NOT IN (SELECT username FROM $tabla_models)", 
        // 'order'=>'username ASC'//Al final ordena el datatable por lo que no tiene sentido ordenar aquí
    ];
    $modelosNoModificados=$this->erp_query($tabla_models_scraping, $params);
    $modelos=array();
    foreach ($modelosNoModificados as $modelo) {
        $acciones='<a href="#" data-id="'.$modelo['id'].'" data-id_stripcash="'.$modelo['id_stripcash'].'" data-username="'.$modelo['username'].'" data-crud_action="9" title="Editar" class="edit_scraping material-symbols-outlined">edit</a>';
		$modelos[$modelo['id_stripcash']]=array('username'=>$modelo['username'], 'acciones'=>$acciones);
    }
    // var_dump('Query: ',$wpdb->last_error, $wpdb->last_query);
    // var_dump('$modelosNoModificadas',$modelosNoModificadas);
    $this->send_json_success("Modelos No Modificadas", ['modelos'=>$modelos,'modelosNoModificados'=>$modelosNoModificados]);
}
//Recoger datos de una modelo scrapeada
if ($operacion == 9) {
    $id_model=isset($_REQUEST['id_stripcash']) ? sanitize_text_field($_REQUEST['id_stripcash']) : '';
    $modelo=$this->erp_query($tabla_models_scraping, ['return'=>'row_array','where'=>"id_stripcash = $id_model"]);
    $this->send_json_success("Modelo Recuperada", ['modelo'=>$modelo]);
}
//Guardar modelo
if ($operacion == 10) {
    $id_stripcash=isset($_REQUEST['id_stripcash']) ? sanitize_text_field($_REQUEST['id_stripcash']) : '';
    $username=isset($_REQUEST['username']) ? sanitize_text_field($_REQUEST['username']) : '';
    // $modelo=$this->erp_query($tabla_models_scraping, ['return'=>'row_array','where'=>"id_stripcash = $id_model"]);
    $modelo=array(
        'id_stripcash'=>$id_stripcash, 
        'username'=>$username,
        // 'display_name'=>$_REQUEST['display_name'],
        // 'country'=>$_REQUEST['country'],
        // 'languages_names'=>$_REQUEST['languages_names'],
        'outstanding'=>$_REQUEST['outstanding'],
        'active'=>$_REQUEST['active'],
        'gender'=>$_REQUEST['gender'],
        // 'seo_text'=>$_REQUEST['seo_text'],
        // 'meta_title'=>$_REQUEST['meta_title'],
        // 'meta_description'=>$_REQUEST['meta_description'],
    );
    if (!empty($_REQUEST['display_name'])) {
        $modelo['display_name']=$_REQUEST['display_name'];
    }
    if (!empty($_REQUEST['country'])) {
        $modelo['country']=$_REQUEST['country'];
    }
    if (!empty($_REQUEST['languages_names'])) {
        $modelo['languages_names']=$_REQUEST['languages_names'];
    }
    if (!empty($_REQUEST['seo_text'])) {
        $modelo['seo_text']=$_REQUEST['seo_text'];
    }
    if (!empty($_REQUEST['meta_title'])) {
        $modelo['meta_title']=$_REQUEST['meta_title'];
    }
    if (!empty($_REQUEST['meta_description'])) {
        $modelo['meta_description']=$_REQUEST['meta_description'];
    }
    if (!empty($id_stripcash) && !empty($username) && !empty($modelo)) {
        $respuesta=$this->erp_insert_update($tabla_models, $modelo, ['id_stripcash'=>$id_stripcash]);
        if ($respuesta['success']!==true) {
            $this->send_json_error("Error en la actualización de la modelo $username", $respuesta['error']);
        } else {
            $this->send_json_success("Modelo actualizado", ['modelo'=>$modelo]);
        }
    } else {
        $this->send_json_error("Error faltan datos de de la modelo '$username' con id '$id_stripcash'");
    }
    // $this->send_json_success("Modelo actualizada", ['modelo'=>$modelo]);
}
// Evitar acceso directo
// if (!defined('ABSPATH')) {
//     exit;
// }

// /**
//  * Archivo PHP para manejar las acciones AJAX del CRUD de modelos
//  * Incluye la función para obtener el estado de modelos desde la API de Stripcash
//  * Integrado con el sistema admin_panel
//  */

// // Verificar si es la operación personalizada para obtener estado de modelo
// if (isset($_REQUEST['crud_adnsy']) && $_REQUEST['crud_adnsy'] == 5) {
//     if (isset($_REQUEST['_data'])) {
//         $data = json_decode(stripcslashes($_REQUEST['_data']), true);
        
//         if (isset($data['action_type']) && $data['action_type'] === 'get_model_status') {
//             handle_get_model_status_admin_panel($data);
//             exit;
//         }
//     }
// }

/**
 * Función para obtener el estado de un modelo desde la API de Stripcash
 * Compatible con el sistema admin_panel
 */
function handle_get_model_status_admin_panel($data) {
    // Verificar permisos del usuario
    if (!current_user_can('edit_posts')) {
        wp_send_json_error('Permisos insuficientes');
        return;
    }
    
    // Obtener el username del modelo
    $username = isset($data['username']) ? sanitize_text_field($data['username']) : '';
    
    if (empty($username)) {
        wp_send_json_error('Username requerido');
        return;
    }
    
    try {
        // Obtener parámetros adicionales del frontend
        $domain = isset($data['domain']) ? sanitize_text_field($data['domain']) : 'stripsex.chat';
        $api_key = isset($data['apiKey']) ? sanitize_text_field($data['apiKey']) : '';
        $user_id = isset($data['userId']) ? sanitize_text_field($data['userId']) : '';
        
        if (empty($api_key) || empty($user_id)) {
            wp_send_json_error('API Key y User ID requeridos');
            return;
        }
        
        // Obtener dominio de la API desde la base de datos
        $api_domain = get_api_config_static('api_domain');
        
        // Construir URL de la API con userId
        $api_url = 'https://' . $api_domain . '/api/models-ext/models?userId=' . $user_id;
        
        // Preparar datos para POST
        $post_data = json_encode(array(
            'domain' => $domain,
            'user_id' => $user_id
        ));
        
        // Configurar argumentos para wp_remote_post
        $args = array(
            'timeout' => 30,
            'method' => 'POST',
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
                'Origin' => 'https://' . $domain,
                'Referer' => 'https://' . $domain . '/',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
            ),
            'body' => $post_data
        );
        
        // Realizar la petición POST
        $response = wp_remote_post($api_url, $args);
        
        // Verificar si hay errores en la petición
        if (is_wp_error($response)) {
            wp_send_json_error('Error de conexión: ' . $response->get_error_message());
            return;
        }
        
        // Obtener el código de respuesta
        $response_code = wp_remote_retrieve_response_code($response);
        
        if ($response_code !== 200) {
            wp_send_json_error('Error de API: Código ' . $response_code);
            return;
        }
        
        // Obtener el cuerpo de la respuesta
        $body = wp_remote_retrieve_body($response);
        $api_data = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            wp_send_json_error('Error al decodificar respuesta JSON');
            return;
        }
        
        // Buscar el modelo por username
        $model_found = null;
        
        if (isset($api_data['models']) && is_array($api_data['models'])) {
            foreach ($api_data['models'] as $model) {
                if (isset($model['username']) && $model['username'] === $username) {
                    $model_found = $model;
                    break;
                }
            }
        }
        
        // Preparar respuesta
        $response_data = array(
            'model' => $model_found,
            'username' => $username,
            'timestamp' => current_time('mysql')
        );
        
        // Enviar respuesta exitosa
        wp_send_json_success($response_data);
        
    } catch (Exception $e) {
        wp_send_json_error('Error interno: ' . $e->getMessage());
    }
}

//Obtener config_api_userid desde la base de datos
if ($operacion == 11) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'sp_site_config';
    // $config_api_userid = $wpdb->get_var($wpdb->prepare(
    //     "SELECT config_value FROM {$table_name} WHERE config_key = %s",
    //     'config_api_userid'
    // ));
    // if (empty($config_api_userid)) {  $config_api_userid='2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b'; }
    // $api_domain = $wpdb->get_var($wpdb->prepare(
    //     "SELECT config_value FROM {$table_name} WHERE config_key = %s",
    //     'api_domain'
    // ));
    // if (empty($api_domain)) {  $api_domain='go.stripcash.com'; }
    // $config_api_key = $wpdb->get_var($wpdb->prepare(
    //     "SELECT config_value FROM {$table_name} WHERE config_key = %s",
    //     'config_api_key'
    // ));
    // if (empty($config_api_key)) {  $config_api_key='dd90483239769bef440f'; }
    $config_api = $this->get_config_API();
    $api_domain = $config_api['api_domain'];
    $config_api_userid = $config_api['config_api_userid'];
    $config_api_key = $config_api['config_api_key'];
    
    if ($config_api_userid) {
        $this->send_json_success("Config API User ID obtenido", ['config_api_userid' => $config_api_userid, 'api_domain' => $api_domain, 'config_api_key' => $config_api_key]);
    } else {
        $this->send_json_error("No se pudo obtener config_api_userid");
    }
}

/**
 * Función para logging de requests de estado de modelos
 */
function log_model_status_request($username, $result) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            '[Model Status] Username: %s, Result: %s, Time: %s',
            $username,
            $result ? 'Found' : 'Not Found',
            current_time('mysql')
        ));
    }
}

/**
 * Función para cache de resultados (opcional - para optimización futura)
 */
function get_cached_model_status($username) {
    $cache_key = 'model_status_' . md5($username);
    return get_transient($cache_key);
}

function set_cached_model_status($username, $data, $expiration = 300) {
    $cache_key = 'model_status_' . md5($username);
    set_transient($cache_key, $data, $expiration); // Cache por 5 minutos
}

?>