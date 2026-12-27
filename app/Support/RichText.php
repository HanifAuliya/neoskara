<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Teks paragraf dari editor CMS (tebal, miring, tautan, baris baru). HTML dari browser tidak dipercaya:
 * hanya tag di daftar putih yang dipertahankan, semua atribut dibuang kecuali href yang lolos LINK_PATTERN.
 * Tag lain dibuang tapi teksnya tetap ada; <script>/<style> dibuang beserta isinya.
 */
final class RichText
{
    private const array ALLOWED = ['strong', 'b', 'em', 'i', 'a', 'br', 'p', 'u'];

    private const array DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'textarea', 'select'];

    public static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('root');
        if ($root === null) {
            return '';
        }

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= self::render($child);
        }

        // Paragraf kosong dari contenteditable ("<p><br></p>") tidak perlu disimpan.
        $out = preg_replace('#<p>(?:\s|<br>)*</p>#', '', $out) ?? '';

        return trim($out);
    }

    /** Teks polos untuk cek panjang & "kosong". */
    public static function plain(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function render(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
            return '';
        }

        $inner = '';
        foreach (iterator_to_array($node->childNodes) as $child) {
            $inner .= self::render($child);
        }

        if ($tag === 'div') {
            // contenteditable di Chrome membuat <div> untuk baris baru.
            return '<p>'.$inner.'</p>';
        }

        if (! in_array($tag, self::ALLOWED, true)) {
            return $inner;
        }

        $tag = match ($tag) {
            'b' => 'strong',
            'i' => 'em',
            default => $tag,
        };

        if ($tag === 'br') {
            return '<br>';
        }

        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            if ($href === '' || strlen($href) > 500 || preg_match(BlockSchema::LINK_PATTERN, $href) !== 1) {
                return $inner;
            }
            $external = str_starts_with($href, 'http');

            return '<a href="'.htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8').'"'
                .($external ? ' target="_blank" rel="noopener nofollow"' : '')
                .'>'.$inner.'</a>';
        }

        return "<{$tag}>{$inner}</{$tag}>";
    }
}
