<?php
/**
 * livehdscraping: Downloader + HTML parser (DOMDocument + DOMXPath)
 * - cURL robusto con headers, redirecciones, gzip, timeouts
 * - Acceso por XPath, id, clase
 * - Helpers: outerHTML, innerHTML, texto, atributos
 * - Headers: obtener Content-Type, cookies, ETag, Last-Modified, etc.
 * - Metas: og:* (OpenGraph), twitter:*, meta name/property
 * - URL utils: resolver URLs relativas contra la URL efectiva
 *
 * Requisitos: PHP con extensiones cURL y libxml habilitadas.
 *
 * Uso rápido:
 *   $s = new livehdscraping();
 *   $s->fetch('https://ejemplo.com');
 *   $og = $s->getOpenGraph(); // ['og:title' => '...', ...]
 *   $div = $s->byId('product');
 *   $price = $s->text($s->first(".//span[contains(@class,'price')]", $div));
 */

class livehdscraping
{
    protected $dom;
    protected $xpath;

    protected $lastHtml   = '';
    protected $lastUrl    = null;
    protected $effectiveUrl = null;
    protected $lastHttpCode = null;

    /** @var array Cabeceras de la respuesta normalizadas */
    protected $responseHeaders = [];

    public function __construct()
    {
        $this->dom = new DOMDocument();
    }

    /**
     * Descarga HTML con wp_remote_get y lo carga en DOMDocument.
     *
     * @param string $url
     * @param array  $args Opciones extra de wp_remote_get (headers, timeout, etc.)
     * @return bool
     */
    public function fetch(string $url, array $args = []): bool
    {
        $this->lastUrl = $url;

        $defaults = [
            'timeout'     => 20,
            'redirection' => 5,
            'sslverify'   => true,
            'headers'     => [
                'User-Agent' => 'Mozilla/5.0 (compatible; livehdscraping/1.0; +WordPress)',
                'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'es-ES,es;q=0.9,en;q=0.8',
            ],
        ];
        $args = wp_parse_args($args, $defaults);

        $res = wp_remote_get($url, $args);

        if (is_wp_error($res)) {
            return false;
        }

        $this->lastHttpCode   = wp_remote_retrieve_response_code($res);
        $this->effectiveUrl   = wp_remote_retrieve_header($res, 'location') ?: $url;
        $this->responseHeaders = array_change_key_case(wp_remote_retrieve_headers($res)->getAll(), CASE_LOWER);

        if ($this->lastHttpCode < 200 || $this->lastHttpCode >= 400) {
            return false;
        }

        $body = wp_remote_retrieve_body($res);
        $charset = $this->getCharset() ?: 'UTF-8';

        return $this->loadHtml($body, $charset);
    }

    public function loadHtml(string $html, string $encoding = 'UTF-8'): bool
    {
        $this->lastHtml = $html;
        $prev = libxml_use_internal_errors(true);
        $htmlEnc = '<?xml encoding="' . $encoding . '">' . $html;
        $ok = $this->dom->loadHTML($htmlEnc, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($ok) {
            $this->xpath = new DOMXPath($this->dom);
        }
        return (bool)$ok;
    }

    // =======================
    //       BÚSQUEDAS
    // =======================

    public function query(string $expr, DOMNode $context = null): DOMNodeList
    {
        if (!$this->xpath) {
            throw new RuntimeException('XPath no inicializado.');
        }
        return $context ? $this->xpath->query($expr, $context) : $this->xpath->query($expr);
    }

    public function first(string $expr, DOMNode $context = null): ?DOMNode
    {
        $list = $this->query($expr, $context);
        return $list->length ? $list->item(0) : null;
    }

    public function byId(string $id): ?DOMNode
    {
        return $this->first("//*[@id=" . $this->quoteXPathLiteral($id) . "]");
    }

    public function byClass(string $class): DOMNodeList
    {
        $c = $this->quoteXPathLiteral($class);
        return $this->query("//*[contains(concat(' ', normalize-space(@class), ' '), concat(' ', {$c}, ' '))]");
    }

    public function within(DOMNode $section, string $expr): DOMNodeList
    {
        return $this->query($expr, $section);
    }

    // =======================
    //     SERIALIZACIÓN
    // =======================

    public function html(DOMNode $node): string
    {
        return $this->dom->saveHTML($node) ?? '';
    }

    public function innerHtml(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $this->dom->saveHTML($child);
        }
        return $html;
    }

    public function text(DOMNode $node): string
    {
        return trim(preg_replace('/\s+/', ' ', $node->textContent ?? ''));
    }

    public function attr(DOMElement $el, string $name): ?string
    {
        return $el->hasAttribute($name) ? $el->getAttribute($name) : null;
    }

    // =======================
    //        HEADERS
    // =======================

    public function getAllHeaders(): array { return $this->responseHeaders; }
    public function getHeader(string $name) { return $this->responseHeaders[strtolower($name)] ?? null; }
    public function getContentType(): ?string { return $this->getHeader('content-type'); }
    public function getCharset(): ?string {
        $ct = $this->getContentType();
        if ($ct && preg_match('/charset=([\w\-]+)/i', $ct, $m)) return $m[1];
        return null;
    }
    public function getLastHttpCode(): ?int { return $this->lastHttpCode; }
    public function getLastUrl(): ?string { return $this->lastUrl; }
    public function getEffectiveUrl(): ?string { return $this->effectiveUrl; }
    public function getLastHtml(): string { return $this->lastHtml; }

    // =======================
    //         META
    // =======================

    public function getMetaByName(string $name): ?string
    {
        $q = "//head/meta[translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')=" 
           . $this->quoteXPathLiteral(strtolower($name)) . "]/@content";
        $n = $this->first($q);
        return $n ? $n->nodeValue : null;
    }

    public function getMetaByProperty(string $prop): ?string
    {
        $q = "//head/meta[translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')="
           . $this->quoteXPathLiteral(strtolower($prop)) . "]/@content";
        $n = $this->first($q);
        return $n ? $n->nodeValue : null;
    }

    public function getOpenGraph(): array
    {
        $out = [];
        $nodes = $this->query("//head/meta[starts-with(translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz'),'og:')]");
        foreach ($nodes as $m) {
            /** @var DOMElement $m */
            $out[strtolower($m->getAttribute('property'))] = $m->getAttribute('content');
        }
        return $out;
    }

    public function getTwitterCards(): array
    {
        $out = [];
        $nodes = $this->query("//head/meta[
            starts-with(translate(@name,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz'),'twitter:')
            or starts-with(translate(@property,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz'),'twitter:')
        ]");
        foreach ($nodes as $m) {
            /** @var DOMElement $m */
            $key = strtolower($m->getAttribute('name') ?: $m->getAttribute('property'));
            $out[$key] = $m->getAttribute('content');
        }
        return $out;
    }

    // =======================
    //         UTIL
    // =======================

    protected function quoteXPathLiteral(string $s): string
    {
        if (strpos($s, "'") === false) return "'$s'";
        if (strpos($s, '"') === false) return "\"$s\"";
        $parts = preg_split('/(\'|")/', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = [];
        foreach ($parts as $p) {
            if ($p === "'") { $out[] = "\"'\""; }
            elseif ($p === '"') { $out[] = "'\"'"; }
            else { $out[] = "'$p'"; }
        }
        return 'concat(' . implode(',', $out) . ')';
    }
}
