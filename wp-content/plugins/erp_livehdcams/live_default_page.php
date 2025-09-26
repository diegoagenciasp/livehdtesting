<?php global $adpnsy; ?>
<!DOCTYPE html>
<html class="loading" lang="es" data-textdirection="ltr">
    <head>
    	<?=$adpnsy->header_page();?>
    </head>
    <body>
        <header class="site-header">
        <?php
        // ===== Helpers de selectores fijos =====
        $SP_ICONS_DIR_URL  = rtrim(LIVEHDCAMS_URL, '/')  . '/templates_page/assets/img/icons/';
        $SP_ICONS_DIR_PATH = rtrim(LIVEHDCAMS_PATH, '/') . '/templates_page/assets/img/icons/';

        if (!function_exists('sp_icon_url')) {
          function sp_icon_url(string $file) {
            global $SP_ICONS_DIR_URL, $SP_ICONS_DIR_PATH;
            $path = $SP_ICONS_DIR_PATH . $file;
            if (is_file($path)) return $SP_ICONS_DIR_URL . $file;
            // Fallback seguro
            return $SP_ICONS_DIR_URL . 'white-icon-webcam.svg';
          }
        }

        // Lista completa según mockup/base
        $fixed_selectors = [
          ['id' => 'live',    'label' => 'Directos',    'icon' => 'white-icon-streams.svg',  'iconActive' => 'red-icon-streams.svg'],
          ['id' => 'shorts',  'label' => 'Cortos',      'icon' => 'white-icon-shorts.svg',   'iconActive' => 'red-icon-shorts.svg'],
          ['id' => 'videos',  'label' => 'Videos',      'icon' => 'white-icon-videos.svg',   'iconActive' => 'red-icon-videos.svg'],
          ['id' => 'photos',  'label' => 'Fotos',       'icon' => 'white-icon-photos.svg',   'iconActive' => 'red-icon-photos.svg'],
          ['id' => 'woman',   'label' => 'Mujer',       'icon' => 'white-icon-woman.svg',    'iconActive' => 'red-icon-woman.svg'],
          ['id' => 'man',     'label' => 'Hombre',      'icon' => 'white-icon-man.svg',      'iconActive' => 'red-icon-man.svg'],
          ['id' => 'trans',   'label' => 'Transgénero', 'icon' => 'white-icon-trans.svg',    'iconActive' => 'red-icon-trans.svg'],
          ['id' => 'lesbian', 'label' => 'Lesbiana',    'icon' => 'white-icon-lesbian.svg',  'iconActive' => 'red-icon-lesbian.svg'],
          ['id' => 'gay',     'label' => 'Gay',         'icon' => 'white-icon-gay.svg',      'iconActive' => 'red-icon-gay.svg'],
        ];

        if (!function_exists('sp_render_fixed_selectors_strip')) {
          function sp_render_fixed_selectors_strip(array $items, string $container_id = 'selectorStrip', string $active_id = 'live') { ?>
            <div id="<?=esc_attr($container_id)?>" class="selector-strip" role="tablist" aria-label="Selector de contenidos">
              <?php foreach ($items as $opt):
                $is_active = ($opt['id'] === $active_id);
                $normal    = sp_icon_url($opt['icon']);
                $active    = sp_icon_url($opt['iconActive'] ?? $opt['icon']);
              ?>
                <button
                  type="button"
                  class="selector-item"
                  role="tab"
                  aria-selected="<?=$is_active ? 'true' : 'false'?>"
                  data-id="<?=esc_attr($opt['id'])?>"
                >
                  <img
                    class="selector-item__icon"
                    alt=""
                    src="<?=esc_url($is_active ? $active : $normal)?>"
                    data-src-normal="<?=esc_attr($normal)?>"
                    data-src-active="<?=esc_attr($active)?>"
                  />
                  <span class="selector-item__label"><?=esc_html($opt['label'])?></span>
                </button>
              <?php endforeach; ?>
            </div>
          <?php }
        }
        ?>

        <!-- Fila superior del header (logo + acciones) -->
        <div class="site-header__top">
            <div class="site-header__left">
                <a class="brand" href="#" aria-label="Home">
                    <img src="<?=LIVEHDCAMS_URL;?>/templates_page/assets/img/logo.png" alt="Logo" width="198" height="40" class="brand__img">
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

        <!-- NUEVA fila inferior del header: barra de selectores FIJOS -->
        <section class="site-header__selectors" aria-label="Selector principal">
            <div class="selector-container">
                <button class="hamburger" id="hamburger" aria-label="Abrir menú">
                    <span></span><span></span><span></span>
                </button>
                <?php
                  // ❌ Antes: $adpnsy->menu('web_header', 'selectorStrip', 'selector-strip');
                  // ✅ Ahora: todos los selectores fijos del mockup
                  sp_render_fixed_selectors_strip($fixed_selectors, 'selectorStrip', 'live');
                ?>
            </div>
        </section>
    </header>
        <div class="page-grid">
            <?=$adpnsy->sidebar_page();?>
            <div class="sidebar-overlay" id="sidebarOverlay"></div>
            <div class="page-right">

                <main class="content">
                    <?php $adpnsy->content_page(); ?>
                </main>
                <footer class="site-footer">
                    <div class="site-footer__top">
                        <a class="brand brand--footer" href="#" aria-label="Home">
                        <img src="<?=LIVEHDCAMS_URL;?>/templates_page/assets/img/logo.png" alt="LIVEHDCAMS" width="332" height="66" class="brand__img">
                        </a>

                        <div class="site-footer__cols">
                        <!-- HOME -->
                        <div class="footer-col">
                            <button type="button" class="footer-col__title js-acc-btn" aria-expanded="true">
                            HOME
                            </button>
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
                                    <!-- Ejemplos. Si luego quieres, puedes poblar desde tu JSON -->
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
                            <button type="button" class="footer-col__title js-acc-btn" aria-expanded="true">
                            LEGAL &amp; SAFETY
                            </button>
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
                            <button type="button" class="footer-col__title js-acc-btn" aria-expanded="true">
                            Conviértete en Modelo
                            </button>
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
            </div>
        </div>

        <!-- JS mínimo para activar/desactivar y cambiar iconos -->
        <script>
        (function(){
          var root = document.getElementById('selectorStrip');
          if(!root) return;
          var buttons = root.querySelectorAll('.selector-item');
          function setActive(btn){
            for(var i=0;i<buttons.length;i++){
              var b = buttons[i];
              var ic = b.querySelector('.selector-item__icon');
              var srcN = ic && ic.getAttribute('data-src-normal');
              var srcA = ic && ic.getAttribute('data-src-active');
              var isThis = (b === btn);
              b.setAttribute('aria-selected', isThis ? 'true' : 'false');
              if(ic && srcN && srcA) ic.src = isThis ? srcA : srcN;
            }
          }
          for(var i=0;i<buttons.length;i++){
            (function(b){
              b.addEventListener('click', function(){
                setActive(b);
                // si quieres navegar/filtrar aquí:
                // window.dispatchEvent(new CustomEvent('sp:selector-change', { detail: { id: b.getAttribute('data-id') } }));
              });
            })(buttons[i]);
          }
        })();
        </script>

        <?php $adpnsy->footer_page(); ?>
    </body>
</html>
