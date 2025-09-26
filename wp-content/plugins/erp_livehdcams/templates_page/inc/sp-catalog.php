<?php
if (!defined('ABSPATH')) exit;

/** ============================
 *  Ajustes de rendimiento
 *  ============================ */
if (!defined('SPCAT_API_TTL'))     define('SPCAT_API_TTL', 90);     // cache datos API (seg)
if (!defined('SPCAT_HTML_TTL'))    define('SPCAT_HTML_TTL', 0);     // 0 = NO cachear HTML (las views cambian)
if (!defined('SPCAT_USE_SCRAPER')) define('SPCAT_USE_SCRAPER', false);
if (!defined('SPCAT_IMG_PRIO'))    define('SPCAT_IMG_PRIO', 2);
if (!defined('SPCAT_CACHE_VER'))   define('SPCAT_CACHE_VER', '3');  // ¡Sube este número para bustear caches!

/** =====================================
 *  Utilidades de caché (Object Cache + Transients) con versionado
 *  ===================================== */
if (!function_exists('sp_cache_get')) {
  function sp_cache_get($key, $group = 'spcatalog') {
    $ck = SPCAT_CACHE_VER . '|' . $key;
    if (function_exists('wp_cache_get')) {
      $v = wp_cache_get($ck, $group);
      if ($v !== false) return $v;
    }
    return get_transient($group . ':' . $ck);
  }
}
if (!function_exists('sp_cache_set')) {
  function sp_cache_set($key, $value, $ttl, $group = 'spcatalog') {
    $ck = SPCAT_CACHE_VER . '|' . $key;
    if (function_exists('wp_cache_set')) wp_cache_set($ck, $group, (int)$ttl);
    set_transient($group . ':' . $ck, $value, (int)$ttl);
  }
}

/** =====================================
 *  Helpers
 *  ===================================== */
if (!function_exists('sp_kv')) {
  function sp_kv($arr, $keys, $default = '') {
    foreach ($keys as $k) {
      if (is_array($arr) && array_key_exists($k, $arr) && $arr[$k] !== '' && $arr[$k] !== null) return $arr[$k];
    }
    return $default;
  }
}

if (!function_exists('sp_model_img')) {
  function sp_model_img($m) {
    // Prioriza el campo que expone tu API
    $src = sp_kv($m, ['avatarUrl','popularSnapshotUrl','previewUrl','snapshotUrl','avatar','thumb','thumbnail','image_url','image','photo','cover','picture','logo'], '');
    $alt = sp_kv($m, ['username','name','title','domain'], '');
    return ['src' => esc_url($src), 'alt' => esc_attr($alt)];
  }
}

/** Literal seguro para XPath */
if (!function_exists('sp_xpath_literal')) {
  function sp_xpath_literal(string $s): string {
    if (strpos($s, "'") === false) return "'$s'";
    if (strpos($s, '"') === false) return "\"$s\"";
    $parts = explode("'", $s);
    $out = [];
    foreach ($parts as $i => $p) {
      if ($p !== '') $out[] = "'" . $p . "'";
      if ($i < count($parts) - 1) $out[] = '"\'"';
    }
    return 'concat(' . implode(',', $out) . ')';
  }
}

/** Normalizador de textos tipo "1.2K", "4,000", "2,5 k" */
if (!function_exists('sp_parse_viewers_text')) {
  function sp_parse_viewers_text(string $txt): int {
    $t = mb_strtolower(trim($txt));
    $t = str_replace(["\xC2\xA0", '·'], ' ', $t);
    $t = preg_replace('/\s+/', ' ', $t);
    if (preg_match('/(\d+[.,]?\d*)\s*([km])\b/u', $t, $m)) {
      $num = floatval(str_replace(',', '.', $m[1]));
      return (int)round($num * ($m[2] === 'm' ? 1000000 : 1000));
    }
    if (preg_match('/\d[\d.,]*/u', $t, $m)) {
      return (int)preg_replace('/[^\d]/', '', $m[0]);
    }
    return 0;
  }
}

/** Convierte cualquier forma de views a entero fiable */
if (!function_exists('sp_views_to_int')) {
  function sp_views_to_int($v): int {
    if (is_int($v))   return $v;
    if (is_float($v)) return (int)round($v);
    if (is_string($v)) return sp_parse_viewers_text($v);
    return 0;
  }
}

/**
 * Helper específica para views:
 * Toma la primera clave cuyo valor convertido a int sea > 0.
 */
if (!function_exists('sp_kv_views')) {
  function sp_kv_views(array $row, array $keys, int $default = 0): int {
    foreach ($keys as $k) {
      if (array_key_exists($k, $row)) {
        $n = sp_views_to_int($row[$k]);
        if ($n > 0) return $n;
      }
    }
    return $default;
  }
}

/** ============================
 *  SCRAPING (solo fallback)
 *  ============================ */
if (!function_exists('sp_find_viewers_in_container')) {
  function sp_find_viewers_in_container(livehdscraping $s, DOMNode $start, int $max_up = 3): int {
    $node = $start;
    $attrs = ['data-viewers','data-viewer','data-online','data-count','data-current','data-viewers-count','title','aria-label'];
    if ($start instanceof DOMElement) {
      foreach ($attrs as $att) {
        $v = $s->attr($start, $att);
        if ($v && ($n = sp_parse_viewers_text($v)) > 0) return $n;
      }
    }
    for ($u = 0; $u <= $max_up && $node; $u++, $node = $node->parentNode) {
      if (!($node instanceof DOMElement)) continue;
      foreach ($attrs as $att) {
        $v = $s->attr($node, $att);
        if ($v && ($n = sp_parse_viewers_text($v)) > 0) return $n;
      }
      $cands = $s->within($node,
        ".//*[contains(translate(@class,'VIEWERSCOUNT','viewerscount'),'view') or contains(translate(@class,'ONLINE','online'),'online') or contains(translate(@class,'WATCH','watch'),'watch') or contains(translate(@class,'COUNT','count'),'count') or contains(translate(@class,'USERS','users'),'users') or contains(translate(@class,'PEOPLE','people'),'people') or contains(translate(@class,'VIENDO','viendo'),'viendo') or contains(translate(@class,'ENLINEA','enlinea'),'enlinea')]"
      );
      for ($i = 0; $i < $cands->length; $i++) {
        $el = $cands->item($i);
        if (($n = sp_parse_viewers_text($s->text($el))) > 0) return $n;
        $title = $s->attr($el, 'title'); if ($title && ($n = sp_parse_viewers_text($title)) > 0) return $n;
        $aria  = $s->attr($el, 'aria-label'); if ($aria && ($n = sp_parse_viewers_text($aria)) > 0) return $n;
      }
    }
    if ($start instanceof DOMElement) {
      if (($n = sp_parse_viewers_text($s->text($start))) > 0) return $n;
    }
    return 0;
  }
}

if (!function_exists('sp_extract_views')) {
  function sp_extract_views(livehdscraping $s, DOMElement $a, string $username, string $href): int {
    foreach (['data-viewers','data-viewer','data-online','data-count','title','aria-label'] as $att) {
      $v = $s->attr($a, $att);
      if ($v && ($n = sp_parse_viewers_text($v)) > 0) return $n;
    }
    $nodes = $s->within($a, ".//*[contains(translate(@class,'VIEW','view'),'view') or contains(translate(@class,'WATCH','watch'),'watch') or contains(translate(@class,'COUNT','count'),'count') or contains(translate(@class,'ONLINE','online'),'online') or contains(translate(@class,'VIENDO','viendo'),'viendo')]");
    for ($k = 0; $k < $nodes->length; $k++) {
      if (($n = sp_parse_viewers_text($s->text($nodes->item($k)))) > 0) return $n;
    }
    $n = sp_find_viewers_in_container($s, $a, 4);
    if ($n > 0) return $n;

    $html = $s->getLastHtml();
    if ($html) {
      $pos = mb_stripos($html, $href);
      if ($pos === false) $pos = mb_stripos($html, "/{$username}/");
      if ($pos !== false) {
        $chunk = mb_substr($html, max(0, $pos - 800), 1600);
        if (preg_match('/view\w*\D{0,12}(\d[\d\.,]*\s*[km]?)/iu', $chunk, $mm)) {
          $n = sp_parse_viewers_text($mm[1]);
          if ($n > 0) return $n;
        }
      }
      if (preg_match('/"viewers?Count"\s*:\s*"?(?<num>\d[\d\.,]*\s*[km]?)"?/iu', $html, $mm)) {
        $n = sp_parse_viewers_text($mm['num']);
        if ($n > 0) return $n;
      }
    }
    $fallback = sp_parse_viewers_text($s->text($a));
    return $fallback > 0 ? $fallback : 0;
  }
}

if (!function_exists('sp_scrape_get_websites')) {
  function sp_scrape_get_websites($args = []) {
    require_once LIVEHDCAMS_PATH . "/inc/scraping.php";

    $defaults = ['page'=>max(1,(int)($_GET['page'] ?? 1)), 'limit'=>24, 'tag'=>null];
    $args = array_merge($defaults, $args);

    $tag = '';
    if (empty($args['tag'])) {
      global $post;
      if (!empty($_GET['tag']))    $args['tag'] = sanitize_text_field($_GET['tag']);
      if (!empty($_GET['gender'])) $args['tag'] = sanitize_text_field($_GET['gender']);
      if (empty($args['tag']) && is_object($post)) {
        $slug = sanitize_title($post->post_name ?? '');
        if (in_array($slug, ['girls','males','male','boys','trans','shemale','couples'])) {
          $args['tag'] = ($slug === 'boys' || $slug === 'male') ? 'males' : $slug;
        }
      }
    }
    if (!empty($args['tag'])) $tag = strtolower($args['tag']);

    $map = ['girls'=>'girls','female'=>'girls','women'=>'girls','males'=>'males','boys'=>'males','male'=>'males','trans'=>'trans','shemale'=>'trans','couples'=>'couples','couple'=>'couples'];
    $section = $map[$tag] ?? '';

    $page  = (int)$args['page'];
    $limit = (int)$args['limit'];

    $base_url = "https://stripsex.chat";
    $path = $section ? "/{$section}/" : "/";
    $url  = $base_url . $path . ($page > 1 ? "?page={$page}" : "");

    $cache_key = 'scrape:' . md5($url);
    $cached = sp_cache_get($cache_key);
    if ($cached && is_array($cached)) return $cached;

    $s = new livehdscraping();
    $ok = $s->fetch($url);
    if (!$ok) {
      return ['items' => [], 'total' => 0, 'page' => $page, 'limit' => $limit];
    }

    $quoted_base = sp_xpath_literal($base_url . '/');
    $cands = $s->query("//a[.//img and (starts-with(@href,'/') or starts-with(@href, {$quoted_base}))]");

    $items = [];
    $seen  = [];
    for ($i = 0; $i < $cands->length; $i++) {
      /** @var DOMElement $a */
      $a = $cands->item($i);
      $href = trim($s->attr($a, 'href') ?? '');
      if ($href === '' || stripos($href, '/tag/') !== false) continue;

      if (strpos($href, 'http') !== 0) {
        $href = rtrim($base_url, '/') . (strpos($href, '/') === 0 ? '' : '/') . $href;
      }
      if (!preg_match('~https?://[^/]+/([A-Za-z0-9_.-]+)/?$~', $href, $m)) continue;
      $username = $m[1];
      if (isset($seen[$username])) continue;
      $seen[$username] = true;

      $img = $s->first('.//img', $a);
      $img_url = '';
      if ($img) {
        foreach (['src','data-src','data-original','data-lazy','data-echo'] as $att) {
          $v = trim((string)$s->attr($img, $att));
          if ($v) { $img_url = $v; break; }
        }
        if (!$img_url) {
          $srcset = trim((string)$s->attr($img, 'srcset'));
          if ($srcset) {
            $parts = preg_split('/\s*,\s*/', $srcset);
            if (!empty($parts)) $img_url = preg_replace('/\s+\d+[wx]$/i', '', $parts[0]);
          }
        }
        if ($img_url && strpos($img_url, 'http') !== 0) {
          $img_url = rtrim($base_url, '/') . (strpos($img_url, '/') === 0 ? '' : '/') . $img_url;
        }
      }

      $view = sp_extract_views($s, $a, $username, $href);

      $gender = '';
      if     ($section === 'girls')   $gender = 'Female';
      elseif ($section === 'males')   $gender = 'Male';
      elseif ($section === 'trans')   $gender = 'Trans';
      elseif ($section === 'couples') $gender = 'Couples';

      $is_mobile = false;
      $mobile_nodes = $s->within($a, ".//*[contains(translate(@class,'MOBILE','mobile'),'mobile')]");
      if ($mobile_nodes && $mobile_nodes->length > 0) $is_mobile = true;

      $items[] = [
        'affiliate_url'   => $href,
        'profile_url'     => $href,
        'username'        => $username,
        'name'            => $username,
        'title'           => $username,
        'previewUrl'      => $img_url,
        'gender'          => $gender,
        'viewersCount'    => sp_views_to_int($view),
        'broadcastMobile' => $is_mobile,
        'viewsSource'     => 'scrape',
      ];
      if (count($items) >= $limit) break;
    }

    $has_next = false;
    $next_q = sp_xpath_literal("?page=" . ($page + 1));
    $next_a = $s->first("//a[contains(@href, {$next_q}) or @rel='next']");
    if ($next_a) $has_next = true;

    $total = $page * $limit + ($has_next ? 1 : 0);

    $out = ['items'=>$items, 'total'=>$total, 'page'=>$page, 'limit'=>$limit];
    sp_cache_set($cache_key, $out, 90);
    return $out;
  }
}

/** ============================
 *  API (rápido) + caché
 *  ============================ */
if (!function_exists('sp_api_get_models')) {
  function sp_api_get_models($args = []) {
    if (!function_exists('get_api_config_static')) {
      if (!isset($operacion)) { $operacion = null; }
      $modelos_path = LIVEHDCAMS_PATH . "/assets/crud/modelos.php";
      if (file_exists($modelos_path)) require_once $modelos_path;
    }
    if (!function_exists('get_api_config_static')) return ['items'=>[], 'total'=>0, 'page'=>1, 'limit'=>24];

    $defaults = ['page'=>max(1,(int)($_GET['page'] ?? 1)), 'limit'=>24, 'tag'=>null];
    $args = array_merge($defaults, $args);

    $cache_key = 'api:' . md5(json_encode([
      $args['page'],$args['limit'],$args['tag'],
      get_api_config_static('api_domain'),
      get_api_config_static('config_api_userid')
    ]));
    $cached = sp_cache_get($cache_key);
    if ($cached) return $cached;

    $api_domain = get_api_config_static('api_domain');
    $api_key    = get_api_config_static('config_api_key');
    $user_id    = get_api_config_static('config_api_userid');
    $domain     = parse_url(home_url(), PHP_URL_HOST);

    if (empty($api_domain) || empty($api_key) || empty($user_id)) {
      return ['items'=>[], 'total'=>0, 'page'=>$args['page'], 'limit'=>$args['limit']];
    }

    $api_url = 'https://' . $api_domain . '/api/models-ext/models?userId=' . rawurlencode($user_id);
    $body = wp_json_encode(['domain' => $domain, 'user_id' => $user_id]);

    $resp = wp_remote_post($api_url, [
      'timeout' => 7,
      'headers' => [
        'Content-Type'  => 'application/json',
        'Accept'        => 'application/json',
        'Authorization' => 'Bearer ' . $api_key,
        'Origin'        => 'https://' . $domain,
        'Referer'       => 'https://' . $domain . '/',
      ],
      'body' => $body,
      'decompress' => true,
    ]);

    if (is_wp_error($resp)) {
      if (defined('WP_DEBUG') && WP_DEBUG) error_log('[sp_api_get_models] WP_Error: ' . $resp->get_error_message());
      return ['items'=>[], 'total'=>0, 'page'=>$args['page'], 'limit'=>$args['limit']];
    }
    $code = (int) wp_remote_retrieve_response_code($resp);
    if ($code !== 200) {
      if (defined('WP_DEBUG') && WP_DEBUG) error_log('[sp_api_get_models] HTTP ' . $code . ' body: ' . wp_remote_retrieve_body($resp));
      return ['items'=>[], 'total'=>0, 'page'=>$args['page'], 'limit'=>$args['limit']];
    }

    $json = json_decode(wp_remote_retrieve_body($resp), true);
    $models = isset($json['models']) && is_array($json['models']) ? $json['models'] : (is_array($json) ? $json : []);

    $list = [];
    $tagWanted = strtolower((string)$args['tag']);
    $tagMap = ['girls'=>'female','males'=>'male','trans'=>'trans','couples'=>'couple'];

    foreach ($models as $m) {
      $username = sp_kv($m, ['username','name','title','domain'], '');
      if ($username === '') continue;

      $gender = sp_kv($m, ['gender'], '');
      if ($tagWanted && isset($tagMap[$tagWanted]) && $gender) {
        $g = strtolower($gender);
        if (strpos($tagMap[$tagWanted], $g) === false) continue;
      }

      // Normaliza y toma la primera variante con valor > 0
      $views = sp_kv_views($m, [
        'viewersCount','currentViewers','viewers','viewers_count','viewer_count','online_viewers','views'
      ]);

      // imagen: prioriza popularSnapshotUrl (tu API)
      $preview = sp_kv($m, ['avatarUrl','popularSnapshotUrl','snapshotUrl','previewUrl','thumb','image','photo'], '');
      $mobile  = (int) sp_kv($m, ['broadcastMobile','isMobile'], 0);
      $profile = sp_kv($m, ['affiliateUrl','affiliate_url','url','profile_url'], '');
      if (!$profile) $profile = 'https://' . $api_domain . '/model/' . rawurlencode($username);

      $list[] = [
        'username'        => $username,
        'name'            => $username,
        'title'           => $username,
        'previewUrl'      => $preview,
        'gender'          => $gender,
        'viewersCount'    => $views,
        'broadcastMobile' => $mobile,
        'affiliate_url'   => $profile,
        'viewsSource'     => 'api',
      ];
    }

    $total  = count($list);
    $page   = max(1, (int)$args['page']);
    $limit  = max(1, (int)$args['limit']);
    $offset = ($page - 1) * $limit;
    $items  = array_slice($list, $offset, $limit);

    $out = ['items'=>$items, 'total'=>$total, 'page'=>$page, 'limit'=>$limit];
    sp_cache_set($cache_key, $out, SPCAT_API_TTL);
    return $out;
  }
}

/** ==========================================
 *  Merge: API primero, scraping solo si falla
 *  ========================================== */
if (!function_exists('sp_catalog_get_data')) {
  function sp_catalog_get_data($args = []) {
    $api = sp_api_get_models($args);
    $api_items = is_array($api['items'] ?? null) ? $api['items'] : [];

    if (empty($api_items)) {
      $scr = sp_scrape_get_websites($args);
      return [
        'items' => $scr['items'],
        'total' => $scr['total'] ?? count($scr['items']),
        'page'  => $scr['page'] ?? 1,
        'limit' => $scr['limit'] ?? 24,
      ];
    }

    // Enriquecer solo si falta imagen/link y está habilitado
    $need_enrich = false;
    $missing = 0; $total = count($api_items);
    foreach ($api_items as $r) {
      if (empty($r['previewUrl']) || empty($r['affiliate_url'])) $missing++;
    }
    if ($total > 0 && ($missing / $total) > 0.20) $need_enrich = true;

    if (SPCAT_USE_SCRAPER && $need_enrich) {
      $scr = sp_scrape_get_websites($args);
      $scr_by_user = [];
      foreach ($scr['items'] as $row) {
        $u = strtolower(sp_kv((array)$row, ['username','name','title','domain'], ''));
        if ($u) $scr_by_user[$u] = (array)$row;
      }
      $merged = [];
      foreach ($api_items as $row) {
        $u = strtolower(sp_kv((array)$row, ['username','name','title','domain'], ''));
        $base = (array)$row;
        if (isset($scr_by_user[$u])) {
          $enrich = $scr_by_user[$u];
          if (empty($base['previewUrl'])    && !empty($enrich['previewUrl']))    $base['previewUrl']    = $enrich['previewUrl'];
          if (empty($base['affiliate_url']) && !empty($enrich['affiliate_url'])) $base['affiliate_url'] = $enrich['affiliate_url'];
        }
        $merged[] = $base;
      }
      return ['items'=>$merged, 'total'=>$api['total'] ?? count($merged), 'page'=>$api['page'] ?? 1, 'limit'=>$api['limit'] ?? 24];
    }

    return ['items'=>$api_items, 'total'=>$api['total'] ?? count($api_items), 'page'=>$api['page'] ?? 1, 'limit'=>$api['limit'] ?? 24];
  }
}

/** ============================
 *  Render de tarjeta (link a /profile/{username}/)
 *  ============================ */
if (!function_exists('sp_render_card')) {
  function sp_render_card(array $m) {
    static $card_i = 0;

    // Imagen y ALT
    $img     = sp_model_img($m);
    $img_src = $img['src'] ?? '';
    $img_alt = $img['alt'] ?? '';

    // Username crudo para construir la URL local
    $user_raw = sp_kv($m, ['username','name','title','domain'], '');
    $user     = esc_html($user_raw); // para imprimir en HTML
    // URL local al profile (bonita): /profile/{username}/
    $href_local = home_url('/profile/' . rawurlencode($user_raw) . '/');

    $gender  = esc_html(sp_kv($m, ['gender','sexo'], ''));
    $age_raw = sp_kv($m, ['age','edad'], '');
    $age     = ($age_raw !== '' ? (int)$age_raw : null);

    // Seguridad extra: normaliza SIEMPRE y toma la primera variante > 0
    $views = sp_kv_views((array)$m, [
      'viewersCount','viewers_count','viewer_count','currentViewers','viewers','views','online_viewers','visitas'
    ]);

    $country = esc_html(sp_kv($m, ['country','country_code','pais'], ''));
    $flag    = $country ? strtolower($country) . '.png' : '';

    $bm = sp_kv($m, ['broadcastMobile','broadcast_mobile','is_mobile','mobile','isMobileBroadcast'], false);
    $bm_bool = filter_var($bm, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    $show_mobile = ($bm_bool === null ? (bool)$bm : $bm_bool);

    $source = esc_attr(sp_kv($m, ['viewsSource'], 'unknown'));

    $prio = ($card_i < SPCAT_IMG_PRIO) ? ' fetchpriority="high"' : '';
    $card_i++;
    ?>
    <!-- Enlace INTERNO a la página de Profile -->
    <a class="card"
       href="<?= esc_url($href_local) ?>"
       data-views-source="<?= $source ?>"
       data-views="<?= (int)$views ?>">
      <div class="card__media">
        <?php if ($img_src): ?>
          <img class="card__img"
               src="<?= $img_src ?>"
               alt="<?= $img_alt ?>"
               loading="lazy"
               decoding="async"
               width="348" height="282"<?= $prio ?> />
        <?php endif; ?>

        <?php if ($flag): ?>
          <img class="card__flag"
               width="26" height="15"
               alt="<?= $country ?>"
               src="<?= LIVEHDCAMS_URL ?>/templates_page/assets/img/flags/<?= $flag ?>" />
        <?php endif; ?>

        <?php if ($show_mobile): ?>
          <span class="badge--mobile">
            <img class="card__icon" alt="Mobile"
                 src="<?= LIVEHDCAMS_URL ?>/templates_page/assets/img/icons/white-icon-mobile.svg"
                 width="16" height="16" />
          </span>
        <?php endif; ?>

        <div class="card__info">
          <?php if ($user): ?><h3 class="card__user"><?= $user ?></h3><?php endif; ?>
          <div class="card__row">
            <?php if ($gender): ?>
              <img class="card__icon" alt="<?= $gender ?>"
                   src="<?= LIVEHDCAMS_URL ?>/templates_page/assets/img/icons/white-icon-<?= ($gender === 'Male' ? 'man' : ($gender === 'Female' ? 'woman' : 'trans')) ?>.svg" />
            <?php endif; ?>
            <?php if (!is_null($age)): ?><span class="card__age"><?= (int)$age ?></span><?php endif; ?>
          </div>
          <div class="card__views">
            <img class="card__icon" alt="" aria-hidden="true"
                 src="<?= LIVEHDCAMS_URL ?>/templates_page/assets/img/icons/white-icon-views.svg" />
            <span><?= number_format_i18n($views) ?></span>
          </div>
        </div>
      </div>
    </a>
    <?php
  }
}

/** ======================================
 *  Render catálogo (HTML opcionalmente cacheado)
 *  ====================================== */
if (!function_exists('sp_render_catalog')) {
  function sp_render_catalog($args = []) {
    $page  = max(1, (int)($_GET['page'] ?? ($args['page'] ?? 1)));
    $limit = max(1, (int)($args['limit'] ?? 24));
    $tag = '';
    if (!empty($_GET['tag']))    $tag = sanitize_text_field($_GET['tag']);
    if (!empty($_GET['gender'])) $tag = sanitize_text_field($_GET['gender']);
    if (!empty($args['tag']))    $tag = $args['tag'];
    $tag = strtolower((string)$tag);

    $html_cache_key = 'html:' . md5(json_encode([$page,$limit,$tag]));

    // Cachear HTML sólo si se ha configurado TTL > 0
    if (SPCAT_HTML_TTL > 0) {
      $html_cached = sp_cache_get($html_cache_key);
      if (is_string($html_cached) && $html_cached !== '') {
        echo $html_cached;
        return;
      }
    }

    $data  = sp_catalog_get_data(['page'=>$page, 'limit'=>$limit, 'tag'=>$tag]);
    $items = $data['items'] ?? [];

    // Preconnect a primer host de imagen/perfil (mejora LCP)
    $imgHost = ''; $linkHost = '';
    if (!empty($items)) {
      $first  = $items[0];
      $imgUrl = sp_kv($first, ['previewUrl'], '');
      $aUrl   = sp_kv($first, ['affiliate_url','profile_url','url'], '');
      if ($imgUrl) { $p = wp_parse_url($imgUrl); if (!empty($p['scheme']) && !empty($p['host'])) $imgHost = $p['scheme'].'://'.$p['host']; }
      if ($aUrl)   { $p = wp_parse_url($aUrl);   if (!empty($p['scheme']) && !empty($p['host'])) $linkHost = $p['scheme'].'://'.$p['host']; }
    }

    ob_start();
    if ($imgHost) {
      echo '<link rel="dns-prefetch" href="'.esc_url($imgHost).'">'."\n";
      echo '<link rel="preconnect" href="'.esc_url($imgHost).'" crossorigin>'."\n";
    }
    if ($linkHost && $linkHost !== $imgHost) {
      echo '<link rel="dns-prefetch" href="'.esc_url($linkHost).'">'."\n";
      echo '<link rel="preconnect" href="'.esc_url($linkHost).'" crossorigin>'."\n";
    }

    $total = (int)($data['total'] ?? 0);
    $total_pages = max(1, (int)ceil($total / max(1, $limit)));

    echo '<div class="catalog" id="catalog" data-ssr="1"><div class="grid">';
    if (!empty($items)) {
      foreach ($items as $row) sp_render_card((array)$row);
    } else {
      echo '<p>No hay elementos para mostrar en este momento.</p>';
    }
    echo '</div></div>';

    if ($page < $total_pages) {
      $next = esc_url(add_query_arg(['page' => $page + 1]));
      ?>
      <div class="catalog__more">
        <a class="btn btn--more" id="btnMore" href="<?= $next ?>">
          <img src="<?= LIVEHDCAMS_URL ?>/templates_page/assets/img/icons/white-icon-webcam.svg"
               class="btn__icon" alt="" width="18" height="18" />
          <span>More Cams</span>
        </a>
      </div>
      <?php
    }

    $html = ob_get_clean();
    if (SPCAT_HTML_TTL > 0) sp_cache_set($html_cache_key, $html, SPCAT_HTML_TTL);
    echo $html;
  }
}
