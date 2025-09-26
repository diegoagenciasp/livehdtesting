<?php
//Incluir el registro de tablas y rutas
include LIVEHDCAMS_PATH . "/inc/bd_list.php";

//modificar orden
  if ( $operacion == 5 ) {
    $raw   = isset($_REQUEST['ordenamiento'])
          ? sanitize_text_field( wp_unslash($_REQUEST['ordenamiento']) )
          : '';
    $offset  = isset($_REQUEST['offset']) ? intval($_REQUEST['offset']) : 0;
    $length  = isset($_REQUEST['length']) ? intval($_REQUEST['length']) : 0;
    $orderDir = isset($_REQUEST['orderDir'])
          ? sanitize_key($_REQUEST['orderDir'])
          : 'asc';
    $ids = array_filter( array_map( 'intval', explode( ',', $raw ) ) );
    if ( empty( $ids ) ) {
      $this->send_json_error( 'No se recibió un orden válido.' );
    }
    global $wpdb;
    $id_field  = 'id';
    $orden_field = 'order_index';
    $count_rows = count( $ids );
    $cases = [];
    foreach ( $ids as $pos => $id ) {
      if ( 'asc' === $orderDir ) {
        $globalPos = $offset + $pos;
      } else {
        $globalPos = $offset + ( $count_rows - 1 - $pos );
      }
      $cases[] = $wpdb->prepare( "WHEN %d THEN %d", $id, $globalPos );
    }
    $cases_sql = implode( ' ', $cases );
    $in_list = implode( ',', $ids );
    $sql = "
      UPDATE {$tabla_tags}
      SET {$orden_field} = CASE {$id_field}
        {$cases_sql}
      END
      WHERE {$id_field} IN ({$in_list})
    ";
    $updated = $wpdb->query( $sql );
    if ( false === $updated ) {
      $this->send_json_error( 'Error al actualizar en la base de datos.' );
    } else {
      $this->send_json_success( 'Ordenado correctamente', [] );
    }
  }

  //Obtener config_api_userid desde la base de datos
if ($operacion == 11) {
    // global $wpdb;
    // $table_name = $wpdb->prefix . 'sp_site_config';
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
