<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('sp_profile_get_model')) {
  function sp_profile_get_model(string $username): ?array {
    $username = trim(sanitize_text_field($username));
    if ($username === '') return null;

    // 1) Intento por lista/API si está disponible en el plugin
    if (function_exists('sp_api_get_models')) {
      $list = sp_api_get_models(['limit' => 500]); // ajusta si necesitas más
      if (is_array($list)) {
        foreach ($list as $m) {
          if (!empty($m['username']) && strcasecmp($m['username'], $username) === 0) {
            return $m;
          }
        }
      }
    }

    // 2) Scraping de detalle si hay helper
    if (function_exists('get_scraping')) {
      try {
        $s = get_scraping($username);
        if (is_array($s) && !empty($s)) {
          return [
            'username'      => $username,
            'name'          => $s['name'] ?? $username,
            'country'       => $s['country'] ?? '',
            'languages'     => $s['languages'] ?? '',
            'age'           => $s['age'] ?? '',
            'previewUrl'    => $s['cover'] ?? '',
            'avatarUrl'     => $s['avatar'] ?? '',
            'tags'          => isset($s['tags']) && is_array($s['tags']) ? $s['tags'] : [],
            'stats'         => $s['stats'] ?? [],
            'affiliate_url' => $s['affiliate_url'] ?? '',
            'is_live'       => !empty($s['is_live']),
          ];
        }
      } catch (\Throwable $e) { /* noop */ }
    }

    return null;
  }
}

if (!function_exists('sp_profile_render')) {
  function sp_profile_render(string $username): void {
    $m = sp_profile_get_model($username);
    if (!$m) {
      echo '<div class="sp-single-error"><h2>Profile not available</h2><p>Data could not be retrieved.</p></div>';
      return;
    }

    // Normalización
    $name      = esc_html($m['name'] ?? $m['username']);
    $user      = esc_html($m['username']);
    $cover     = esc_url($m['previewUrl'] ?? '');
    $avatar    = esc_url($m['avatarUrl'] ?? '');
    $country   = esc_html($m['country'] ?? '');
    $languages = is_array($m['languages'] ?? '') ? implode(', ', $m['languages']) : ($m['languages'] ?? '');
    $languages = esc_html($languages);
    $age       = esc_html($m['age'] ?? '');
    $is_live   = !empty($m['is_live']);
    $affiliate = esc_url($m['affiliate_url'] ?? '');

    $tags_html = '';
    if (!empty($m['tags']) && is_array($m['tags'])) {
      $chips = [];
      foreach ($m['tags'] as $t) $chips[] = '<span class="sp-tag">'.esc_html($t).'</span>';
      $tags_html = '<div class="sp-tags">'.implode(' ', $chips).'</div>';
    }
    ?>

    <section class="sp-profile">
      <?php if ($cover): ?>
        <div class="sp-profile__cover">
          <img src="<?php echo $cover; ?>" alt="<?php echo $name; ?>" loading="lazy" />
        </div>
      <?php endif; ?>

      <div class="sp-profile__header">
        <div class="sp-profile__avatar">
          <?php if ($avatar): ?>
            <img src="<?php echo $avatar; ?>" alt="<?php echo $name; ?>" loading="lazy" />
          <?php endif; ?>
          <?php if ($is_live): ?><span class="sp-badge-live">Live</span><?php endif; ?>
        </div>

        <div class="sp-profile__meta">
          <h1 class="sp-profile__name"><?php echo $name; ?></h1>
          <div class="sp-profile__sub">
            <?php if ($country):   ?><span class="sp-chip"><?php echo $country;   ?></span><?php endif; ?>
            <?php if ($languages): ?><span class="sp-chip"><?php echo $languages; ?></span><?php endif; ?>
            <?php if ($age):       ?><span class="sp-chip"><?php echo $age; ?> y/o</span><?php endif; ?>
          </div>

          <div class="sp-profile__actions">
            <?php if ($affiliate): ?>
              <a class="sp-btn" target="_blank" rel="nofollow sponsored noopener" href="<?php echo $affiliate; ?>">Go to Live</a>
            <?php endif; ?>
            <button class="sp-btn sp-btn--ghost" data-follow="<?php echo $user; ?>">Follow</button>
            <button class="sp-btn sp-btn--ghost" data-tip="<?php echo $user; ?>">Tip</button>
            <button class="sp-btn sp-btn--ghost" data-fav="<?php echo $user; ?>">Favorite</button>
            <button class="sp-btn sp-btn--ghost" data-share="<?php echo $user; ?>">Share</button>
          </div>
        </div>
      </div>

      <div class="sp-profile__body">
        <div id="tab-profile" class="sp-tab is-active">
          <div class="sp-profile__grid">
            <div class="sp-profile__info">
              <table class="sp-table">
                <tbody>
                  <?php if ($name):      ?><tr><th>Name</th><td><?php echo $name;      ?></td></tr><?php endif; ?>
                  <?php if ($country):   ?><tr><th>Country</th><td><?php echo $country; ?></td></tr><?php endif; ?>
                  <?php if ($languages): ?><tr><th>Languages</th><td><?php echo $languages; ?></td></tr><?php endif; ?>
                  <?php if ($age):       ?><tr><th>Age</th><td><?php echo $age;       ?></td></tr><?php endif; ?>
                </tbody>
              </table>
              <?php echo $tags_html; ?>
            </div>
          </div>
        </div>

        <div id="tab-videos" class="sp-tab"></div>
        <div id="tab-photos" class="sp-tab"></div>
        <div id="tab-feed"   class="sp-tab"></div>
      </div>
    </section>

    <script>
    (function(){
      const links = document.querySelectorAll('.sp-single-nav__link');
      const tabs  = document.querySelectorAll('.sp-tab');
      links.forEach(a=>{
        a.addEventListener('click', function(e){
          e.preventDefault();
          const t = this.getAttribute('data-tab');
          links.forEach(l=>l.classList.remove('is-active'));
          this.classList.add('is-active');
          tabs.forEach(x=>x.classList.toggle('is-active', x.id === 'tab-' + t));
          document.getElementById('sp-single-content')?.scrollIntoView({behavior:'smooth', block:'start'});
        });
      });
    })();
    </script>
    <?php
  }
}