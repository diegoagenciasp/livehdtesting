<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Starter · Live Page</title>

    <!-- Fonts: Sora & Inter from Google; Zora es placeholder/fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500&family=Sora:wght@400;500;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/core.css" />
    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/header.css" />
    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/selectors.css" />
    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/sidebar.css" />
    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/grid.css" />
    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/card.css" />
    <link rel="stylesheet" href="<?= LIVEHDCAMS_URL ?>/templates_page/assets/css/footer.css" />

    <script>
      const _LIVEHDURL = "<?= LIVEHDCAMS_URL ?>";
    </script>

    <?php wp_head();
    
    function mi_plugin_mostrar_contenido_protegido() {
      // Primero, muestras el formulario de Age Gate
      $output = do_shortcode('[age-gate]');
  
      // Aquí iría el contenido que quieres proteger.
      // Este contenido solo será visible después de que el usuario
      // pase la verificación de Age Gate.
      $output .= '<h2>Contenido Exclusivo para Mayores de Edad</h2>';
      $output .= '<p>Este es el material que solo se puede ver tras confirmar la edad.</p>';
  
      return $output;
  }
  
  // Registras tu propio shortcode para mostrar todo junto
  add_shortcode('mi_contenido_protegido', 'mi_plugin_mostrar_contenido_protegido');
  
  if ( ! function_exists( 'age_gate' ) ) {
    // El plugin Age Gate no está activo, así que no hagas nada o muestra un aviso.

    return 'HolaaaaaaaaaaaaA*';
}
    
    

function mi_plugin_hacer_algo_si_verificado() {
  // 1. Asegurarte de que la clase y el plugin existen
  if ( class_exists( 'Age_Gate' ) && method_exists( 'Age_Gate', 'is_user_verified' ) ) {

      // 2. Llamar al método para comprobar la verificación
      $usuario_verificado = Age_Gate::is_user_verified();

      if ( $usuario_verificado ) {
          echo '<p>¡El usuario ha sido verificado por Age Gate!</p>';
      } else {
          echo '<p>El usuario aún no ha pasado la verificación de edad.</p>';
          // Aquí podrías mostrar el shortcode como en el ejemplo anterior
          echo do_shortcode('[age-gate]');
      }

  } else {
      // El plugin Age Gate no está activo o ha cambiado su estructura.
      // Es buena idea tener un plan B.
      echo '<p>Funcionalidad de verificación de edad no disponible.</p>';
  }
}
    
    ?>


  </head>