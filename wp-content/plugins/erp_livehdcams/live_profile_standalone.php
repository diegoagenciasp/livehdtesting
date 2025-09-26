<?php
if (!defined('ABSPATH')) exit;

/** Normaliza rutas/URLs del plugin */
$PLUGIN_PATH = defined('LIVEHDCAMS_PATH') ? LIVEHDCAMS_PATH : plugin_dir_path(__FILE__);
$PLUGIN_URL  = defined('LIVEHDCAMS_URL')  ? LIVEHDCAMS_URL  : plugin_dir_url(__FILE__);
if (substr($PLUGIN_PATH, -1) !== DIRECTORY_SEPARATOR) $PLUGIN_PATH .= DIRECTORY_SEPARATOR;
if (substr($PLUGIN_URL,  -1) !== '/')                 $PLUGIN_URL  .= '/';

/** Carga módulo exclusivo de Profile */
$profile_module = $PLUGIN_PATH . 'templates_page/inc/sp-profile.php';
if (is_readable($profile_module)) {
  require_once $profile_module;
} else {
  wp_die('Profile module missing (templates_page/inc/sp-profile.php)');
}

/** Username desde /profile/{username}/ o ?user= */
$username = get_query_var('user');
if (!$username && isset($_GET['user'])) {
  $username = sanitize_text_field($_GET['user']);
}
$username = $username ? trim($username) : '';

/** Bandera por si quieres condicionar cosas en otros includes */
if (!defined('SP_VIEW_PROFILE')) define('SP_VIEW_PROFILE', true);
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo('charset'); ?>" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo $username ? esc_html($username).' · Profile' : 'Profile'; ?> · LIVEHDCAMS</title>

  <?php
  // 1) wp_head del theme
  if (function_exists('wp_head')) wp_head();

  // 2) incluye header.php del plugin SOLO para enqueues (no imprime HTML)
  $header_inc = $PLUGIN_PATH . 'templates_page/parts/header.php';
  if (is_readable($header_inc)) require $header_inc;

  // 3) CSS exclusivo de Profile al final para sobreescribir lo necesario
  $profile_css_fs = $PLUGIN_PATH . 'templates_page/assets/css/profile.css';
  if (file_exists($profile_css_fs)) {
    $ver = @filemtime($profile_css_fs) ?: null;
    echo '<link rel="stylesheet" href="' . esc_url($PLUGIN_URL . 'templates_page/assets/css/profile.css') . ($ver ? '?v='.$ver : '') . '">';
  }
  ?>
</head>
<body <?php body_class('live-single-page'); ?>>

  <!-- ===== HEADER (HTML de diseño) ===== -->
  <header class="site-header">
    <div class="site-header__top">
      <div class="site-header__left">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Home">
          <img src="<?= esc_url($PLUGIN_URL); ?>templates_page/assets/img/logo.png"
               alt="Logo" width="198" height="40" class="brand__img">
        </a>

        <div class="live-pill" id="livePill" title="Dato dinámico">
          <span class="live-pill__dot" aria-hidden="true"></span>
          <span class="live-pill__text"><span id="liveCount">0</span> Live</span>
        </div>
      </div>

      <div class="site-header__right">
        <nav class="site-header__actions" aria-label="Acciones">
          <button class="btn btn--primary" id="btnCta">Create Free Account</button>
          <button class="btn btn--join-mobile" id="btnJoinMobile">JOIN FREE</button>
          <button class="btn btn--ghost" id="btnLogin">Login</button>
        </nav>
      </div>
    </div>
  </header>

  <!-- ===== Barra secundaria Profile (tabs) ===== -->
  <div class="sp-single-topbar" id="sp-single-topbar" role="navigation" aria-label="Profile sections">
    <div class="sp-single-topbar__inner">
      <nav class="sp-single-nav">
        <a href="#tab-profile" class="sp-single-nav__link is-active" data-tab="profile">Profile</a>
        <a href="#tab-videos"  class="sp-single-nav__link" data-tab="videos">Videos</a>
        <a href="#tab-photos"  class="sp-single-nav__link" data-tab="photos">Photos</a>
        <a href="#tab-feed"    class="sp-single-nav__link" data-tab="feed">Feed</a>
      </nav>
    </div>
  </div>

  <!-- ===== Contenido ===== -->
  <main id="sp-single-content" class="sp-single-content" role="main" tabindex="-1">
    <?php
    if ($username) {
      sp_profile_render($username);
    } else {
      status_header(404);
      echo '<div class="sp-single-error"><h1>Profile not found</h1><p>Missing username.</p></div>';
    }
    ?>
  </main>

  <!-- ===== FOOTER (HTML de diseño) ===== -->
  <footer class="site-footer">
    <div class="site-footer__top">
      <a class="brand brand--footer" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Home">
        <img src="<?= esc_url($PLUGIN_URL); ?>templates_page/assets/img/logo.png"
             alt="LIVEHDCAMS" width="332" height="66" class="brand__img">
      </a>

      <div class="site-footer__cols">
        <!-- HOME -->
        <div class="footer-col">
          <button type="button" class="footer-col__title js-acc-btn" aria-expanded="true">HOME</button>
          <div class="footer-panel js-acc-panel">
            <ul class="footer-list">
              <li class="footer-list__item footer-accordion">
                <button class="footer-accordion__trigger" aria-expanded="false" aria-controls="footerCats">
                  Categorías
                  <svg class="footer-accordion__chev" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                    <path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  </svg>
                </button>
                <ul id="footerCats" class="footer-accordion__panel" hidden>
                  <li><a href="#">India</a></li>
                  <li><a href="#">Latina</a></li>
                  <li><a href="#">Multietnicas</a></li>
                  <li><a href="#">Blanca</a></li>
                </ul>
              </li>
              <li class="footer-list__item"><a href="#">Transmisión</a></li>
              <li class="footer-list__item"><a href="#">Centro de ayuda</a></li>
              <li class="footer-list__item"><a href="#">Nosotros</a></li>
            </ul>
          </div>
        </div>

        <!-- LEGAL & SAFETY -->
        <div class="footer-col">
          <button type="button" class="footer-col__title js-acc-btn" aria-expanded="true">LEGAL &amp; SAFETY</button>
          <div class="footer-panel js-acc-panel">
            <ul class="footer-list">
              <li class="footer-list__item"><a href="legal/politica-privacidad.html">Política de Privacidad</a></li>
              <li class="footer-list__item"><a href="legal/terminos-uso.html">Términos de Uso</a></li>
              <li class="footer-list__item"><a href="legal/politica-cookies.html">Política de Cookies</a></li>
              <li class="footer-list__item"><a href="legal/dmca.html">DMCA</a></li>
              <li class="footer-list__item"><a href="legal/cumplimiento-2257.html">Cumplimiento 18 U.S.C. 2257</a></li>
            </ul>
          </div>
        </div>

        <!-- Conviértete en Modelo -->
        <div class="footer-col">
          <button type="button" class="footer-col__title js-acc-btn" aria-expanded="true">Conviértete en Modelo</button>
          <div class="footer-panel js-acc-panel">
            <ul class="footer-list">
              <li class="footer-list__item"><a href="#">Programa de Afiliados</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <hr class="site-footer__divider" />
    <div class="site-footer__bottom">
      <p class="disclaimer" style="text-align:center;">
        Este sitio web contiene material para adultos y solo es apto para personas mayores de 18 años.
        Al ingresar, aceptas nuestros Términos y Condiciones.
      </p>
    </div>
  </footer>

  <?php
  // incluye footer.php del plugin para enqueues finales (no imprime HTML)
  $footer_inc = $PLUGIN_PATH . 'templates_page/parts/footer.php';
  if (is_readable($footer_inc)) require $footer_inc;

  if (function_exists('wp_footer')) wp_footer();
  ?>
</body>
</html>
