<?php

namespace App\Twig\Extension;

use App\Twig\Extension\Markdown\CustomMarkdownConverter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class StripMarkdownExtension extends AbstractExtension
{
    public function __construct(
        private CustomMarkdownConverter $md_converter,
    ) {
    }

    /**
     * @return TwigFilter[]
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('strip_markdown', [$this, 'stripMarkdown']),
        ];
    }

    /**
     * Strip the markdown from the string.
     */
    public function stripMarkdown(string $string): string
    {
        $string = $this->md_converter->convert($string);

        // Normalize line endings
        $string = \preg_replace("/\r\n?/", "\n", $string) ?? $string;

        // Replace block tags with double newlines
        $string = \preg_replace('#</?\s*(p|div|section|article|header|footer|aside|h[1-6]|blockquote|pre)[^>]*>#i', "\n\n", $string) ?? $string;

        // Replace <br> with single newline
        $string = \preg_replace('#<\s*br\s*/?>#i', "\n", $string) ?? $string;

        // Handle list items
        $string = \preg_replace('#<\s*li[^>]*>#i', '- ', $string)        ?? $string;
        $string = \preg_replace('#</\s*li>\s*#i', "\n", $string)         ?? $string;
        $string = \preg_replace('#<\s*/?(ul|ol)[^>]*>#i', "\n", $string) ?? $string;

        // Strip remaining tags, then decode entities left by Markdown conversion
        $text = \strip_tags($string);
        $text = \html_entity_decode($text, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        // Clean up whitespace
        $text = \preg_replace('/[ \t]+/', ' ', $text)    ?? $text;
        $text = \preg_replace('/ *\n */', "\n", $text)   ?? $text;
        $text = \preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return \trim($text);
    }
}
