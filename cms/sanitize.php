<?php
/**
 * Allow-list HTML sanitizer for rich-text content from the editor.
 * Keeps formatting tags only; strips scripts, event handlers, styles,
 * and javascript:/data: URLs. Content is written by the admin, but this
 * keeps a stolen session from turning into stored XSS for visitors.
 */

declare(strict_types=1);

const SANITIZE_ALLOWED = [
    'p' => [], 'br' => [], 'hr' => [],
    'h2' => [], 'h3' => [], 'h4' => [],
    'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
    'a' => ['href', 'title', 'target'],
    'ul' => [], 'ol' => [], 'li' => [],
    'blockquote' => [],
    'pre' => ['data-language'], 'code' => [],
    'img' => ['src', 'alt', 'width', 'height'],
    'figure' => [], 'figcaption' => [],
    'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [],
    'span' => [], 'sub' => [], 'sup' => [],
];

function sanitize_html(string $html): string
{
    $html = trim($html);
    if ($html === '' || $html === '<p><br></p>') {
        return '';
    }

    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    $root = $doc->getElementById('__root');
    if (!$root) {
        return '';
    }
    sanitize_children($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    return trim($out);
}

function sanitize_children(DOMNode $node): void
{
    // Iterate over a static copy; we mutate the tree.
    foreach (iterator_to_array($node->childNodes) as $child) {
        if ($child instanceof DOMText) {
            continue;
        }
        if (!$child instanceof DOMElement) {
            $node->removeChild($child); // comments, PIs
            continue;
        }

        $tag = strtolower($child->tagName);

        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math'], true)) {
            $node->removeChild($child);
            continue;
        }

        if (!array_key_exists($tag, SANITIZE_ALLOWED)) {
            // Unwrap unknown tags (keep their text/children).
            sanitize_children($child);
            while ($child->firstChild) {
                $node->insertBefore($child->firstChild, $child);
            }
            $node->removeChild($child);
            continue;
        }

        foreach (iterator_to_array($child->attributes) as $attr) {
            $name = strtolower($attr->name);
            if (!in_array($name, SANITIZE_ALLOWED[$tag], true)) {
                $child->removeAttribute($attr->name);
                continue;
            }
            if (in_array($name, ['href', 'src'], true) && !safe_url($attr->value, $name === 'src')) {
                $child->removeAttribute($attr->name);
            }
        }

        if ($tag === 'a') {
            $href = $child->getAttribute('href');
            if (preg_match('#^https?://#i', $href)) {
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer');
            } else {
                $child->removeAttribute('target');
            }
        }
        if ($tag === 'img') {
            $child->setAttribute('loading', 'lazy');
            $child->setAttribute('decoding', 'async');
        }

        sanitize_children($child);
    }
}

function safe_url(string $url, bool $isImage): bool
{
    $url = trim(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
    if ($url === '') {
        return false;
    }
    if (preg_match('#^(https?:|mailto:|tel:|/|\.\./|\#|uploads/|assets/)#i', $url)) {
        return !$isImage || !preg_match('#^(mailto:|tel:|\#)#i', $url);
    }
    // Relative path without scheme
    return !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url);
}
