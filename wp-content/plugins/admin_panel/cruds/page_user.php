


<div class="breadcrumbs">
  <div class="container">
    <div class="row">
      <div class="col s12">
        <div class="crud_header">
          <h5><?=__("Perfil de usuario", 'adpnsy');?></h5>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
    global $crud_sytem_user, $wpdb;
    $crud = $crud_sytem_user[2];
    $data_crud = ADPNSY_CRUD . "/{$crud}.json";
    if(file_exists($data_crud)){
        $key = $crud_sytem_user[1];
        $user_id = get_current_user_id();
        $data_crud = file_get_contents($data_crud);
        $data_crud = json_decode($data_crud, true);
        $user_system = $data_crud['capability']['user_system'];
        $bd = $wpdb->prefix . $data_crud['data_base'];
        $datos = $wpdb->get_row("SELECT * FROM $bd WHERE $key = {$user_id}", ARRAY_A);
        unset($datos['create_adpn']);
        unset($datos['update_adpn']);
        if($datos){
            $columnas = [];
            $js_data = $this->crud_js_tabla($data_crud, false);
            $js_data = $js_data["extras"];
            unset($js_data["crud_list"]);
            foreach($data_crud['columns'] as $id => $col){
                if(isset($col['user_system']) && $col['user_system']){
                    $columnas[$id] = [
                        "name" => __($col['name'], 'erp-adpnsy'),
                        "value" => $datos[$id],
                        "tipo" => $col['tipo'],
                        "icon" => $col['icon'],
                        "default" => $col['default'] ?? null,
                        "valid_save" => $col['valid_save'] ?? null,
                        "attr_crud" => $col['attr_crud'] ?? null,
                        "required" => $col['required'] ?? false,
                    ];
                }
            }

            ?>
            <script>
                const crud = '<?=$crud?>';
                const unik = '<?=wp_create_nonce($crud);?>';
                const password_change = <?=(isset($user_system["password_change"])&&$user_system["password_change"]===true)?'"'.__('Cambiar contraseña', 'adpnsy').'"':'false';?>;
                const columnas = <?php echo json_encode($columnas);?>;
                let _send = <?=json_encode($datos);?>;
                <?php foreach($js_data as $key => $val){ ?>
                    window['<?=$key;?>'] = <?php echo json_encode($val);?>;
                <?php } ?>
            </script>
            <div id="user_perfil_crud"></div>
            <div id="user_perfil_crud_password"></div>
        <?php }else{
            echo __("Usuario no encontrado", 'adpnsy');
        }
    }else{
        echo __("No se encontró los archivos necesario para su funcionamiento", 'adpnsy');
    }

?>


