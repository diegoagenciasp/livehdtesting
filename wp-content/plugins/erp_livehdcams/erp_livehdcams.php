<?php

/*
* Plugin Name: ERP - AGENCIASP
* Plugin URI: http://www.agenciasp.com
* Description: Sistema de gestión.
* Version: 1.0.0
* Author: Agencia SP
* Author URI: http://www.agenciasp.com
* License:
*/

if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! defined( 'ADPNSY_VER' ) ) exit;
if ( ! defined( 'ADPNSY_PATH' ) ) exit;
if ( ! defined( 'ADPNSY_URL' ) ) exit;

define('LIVEHDCAMS_VER', '1.0.0');
define('LIVEHDCAMS_PATH', realpath( dirname(__FILE__) ) );
define('LIVEHDCAMS_URL', plugins_url('/', __FILE__) );

define('ADPNSY_CRUD', LIVEHDCAMS_PATH . "/assets/crud/" );

require_once LIVEHDCAMS_PATH . '/templates_page/inc/sp-catalog.php';

if ( class_exists('admin_panel_system') ){
	class adpnsy extends admin_panel_system {

		public function __construct(){

			/// REGISTRO DEL MENU SP ADMIN EN WORDPRESS
			add_action( 'admin_menu',  [$this, 'menu_register'] );
			
			/// AJAX
			add_action( 'wp_ajax_admin_panel', [$this, 'ajax'] );
			add_action( 'wp_ajax_nopriv_admin_panel', [$this, 'ajax'] );
			add_action( 'wp_ajax_nopriv_erp_ajax', array($this, 'ajax') );
			add_action( 'wp_ajax_erp_ajax', array($this, 'ajax') );
			add_action( 'wp_ajax_nopriv_erp_sidebar', array($this, 'ajax') );
			add_action( 'wp_ajax_erp_sidebar', array($this, 'ajax') );

			/// MENÚ PERFIL
			register_nav_menu( 'admin_perfil' , 'Admin - Perfil' );

			/// MENÚ PRINCIPAL
			register_nav_menu( 'admin_administracion' , 'Admin - Adminsitracion' );

			//Menu de header web
			register_nav_menu( 'web_header' , 'Menu top web' );

			/// REGISTRAR BD
			require_once "inc/bd_register.php";


			/*  ACCIONES ADPNSY  */

			/// ACCION PARA EL FOOTER ADPNSY
			add_action( 'footer_adsp' , [$this, 'footer_action'], 10, 1 );

			/// ACCION PARA EL HEADER ADPNSY
			add_action( 'header_adsp' , [$this, 'header_action'], 20, 1 );
			
			/// ACCION PARA LOS MENUS DE ADPNSY
			add_action( 'menu_adps' , [$this, 'menu_load'], 10, 1 );

			/// ACCION PARA LOS MENUS DE PERFIL DE ADPNSY
			add_action( 'menu_perfil_adps' , [$this, 'menu_perfil_load'], 10, 1 );

			/// ACCION PARA INTERVENIR LAS PLANTILLAS DE ADPNSY (WP: template_include)
			add_action( 'load_templates_adps' , [$this, 'custom_templates'], 10, 1 );


			/*  FILTROS ADPNSY  */
			add_filter( 'change_templates_adps' , array($this, 'new_templates'), 10, 1 );

			/// FILTRO PARA REEMPLAZAR PLANTILLAS
			add_filter( 'template_adsp', [$this, 'template_filter'], 10, 1 );

			/// FILTRO PARA REEMPLAZAR PLANTILLAS DE MAIL
			add_filter( 'template_mail_adsp', [$this, 'template_filter'], 10, 1 );

			/// FILTRO INTERVENIR EL AVATAR DE ADPNSY
			add_filter( 'avatar_adsp', [$this, 'template_filter'], 10, 1 );


			/// SESSION START
			add_action( 'init', [$this, 'session_start'] );

			//Actions para frontend
			add_action('admin_head-nav-menus.php', [$this, 'menu_de_tags']);
			add_filter('wp_setup_nav_menu_item', [$this, 'save_menu_tags']);
			add_filter( 'nav_menu_item_title', array($this, 'icons_menu_web_header'), 10, 4 );

			//// INI SVG PARA AROVECHAR GALERIA WORDPRESS ////
			// // Permitir subir SVG
			// add_filter('upload_mimes', function($mimes){
			// 	$mimes['svg'] = 'image/svg+xml';
			// 	return $mimes;
			// });
			// // (opcional pero recomendable) Sanitizar SVG si no usas un plugin tipo “Safe SVG”
			// add_filter('wp_handle_upload_prefilter', function($file){
			// 	if (isset($file['type']) && $file['type'] === 'image/svg+xml') {
			// 		// Aquí podrías validar tamaño, limpiar XML, etc.
			// 	}
			// 	return $file;
			// });
			// // Necesario para usar wp.media en JS
			// add_action('admin_enqueue_scripts', function(){
			// 	wp_enqueue_media();
			// });
			//// FIN SVG PARA AROVECHAR GALERIA WORDPRESS ////
			


			// 1) Encolar/Localizar variable global con la base pública del sitio
			// add_action('admin_enqueue_scripts', function () {
			// 	// Valor que necesitas en JS para el preview
			// 	$data = ['home' => home_url('/')];

			// 	// Intenta localizar sobre el handle REAL de tu JS (ajusta nombres si hace falta)
			// 	$handles_to_try = [
			// 		'erp-admin',            // si registraste/encolaste así assets/js/erp-admin.js
			// 		'erp_agenciasp-admin',  // alternativa común
			// 		'erp_agenciasp',        // alternativa común
			// 	];

			// 	$localized = false;
			// 	foreach ($handles_to_try as $h) {
			// 		if (wp_script_is($h, 'enqueued') || wp_script_is($h, 'to_enqueue')) {
			// 			wp_localize_script($h, 'ERP_PREVIEW', $data);
			// 			$localized = true;
			// 			break;
			// 		}
			// 	}

			// 	// Fallback por si no conoces/encuentras el handle:
			// 	// inyecta la variable antes de jQuery (o cualquier otro script seguro)
			// 	if (!$localized) {
			// 		wp_add_inline_script('jquery', 'window.ERP_PREVIEW = ' . wp_json_encode($data) . ';', 'before');
			// 	}
			// });


			/// INICIAR PLUGIN
			self::init();
		}

		function session_start(){
			if ( ! session_id() ) {
				session_start();
			}
		}

		public function menu_perfil_load(){
			if($this->validar_rol("administrator")) 
				$this->menu("admin_perfil", "dropdown-content", "profile-dropdown");
		}

		public function menu_load(){
			if($this->validar_rol("administrator")) 
				$this->menu("admin_administracion", "sidenav sidenav-collapsible leftside-navigation collapsible sidenav-fixed menu-shadow", "slide-out");
		}

		public function template_filter($path){
			$newpath = str_replace(ADPNSY_PATH, LIVEHDCAMS_PATH, $path);

			if(file_exists($newpath)){
				return $newpath;
			}else{
				return $path;
			}
		}

		public function footer_action(){ 
			if($this->validar_rol("administrator")){ ?>
				<script type="text/javascript" src="<?=LIVEHDCAMS_URL;?>assets/js/base.js?<?=filemtime(LIVEHDCAMS_PATH . '/assets/js/base.js'); ?>"></script>
				<script src="<?=LIVEHDCAMS_URL;?>assets/js/Sortable.js"></script>
				<script type="text/javascript" src="<?=LIVEHDCAMS_URL;?>assets/js/erp-admin.js?<?=filemtime(LIVEHDCAMS_PATH . '/assets/js/erp-admin.js'); ?>"></script>
			<?php }
		}

		public function header_action(){ ?>
			<link rel="stylesheet" type="text/css" href="<?=LIVEHDCAMS_URL;?>assets/css/base.css?<?=filemtime(LIVEHDCAMS_PATH . '/assets/css/base.css');?>">
			<link rel="stylesheet" type="text/css" href="<?=LIVEHDCAMS_URL;?>assets/css/style.css?<?=filemtime(LIVEHDCAMS_PATH . '/assets/css/style.css');?>">
			<link rel="stylesheet" type="text/css" href="<?=LIVEHDCAMS_URL;?>assets/css/erp.css?<?=filemtime(LIVEHDCAMS_PATH . '/assets/css/erp.css');?>">
			<script>
				window.unik = "<?=wp_create_nonce("unik");?>";
				window.livehdcams_url = "<?=LIVEHDCAMS_URL;?>";
				//window.ajaxurl = "<?=admin_url('admin-ajax.php');?>";
			</script>
		<?php }

		public function custom_templates() {

		}

		public function menu_register() {
			add_submenu_page('options-general.php', 'SP Admin', 'SP Admin', 'manage_options', 'panel_admin_system', array($this, 'admin'), 20); 
		}

		public function ajax(){
			include 'inc/ajax_andy.php';
			include 'inc/ajax.php';
		}

		//INSTALACIÓN BÁSICA (ES NECESARIO CONFIGURAR)
		public function install(){
			$login_ar = array("post_title" => "Login", "post_status" => "publish", "post_type" => "page");
			$login = wp_insert_post($login_ar);
			update_post_meta( $login, '_wp_page_template', 'admin_login.php' );

			$dashboard_ar = array("post_title" => "Dashboard", "post_status" => "publish", "post_type" => "page");
			$dashboard = wp_insert_post($dashboard_ar);
			update_post_meta( $dashboard, '_wp_page_template', 'admin_dashboard.php' );

			$recovery_ar = array("post_title" => "Recuperar Contraseña", "post_status" => "publish", "post_type" => "page");
			$recovery = wp_insert_post($recovery_ar);
			update_post_meta( $recovery, '_wp_page_template', 'admin_recovery.php' );

			$register_ar = array("post_title" => "Registro", "post_status" => "publish", "post_type" => "page");
			$register = wp_insert_post($register_ar);
			update_post_meta( $register, '_wp_page_template', 'admin_register.php' );

			$logout_ar = array("post_title" => "Salir", "post_status" => "publish", "post_type" => "page");
			$logout = wp_insert_post($logout_ar);
			update_post_meta( $logout, '_wp_page_template', 'admin_logout.php' );

			$perfil_ar = array("post_title" => "Perfil", "post_status" => "publish", "post_type" => "page");
			$perfil = wp_insert_post($perfil_ar);
			update_post_meta( $perfil, '_wp_page_template', 'admin_perfil.php' );

			$opciones = json_decode('{
				"titulo":"SP Admin",
				"description":"Instación basica de SP Admin",
				"autor":"Agencia SP",
				"logo":"'.ADPNSY_URL.'\/app-assets\/img\/logo_c.png",
				"logo_vn":"0",
				"logo_blanco":"'.ADPNSY_URL.'\/app-assets\/img\/logo_b.png",
				"logo_blanco_vn":"0",
				"logo_texto":"Agencia SP",
				"icon_apple":"'.ADPNSY_URL.'\/app-assets\/img\/logo.png",
				"icon_apple_vn":"0",
				"favicon":"'.ADPNSY_URL.'\/app-assets\/img\/logo_c.png",
				"favicon_vn":"0",
				"bglogin_vn":"'.ADPNSY_URL.'\/app-assets\/img\/login.jpg",
				"bglogin":"0",
				"lglogin_vn":"'.ADPNSY_URL.'\/app-assets\/img\/logo.png",
				"lglogin":"0",
				"login":"'.$dashboard.'",
				"Register":"'.$register.'",
				"Recovery":"'.$recovery.'",
				"Politicas":"",
				"botton_fondo":"red",
				"botton_tono":"darken-1",
				"botton_color":"white-text",
				"botton_color_t":"",
				"demo":"1"
			}');

			$menu_Admin_id = wp_create_nav_menu("SP Admin menu");
			$menu_User_id = wp_create_nav_menu("SP Admin menu user");
			wp_update_nav_menu_item($menu_Admin_id, 0, array(
		        'menu-item-title' => 'Dashboard',
			    'menu-item-object-id' => $dashboard,
			    'menu-item-object' => 'page',
			    'menu-item-status' => 'publish',
			    'menu-item-type' => 'post_type',
			));
			wp_update_nav_menu_item($menu_User_id, 0, array(
		        'menu-item-title' => 'Perfil',
			    'menu-item-object-id' => $perfil,
			    'menu-item-object' => 'page',
			    'menu-item-status' => 'publish',
			    'menu-item-type' => 'post_type',
			));
			wp_update_nav_menu_item($menu_User_id, 0, array(
		        'menu-item-title' => 'Salir',
			    'menu-item-object-id' => $logout,
			    'menu-item-object' => 'page',
			    'menu-item-status' => 'publish',
			    'menu-item-type' => 'post_type',
			));

			$locations['admin_system'] = $menu_Admin_id;
			$locations['perfil_admin_system'] = $menu_User_id;        	
        	set_theme_mod( 'nav_menu_locations', $locations );

			return $opciones;
		}

		function get_array_stripcash_API_tags($tag='girls',$limit=36) {
			include LIVEHDCAMS_PATH . "/inc/bd_list.php";
			//Consultar que el $tag eté en wp_sp_tags.api_value
			$tag_api = $this->erp_query(
				$tabla_tags,
				[
					'rows'=>'api_value',
					'where'=>'api_parameter = "tag" AND api_value="'.$tag.'"',
					'return'=>'var',
				]
			);
			if (empty($tag_api)) {
				//Si no existe es por que le ha puesto otro slug, busco por wp_sp_tags.slug
				$tag_api = $this->erp_query(
					$tabla_tags,
					[
						'rows'=>'api_value',
						'where'=>'api_parameter = "tag" AND slug="'.$tag.'"',
						'return'=>'var',
					]
				);
			}
			$params= '';

			if (!empty($tag)) {
				$params = 'tag='.$tag;
			}
			if (!empty($limit)) {
				if (!empty($params)) {
					$params .= '&';
				}
				$params .= 'limit='.$limit;
			}
			//Buscar los nombres de las modelos destacadas en la tabla wp_ap_models
			$modelos = $this->erp_query(
				$tabla_models,
				[
					'rows'=>'username',
					'where'=>'outstanding LIKE "%'.$tag.'%"',
					'return'=>'array',
				]
			);
			if (!empty($modelos)) {
				$modelos_list = '';
				foreach ($modelos as $key => $value) {
					if (!empty($modelos_list)) {
						$modelos_list .= '';
					}
					$modelos_list = $value['username'];
				}
				if (!empty($modelos_list)) {
					if (!empty($params)) {
						$params .= '&';
					}
					$params .= 'modelsList='.$modelos_list;
				}
			}

			// $url = 'https://go.rmhfrtnd.com/api/models?'.$params;
			$config_api = $this->get_config_API();
			$url = 'https://'.$config_api['api_domain'].'/api/models?'.$params;
			// var_dump($url);
			$respuesta = $this->get_array_stripcash_API($url);
			
			// Filtrar los modelos que tienen active=0 en $tabla_models
			if (isset($respuesta['models']) && is_array($respuesta['models'])) {
				global $wpdb;
				$modelos_inactivos = $this->erp_query($tabla_models, [
					'return' => 'array',
					'rows' => 'username',
					'where' => $wpdb->prepare("active = %d", 0)
				]);
				
				// Crear array de usernames inactivos para búsqueda rápida
				$usernames_inactivos = [];
				if ($modelos_inactivos) {
					foreach ($modelos_inactivos as $modelo) {
						$usernames_inactivos[] = $modelo['username'];
					}
				}
				
				// Filtrar excluyendo los modelos inactivos
				$respuesta['models'] = array_filter($respuesta['models'], function($modelo) use ($usernames_inactivos) {
					return !in_array($modelo['username'], $usernames_inactivos);
				});
				
				// Reindexar el array después del filtrado
				$respuesta['models'] = array_values($respuesta['models']);
				
				// Actualizar el contador si existe
				if (isset($respuesta['totalCount'])) {
					$respuesta['totalCount'] = count($respuesta['models']);
				}
			}

			return $respuesta;
		}

		/* ===== INI FUNCIONES PERSONALIZADAS ===== */
		function get_config_API($key=false) {
			include LIVEHDCAMS_PATH . "/inc/bd_list.php";
			$config_db = $this->erp_query(
				$tabla_site_config,
				[
					'rows'=>'config_value, config_key',
					'where'=>'(config_key = "api_domain" OR config_key = "config_api_key" OR config_key = "config_api_userid" OR config_key = "models_cache_ttl")',
					'return'=>'array',
				]
			);
			$config = [];
			if (!empty($config_db)) {
				foreach ($config_db as $item) {
					$config[$item['config_key']] = $item['config_value'];
				}
			}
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
		//Consulta a la API Stripchat para ver modelos e insertar sus datos reales
		function get_array_stripcash_API($url=false) {
			
			$config_api = $this->get_config_API();
			if (empty($url)) {
				// $url = 'https://go.stripcash.com/api/models';
				// $url = 'https://go.rmhfrtnd.com/api/models';
				$url = 'https://'.$config_api['api_domain'].'/api/models';
			// } else if (strpos($url, 'https://go.rmhfrtnd.com/') === false && strpos($url, 'https://go.stripcash.com/') === false) {
			} else if (strpos($url, 'https://'.$config_api['api_domain'].'/') === false && strpos($url, 'https://'.$config_api['api_domain'].'/') === false) {
				// $url = 'https://go.stripcash.com/'.$url;
				// $url = 'https://go.rmhfrtnd.com/'.$url;
				$url = 'https://'.$config_api['api_domain'].'/'.$url;
			}
			// Si ya tiene el dominio completo, usar tal como está
			
			// Inicializar cURL
			$ch = curl_init();
			
			// Configurar opciones de cURL
			curl_setopt($ch, CURLOPT_URL, $url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
			curl_setopt($ch, CURLOPT_TIMEOUT, 30);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
			
			// Headers para simular un navegador real
			$headers = [
				'Accept: application/json, text/plain, */*',
				'Accept-Language: en-US,en;q=0.9,es;q=0.8',
				'Accept-Encoding: gzip, deflate, br',
				'Cache-Control: no-cache',
				'Connection: keep-alive',
				'Pragma: no-cache',
				'Sec-Fetch-Dest: empty',
				'Sec-Fetch-Mode: cors',
				'Sec-Fetch-Site: cross-site'
			];
			
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
			curl_setopt($ch, CURLOPT_ENCODING, ''); // Permite decodificación automática
			
			// Ejecutar la consulta
			$response = curl_exec($ch);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$info = curl_getinfo($ch);
			
			// Debug detallado
			error_log('API DEBUG - URL: ' . $url);
			error_log('API DEBUG - HTTP Code: ' . $httpCode);
			error_log('API DEBUG - Response length: ' . strlen($response));
			error_log('API DEBUG - cURL Info: ' . print_r($info, true));
			
			// Verificar errores
			if (curl_error($ch)) {
				$error = curl_error($ch);
				error_log('API DEBUG - cURL Error: ' . $error);
				curl_close($ch);
				return array('error' => 'cURL Error: ' . $error);
			}
			
			curl_close($ch);
			
			// Verificar código HTTP
			if ($httpCode !== 200) {
				error_log('API DEBUG - HTTP Error Response: ' . substr($response, 0, 500));
				return array('error' => 'HTTP Error: ' . $httpCode, 'response' => $response, 'url' => $url);
			}
			
			// Decodificar JSON a array PHP
			$data = json_decode($response, true);
			
			if (json_last_error() !== JSON_ERROR_NONE) {
				return array('error' => 'JSON Error: ' . json_last_error_msg());
			}
			
			return $data;
		}
		//Consulta a la web stripchat.com para Scrapear los datos de modelos que no estan disponibles en la API Stripchat
		function get_scraping($username,$lengua='en') {
			$html = $this->scrape_stripchat_profile($username,$lengua);
			if (!$html) {
				wp_send_json_error('Failed to scrape profile');
				// return;
			}
			// var_dump($html);
			$datos = array();
			
			// Verificar si hay elementos con clases específicas
			$elementsToCheck = [
				'display_name'=>'field-row--name',
				'flag'=>'field-row--from',
				'country'=>'field-row--from',
				'languages_names'=>'field-row--languages',
				'age'=>'field-row--age', 
				'interested'=>'field-row--interestedIn',
				'body_type'=>'field-row--bodyType',
				'details'=>'field-row--specifics',
				'ethnicity'=>'field-row--ethnicity',
				'hair_color'=>'field-row--hairColor',
				'eye_color'=>'field-row--eyeColor',
				'subculture'=>'field-row--subculture',
				'interests'=>'field-row--interests',
				'social_networks'=>'field-row--socialLinks',
			];
			
			foreach ($elementsToCheck as $key => $element) {
				if (preg_match('/<div[^>]*class=["\'][^"\'>]*' . preg_quote($element, '/') . '[^"\'>]*["\'][^>]*>(?:(?!<\/div>(?:\s*<div[^>]*class=["\'][^"\'>]*field-row)).)*?<div[^>]*class=["\'][^"\'>]*field-value[^"\'>]*["\'][^>]*>(.*?)<\/div>(?:\s*<\/div>)/is', $html, $matches)) {
					// Limpiar el contenido extraído de tags HTML internos
					$cleanValue = strip_tags($matches[1]);
					$datos[$key] = htmlspecialchars(trim($cleanValue));
					if ($key == 'flag') {
						// Extraer URL de la bandera del atributo style="background-image:"
						if (preg_match('/style=["\']background-image:\s*url\(["\']?([^"\')]+)["\']?\)/i', $matches[1], $flagMatches)) {
							$datos[$key] = str_replace(array("'",'&#x27;'),'',$flagMatches[1]);
						}
					} elseif ($key == 'social_networks') {
						$datos[$key] = $matches[1];
					} elseif ($key == 'interests') {
						$intereses=htmlspecialchars(trim(strip_tags(str_replace('</button>',', </button>',$matches[1]))));
						$datos[$key] = $intereses;
					} elseif ($key == 'age') {
						$datos[$key] = (int)preg_replace('/\D/', '', $cleanValue);//Solo números
					} else {
						$datos[$key] = htmlspecialchars(trim($cleanValue));
					}
				} else {
					// echo "<li><strong>Elemento '{$element}':</strong> ❌ No encontrado</li>";
				}
			}
			//tags esta en otra sección
			// Extraer tags de los enlaces en div.view-cam-model-tags
			if (preg_match('/<div[^>]*class=["\'][^"\'>]*view-cam-model-tags[^"\'>]*["\'][^>]*>(.*?)<\/div>/is', $html, $tagsMatches)) {
				if (preg_match_all('/<a[^>]*href=["\']([^"\'>]+)["\'][^>]*>/i', $tagsMatches[1], $hrefMatches)) {
					$tagsList = array();
					foreach ($hrefMatches[1] as $href) {
						// Remover la barra inicial y extraer solo la parte del tag
						$cleanHref = ltrim($href, '/');
						// Extraer solo la parte después del género (ej: girls/german -> german)
						if (preg_match('/^(?:girls|males|couples|trans)\/(.+)$/', $cleanHref, $tagMatch)) {
							$tagsList[] = $tagMatch[1];
							$genere_tagsList[] = $cleanHref;
						}
					}
					// $datos['tags'] = implode(', ', array_unique($tagsList));
					// $datos['genere_tags'] = implode(', ', array_unique($genere_tagsList));
					$datos['tags'] = implode(', ', array_unique($genere_tagsList));
				} else {
					// $datos['tags'] = '';
					// echo "<li><strong>tags:</strong> ❌ No se encontraron enlaces</li>";
				}
			} else {
				// $datos['tags'] = '';
				// echo "<li><strong>tags:</strong> ❌ No se encontró div.view-cam-model-tags</li>";
			}
			
			//destacado esta en otra sección
			//En las destacadas tiene un campo h3.testimonials-info__section-title-text.testimonials-info__section-title-text--for-privates Con el texto >Mejores para Privados<
			// if (preg_match('/<h3[^>]*class=["\'][^"\'>]*testimonials-info__section-title-text--for-privates[^"\'>]*["\'][^>]*>(.*?)<\/h3>/is', $html, $tagsMatches)) {
			// if (strpos($html, 'testimonials-info__section-title-text--for-privates') !== false) {
			// 	$datos['outstanding'] = 1;//Si no es destacado por defecto ya será 0 en base de datos
			// }
			//Siemtre tiene este html y si no lo es debe borrarlo por JS

			// echo str_replace('<','',$html);
			return $datos;
		}
		function scrape_stripchat_profile($username,$lengua='en') {
			// $url = "https://es.stripchat.com/{$username}/profile";
			$url = "https://{$lengua}.stripchat.com/{$username}/profile";
			
			error_log("[SCRAPING] Attempting to scrape: " . $url);
			
			// PASO 1: Visitar homepage primero para establecer sesión
			$ch = curl_init();
			curl_setopt_array($ch, [
				CURLOPT_URL => 'https://es.stripchat.com/',
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
			]);
			
			curl_exec($ch);
			curl_close($ch);
			
			// PASO 2: Configurar cURL para el perfil específico
			$ch = curl_init();
			curl_setopt_array($ch, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_ENCODING => '', // Descompresión automática
				CURLOPT_VERBOSE => true, // Debug detallado
				CURLOPT_STDERR => fopen('php://temp', 'w+'), // Capturar debug
				CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
				CURLOPT_HTTPHEADER => [
					'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
					'Accept-Language: en-US,en;q=0.5',
					'DNT: 1',
					'Connection: keep-alive',
					'Upgrade-Insecure-Requests: 1',
					'Sec-Fetch-Dest: document',
					'Sec-Fetch-Mode: navigate',
					'Sec-Fetch-Site: none',
					'Cache-Control: max-age=0',
					'Referer: https://es.stripchat.com/'
					// Removido Accept-Encoding para evitar conflictos
				]
			]);
			
			//Manejo de Cookies:
			// $cookieFile = tempnam(sys_get_temp_dir(), 'stripchat_cookies');
			// curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
			// curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
			// //Proxy y Rate Limiting
			// // Rate limiting
			// sleep(rand(2, 5)); // Esperar entre 2-5 segundos entre peticiones
			// // Proxy (opcional)
			// curl_setopt($ch, CURLOPT_PROXY, 'proxy_ip:port');
			// curl_setopt($ch, CURLOPT_PROXYUSERPWD, 'username:password');
			
			$html = curl_exec($ch);
			
			// Obtener información de debug
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
			$contentLength = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
			$totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
			$error = curl_error($ch);
			
			// Capturar debug verbose
			$verboseLog = '';
			if (isset($ch)) {
				$stderr = curl_getinfo($ch, CURLOPT_STDERR);
				if ($stderr) {
					rewind($stderr);
					$verboseLog = stream_get_contents($stderr);
					fclose($stderr);
				}
			}
			
			curl_close($ch);
			
			// Log detallado
			error_log("[SCRAPING] HTTP Code: " . $httpCode);
			error_log("[SCRAPING] Content-Type: " . $contentType);
			error_log("[SCRAPING] Content-Length: " . $contentLength);
			error_log("[SCRAPING] Total Time: " . $totalTime . "s");
			
			if ($error) {
				error_log("[SCRAPING] cURL Error: " . $error);
				return false;
			}
			
			if ($verboseLog) {
				error_log("[SCRAPING] Verbose Log: " . substr($verboseLog, 0, 500));
			}
			
			if ($httpCode !== 200) {
				error_log("[SCRAPING] HTTP Error: " . $httpCode);
				return false;
			}
			
			if (!$html) {
				error_log("[SCRAPING] Empty response received");
				return false;
			}
			
			// Verificar que es HTML válido
			$htmlPreview = substr($html, 0, 200);
			error_log("[SCRAPING] HTML Preview: " . $htmlPreview);
			
			if (strpos($html, '<html') === false && strpos($html, '<!DOCTYPE') === false) {
				error_log("[SCRAPING] Invalid HTML received. Length: " . strlen($html));
				
				// Verificar si está comprimido
				if (substr($html, 0, 2) === "\x1f\x8b") {
					error_log("[SCRAPING] Content appears to be GZIP compressed");
					$decompressed = @gzdecode($html);
					if ($decompressed) {
						error_log("[SCRAPING] Successfully decompressed content");
						return $decompressed;
					}
				}
				
				return false;
			}
			
			error_log("[SCRAPING] Successfully scraped " . strlen($html) . " bytes");
			return $html;
		}

		/**
		 * Función para realizar consultas a la base de datos con filtros de permisos
		 * @param string $table Nombre de la tabla
		 * @param array $args Argumentos de la consulta
		 * @return array Resultados de la consulta
		 */
		function erp_query($table, $args = []) {
			include LIVEHDCAMS_PATH . "/inc/bd_list.php";
			$user = wp_get_current_user();
			$roles = $user->roles;
			// $where = "WHERE borrado = 0"; // Borrado lógico
			$where = "WHERE 1 = 1";

			// Filtro por rol
			if (!in_array('administrator', $roles)) {
				// if (!isset($args['id_entidad'])) {
				// 	$args['id_entidad'] = $wpdb->get_var($wpdb->prepare("SELECT id_entidad FROM {$tabla_usuarios} WHERE id = %d", $user->ID));
				// }
				// $tablas_con_id_entidad=array($tabla_usuarios,$tabla_empresas,$tabla_entidades,$tabla_prerregistros,$tabla_licencias,$tabla_logs_empresas,$tabla_logs_usuarios);
				// if (isset($args['id_entidad']) && in_array($table,$tablas_con_id_entidad)) {
				// 	if ($table == $tabla_entidades) {
				// 		$where .= $wpdb->prepare(" AND id = %d", $args['id_entidad']);
				// 	} else {
				// 		$where .= $wpdb->prepare(" AND id_entidad = %d", $args['id_entidad']);
				// 	}
				// 	//} elseif (isset($args['id_usuario'])) {
				// 	//    $where .= $wpdb->prepare(" AND id = %d", $args['id_usuario']);
				// }
				//Añadir más filtros según tu lógica de permisos
			}

			// Where
			if (isset($args['where'])) {
				$where .= " AND " . $args['where'];
			}
			// Filtros adicionales
			if (isset($args['extra'])) {
				$where .= " " . $args['extra'];
			}
			if (isset($args['rows'])) {
				$rows = "" . $args['rows'];
			} else {
				$rows = "*";
			}
			if (isset($args['order'])) {
				$order = "ORDER BY " . $args['order'];
			} else {
				$order = "";
			}
			if (isset($args['limit'])) {
				$limit = "LIMIT " . $args['limit'];
			} else {
				$limit = "";
			}

			$sql = "SELECT {$rows} FROM {$table} {$where} {$order} {$limit}";
			if (!empty($limit)) {
				// var_dump($limit, $rows, $table, $where, $order);
				// var_dump($sql);
			}
			// var_dump($sql); exit;
			if (isset($args['return']) && ($args['return']=='get_var' || $args['return']=='var')) {
				$return = $wpdb->get_var($sql);
			} elseif (isset($args['return']) && ($args['return']=='get_row' || $args['return']=='row')) {
				$return = $wpdb->get_row($sql);
			} elseif (isset($args['return']) && ($args['return']=='get_row_array' || $args['return']=='row_array')) {
				$return = $wpdb->get_row($sql, ARRAY_A);
			} elseif (isset($args['return']) && $args['return']=='array') {
				$return = $wpdb->get_results($sql, ARRAY_A);
			} else {
				$return = $wpdb->get_results($sql);
			}
			if (!empty($limit)) {
				// var_dump($wpdb->last_query, $wpdb->last_error);
				// var_dump($return);
			}
			// var_dump($sql); var_dump($return); var_dump($wpdb->last_error);
			return $return;
		}
		
		/**
		 * Función para insertar o actualizar registros en la base de datos
		 * 
		 * @param string $tabla Nombre de la tabla
		 * @param array $datos Array asociativo con los datos (campo => valor)
		 * @param string|array $key Campo(s) clave para identificar el registro. Por defecto 'id'
		 * @return array Array con 'success' (bool), 'id' (int) si éxito, 'error' (string) si falla
		 */
		function erp_insert_update($tabla, $datos, $where=false, $key = 'id') {
			global $wpdb;
			
			// Validar parámetros
			if (empty($tabla) || !is_array($datos) || empty($datos)) {
				return array('success' => false, 'error' => 'Parámetros inválidos: tabla y datos son requeridos');
			}
			
			// Sanitizar nombre de tabla
			$tabla = sanitize_text_field($tabla);
			
			try {
				// Verificar si la tabla existe
				$tabla_existe = $wpdb->get_var($wpdb->prepare(
					"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s AND table_name = %s",
					DB_NAME,
					$tabla
				));
				
				if (!$tabla_existe) {
					return array('success' => false, 'error' => "La tabla '{$tabla}' no existe");
				}
				
				$existe_registro = false;
				$id_existente = null;
				$where_conditions = array();
				$where_values = array();
				
				// Construir condiciones WHERE según el tipo de clave
				if (is_array($key)) {
					// Clave compuesta
					foreach ($key as $campo => $valor) {
						$campo = sanitize_text_field($campo);
						
						// Verificar que el campo existe en la tabla
						$campo_existe = $wpdb->get_var($wpdb->prepare(
							"SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = %s AND table_name = %s AND column_name = %s",
							DB_NAME,
							$tabla,
							$campo
						));
						
						if (!$campo_existe) {
							return array('success' => false, 'error' => "El campo '{$campo}' no existe en la tabla '{$tabla}'");
						}
						
						$where_conditions[] = "`{$campo}` = %s";
						$where_values[] = $valor;
					}
					
					// Verificar conflicto: si existe $datos[$key] pero ya hay un registro con ese valor
					foreach ($key as $campo => $valor) {
						if (isset($datos[$campo]) && $datos[$campo] != $valor) {
							// Verificar si ya existe un registro con el valor de $datos[$campo]
							$conflicto = $wpdb->get_var($wpdb->prepare(
								"SELECT COUNT(*) FROM `{$tabla}` WHERE `{$campo}` = %s",
								$datos[$campo]
							));
							
							if ($conflicto > 0) {
								return array('success' => false, 'error' => "Ya existe un registro con {$campo} = '{$datos[$campo]}'");
							}
						}
					}
				} else {
					// Clave simple
					$key = sanitize_text_field($key);
					
					// Verificar que el campo clave existe en la tabla
					$campo_existe = $wpdb->get_var($wpdb->prepare(
						"SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = %s AND table_name = %s AND column_name = %s",
						DB_NAME,
						$tabla,
						$key
					));
					
					if (!$campo_existe) {
						return array('success' => false, 'error' => "El campo clave '{$key}' no existe en la tabla '{$tabla}'");
					}
					
					if (isset($datos[$key])) {
						$where_conditions[] = "`{$key}` = %s";
						$where_values[] = $datos[$key];
					}
				}
				// Añadir condiciones WHERE adicionales
				if (!empty($where) && is_array($where)) {
					foreach ($where as $campo => $valor) {
						$where_conditions[] = "`{$campo}` = %s";
						$where_values[] = $valor;
					}
				}
				// Verificar si existe el registro
				if (!empty($where_conditions)) {
					$where_clause = implode(' AND ', $where_conditions);
					$query = "SELECT `{$key}` FROM `{$tabla}` WHERE {$where_clause}";
					
					if (is_array($key)) {
						// Para clave compuesta, obtener cualquier campo único como ID
						$primer_campo = array_keys($key)[0];
						$query = "SELECT `{$primer_campo}` FROM `{$tabla}` WHERE {$where_clause}";
					}
					
					$id_existente = $wpdb->get_var($wpdb->prepare($query, $where_values));
					$existe_registro = ($id_existente !== null);
				}
				
				// Sanitizar datos
				$datos_sanitizados = array();
				foreach ($datos as $campo => $valor) {
					$campo_sanitizado = sanitize_text_field($campo);
					
					// Verificar que el campo existe en la tabla
					$campo_existe = $wpdb->get_var($wpdb->prepare(
						"SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = %s AND table_name = %s AND column_name = %s",
						DB_NAME,
						$tabla,
						$campo_sanitizado
					));
					
					if (!$campo_existe) {
						return array('success' => false, 'error' => "El campo '{$campo}' no existe en la tabla '{$tabla}'");
					}
					
					$datos_sanitizados[$campo_sanitizado] = $valor;
				}
				
				if ($existe_registro) {
					// UPDATE
					$where_array = array();
					if (is_array($key)) {
						foreach ($key as $campo => $valor) {
							$where_array[$campo] = $valor;
						}
					} else {
						$where_array[$key] = $datos[$key];
					}
					if (!empty($where) && is_array($where)) {
						foreach ($where as $campo => $valor) {
							$where_array[$campo] = $valor;
						}
					}

					
					$resultado = $wpdb->update(
						$tabla,
						$datos_sanitizados,
						$where_array
					);
					
					if ($resultado === false) {
						return array('success' => false, 'error' => 'Error al actualizar: ' . $wpdb->last_error);
					}
					
					// Retornar el ID existente
				if (is_array($key)) {
					// Para clave compuesta, retornar el primer valor
					return array('success' => true, 'id' => $id_existente, 'action' => 'update');
				} elseif (isset($datos[$key])) {
					// Si $datos[$key] existe, usarlo; si no, obtener de la base de datos
					return array('success' => true, 'id' => $datos[$key], 'action' => 'update');
				} else {
					// Obtener el valor de la columna $key desde la base de datos
					$valor_key = $wpdb->get_var($wpdb->prepare(
						"SELECT `{$key}` FROM `{$tabla}` WHERE " . implode(' AND ', array_map(function($campo) {
							return "`{$campo}` = %s";
						}, array_keys($where_array))),
						array_values($where_array)
					));
					
					if ($valor_key !== null) {
						return array('success' => true, 'id' => $valor_key, 'action' => 'update');
					} else {
						// Fallback: usar el ID existente que ya tenemos
						return array('success' => true, 'id' => $id_existente, 'action' => 'update');
					}
				}
					
				} else {
					// INSERT
					$resultado = $wpdb->insert(
						$tabla,
						$datos_sanitizados
					);
					
					if ($resultado === false) {
						return array('success' => false, 'error' => 'Error al insertar: ' . $wpdb->last_error);
					}
					
					// Retornar el ID insertado
					$nuevo_id = $wpdb->insert_id;
					
					// Si la clave no es 'id' y está en los datos, retornar ese valor
					if (!is_array($key) && $key !== 'id' && isset($datos[$key])) {
						return array('success' => true, 'id' => $datos[$key], 'action' => 'insert');
					}
					
					return array('success' => true, 'id' => $nuevo_id, 'action' => 'insert');
				}
				
			} catch (Exception $e) {
				return array('success' => false, 'error' => 'Excepción: ' . $e->getMessage());
			}
		}




		/**
		 * Devuelve la configuración del sidebar (categorías y tags) para el género del tag indicado por slug.
		 * - Orden por wp_sp_sidebar_tags.order_index DESC
		 * - Sin URL de categorías (solo encabezado + lista de tags con su URL)
		 *
		 * @param string|null $tag_slug  Slug de wp_sp_tags.slug. Si es null, se usa la URL actual. Fallback: 'girls'.
		 * @param int         $cache_ttl Segundos para WP Object Cache. 0 = sin cache.
		 * @return array
		 */
		function erp_get_sidebar_config_by_tag_slug(?string $tag_slug = 'girls', int $cache_ttl = 300): array
		{
			global $wpdb;

			// --- Resolver slug: null => URL actual; default 'girls'
			$slug_input = $tag_slug;
			if ($tag_slug === null) {
				$req_uri  = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
				$site_pref = parse_url(home_url('/'), PHP_URL_PATH) ?: '/';
				$path     = parse_url($req_uri, PHP_URL_PATH) ?: '/';
				if ($site_pref !== '/' && str_starts_with($path, $site_pref)) {
					$path = substr($path, strlen($site_pref));
				}
				$tag_slug = trim($path, '/') ?: 'girls';
			} else {
				$tag_slug = trim($tag_slug, " \t\n\r\0\x0B/") ?: 'girls';
			}

			$cache_key = 'erp_sidebar_conf_' . md5($tag_slug);
			if ($cache_ttl > 0) {
				$cached = wp_cache_get($cache_key, 'erp_live');
				if ($cached !== false) return $cached;
			}

			// Tablas
			$t_tags     = $wpdb->prefix . 'sp_tags';
			$t_sidebars = $wpdb->prefix . 'sp_sidebars';
			$t_map      = $wpdb->prefix . 'sp_sidebar_tags';

			// 1) tag -> género (si no existe, inferir del primer segmento; default girls)
			$tag_row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, gender
					FROM {$t_tags}
					WHERE slug = %s
						AND active = 1
					LIMIT 1",
					$tag_slug
				),
				ARRAY_A
			);

			$allowed = ['girls','males','couples','trans','men'];
			if (!empty($tag_row)) {
				$gender = $tag_row['gender'];
			} else {
				$first = strtolower(explode('/', $tag_slug)[0] ?? '');
				if ($first === 'men') $first = 'males';
				$gender = in_array($first, $allowed, true) ? $first : 'girls';
			}

			// 2) sidebar activo de ese género (si hay varios activos, coge el de id más alto)
			$sidebar_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id
					FROM {$t_sidebars}
					WHERE gender = %s
						AND active = 1
				ORDER BY id DESC
					LIMIT 1",
					$gender
				)
			);

			// Si no hay sidebar activo, devolver estructura mínima
			if (!$sidebar_id) {
				$res = [
					'gender'     => $gender,
					'sidebar_id' => 0,
					'page_url'   => $this->erp_lh_build_base_url_for_slug($slug_input, $tag_slug),
					'categories' => [],
					'updated_at' => current_time('mysql'),
				];
				if ($cache_ttl > 0) wp_cache_set($cache_key, $res, 'erp_live', $cache_ttl);
				return $res;
			}

			// 3) Traer ítems del sidebar (una única query) — ORDEN por st.order_index DESC
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT
						st.category                 AS category_key,
						COALESCE(st.anchor_text,'') AS anchor_text,
						st.order_index              AS item_order,
						t.id                        AS tag_id,
						t.name                      AS tag_name,
						t.slug                      AS tag_slug,
						t.icon_svg                  AS icon_svg,
						t.order_index               AS tag_order
					FROM {$t_map} st
					INNER JOIN {$t_tags} t
							ON t.id = st.id_tag
							AND t.active = 1
					WHERE st.id_sidebar = %d
					ORDER BY
						st.order_index DESC,      /* ← prioridad: orden del sidebar */
						t.order_index DESC,       /*   desempate por orden del tag */
						t.id DESC",
					$sidebar_id
				),
				ARRAY_A
			);

			// URL base de la “página” del slug (por si la usas en el front)
			$page_url = $this->erp_lh_build_base_url_for_slug($slug_input, $tag_slug);

			// URL para cada tag (ajusta si tu routing es distinto)
			$build_tag_url = static function (string $gender, string $slug): string {
				return home_url( trailingslashit($gender . '/' . sanitize_title($slug)) );
			};

			// 4) Agrupar por categoría (SIN url de categoría)
			$categories_map = []; // key => ['id','title','slug','tags'=>[]]
			foreach ($rows as $r) {
				// category puede ser NULL o string; tú ya controlas el título en tu versión
				$ckey_raw = $r['category_key'] ?? null;
				$ckey     = is_null($ckey_raw) ? '' : (string) $ckey_raw;

				if (!isset($categories_map[$ckey])) {
					// NOTA: no añado 'url' de categoría, solo encabezado
					$categories_map[$ckey] = [
						'id'    => $ckey,
						'title' => $ckey,                     // tu función ya resolvió "Sin categoría" si procede
						'slug'  => sanitize_title($ckey),     // opcional, útil para IDs/clases en el front
						'tags'  => [],
					];
				}

				$categories_map[$ckey]['tags'][] = [
					'id'          => (int) $r['tag_id'],
					'name'        => $r['tag_name'],
					'slug'        => $r['tag_slug'],
					'anchor_text' => ($r['anchor_text'] !== '' ? $r['anchor_text'] : $r['tag_name']),
					'icon_svg'    => $r['icon_svg'],
					'url'         => $build_tag_url($gender, $r['tag_slug']),
				];
			}

			// 5) Pasar a array respetando el orden de aparición (proviene de st.order_index DESC)
			//    Si quieres "vacía primero", muévela manualmente:
			$categories = [];
			if (array_key_exists('', $categories_map)) {
				// Si quieres que la vacía vaya al principio, descomenta la siguiente línea:
				// $categories[] = $categories_map[''];
				// unset($categories_map['']);
			}
			// Añade el resto en el orden de iteración original
			foreach ($categories_map as $k => $cat) {
				// Si moviste la vacía al principio arriba, sáltala aquí
				// if ($k === '') continue;
				$categories[] = $cat;
			}

			$res = [
				'gender'     => $gender,
				'sidebar_id' => $sidebar_id,
				'page_url'   => $page_url,
				'categories' => $categories,   // ← sin 'url' en categorías
				'updated_at' => current_time('mysql'),
			];

			if ($cache_ttl > 0) {
				wp_cache_set($cache_key, $res, 'erp_live', $cache_ttl);
			}
			return $res;
		}

		/**
		 * Reutilizo tu helper para construir la URL base de la página del slug.
		 * (Si ya lo tienes declarado, omite esta función).
		 */
		function erp_lh_build_base_url_for_slug(?string $slug_input, string $normalized_tag_slug): string
		{
			if ($slug_input === null) {
				$qid = get_queried_object_id();
				if ($qid) {
					$p = get_permalink($qid);
					if ($p) return $p;
				}
			}
			return home_url( trailingslashit($normalized_tag_slug) );
		}

		/* ===== FIN FUNCIONES PERSONALIZADAS ===== */
		
		/**
		 * Envía una respuesta JSON de éxito
		 * @param mixed $data Datos a enviar
		 * @param string $message Mensaje opcional
		 */
		
		/////Funciones Frontend

		public function menu_de_tags() {
			add_meta_box(
				'custom_menu_items',
				'Tags de LiveCams',
				[$this, 'menu_de_tags_funtions'],
				'nav-menus',
				'side',
				'default'
			);
		}

		public function menu_de_tags_url($row_or_slug) {
			// Acepta un objeto (con ->slug y ->id) o un string (slug directo).
			if (is_object($row_or_slug)) {
				$slug = !empty($row_or_slug->slug) ? $row_or_slug->slug : $row_or_slug->id;
			} else {
				// Si enviaron string, úsalo como slug; si viene vacío, no rompas:
				$slug = (string) $row_or_slug;
				if ($slug === '') {
					$slug = 'tag'; // fallback mínimo (o podrías lanzar un aviso)
				}
			}

			return home_url('/tags/' . sanitize_title($slug));
		}

		public function menu_de_tags_funtions() {
			global $wpdb;

			$table = $wpdb->prefix . 'sp_tags';
			$rows  = $wpdb->get_results(
				"SELECT id, name AS nombre, slug FROM {$table} ORDER BY nombre ASC"
			);

			// Panel con prefijo estándar del core
			$panel_id = 'posttype-livecams-tags';

			echo '<div id="'.esc_attr($panel_id).'" class="posttypediv">';
			echo '  <div id="tabs-panel-'.esc_attr($panel_id).'" class="tabs-panel tabs-panel-active">';
			echo '    <ul id="'.esc_attr($panel_id).'-checklist" class="categorychecklist form-no-clear">';

			if ( $rows ) {
				// Nonce estándar que consume nav-menus.php
				wp_nonce_field( 'add-menu_item', 'menu-settings-column-nonce' );

				foreach ( $rows as $row ) {
					// El título visible en el menú
					$title = $row->nombre ?: ('Item #'.$row->id);
					// URL destino del custom link
					$url   = $this->menu_de_tags_url( $row );

					// Usamos un índice temporal único y POSITIVO (el core no exige -1)
					$tmp   = (int) $row->id;

					echo '<li id="menu-item-'.esc_attr($tmp).'" class="menu-item">';
					echo '  <label class="menu-item-title">';

					// ⛳ IMPORTANTE: el value del checkbox DEBE ser único (usamos el id real)
					echo '    <input type="checkbox" class="menu-item-checkbox" name="menu-item['.$tmp.'][menu-item-object-id]" value="'.esc_attr($tmp).'"> ';
					echo      esc_html($title);
					echo '  </label>';

					// Bloque mínimo que espera el core para un Enlace personalizado
					echo '  <input type="hidden" class="menu-item-db-id" name="menu-item['.$tmp.'][menu-item-db-id]" value="0">';
					echo '  <input type="hidden" class="menu-item-object" name="menu-item['.$tmp.'][menu-item-object]" value="custom">';
					echo '  <input type="hidden" class="menu-item-parent-id" name="menu-item['.$tmp.'][menu-item-parent-id]" value="0">';
					echo '  <input type="hidden" class="menu-item-type" name="menu-item['.$tmp.'][menu-item-type]" value="custom">';
					echo '  <input type="hidden" class="menu-item-title" name="menu-item['.$tmp.'][menu-item-title]" value="'.esc_attr($title).'">';
					echo '  <input type="hidden" class="menu-item-url" name="menu-item['.$tmp.'][menu-item-url]" value="'.esc_url($url).'">';
					echo '  <input type="hidden" class="menu-item-status" name="menu-item['.$tmp.'][menu-item-status]" value="publish">';
					echo '  <input type="hidden" class="menu-item-classes" name="menu-item['.$tmp.'][menu-item-classes]" value="icon-web">';
					echo '  <input type="hidden" class="menu-item-xfn" name="menu-item['.$tmp.'][menu-item-xfn]" value="'.esc_url($row->slug).'">'; //andy se encarga
					echo '</li>';
				}
			} else {
				echo '<li><em>'.esc_html__('No hay elementos en la tabla personalizada.', 'custom-table-menu').'</em></li>';
			}

			echo '    </ul>';
			echo '  </div>';

			// Botón con el patrón exacto que usa wpNavMenu
			echo '  <p class="button-controls wp-clearfix">
						<span class="add-to-menu">
							<input type="submit"
								class="button-secondary submit-add-to-menu right"
								name="add-post-type-menu-item"
								id="submit-'.esc_attr($panel_id).'"
								value="'. esc_attr__('Añadir al menú', 'custom-table-menu') .'">
							<span class="spinner"></span>
						</span>
					</p>';

			echo '</div>';
		}

		public function save_menu_tags($menu_item) {
			if ($menu_item->object == 'custom_item') {
				$menu_item->title = get_post_meta($menu_item->object_id, '_custom_item_name', true);
			}
			return $menu_item;
		}

		public function header_page($datos = null){ 
			require_once 'templates_page/parts/header.php';
		}

		public function footer_page(){
			require_once 'templates_page/parts/footer.php';
		}

		public function sidebar_page(){
			require_once 'templates_page/parts/sidebar.php';
		}

		public function content_page(){
			global $post;
			$slug = $post->post_name ?? '404';
			$fileDefault = LIVEHDCAMS_PATH . "/templates_page/__default.php";
			$file = LIVEHDCAMS_PATH . "/templates_page/{$slug}.php";
			if(file_exists($file)){
				include $file;
			}else{
				include $fileDefault;
			}
		}

		public function new_templates($template){
			// Si la página ya tiene un "page template" de tema, respetar.
			if (is_page_template()) {
				return $template;
			}

			global $post, $adpnsy, $info;
			$adpnsy = $this;
			$info   = self::info();

			// Para la página con slug "profile" usar el layout standalone del plugin.
			if (is_page() && isset($post->post_name) && $post->post_name === 'profile') {
				return LIVEHDCAMS_PATH . '/live_profile_standalone.php';
			}

			// Para todo lo demás, mantener el layout global por defecto.
			return LIVEHDCAMS_PATH . '/live_default_page.php';
		}

		public function icons_menu_web_header( $title, $item, $args, $depth ) {
			$class = $item->classes ?? [];
			if(in_array('icon-web', $class)){
				$title = '<span>' . $class[1] . '</span>' . $title;
			}
			return $title;
		}

	}

	// === URL bonita /profile/{username}/ ===============================
	add_action('init', function () {
		add_rewrite_rule('^profile/([^/]+)/?$', 'index.php?pagename=profile&user=$matches[1]', 'top');
	});
	add_filter('query_vars', function ($vars) {
		if (!in_array('user', $vars, true)) $vars[] = 'user';
		return $vars;
	});
	register_activation_hook(__FILE__, function () { flush_rewrite_rules(); });
	register_deactivation_hook(__FILE__, function () { flush_rewrite_rules(); });

	// === Forzar plantilla standalone para la página con slug "profile" ===
	add_filter('template_include', function ($template) {
		if (is_page('profile')) {
			$base = defined('LIVEHDCAMS_PATH') ? LIVEHDCAMS_PATH : plugin_dir_path(__FILE__);
			if (substr($base, -1) !== DIRECTORY_SEPARATOR) $base .= DIRECTORY_SEPARATOR;

			$standalone = $base . 'live_profile_standalone.php';
			if (file_exists($standalone)) {
				return $standalone; // corta la cadena de resolución de templates aquí
			}
		}
		return $template; // resto de páginas siguen normal
	}, 9999);

	// === Instancia global (sin if, como en tu estructura) ==============
	$GLOBALS['adpnsy'] = new adpnsy();
}




