<?php

namespace App\Services\Security;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizerService
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'h2', 'h3', 'h4', 'blockquote', 'a', 'code', 'pre', 'hr',
        'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'span', 'div',
    ];

    private const ALLOWED_ATTRS = [
        'img' => ['src','alt'],
        'a' => ['href', 'title', 'target', 'rel'],
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Remove dangerous tags including their inner contents first
        $html = preg_replace('#<(script|style|iframe|object|embed|form|svg|math)[^>]*>.*?</\1>#is', '', $html) ?? '';

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->documentElement;
        if ($root instanceof DOMElement) {
            $this->cleanNode($root);
        }

        $result = '';
        if ($root) {
            foreach ($root->childNodes as $child) {
                $result .= $dom->saveHTML($child);
            }
        }

        return trim($result);
    }

    private function cleanNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    $text = $child->ownerDocument?->createTextNode($child->textContent);
                    if ($text) {
                        $node->replaceChild($text, $child);
                    }

                    continue;
                }

                if ($tag === 'img' && (! preg_match('~^/media/files/[1-9][0-9]{0,17}$~D',$child->getAttribute('src'))
                    || trim($child->getAttribute('alt')) === '')) {
                    $node->removeChild($child);
                    continue;
                }
                $allowedForTag = self::ALLOWED_ATTRS[$tag] ?? [];
                $attrsToRemove = [];
                foreach ($child->attributes as $attr) {
                    $name = strtolower($attr->nodeName);
                    if (! in_array($name, $allowedForTag, true)) {
                        $attrsToRemove[] = $attr->nodeName;

                        continue;
                    }
                    if ($name === 'href') {
                        $val = trim($attr->nodeValue);
                        if (str_contains($val,'\\') || preg_match('/[\x00-\x1f\x7f]/',$val) || ! preg_match('~^(https?://|mailto:|/(?!/)|#)~i', $val)) {
                            $attrsToRemove[] = $attr->nodeName;
                        }
                    }
                }
                foreach ($attrsToRemove as $attrName) {
                    $child->removeAttribute($attrName);
                }
                if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }

                $this->cleanNode($child);
            }
        }
    }
}
