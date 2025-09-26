<?php
    if(isset($_REQUEST['get_model_profile'])){
        $data = sp_get_model_profile($_REQUEST['get_model_profile']);
        if(isset($data['error'])){
            $this->send_json_error($data['error']);
        }
        $this->send_json_success(true, $data);
    }

    if (isset($_REQUEST['get_model_data'])) {
        require_once LIVEHDCAMS_PATH . "/inc/scraping.php";
        $s = new livehdscraping();
        $base_url = "https://stripsex.chat/";
        $username = sanitize_text_field($_REQUEST['get_model_data']);
        $url = $base_url . $username . "/";

        $ok = $s->fetch($url);

        $og   = $s->getOpenGraph();
        $info = $ok ? $s->query("//ul[contains(concat(' ', normalize-space(@class), ' '), ' model-info-list ')]") : null;
        $about = $ok ? $s->query("//ul[contains(concat(' ', normalize-space(@class), ' '), ' about-row-list ')]") : null;

        $model_info = $info ? extract_model_info($s, $info) : [];
        $model_about = $about ? extract_model_about($s, $about, $base_url) : [];

        $data = [
            'ok'   => $ok,
            'http' => $s->getLastHttpCode(),
            'url'  => $url,
            'og'   => $og,
            'model_info' => $model_info,
            'about' => $model_about,
        ];

        // wp_send_json_success($data); // si usas la función WP
        $this->send_json_success(true, $data); // tu wrapper
    }

    function sp_get_model_profile( $username ) {
        if ( ! $username ) return null;

        $base = 'https://go.rmhfrtnd.com/api/models';

        $args = [
            'modelsList' => $username,
            'limit'      => 1,
            'strict'     => 1,
        ];

        $url = add_query_arg( $args, $base );

        // Respeta el rate limit: no más de 1 request / 5s → cachea 6s
        $cache_key = 'sp_model_profile_' . md5( $url );
        $cached    = get_transient( $cache_key );
        if ( false !== $cached ) return $cached;

        $res = wp_remote_get( $url, [
            'timeout' => 12
        ] );

        if ( is_wp_error( $res ) ) return ["error" => $res->get_error_message()];
        $code = wp_remote_retrieve_response_code( $res );
        if ( $code < 200 || $code >= 300 ) return ["error" => "HTTP $code"];

        $body  = wp_remote_retrieve_body( $res );
        $json  = json_decode( $body, true );
        if ( ! is_array( $json ) ) return ["error" => "JSON decode error"];

        // La API suele devolver un array de modelos
        $model = $json['models'][0] ?? ["error" => "Model not found"];
        if ( $model ) {
            set_transient( $cache_key, $model, 6 ); // 6s para cumplir rate limit
        }
        return $model;
    }

    function extract_model_info(livehdscraping $s, DOMNodeList $uls): array {
        $out = [];
        for ($i = 0; $i < $uls->length; $i++) {
            $ul = $uls->item($i);
            $items = $s->within($ul, ".//li[contains(concat(' ', normalize-space(@class), ' '), ' model-info-item ')]");
            foreach ($items as $li) {
                $name  = $s->first(".//span[contains(concat(' ', normalize-space(@class), ' '), ' name ')]",  $li);
                $value = $s->first(".//span[contains(concat(' ', normalize-space(@class), ' '), ' value ')]", $li);
                $k = $name ? rtrim($s->text($name), ':') : null;
                $v = $value ? $s->text($value) : null;
                if ($k !== null) $out[$k] = $v;
            }
        }
        return $out;
    }

    function extract_model_about(livehdscraping $s, ?DOMNodeList $uls, string $base_url): array {
        $out = [];
        if (!$uls || $uls->length === 0) {
            return $out;
        }

        for ($i = 0; $i < $uls->length; $i++) {
            $ul = $uls->item($i);
            $parent = $ul->parentNode;
            $class = "basic";
            if ($parent instanceof DOMElement) {
                $spanNode = $s->first(".//span[1]", $parent);
                if ($spanNode) {
                    $class = rtrim($s->text($spanNode), ':');  
                }
            }
            
            $links = $s->within($ul, ".//li[contains(concat(' ', normalize-space(@class), ' '), ' about-row-item ')]/a[@href]");

            foreach ($links as $a) {
                /** @var DOMElement $a */
                $href = $s->attr($a, 'href');
                $text = $s->text($a);

                if ($href) {
                    // quitar el base_url (stripsex.chat/girls/...)
                    $key = str_replace($base_url, '', $href);
                    $out[$class][$key] = $text;                }
            }
        }

        return $out;
    }

