<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class TemplateSanitizer
{
    /**
     * Daftar tag HTML yang diizinkan (allowlist).
     *
     * @var list<string>
     */
    public const ALLOWED_TAGS = [
        'div', 'section', 'article', 'header', 'footer', 'main', 'nav', 'aside',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'br', 'hr',
        'ul', 'ol', 'li', 'a', 'img', 'figure', 'figcaption', 'blockquote',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'button', 'time',
    ];

    /**
     * Tag berbahaya yang harus dihapus beserta seluruh isinya.
     *
     * @var list<string>
     */
    public const STRIP_WITH_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'form', 'input', 'textarea', 'select', 'option',
        'meta', 'link', 'base', 'noscript', 'template',
    ];

    /**
     * Atribut global yang diizinkan pada semua tag allowlist.
     *
     * @var list<string>
     */
    public const GLOBAL_ALLOWED_ATTRIBUTES = [
        'id', 'class', 'style', 'title', 'role', 'aria-label', 'aria-hidden',
        'data-gjs-type', 'data-block', 'data-variant', 'data-title', 'data-subtitle',
        'data-cta', 'data-target', 'data-show-map', 'data-layout', 'data-columns',
        'data-allow-maybe', 'data-placeholder', 'data-per-page', 'data-show-qris',
        'data-zoom', 'data-autoplay', 'data-loop',
    ];

    /**
     * Atribut spesifik per tag.
     *
     * @var array<string, list<string>>
     */
    public const TAG_ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'time' => ['datetime'],
    ];

    /**
     * Daftar properti CSS yang diizinkan (allowlist).
     *
     * @var list<string>
     */
    public const ALLOWED_CSS_PROPERTIES = [
        'display', 'flex-direction', 'flex-wrap', 'justify-content', 'align-items', 'align-content',
        'gap', 'row-gap', 'column-gap', 'flex', 'flex-grow', 'flex-shrink', 'flex-basis', 'order',
        'grid-template-columns', 'grid-template-rows',
        'width', 'min-width', 'max-width', 'height', 'min-height', 'max-height',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing',
        'text-align', 'text-decoration', 'text-transform', 'color',
        'background', 'background-color', 'background-image', 'background-size', 'background-position', 'background-repeat',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
        'border-radius', 'border-color', 'border-width', 'border-style',
        'box-shadow', 'opacity', 'overflow', 'overflow-x', 'overflow-y',
        'position', 'top', 'right', 'bottom', 'left', 'z-index',
        'object-fit', 'cursor', 'visibility', 'vertical-align',
    ];

    public function __construct(
        protected MediaService $mediaService,
    ) {}

    /**
     * Sanitasi HTML hasil builder berdasarkan allowlist tag, atribut, properti CSS, dan skema URL.
     */
    public function sanitizeHtml(?string $html): string
    {
        return $this->sanitizeHtmlInternal($html, null);
    }

    /**
     * Sanitasi HTML milik template pack dengan tetap mengizinkan <script> dari path pack sendiri.
     */
    public function sanitizePackHtml(?string $html, string $allowedPackPrefix): string
    {
        return $this->sanitizeHtmlInternal($html, rtrim($allowedPackPrefix, '/').'/');
    }

    protected function sanitizeHtmlInternal(?string $html, ?string $allowedPackPrefix): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousErrorState = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__sanitizer_root__">'.$html.'</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorState);

        $root = $dom->getElementById('__sanitizer_root__');
        if (! $root) {
            return '';
        }

        $this->sanitizeNodeChildren($root, $allowedPackPrefix);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Sanitasi CSS lengkap (blok selector dan deklarasi) berdasarkan allowlist properti dan URL aman.
     */
    public function sanitizeCss(?string $css): string
    {
        if ($css === null || trim($css) === '') {
            return '';
        }

        // Hapus komentar CSS agar bypass seperti ex/*x*/pression() tidak lolos
        $cleaned = preg_replace('/\/\*.*?\*\//s', '', $css) ?? '';

        // Hapus at-rule berbahaya seperti @import, @charset, @namespace
        $cleaned = preg_replace('/@(?:import|charset|namespace)\b[^;]*(?:;|$)/i', '', $cleaned) ?? '';

        // Proses blok rule: selector { declarations }
        $result = [];
        if (preg_match_all('/([^{}@]+)\{([^{}]*)\}/s', $cleaned, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $selector = trim($match[1]);
                if ($selector === '' || preg_match('/expression|javascript|vbscript|<|>/i', $selector)) {
                    continue;
                }

                $safeDeclarations = $this->sanitizeInlineCss($match[2]);
                if ($safeDeclarations !== '') {
                    $result[] = $selector.' { '.$safeDeclarations.' }';
                }
            }

            return implode("\n", $result);
        }

        // Fallback jika input berupa deklarasi CSS tanpa selector
        return $this->sanitizeInlineCss($cleaned);
    }

    /**
     * Sanitasi deklarasi CSS inline (atribut style="..." atau isi blok CSS).
     */
    public function sanitizeInlineCss(?string $declarations): string
    {
        if ($declarations === null || trim($declarations) === '') {
            return '';
        }

        $cleaned = preg_replace('/\/\*.*?\*\//s', '', $declarations) ?? '';
        $safe = [];

        foreach (explode(';', $cleaned) as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '' || ! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = explode(':', $declaration, 2);
            $property = strtolower(trim($property));
            $value = trim($value);

            if (! in_array($property, self::ALLOWED_CSS_PROPERTIES, true)) {
                continue;
            }

            if (! $this->isSafeCssValue($value)) {
                continue;
            }

            $safe[] = "{$property}: {$value}";
        }

        return implode('; ', $safe);
    }

    /**
     * Sanitasi SVG menggunakan sanitizer bawaan MediaService.
     */
    public function sanitizeSvg(string $svg): string
    {
        return $this->mediaService->sanitizeSvg($svg);
    }

    /**
     * Validasi URL berdasarkan allowlist skema aman.
     */
    public function sanitizeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Dekode entitas HTML & hapus karakter kontrol/whitespace untuk mendeteksi skema terselubung
        $decoded = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', strtolower($decoded)) ?? '';

        if (
            str_starts_with($normalized, 'javascript:')
            || str_starts_with($normalized, 'vbscript:')
            || str_starts_with($normalized, 'data:')
        ) {
            return null;
        }

        // Tolak protocol-relative URL (//evil.com)
        if (str_starts_with($trimmed, '//')) {
            return null;
        }

        // Izinkan path relatif (/, #, ?) tanpa skema
        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '?')) {
            return $trimmed;
        }

        // Jika memiliki skema, hanya izinkan http, https, mailto, tel
        if (preg_match('/^([a-z][a-z0-9+\-.]*):/i', $normalized, $matches)) {
            $scheme = strtolower($matches[1]);
            if (! in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
                return null;
            }

            return $trimmed;
        }

        // Path relatif biasa tanpa slash awal (mis. assets/img.webp)
        return $trimmed;
    }

    protected function sanitizeNodeChildren(DOMNode $parent, ?string $allowedPackPrefix = null): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if ($tag === 'script' && $allowedPackPrefix !== null) {
                $src = trim($node->getAttribute('src'));
                $type = strtolower(trim($node->getAttribute('type')));

                $isAllowedPackScript = $src !== ''
                    && str_starts_with($src, $allowedPackPrefix)
                    && ! str_contains($src, '..')
                    && trim($node->textContent) === '';

                $isJsonScript = $src === '' && $type === 'application/json';

                if ($isAllowedPackScript || $isJsonScript) {
                    $keepAttrs = $isAllowedPackScript ? ['src', 'type', 'defer'] : ['id', 'type'];
                    $toRemove = [];
                    foreach ($node->attributes as $attr) {
                        if (! in_array(strtolower($attr->name), $keepAttrs, true)) {
                            $toRemove[] = $attr->name;
                        }
                    }
                    foreach ($toRemove as $attrName) {
                        $node->removeAttribute($attrName);
                    }

                    continue;
                }
            }

            if (in_array($tag, self::STRIP_WITH_CONTENT_TAGS, true)) {
                $parent->removeChild($node);

                continue;
            }

            // SVG ditangani oleh sanitizer di MediaService
            if ($tag === 'svg') {
                $svgXml = $node->ownerDocument?->saveXML($node) ?: '';
                $sanitizedSvg = $this->sanitizeSvg($svgXml);

                if (trim($sanitizedSvg) === '') {
                    $parent->removeChild($node);
                } else {
                    $fragment = $node->ownerDocument?->createDocumentFragment();
                    if ($fragment && @$fragment->appendXML($sanitizedSvg)) {
                        $parent->replaceChild($fragment, $node);
                    } else {
                        $parent->removeChild($node);
                    }
                }

                continue;
            }

            // Jika tag tidak ada di allowlist, hapus tag beserta child-nya
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $parent->removeChild($node);

                continue;
            }

            $this->sanitizeElementAttributes($node, $tag);
            $this->sanitizeNodeChildren($node, $allowedPackPrefix);
        }
    }

    protected function sanitizeElementAttributes(DOMElement $element, string $tag): void
    {
        $allowed = array_merge(
            self::GLOBAL_ALLOWED_ATTRIBUTES,
            self::TAG_ALLOWED_ATTRIBUTES[$tag] ?? []
        );

        $attributesToRemove = [];
        foreach ($element->attributes as $attr) {
            $name = strtolower($attr->name);

            if (str_starts_with($name, 'on') || ! in_array($name, $allowed, true)) {
                $attributesToRemove[] = $attr->name;
            }
        }

        foreach ($attributesToRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($element->hasAttribute('style')) {
            $safeStyle = $this->sanitizeInlineCss($element->getAttribute('style'));
            if ($safeStyle === '') {
                $element->removeAttribute('style');
            } else {
                $element->setAttribute('style', $safeStyle);
            }
        }

        foreach (['href', 'src'] as $urlAttr) {
            if ($element->hasAttribute($urlAttr)) {
                $safeUrl = $this->sanitizeUrl($element->getAttribute($urlAttr));
                if ($safeUrl === null) {
                    $element->removeAttribute($urlAttr);
                } else {
                    $element->setAttribute($urlAttr, $safeUrl);
                }
            }
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    protected function isSafeCssValue(string $value): bool
    {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', strtolower($decoded)) ?? '';

        if (
            str_contains($normalized, 'expression(')
            || str_contains($normalized, 'javascript:')
            || str_contains($normalized, 'vbscript:')
            || str_contains($normalized, 'data:')
            || str_contains($normalized, '-moz-binding')
            || str_contains($normalized, 'behavior:')
            || str_contains($normalized, '@import')
        ) {
            return false;
        }

        // Periksa setiap url(...) pada nilai CSS
        if (preg_match_all('/url\s*\(\s*[\'"]?([^\'")]+)[\'"]?\s*\)/i', $decoded, $urlMatches)) {
            foreach ($urlMatches[1] as $rawUrl) {
                if ($this->sanitizeUrl($rawUrl) === null) {
                    return false;
                }
            }
        }

        return true;
    }
}
