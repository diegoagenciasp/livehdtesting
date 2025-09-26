<?php
/**
 * Template para la gestión de sidebars
 * Panel de administración para configurar sidebars por género mediante Drag & Drop
 */

if (!defined('ABSPATH')) exit;

// Verificar permisos
if (!current_user_can('administrator')) {
    wp_die('No tienes permisos para acceder a esta página.');
}

// Obtener el género seleccionado (por defecto 'girls')
$selected_gender = isset($_GET['gender']) ? sanitize_text_field($_GET['gender']) : 'girls';
$valid_genders = ['girls', 'males', 'couples', 'trans'];

if (!in_array($selected_gender, $valid_genders)) {
    $selected_gender = 'girls';
}
// Títulos por género
$gender_titles = [
    'girls' => 'Chicas',
    'males' => 'Chicos', 
    'couples' => 'Parejas',
    'trans' => 'Trans'
];
include LIVEHDCAMS_PATH . "/inc/bd_list.php";
$tags = $this->erp_query($tabla_tags, ['order' => 'order_index DESC']);
$options_tag_outstanding=['girls'=>[''=>'Selecciona un tag'],'males'=>[''=>'Selecciona un tag'],'couples'=>[''=>'Selecciona un tag'],'trans'=>[''=>'Selecciona un tag']];
// $options_tag_outstanding_all['']='Selecciona algun tag';
$options_tag_outstanding_all=[];
foreach ($tags as $tag) {
    $options_tag_outstanding[$tag->gender][$tag->api_value] = $tag->name;
    $options_tag_outstanding_all[$tag->api_value] = $tag->name;
}
$api_dicts = $this->get_array_stripcash_API('/api/dicts');

// Array de conversión de códigos de país a nombres completos
$country_names = [
    'ad' => 'Andorra',
    'ae' => 'Emiratos Árabes Unidos',
    'af' => 'Afganistán',
    'ag' => 'Antigua y Barbuda',
    'ai' => 'Anguila',
    'al' => 'Albania',
    'am' => 'Armenia',
    'ao' => 'Angola',
    'aq' => 'Antártida',
    'ar' => 'Argentina',
    'as' => 'Samoa Americana',
    'at' => 'Austria',
    'au' => 'Australia',
    'aw' => 'Aruba',
    'ax' => 'Islas Åland',
    'az' => 'Azerbaiyán',
    'ba' => 'Bosnia y Herzegovina',
    'bb' => 'Barbados',
    'bd' => 'Bangladesh',
    'be' => 'Bélgica',
    'bf' => 'Burkina Faso',
    'bg' => 'Bulgaria',
    'bh' => 'Baréin',
    'bi' => 'Burundi',
    'bj' => 'Benín',
    'bl' => 'San Bartolomé',
    'bm' => 'Bermudas',
    'bn' => 'Brunéi',
    'bo' => 'Bolivia',
    'bq' => 'Bonaire, San Eustaquio y Saba',
    'br' => 'Brasil',
    'bs' => 'Bahamas',
    'bt' => 'Bután',
    'bv' => 'Isla Bouvet',
    'bw' => 'Botsuana',
    'by' => 'Bielorrusia',
    'bz' => 'Belice',
    'ca' => 'Canadá',
    'cc' => 'Islas Cocos',
    'cd' => 'República Democrática del Congo',
    'cf' => 'República Centroafricana',
    'cg' => 'República del Congo',
    'ch' => 'Suiza',
    'ci' => 'Costa de Marfil',
    'ck' => 'Islas Cook',
    'cl' => 'Chile',
    'cm' => 'Camerún',
    'cn' => 'China',
    'co' => 'Colombia',
    'cr' => 'Costa Rica',
    'cu' => 'Cuba',
    'cv' => 'Cabo Verde',
    'cw' => 'Curazao',
    'cx' => 'Isla de Navidad',
    'cy' => 'Chipre',
    'cz' => 'República Checa',
    'de' => 'Alemania',
    'dj' => 'Yibuti',
    'dk' => 'Dinamarca',
    'dm' => 'Dominica',
    'do' => 'República Dominicana',
    'dz' => 'Argelia',
    'ec' => 'Ecuador',
    'ee' => 'Estonia',
    'eg' => 'Egipto',
    'eh' => 'Sahara Occidental',
    'er' => 'Eritrea',
    'es' => 'España',
    'et' => 'Etiopía',
    'fi' => 'Finlandia',
    'fj' => 'Fiyi',
    'fk' => 'Islas Malvinas',
    'fm' => 'Micronesia',
    'fo' => 'Islas Feroe',
    'fr' => 'Francia',
    'ga' => 'Gabón',
    'gb' => 'Reino Unido',
    'gd' => 'Granada',
    'ge' => 'Georgia',
    'gf' => 'Guayana Francesa',
    'gg' => 'Guernsey',
    'gh' => 'Ghana',
    'gi' => 'Gibraltar',
    'gl' => 'Groenlandia',
    'gm' => 'Gambia',
    'gn' => 'Guinea',
    'gp' => 'Guadalupe',
    'gq' => 'Guinea Ecuatorial',
    'gr' => 'Grecia',
    'gs' => 'Islas Georgias del Sur y Sandwich del Sur',
    'gt' => 'Guatemala',
    'gu' => 'Guam',
    'gw' => 'Guinea-Bisáu',
    'gy' => 'Guyana',
    'hk' => 'Hong Kong',
    'hm' => 'Islas Heard y McDonald',
    'hn' => 'Honduras',
    'hr' => 'Croacia',
    'ht' => 'Haití',
    'hu' => 'Hungría',
    'id' => 'Indonesia',
    'ie' => 'Irlanda',
    'il' => 'Israel',
    'im' => 'Isla de Man',
    'in' => 'India',
    'io' => 'Territorio Británico del Océano Índico',
    'iq' => 'Irak',
    'ir' => 'Irán',
    'is' => 'Islandia',
    'it' => 'Italia',
    'je' => 'Jersey',
    'jm' => 'Jamaica',
    'jo' => 'Jordania',
    'jp' => 'Japón',
    'ke' => 'Kenia',
    'kg' => 'Kirguistán',
    'kh' => 'Camboya',
    'ki' => 'Kiribati',
    'km' => 'Comoras',
    'kn' => 'San Cristóbal y Nieves',
    'kp' => 'Corea del Norte',
    'kr' => 'Corea del Sur',
    'kw' => 'Kuwait',
    'ky' => 'Islas Caimán',
    'kz' => 'Kazajistán',
    'la' => 'Laos',
    'lb' => 'Líbano',
    'lc' => 'Santa Lucía',
    'li' => 'Liechtenstein',
    'lk' => 'Sri Lanka',
    'lr' => 'Liberia',
    'ls' => 'Lesoto',
    'lt' => 'Lituania',
    'lu' => 'Luxemburgo',
    'lv' => 'Letonia',
    'ly' => 'Libia',
    'ma' => 'Marruecos',
    'mc' => 'Mónaco',
    'md' => 'Moldavia',
    'me' => 'Montenegro',
    'mf' => 'San Martín',
    'mg' => 'Madagascar',
    'mh' => 'Islas Marshall',
    'mk' => 'Macedonia del Norte',
    'ml' => 'Malí',
    'mm' => 'Myanmar',
    'mn' => 'Mongolia',
    'mo' => 'Macao',
    'mp' => 'Islas Marianas del Norte',
    'mq' => 'Martinica',
    'mr' => 'Mauritania',
    'ms' => 'Montserrat',
    'mt' => 'Malta',
    'mu' => 'Mauricio',
    'mv' => 'Maldivas',
    'mw' => 'Malaui',
    'mx' => 'México',
    'my' => 'Malasia',
    'mz' => 'Mozambique',
    'na' => 'Namibia',
    'nc' => 'Nueva Caledonia',
    'ne' => 'Níger',
    'nf' => 'Isla Norfolk',
    'ng' => 'Nigeria',
    'ni' => 'Nicaragua',
    'nl' => 'Países Bajos',
    'no' => 'Noruega',
    'np' => 'Nepal',
    'nr' => 'Nauru',
    'nu' => 'Niue',
    'nz' => 'Nueva Zelanda',
    'om' => 'Omán',
    'pa' => 'Panamá',
    'pe' => 'Perú',
    'pf' => 'Polinesia Francesa',
    'pg' => 'Papúa Nueva Guinea',
    'ph' => 'Filipinas',
    'pk' => 'Pakistán',
     'pl' => 'Polonia',
     'pm' => 'San Pedro y Miquelón',
     'pn' => 'Islas Pitcairn',
     'pr' => 'Puerto Rico',
     'ps' => 'Palestina',
     'pt' => 'Portugal',
     'pw' => 'Palaos',
     'py' => 'Paraguay',
     'qa' => 'Catar',
     're' => 'Reunión',
     'ro' => 'Rumania',
     'rs' => 'Serbia',
     'ru' => 'Rusia',
     'rw' => 'Ruanda',
     'sa' => 'Arabia Saudí',
     'sb' => 'Islas Salomón',
     'sc' => 'Seychelles',
     'sd' => 'Sudán',
     'se' => 'Suecia',
     'sg' => 'Singapur',
     'sh' => 'Santa Elena',
     'si' => 'Eslovenia',
     'sj' => 'Svalbard y Jan Mayen',
     'sk' => 'Eslovaquia',
     'sl' => 'Sierra Leona',
     'sm' => 'San Marino',
     'sn' => 'Senegal',
     'so' => 'Somalia',
     'sr' => 'Surinam',
     'ss' => 'Sudán del Sur',
     'st' => 'Santo Tomé y Príncipe',
     'sv' => 'El Salvador',
     'sx' => 'Sint Maarten',
     'sy' => 'Siria',
     'sz' => 'Esuatini',
     'tc' => 'Islas Turcas y Caicos',
     'td' => 'Chad',
     'tf' => 'Territorios Australes Franceses',
     'tg' => 'Togo',
     'th' => 'Tailandia',
     'tj' => 'Tayikistán',
     'tk' => 'Tokelau',
     'tl' => 'Timor Oriental',
     'tm' => 'Turkmenistán',
     'tn' => 'Túnez',
     'to' => 'Tonga',
     'tr' => 'Turquía',
     'tt' => 'Trinidad y Tobago',
     'tv' => 'Tuvalu',
     'tw' => 'Taiwán',
     'tz' => 'Tanzania',
     'ua' => 'Ucrania',
     'ug' => 'Uganda',
     'um' => 'Islas Ultramarinas de Estados Unidos',
     'us' => 'Estados Unidos',
     'uy' => 'Uruguay',
     'uz' => 'Uzbekistán',
     'va' => 'Ciudad del Vaticano',
     'vc' => 'San Vicente y las Granadinas',
     've' => 'Venezuela',
     'vg' => 'Islas Vírgenes Británicas',
     'vi' => 'Islas Vírgenes de los Estados Unidos',
     'vn' => 'Vietnam',
     'vu' => 'Vanuatu',
     'wf' => 'Wallis y Futuna',
     'ws' => 'Samoa',
     'ye' => 'Yemen',
     'yt' => 'Mayotte',
     'za' => 'Sudáfrica',
     'zm' => 'Zambia',
     'zw' => 'Zimbabue'
 ];

$opt_paises = [];
if (isset($api_dicts['country'])) {
    foreach ($api_dicts['country'] as $pais) {
        // Si existe el nombre del país en nuestro array, lo usamos; si no, usamos el código
        $nombre_pais = isset($country_names[strtolower($pais)]) ? $country_names[strtolower($pais)] : strtoupper($pais);
        $opt_paises[$pais] = $nombre_pais;
    }
}

// var_dump($api_dicts);exit;
// $tag_outstanding_description = 'Si se rellena el destacado aparecerá una sección en la página del género con los modelos pertenecientes al tag.';
$tag_outstanding_description = 'Los destacados aparecerán en una sección en la página principal con los modelos pertenecientes al tag. Puedes seleccionar más de un tag.';
$site_config_default = array(
    // 'domain' => [
    //     'title' => 'Configuración de dominio',
    //     'inputs' => [
    //         'current_domain' => ['label' => 'Dominio del sitio','type' => 'text', 'description' => 'Dominio del sitio', 'value'=>home_url()],
    //     ]
    // ],
    'api' => [
        'title' => 'Configuración de API',
        'inputs' => [
            'api_domain' => ['label' => 'Dominio de API','type' => 'text', 'description' => 'Dominio de API (En la documentación de la api al principio ponia el dominio go.stripcash.com luego cambiaron a go.rmhfrtnd.com y despues pone go.{proxyUrl})', 'value'=>'go.stripcash.com'],
            'config_api_key' => ['label' => 'API Key','type' => 'password', 'description' => 'API Key', 'value'=>'dd90483239769bef440f'],
            'config_api_userid' => ['label' => 'API User ID','type' => 'password', 'description' => 'API User ID', 'value'=>'2e5a259f861addfb31a539234234156f2e412653e1e9e291caf829a5c53ceb9b'],
            'models_cache_ttl' => ['label' => 'Caché de APP','type' => 'number', 'description' => 'Establece el tiempo en segundos durante el que mostrará caché en lugar de consultar a la APP de modelos', 'value'=>300],
        ]
    ],
    'tag-outstanding' => [
        'title' => 'Configuración de secciones de home',
        'inputs' => [
            'tag_outstanding_home' => ['label' => 'Tags destacados','type' => 'multiselect','options' => $options_tag_outstanding_all, 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_girls_1' => ['label' => 'Tag destacado para chicas 1','type' => 'select','options' => $options_tag_outstanding['girls'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_girls_2' => ['label' => 'Tag destacado para chicas 2','type' => 'select','options' => $options_tag_outstanding['girls'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_males_1' => ['label' => 'Tag destacado para chicos 1','type' => 'select','options' => $options_tag_outstanding['males'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_males_2' => ['label' => 'Tag destacado para chicos 2','type' => 'select','options' => $options_tag_outstanding['males'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_couples_1' => ['label' => 'Tag destacado para parejas 1','type' => 'select','options' => $options_tag_outstanding['couples'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_couples_2' => ['label' => 'Tag destacado para parejas 2','type' => 'select','options' => $options_tag_outstanding['couples'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_trans_1' => ['label' => 'Tag destacado para trans 1','type' => 'select','options' => $options_tag_outstanding['trans'], 'description' => $tag_outstanding_description, 'value'=>''],
            // 'tag_outstanding_trans_2' => ['label' => 'Tag destacado para trans 2','type' => 'select','options' => $options_tag_outstanding['trans'], 'description' => $tag_outstanding_description, 'value'=>''],
        ]
    ],
    'icons' => [
        'title' => 'Configuración de iconos',
        'inputs' => [
            'icons_enabled' => ['label' => 'Activar iconos','type' => 'boolean', 'description' => 'Activar etiquetas en los modelos como NEW, emisión móvil,...', 'value'=>''],
            // 'tag_new_enabled' => ['label' => 'Activar etiqueta NEW','type' => 'boolean', 'description' => 'Activar etiqueta “NEW” en modelos nuevos', 'value'=>''],
            // 'tag_broadcast_mobile_enabled' => ['label' => 'Activar icono de emisión móvil','type' => 'boolean', 'description' => 'Activar icono de emisión móvil', 'value'=>''],
        ]
    ],
    'seo' => [
        'title' => 'Configuración de SEO',
        'inputs' => [
            'google_analytics_code' => ['label' => 'Código de Google Analytics en cabecera','type' => 'textarea', 'description' => 'Código de Google Analytics en cabecera', 'value'=>''],
            'seo_global_meta_title' => ['label' => 'Metadata title global','type' => 'text', 'description' => 'Metadata title SEO para secciones no definidas', 'value'=>''],
            'seo_global_meta_description' => ['label' => 'Metadata description global','type' => 'textarea', 'description' => 'Metadata description SEO para secciones no definidas', 'value'=>''],
            'seo_tags_global_meta_title' => ['label' => 'Metadata title SEO para /tags/ global','type' => 'text', 'description' => 'Metadata title SEO para /tags/ global', 'value'=>''],
            'seo_tags_global_meta_description' => ['label' => 'Metadata description SEO para /tags/ global','type' => 'textarea', 'description' => 'Metadata description SEO para /tags/ global', 'value'=>''],
            'seo_alt_pattern' => ['label' => 'Patrón para el atributo ALT de imágenes ','type' => 'text', 'description' => 'Patrón para el atributo ALT de imágenes (ej: $username live sex cam)', 'value'=>''],
        ]
    ],
    'link' => [
        'title' => 'Configuración de botones',
        'inputs' => [
            'button_register_color' => ['label' => 'Color del botón “Crear cuenta”','type' => 'color', 'description' => 'Color del botón “Crear cuenta”', 'value'=>''],
        ]
    ],
    'regional' => [
        'title' => 'Configuración regional global',
        'inputs' => [
            'country_management_agegate' => ['label' => 'Activar age-gate para','type' => 'multiselect','options' => $opt_paises, 'description' => 'Esto hará que, cuando el cliente provenga de alguno de los países seleccionados, las imágenes aparezcan blureadas y aparezca un mensaje pop que invite al usuario a verificar su edad con un enlace hacia la misma URL en la que está, pero en el dominio livehdcams.one', 'value'=>''],
            // 'country_management' => ['label' => 'Gestión de países', 'type' => 'country_manager', 'description' => 'Configurar restricciones por país (emborronar o bloquear)', 'value' => '']
        ]
    ],
);
$site_config_bd = $this->erp_query($tabla_site_config,['return' => 'array']);
$site_config = [];
foreach ($site_config_bd as $item) {
    $site_config[$item['config_key']] = $item;
    // if (substr($item['config_key'],0,14)=='blur_by_region') {
    //     $iso_pais=substr($item['config_key'],14);
    //     $site_config_default[$category]['inputs'][$item['config_key']] = ['label' => 'Emborronar imágenes en '.$iso_pais,'type' => 'boolean', 'description' => $item['description'], 'value'=>$item['config_value']];
    // }
    // if (substr($item['config_key'],0,14)=='blok_by_region') {
    //     $iso_pais=substr($item['config_key'],14);
    //     $site_config_default[$category]['inputs'][$item['config_key']] = ['label' => 'Bloquear modelos en '.$iso_pais,'type' => 'boolean', 'description' => $item['description'], 'value'=>$item['config_value']];
    // }
    foreach ($site_config_default as $category => $scd) {
        if ($category==='regional') {

        }
        foreach ($scd['inputs'] as $key => $input) {
            if ($key===$item['config_key']) {
                $site_config_default[$category]['inputs'][$key]['value']=$item['config_value'];
                if (!empty($item['type'])) {
                    $site_config_default[$category]['inputs'][$key]['type']=$item['type'];
                }
                if (!empty($item['description'])) {
                    $site_config_default[$category]['inputs'][$key]['description']=$item['description'];
                }
            }
        }
    }
}

?>

<!-- Encabezado principal fuera del contenedor -->
<div class="breadcrumbs">
    <div class="container">
        <div class="row">
            <div class="col s12">
                <div class="crud_header">
                    <h5>Configuración General</h5>
                    <div class="btns-crud">
                        <!-- <button id="link-affiliate-btn" class="btn waves-effect waves-light white-text">
                            <i class="material-icons left">link</i>
                            Configuración de afiliado
                        </button> -->
                        <button id="save-site-config-btn" class="btn waves-effect waves-light white-text">
                            <i class="material-icons left">save</i>
                            Guardar Cambios
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="crud_site_config_container" class="sidebar-management-container">
    <!-- Selector de género -->
    <?php foreach ($site_config_default as $category => $scd): ?>

    <!-- Contenedor principal -->
    <div class="config-<?php echo $category; ?>-content config-content">
        <!-- Panel izquierdo: Sidebar configurado -->
        <div class="config-<?php echo $category; ?>-config-panel config-panel">
            <h5><?php echo $scd['title']; ?></h5>
            <!-- Formulario de configuración 
            <form id="tag-outstanding-form" method="post" action=""> -->
                <?php foreach ($scd['inputs'] as $key => $value): 
                    $value_tag_outstanding ='';
                    if (isset($site_config[$key]['config_value'])){
                        $value_tag_outstanding = $site_config[$key]['config_value'];
                    }
                    ?>
                    <?php if ($value['type']=='select'): //if ($value['type']=='text'): ?>
                    <div class="input-field" title="<?php echo $tag_outstanding_description; ?>">
                        <!-- <input id="<?php echo $key; ?>" name="<?php echo $key; ?>" type="text" value="<?php echo esc_attr($value['label']); ?>"> -->
                        <select id="<?php echo $key; ?>" name="<?php echo $key; ?>" data-type="<?php echo $value['type']; ?>" title="<?php echo $value['description']; ?>">
                            <?php foreach ($value['options'] as $api_value => $name): 
                            if ($api_value == $value_tag_outstanding) {
                                $selected = 'selected';
                            } else {
                                $selected = '';
                            }
                            ?>
                                <option value="<?php echo esc_attr($api_value); ?>" <?php echo $selected; //selected($api_value, $value['label']); ?>><?php echo esc_html($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="<?php echo $key; ?>" class="label-select"><?php echo $value['label']; ?></label>
                    </div>
                    <?php elseif ($value['type']=='multiselect'): ?>
                    <div class="input-field" title="<?php echo $tag_outstanding_description; ?>">
                        <select id="<?php echo $key; ?>" name="<?php echo $key; ?>" data-type="<?php echo $value['type']; ?>" title="<?php echo $value['description']; ?>" multiple="multiple" class="browser-default adpnsy-select2">
                            <?php foreach ($value['options'] as $api_value => $name): 
                            $value_array=explode(',',$value['value']);
                            if (in_array($api_value, $value_array)) {
                                $selected = 'selected';
                            } else {
                                $selected = '';
                            }
                            ?>
                                <option value="<?php echo esc_attr($api_value); ?>" <?php echo $selected; //selected($api_value, $value['label']); ?>><?php echo esc_html($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="<?php echo $key; ?>" class="label-select"><?php echo $value['label']; ?></label>
                    </div>
                    <?php elseif($value['type']=='boolean' && strpos($key, 'blur_by_region_') !== 0 && strpos($key, 'blok_by_region_') !== 0): ?>
                    <div class="input-field">
                        <?php if ($value['value']==1) { $checked='checked'; } else { $checked=''; } ?>
                        <label for="<?php echo $key; ?>" class="label-checkbox">
                            <input id="<?php echo $key; ?>" name="<?php echo $key; ?>" type="checkbox" value="1" <?php echo $checked; //checked($value['value'], 'on'); ?> data-type="boolean" title="<?php echo $value['description']; ?>">
                            <span><?php echo $value['label']; ?></span>
                        </label>
                    </div>
                    <?php elseif($value['type']=='textarea'): ?>
                    <div class="input-field">
                        <textarea id="<?php echo $key; ?>" name="<?php echo $key; ?>" data-type="textarea" title="<?php echo $value['description']; ?>"><?php echo esc_textarea($value_tag_outstanding); ?></textarea>
                        <label for="<?php echo $key; ?>"><?php echo $value['label']; ?></label>
                    </div>
                    <?php elseif($value['type']=='password'): ?>
                    <div class="input-field">
<!-- <i class="material-icons prefix pt-2">security</i> -->
                        <input id="<?php echo $key; ?>" name="<?php echo $key; ?>" type="<?php echo $value['type']; ?>" value="<?php echo esc_attr($value['value']); ?>" data-type="<?php echo $value['type']; ?>" title="<?php echo $value['description']; ?>">
                        <label for="<?php echo $key; ?>">
                            <span><?php echo $value['label']; ?></span>
                        </label>
                        <i class="material-icons showpass">visibility</i>
                    </div>
                    <?php elseif($value['type']=='color'): ?>
                    <div class="input-field">
                        <label for="<?php echo $key; ?>">
                            <input id="<?php echo $key; ?>" name="<?php echo $key; ?>" type="<?php echo $value['type']; ?>" value="<?php echo esc_attr($value['value']); ?>" data-type="<?php echo $value['type']; ?>" title="<?php echo $value['description']; ?>">
                            <span><?php echo $value['label']; ?></span>
                        </label>
                    </div>
                    <?php elseif($value['type']=='text' || $value['type']=='number' || $value['type']=='color'): ?>
                    <div class="input-field">
                        <input id="<?php echo $key; ?>" name="<?php echo $key; ?>" type="<?php echo $value['type']; ?>" value="<?php echo esc_attr($value['value']); ?>" data-type="<?php echo $value['type']; ?>" title="<?php echo $value['description']; ?>">
                        <label for="<?php echo $key; ?>"><?php echo $value['label']; ?></label>
                    </div>
                    <?php elseif($value['type']=='country_manager'): ?>
                    <div class="country-manager-section">
                        <h6><?php echo $value['label']; ?></h6>
                        <p class="description"><?php echo $value['description']; ?></p>
                        
                        <!-- Botón para agregar nuevo país -->
                        <div class="add-country-section">
                            <button type="button" id="add-country-btn" class="btn waves-effect waves-light">
                                <i class="material-icons left">add</i>
                                Agregar País
                            </button>
                        </div>
                        
                        <!-- Contenedor para países existentes -->
                        <div id="existing-countries" class="existing-countries">
                            <?php
                            // Mostrar países existentes desde la base de datos
                            $blur_countries = [];
                            $block_countries = [];
                            
                            foreach ($site_config_bd as $config_item) {
                                if (strpos($config_item['config_key'], 'blur_by_region_') === 0) {
                                    $country_code = substr($config_item['config_key'], 15);
                                    if ($config_item['config_value'] == '1') {
                                        $blur_countries[] = $country_code;
                                    }
                                }
                                if (strpos($config_item['config_key'], 'blok_by_region_') === 0) {
                                    $country_code = substr($config_item['config_key'], 15);
                                    if ($config_item['config_value'] == '1') {
                                        $block_countries[] = $country_code;
                                    }
                                }
                            }
                            
                            // Combinar todos los países únicos
                            $all_countries = array_unique(array_merge($blur_countries, $block_countries));
                            
                            foreach ($all_countries as $country_code):
                                $is_blur = in_array($country_code, $blur_countries);
                                $is_block = in_array($country_code, $block_countries);
                            ?>
                            <div class="country-item" data-country="<?php echo esc_attr($country_code); ?>">
                                <div class="country-info">
                                    <span class="country-code"><?php echo strtoupper($country_code); ?></span>
                                    <div class="country-actions">
                                        <label>
                                            <input type="checkbox" name="blur_by_region_<?php echo $country_code; ?>" value="1" <?php checked($is_blur); ?> data-type="boolean">
                                            <span>Emborronar</span>
                                        </label>
                                        <label>
                                            <input type="checkbox" name="blok_by_region_<?php echo $country_code; ?>" value="1" <?php checked($is_block); ?> data-type="boolean">
                                            <span>Bloquear</span>
                                        </label>
                                    </div>
                                </div>
                                <button type="button" class="btn-flat remove-country" title="Eliminar país">
                                    <i class="material-icons">delete</i>
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="input-field-description"><?php echo $value['description']; ?></div>
                    <?php // var_dump($value); ?>
                <?php endforeach; ?>
            <!-- </form> -->
            
        </div>
    </div>
    <?php endforeach; ?>

    <div class="config-affiliate_config-content config-content">
        <!-- Panel izquierdo: Sidebar configurado -->
        <div class="config-affiliate_config-config-panel config-panel">
            <div class="affiliate_config-manager-section">
                <h6>Configuración de afiliado</h6>
                <p class="description">Configuración de afiliado para los enlaces externos</p>
                <div class="edit-affiliate_config-section">
                    <div id="affiliate_config-text">
                    <?php
                    $affiliate_config_bd = $this->erp_query($tabla_affiliate_config,['return' => 'row_array']);
                    // var_dump($affiliate_config_bd);
                    $affiliate_row_show = [//'userId','memberId',
                    'base_domain','button_1_text','button_1_url_template','button_2_text','button_2_url_template','button_3_text','button_3_url_template','button_3_text','button_3_url_template','tracking_params','link_attributes','button_1_color','button_2_color','button_3_color ' ];
                    foreach ($affiliate_config_bd as $key => $val) {
                        if (in_array($key,$affiliate_row_show) && !empty($val)) {
                            echo $key . ' => ' . $val . '<br>';
                        }
                    }
                    ?>
                    </div>
                    Editar: 
                    <a href="#" data-id="1" title="Edit" class="edit_affiliate_config material-symbols-outlined">edit</a>
                    <!-- <button type="button" id="add-country-btn" class="btn waves-effect waves-light">
                        <i class="material-icons left">add</i>
                        Agregar País
                    </button> -->
                </div>
            </div>
            <!-- <div class="input-field-description">Configuración de afiliado para los enlaces externos</div> -->
        </div>
    </div>

</div>



<?php /*// var_dump($site_config['tag_outstanding_girls_1']['config_value']); ?>
<div id="crud_site_config_container" class="sidebar-management-container">
    <!-- Selector de género -->
    <!-- Contenedor principal -->
    <div class="config-tag-outstanding-content">
        <!-- Panel izquierdo: Sidebar configurado -->
        <div class="config-tag-outstanding-config-panel">
            <h5>Configuración de secciones destacadas</h5>
            <?php
            // Obtener la configuración actual
            $tag_outstanding_description = 'Si se rellena el destacado aparecerá una sección en la página del género con los modelos pertenecientes al tag.';
            $tag_outstanding_config = array(
                'tag_outstanding_girls_1' => ['label' => 'Tag destacado para chicas 1','gender' => 'girls', 'description' => $tag_outstanding_description],
                'tag_outstanding_girls_2' => ['label' => 'Tag destacado para chicas 2','gender' => 'girls', 'description' => $tag_outstanding_description],
                'tag_outstanding_males_1' => ['label' => 'Tag destacado para chicos 1','gender' => 'males', 'description' => $tag_outstanding_description],
                'tag_outstanding_males_2' => ['label' => 'Tag destacado para chicos 2','gender' => 'males', 'description' => $tag_outstanding_description],
                'tag_outstanding_couples_1' => ['label' => 'Tag destacado para parejas 1','gender' => 'couples', 'description' => $tag_outstanding_description],
                'tag_outstanding_couples_2' => ['label' => 'Tag destacado para parejas 2','gender' => 'couples', 'description' => $tag_outstanding_description],
                'tag_outstanding_trans_1' => ['label' => 'Tag destacado para trans 1','gender' => 'trans', 'description' => $tag_outstanding_description],
                'tag_outstanding_trans_2' => ['label' => 'Tag destacado para trans 2','gender' => 'trans', 'description' => $tag_outstanding_description],
            );
            $tags = $this->erp_query($tabla_tags, ['order' => 'order_index DESC']);
            $options=['girls'=>[''=>'Selecciona un tag'],'males'=>[''=>'Selecciona un tag'],'couples'=>[''=>'Selecciona un tag'],'trans'=>[''=>'Selecciona un tag']];
            foreach ($tags as $tag) {
                $options[$tag->gender][$tag->api_value] = $tag->name;
            }


            ?>
            <!-- Formulario de configuración 
            <form id="tag-outstanding-form" method="post" action=""> -->
                <?php foreach ($tag_outstanding_config as $key => $value): 
                    $value_tag_outstanding ='';
                    if (isset($site_config[$key]['config_value'])){
                        $value_tag_outstanding = $site_config[$key]['config_value'];
                    }
                    ?>
                    <div class="input-field" title="<?php echo $tag_outstanding_description; ?>">
                        <!-- <input id="<?php echo $key; ?>" name="<?php echo $key; ?>" type="text" value="<?php echo esc_attr($value['label']); ?>"> -->
                        <select id="<?php echo $key; ?>" name="<?php echo $key; ?>" data-type="text" title="<?php echo $value['description']; ?>">
                            <?php foreach ($options[$value['gender']] as $api_value => $name): 
                            if ($api_value == $value_tag_outstanding) {
                                $selected = 'selected';
                            } else {
                                $selected = '';
                            }
                            ?>

                                <option value="<?php echo esc_attr($api_value); ?>" <?php echo $selected; //selected($api_value, $value['label']); ?>><?php echo esc_html($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label for="<?php echo $key; ?>"><?php echo $value['label']; ?></label>
                    </div>
                <?php endforeach; ?>
            <!-- </form> -->

            
        </div>
    </div>

    
    <div class="config-api-content">
        <div class="config-api-config-panel">
            <?php
            $value_api_key ='';
            if (isset($site_config['config_api_key']['config_value'])){
                $value_api_key = $site_config['config_api_key']['config_value'];
            }
            $value_api_userid ='';
            if (isset($site_config['config_api_userid']['config_value'])){
                $value_api_userid = $site_config['config_api_userid']['config_value'];
            }
            ?>

            <h5>Configuración de API</h5>
            <input id="config_api_key" name="config_api_key" type="text" value="<?php echo esc_attr($value_api_key); ?>">
            <label for="config_api_key">API Key</label>
            <input id="config_api_userid" name="config_api_userid" type="text" value="<?php echo esc_attr($value_api_userid); ?>">
            <label for="config_api_userid">API User ID</label>
        </div>
    </div>

</div>
<?php */ ?>
<!-- Estilos CSS -->
<style>
.sidebar-management-container {
    max-width: 1400px;
    margin: 20px auto;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.config-content {
    padding: 10px;
    background: #f8f9fa;
}
.config-panel {
    padding: 10px;
    background-color: #fff;
}
.input-field,
.input-field-description {
    width: 49%;
    display: inline-block;
}
.input-field-description {
    background-color: var(--color_principal);
    font-size: 12px;
    color: #fff;
    padding: 5px;
    vertical-align: top;
    margin-top: 1rem;
}
.config-content {
    margin-top: 20px;
}
.input-field>label.label-select {
    top: -26px;
}
.input-field>label.label-checkbox {
    position: relative;
}

/* Estilos para gestión de países */
.country-manager-section {
    width: 100%;
    margin: 20px 0;
    padding: 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #f9f9f9;
}

.country-manager-section h6 {
    margin: 0 0 10px 0;
    color: #333;
    font-weight: bold;
}

.country-manager-section .description {
    margin: 0 0 15px 0;
    color: #666;
    font-size: 14px;
}

.add-country-section {
    margin-bottom: 20px;
}

#add-country-btn {
    background-color: #26a69a;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
}

#add-country-btn:hover {
    background-color: #2bbbad;
}

.existing-countries {
    max-height: 300px;
    overflow-y: auto;
}

.country-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    margin: 5px 0;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.country-info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1;
}

.country-code {
    font-weight: bold;
    color: #333;
    min-width: 40px;
}

.country-actions {
    display: flex;
    gap: 15px;
}

.country-actions label {
    display: flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
    font-size: 14px;
}

.country-actions input[type="checkbox"] {
    margin: 0;
}

.remove-country {
    background: none;
    border: none;
    color: #f44336;
    cursor: pointer;
    padding: 5px;
    border-radius: 50%;
}

.remove-country:hover {
    background-color: #ffebee;
}

select[multiple="multiple"], textarea {
    min-height: 100px;
}

/* Campo password */
/* Estilos para cualquier campo con funcionalidad de mostrar/ocultar */
.input-field .showpass {
    cursor: pointer;
    color: var(--color_principal);
    position: absolute;
    right: 5px;
    top: 10px;
    z-index: 1;
}
.input-field .showpass:hover {
    color: var(--color_acento);
}
/* Espacio para el icono en inputs con showpass */
.input-field input[type="password"],
.input-field input[type="text"] {
    padding-right: 40px;
    box-sizing: border-box;
}

#affiliate_config-text {
    columns: 2;
}

</style>
