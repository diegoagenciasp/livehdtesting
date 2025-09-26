<?php 

	global $wpdb;

	#tablas
	// $tabla_XXXXXXXX = $wpdb->prefix . "sp_XXXXXXXX";
	$tabla_models_app = $wpdb->prefix . "ap_models";//Modelos de la app para realizar sistema de caché
	$tabla_models_scraping = $wpdb->prefix . "sc_models";//Modelos Scraping
	$tabla_models = $wpdb->prefix . "sp_models";
	$tabla_models_tags = $wpdb->prefix . "sp_models_tags";
	$tabla_tags = $wpdb->prefix . "sp_tags";
	$tabla_affiliate_config = $wpdb->prefix . "sp_affiliate_config";
	$tabla_sidebars = $wpdb->prefix . "sp_sidebars";
	$tabla_sidebar_tags = $wpdb->prefix . "sp_sidebar_tags";
	$tabla_site_config = $wpdb->prefix . "sp_site_config";


	#directorios
	$path_imagenes = WP_CONTENT_DIR . "/erp_agenciasp/imagenes";

	#urls
	$url_imagenes = content_url("/erp_agenciasp/imagenes");
