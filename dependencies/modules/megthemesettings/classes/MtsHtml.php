<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * The HTML the wizard accepts for the home page opening text.
 *
 * An allow list, not a block list: the input is parsed, and the output is
 * written again from the parsed tree with only the listed tags. No attribute
 * survives except a checked link address, and every piece of text is escaped
 * again on the way out, so nothing the merchant (or somebody posting in their
 * name) types can become a script, a style, a frame or an event handler.
 *
 * Pure PHP, no PrestaShop calls: tests/HtmlTest.php runs it on its own.
 */
class MtsHtml
{
    const HEADING_MAX = 300;
    const TEXT_MAX = 3000;
    const DEPTH_MAX = 12;

    /** Tags kept inside a heading and inside the text. */
    const INLINE = 'strong,b,em,i,u,s,small,sub,sup,br,a';

    /** Tags kept in the text only. */
    const BLOCK = 'p,ul,ol,li,h3,h4,blockquote';

    /** Tags removed together with everything inside them. Any other unlisted tag only loses its own markup. */
    const DROP = 'script,style,iframe,frame,frameset,object,embed,applet,noscript,noembed,noframes,template,svg,math,xmp,plaintext,head,title,meta,link,base,form,input,button,select,option,optgroup,textarea,datalist,output,audio,video,source,track,canvas,map,area,img,picture,dialog,slot,portal';

    /** @var bool whether the last clean() call had to remove something */
    private static $removed = false;

    /**
     * @return bool whether the last heading() or text() call removed markup
     */
    public static function removedSomething()
    {
        return self::$removed;
    }

    /**
     * @return string heading HTML: inline tags only
     */
    public static function heading($html)
    {
        return self::clean($html, explode(',', self::INLINE), self::DEPTH_MAX);
    }

    /**
     * @return string text HTML: inline and block tags. Plain lines become one paragraph.
     */
    public static function text($html)
    {
        $html = is_scalar($html) ? (string) $html : '';
        $out = self::clean($html, array_merge(explode(',', self::INLINE), explode(',', self::BLOCK)), self::DEPTH_MAX);
        if ($out === '') {
            return '';
        }
        if (!preg_match('#<(p|ul|ol|li|h3|h4|blockquote)>#', $out)) {
            // The paragraph added here is one level of nesting, so the content gets one level less.
            $removed = self::$removed;
            $out = self::clean($out, explode(',', self::INLINE), self::DEPTH_MAX - 1);
            self::$removed = self::$removed || $removed;
            $lines = [];
            foreach (preg_split('/\R/u', $out) as $line) {
                if (trim($line) !== '') {
                    $lines[] = trim($line);
                }
            }

            return '<p>' . implode('<br>', $lines) . '</p>';
        }

        return $out;
    }

    /**
     * @return bool whether a link address may be kept: http, https, mailto, tel, or a path or anchor on this site
     */
    public static function safeHref($href)
    {
        $href = is_scalar($href) ? trim((string) $href) : '';
        if ($href === '' || strlen($href) > 500 || preg_match('/[\x00-\x20\x7F"\'<>`\\\\]/', $href)) {
            return false;
        }
        if (preg_match('#^(https?://[^/]|mailto:[^/]|tel:\+?[0-9])#i', $href)) {
            return true;
        }

        // A path or an anchor on this site: no scheme, and not "//host".
        return (bool) preg_match('#^(/(?!/)|\#)[^:]*$#', $href);
    }

    /**
     * @param string[] $allowed tag names that may stay
     * @param int $depthMax how deep tags may be nested
     */
    private static function clean($html, array $allowed, $depthMax)
    {
        self::$removed = false;
        $html = is_scalar($html) ? (string) $html : '';
        // Bytes that are not text: NUL and the other control characters, except tab and line breaks.
        $stripped = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $html);
        if (function_exists('mb_check_encoding') && !mb_check_encoding($stripped, 'UTF-8')) {
            self::$removed = true;

            return '';
        }
        if ($stripped !== $html) {
            self::$removed = true;
        }
        $html = trim($stripped);
        if ($html === '') {
            return '';
        }
        if (strpos($html, '<') === false && strpos($html, '&') === false) {
            return htmlspecialchars($html, ENT_NOQUOTES, 'UTF-8');
        }
        if (!class_exists('DOMDocument')) {
            // Without the parser nothing can be checked, so no markup is kept.
            self::$removed = true;

            return htmlspecialchars(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'), ENT_NOQUOTES, 'UTF-8');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadHTML(
            '<?xml encoding="UTF-8"><html><body><div id="mts-root">' . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        // Anything the parser had to repair was not written by this class.
        if (libxml_get_errors()) {
            self::$removed = true;
        }
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $loaded ? $dom->getElementById('mts-root') : null;
        if (!$root) {
            self::$removed = true;

            return '';
        }
        // Markup that closes the wrapper early ends up beside it; it is not ours to keep.
        $body = $root->parentNode;
        if (!$body || $body->childNodes->length !== 1) {
            self::$removed = true;
        }

        return trim(self::write($root, array_flip($allowed), array_flip(explode(',', self::DROP)), 0, $depthMax));
    }

    private static function write($node, array $allowed, array $drop, $depth, $depthMax)
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $out .= htmlspecialchars($child->nodeValue, ENT_NOQUOTES, 'UTF-8');
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                // Comments, CDATA, processing instructions.
                self::$removed = true;
                continue;
            }
            $tag = strtolower($child->nodeName);
            if (isset($drop[$tag]) || $depth >= $depthMax) {
                self::$removed = true;
                continue;
            }
            $inner = self::write($child, $allowed, $drop, $depth + 1, $depthMax);
            if (!isset($allowed[$tag])) {
                self::$removed = true;
                $out .= $inner;
                continue;
            }
            $href = '';
            if ($child->hasAttributes()) {
                foreach ($child->attributes as $attribute) {
                    if ($tag === 'a' && strtolower($attribute->nodeName) === 'href' && self::safeHref($attribute->nodeValue)) {
                        $href = trim($attribute->nodeValue);
                    } else {
                        self::$removed = true;
                    }
                }
            }
            if ($tag === 'br') {
                $out .= '<br>';
            } elseif ($tag === 'a') {
                // A link without a usable address is only its text.
                $out .= $href === '' ? $inner : '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . $inner . '</a>';
            } else {
                $out .= '<' . $tag . '>' . $inner . '</' . $tag . '>';
            }
        }

        return $out;
    }
}
