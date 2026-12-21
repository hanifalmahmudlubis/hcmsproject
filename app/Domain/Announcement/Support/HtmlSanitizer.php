<?php

declare(strict_types=1);

namespace App\Domain\Announcement\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitizer whitelist kecil berbasis DOMDocument (tanpa dependency). Tag di luar daftar dibuka (isi dipertahankan),
 * tag berbahaya dibuang beserta isinya, semua atribut dibuang kecuali a[href] http/https/mailto.
 */
class HtmlSanitizer
{
    private const ALLOWED = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'h3', 'h4', 'blockquote'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'textarea', 'select', 'title', 'head', 'link', 'meta', 'noscript', 'template', 'frame', 'frameset', 'applet', 'audio', 'video'];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }
        self::walk($body);

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $node->removeChild($child);

                    continue;
                }
                self::walk($child);
                if (! in_array($tag, self::ALLOWED, true)) {
                    while ($child->firstChild) { // buka tag: pertahankan isi yang sudah bersih
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }
                self::cleanAttributes($child, $tag);
            } elseif ($child->nodeType !== XML_TEXT_NODE) {
                $node->removeChild($child); // komentar, CDATA, processing instruction
            }
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $href = $tag === 'a' ? $el->getAttribute('href') : '';
        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttributeNode($attr);
        }
        // Buang karakter kontrol/spasi agar "java\tscript:" tidak lolos; hanya skema eksplisit yang diizinkan.
        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', html_entity_decode($href)) ?? '';
        if ($tag === 'a' && preg_match('#^(https?://|mailto:)#i', $normalized)) {
            $el->setAttribute('href', trim($href));
            $el->setAttribute('rel', 'noopener noreferrer');
            $el->setAttribute('target', '_blank');
        }
    }
}
