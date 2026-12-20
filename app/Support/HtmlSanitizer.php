<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'h2', 'h3', 'h4', 'blockquote', 'code', 'pre', 'a',
    ];

    /** Plain text only. Render the result with escaped Blade output. */
    public static function excerpt(string $html, int $limit): string
    {
        $spaced = preg_replace('~<(?:br\s*/?|/(?:p|li|h[2-4]|blockquote|pre))>~i', ' ', $html);
        $text = html_entity_decode(strip_tags($spaced ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', $text) ?? $text), $limit);
    }

    public static function forEditor(string $html): string
    {
        // Undo only the plain-text wrapper our own clean() method produced.
        // Rich posts keep their HTML, including links and emphasis.
        if (preg_match('~^<p>((?:[^<]|<br\s*/?>)*)</p>$~iD', $html, $match)) {
            $text = html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (mb_strlen($text) >= 10 && self::clean($text) === $html) {
                return $text;
            }
        }

        return $html;
    }

    public static function clean(string $html): string
    {
        $trimmed = trim($html);
        if ($trimmed === '') {
            return '';
        }

        // Jika teks biasa tanpa tag HTML, bungkus paragraf aman
        if ($trimmed === strip_tags($trimmed)) {
            return '<p>'.nl2br(e($trimmed)).'</p>';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>'.$trimmed.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        if (! $wrapper) {
            return '<p>'.nl2br(e(strip_tags($trimmed))).'</p>';
        }

        self::sanitizeNode($wrapper);

        $output = '';
        foreach ($wrapper->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg'], true)) {
                    $node->removeChild($child);

                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Sanitasi anak-anaknya terlebih dahulu sebelum unwrap agar nested XSS/iframe/img tidak lolos!
                    self::sanitizeNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }

                $attrsToRemove = [];
                foreach ($child->attributes as $attr) {
                    $name = strtolower($attr->name);
                    if ($tag === 'a' && $name === 'href') {
                        $val = trim($attr->value);
                        if (! preg_match('#^(https?://|mailto:|/(?!/))#i', $val)
                            || str_contains($val, '\\') || preg_match('/[\x00-\x1F\x7F]/', $val)) {
                            $attrsToRemove[] = $attr->name;
                        }
                    } else {
                        $attrsToRemove[] = $attr->name;
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $child->removeAttribute($attrName);
                }

                if ($tag === 'a' && $child->hasAttribute('href')) {
                    $child->setAttribute('rel', 'noopener noreferrer nofollow');
                    $child->setAttribute('target', '_blank');
                }

                self::sanitizeNode($child);
            }
        }
    }
}
