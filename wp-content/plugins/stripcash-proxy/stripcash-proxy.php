<?php
/**
 * Plugin Name: StripCash Proxy (WP)
 * Description: Proxy seguro para consumir go.stripcash.com desde el frontend evitando CORS. NO expone tu token al navegador.
 * Version:     1.0.0
 * Author:      Tú
 */

if (!defined('ABSPATH')) exit;

  // define('STRIPCASH_TOKEN', 'e664066408f3d5ef5301');//API Key para stripsex.chat
  // define('STRIPCASH_TOKEN', 'dd90483239769bef440f');//API Key para livehdcams.net
/**
 * Función para obtener configuración desde la base de datos
 */
function sp_get_config_value($config_key) {
  global $wpdb;
  
  $table_name = $wpdb->prefix . 'sp_site_config';
  $result = $wpdb->get_var($wpdb->prepare(
    "SELECT config_value FROM {$table_name} WHERE config_key = %s",
    $config_key
  ));
  return $result;
}

/**
 * CONFIG: Obtiene el token de StripCash desde la base de datos.
 * Fallback a variable de entorno o token por defecto.
 */
function sp_get_stripcash_token() {
  // Primero intenta obtener desde la base de datos
  $token_from_db = sp_get_config_value('config_api_key');
  if (!empty($token_from_db)) {
    return $token_from_db;
  }
  
  // Fallback a constante definida (si existe)
  if (defined('STRIPCASH_TOKEN')) return STRIPCASH_TOKEN;
  
  // Fallback a variable de entorno
  $env = getenv('STRIPCASH_TOKEN');
  if ($env) return $env;
  
  // Token por defecto como último recurso
  return 'dd90483239769bef440f'; // API Key para livehdcams.net
}

/**
 * CONFIG: Obtiene el dominio de la API desde la base de datos.
 * Fallback a dominio por defecto.
 */
function sp_get_api_domain() {
  // Primero intenta obtener desde la base de datos
  $domain_from_db = sp_get_config_value('api_domain');
  if (!empty($domain_from_db)) {
    return $domain_from_db;
  }
  
  // Fallback a dominio por defecto
  return 'go.stripcash.com';
}

/**
 * CORS para el endpoint del proxy.
 * Ajusta $allowed_origins a tu(s) dominio(s) de frontend.
 */
add_action('rest_api_init', function() {
  register_rest_route('myproxy/v1', '/stripcash', [
    'methods'  => WP_REST_Server::READABLE, // GET
    'callback' => 'sp_stripcash_proxy_get',
    'permission_callback' => 'sp_stripcash_permission',
    'args' => [
      'path' => [
        'required' => true,
        'type'     => 'string',
        'description' => 'Ruta relativa bajo /app (ej: models-ext/models)',
      ],
      'query' => [
        'required' => false,
        'type'     => 'string',
        'description' => 'Querystring sin ?, ej: userId=abc&foo=bar',
      ],
    ],
  ]);

  register_rest_route('myproxy/v1', '/stripcash', [
    'methods'  => WP_REST_Server::CREATABLE, // POST
    'callback' => 'sp_stripcash_proxy_post',
    'permission_callback' => 'sp_stripcash_permission',
    'args' => [
      'path' => [
        'required' => true,
        'type'     => 'string',
      ],
      'body' => [
        'required' => false,
        'type'     => 'object',
      ],
    ],
  ]);
});

/**
 * Permiso: por defecto, permite a cualquier visitante.
 * RECOMENDADO: exigir login o nonce según tu caso.
 */
function sp_stripcash_permission( $request ) {
  // Ejemplo endurecido: exigir usuario logueado
  // return is_user_logged_in();

  // Opción: validar nonce (si lo envías en header X-WP-Nonce)
  // return wp_verify_nonce( $request->get_header('X-WP-Nonce'), 'wp_rest' );

  return true; // DEV: abierto
}

/**
 * Añade cabeceras CORS a las respuestas del namespace myproxy/v1
 */
add_action('rest_pre_serve_request', function($served, $result, $request, $server) {
  $route = $request->get_route();
  if (strpos($route, '/myproxy/v1/stripcash') !== false) {
    $allowed_origins = [
      get_site_url(),            // el propio WP
      'http://localhost',
      'http://localhost:3000',   // ajusta a tu puerto
      'http://127.0.0.1:5173',   // Vite ejemplo
      'http://stripsex.chat',    // stripsex.chat
      'http://livehdcams.net'    // livehdcams.net
    ];
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    if (in_array($origin, $allowed_origins, true)) {
      header('Access-Control-Allow-Origin: ' . $origin);
      header('Vary: Origin');
    }
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Headers: Content-Type, X-WP-Nonce');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
  }
  return $served;
}, 10, 4);

/**
 * Limpia y compone URL destino
 */
function sp_build_stripcash_url($path_raw, $query_raw = '') {
  // Solo permitir rutas bajo /app
  $path = ltrim($path_raw, "/");
  // Sanea rudimentariamente la ruta (sin ..)
  $path = preg_replace('#\.+/#', '', $path);

//   $base = 'https://go.stripcash.com/api/models';
  // $base = 'https://go.stripcash.com/app/models-ext/models';
  // $base = 'https://go.stripcash.com/app/';
  // $base = 'https://go.rmhfrtnd.com/app/'; // Dominio hardcodeado anterior
  $base = 'https://' . sp_get_api_domain() . '/app/';
  
  // Si path está vacío, usar solo la base
  if (empty($path)) {
    $url = $base;
  } else {
    $url = trailingslashit($base) . $path;
  }
  
  if (!empty($query_raw)) {
    // Acepta query preformado o arma desde array si prefieres
    $url .= (strpos($url, '?') === false ? '?' : '&') . $query_raw;
  }
  return $url;
}

/**
 * GET proxy
 * Ej: /wp-json/myproxy/v1/stripcash?path=models-ext/models&query=userId=XYZ
 */
function sp_stripcash_proxy_get( WP_REST_Request $request ) {
  $token = sp_get_stripcash_token();
  if (empty($token)) {
    return new WP_REST_Response(['error' => 'Falta STRIPCASH_TOKEN en servidor'], 500);
  }

  $path  = sanitize_text_field( $request->get_param('path') );
  $query = sanitize_text_field( $request->get_param('query') ); // ej: userId=abc&foo=1
  $url   = sp_build_stripcash_url($path, $query);

  $args = [
    'timeout' => 20,
    'headers' => [
      'Authorization' => 'Bearer ' . $token,
      'Accept'        => 'application/json',
    ],
  ];
  $resp = wp_remote_get($url, $args);

  if (is_wp_error($resp)) {
    return new WP_REST_Response(['error' => $resp->get_error_message()], 500);
  }

  $status = wp_remote_retrieve_response_code($resp);
  $body   = wp_remote_retrieve_body($resp);

  // Devuelve transparente JSON si viene como JSON
  $data = json_decode($body, true);
  if (json_last_error() === JSON_ERROR_NONE) {
    return new WP_REST_Response($data, $status);
  }
  // Si no es JSON, devuelve texto
  return new WP_REST_Response($body, $status);
}

/**
 * POST proxy
 * Ej: POST /wp-json/myproxy/v1/stripcash  { "path": "some/endpoint", "body": { ... } }
 */
function sp_stripcash_proxy_post( WP_REST_Request $request ) {
  $token = sp_get_stripcash_token();
  if (empty($token)) {
    return new WP_REST_Response(['error' => 'Falta STRIPCASH_TOKEN en servidor'], 500);
  }

  $path = sanitize_text_field( $request->get_param('path') );
  $url  = sp_build_stripcash_url($path, '');

  $body = $request->get_param('body');
  if (!is_array($body)) $body = [];

  $args = [
    'timeout' => 30,
    'headers' => [
      'Authorization' => 'Bearer ' . $token,
      'Accept'        => 'application/json',
      'Content-Type'  => 'application/json',
    ],
    'body' => wp_json_encode($body),
    'method' => 'POST',
  ];

  $resp = wp_remote_request($url, $args);
  if (is_wp_error($resp)) {
    return new WP_REST_Response(['error' => $resp->get_error_message()], 500);
  }

  $status = wp_remote_retrieve_response_code($resp);
  $body   = wp_remote_retrieve_body($resp);

  $data = json_decode($body, true);
  if (json_last_error() === JSON_ERROR_NONE) {
    return new WP_REST_Response($data, $status);
  }
  return new WP_REST_Response($body, $status);
}
