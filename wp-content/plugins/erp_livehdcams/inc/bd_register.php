<?php 

	$adpnsy_db = get_option("adpnsy_db", 0);
	$adpnsy_db_fix = get_option("adpnsy_db_fix", 0);
	$adpnsy_dir = get_option("adpnsy_dir", 0);
	$adpnsy_roles = get_option("adpnsy_roles", 0);


	///BD
	// if($adpnsy_db < 1){
	// 	$this->table(
    // 		'TU_TABLA',
    // 		[
	// 			"`id` bigint(20) AUTO_INCREMENT NOT NULL",
	// 			.........
	// 			"PRIMARY KEY (`id`)"
	// 		]
    // 	);
	// 	update_option("adpnsy_db", 1);
	// }


	//FIX
	// if($adpnsy_db_fix < 1){
	// 	$this->alter('TU_TABLA', 'NUEVO_CAMPO', "int(1) NOT NULL DEFAULT '1'");
	// 	update_option("adpnsy_db_fix", 1);
	// }


	//DIR
	// if($adpnsy_dir < 1){
	// 	require_once ADPNSY_PATH . "/admin_files.php";
	// 	$files = new admin_panel_files();
	// 	$files->crearCarpeta(WP_CONTENT_DIR . "/erp");
	// 	$files->crearCarpeta(WP_CONTENT_DIR . "/erp/imagenes");
	// 	update_option("adpnsy_dir", 1);
	// }

	
	//ROLES
	// if($adpnsy_roles  < 1 ) {
	// 	add_role( 'TU_ROL', 'Tu Rol', array( 'read' => true, 'level_0' => true ) );
	// 	update_option("adpnsy_roles", 1);
    // }