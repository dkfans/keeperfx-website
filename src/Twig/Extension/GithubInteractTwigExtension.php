<?php

namespace App\Twig\Extension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class GithubInteractTwigExtension extends AbstractExtension
{
    /**
     * @return TwigFilter[]
     */
    public function getFilters(): array
    {
        return [
            new TwigFilter('github_interact', [$this, 'githubInteract'], [
                'pre_escape' => 'html',
                'is_safe'    => ['html'],
            ]),
        ];
    }

    /**
     * Edit the content and add Github interaction links.
     */
    public function githubInteract(string $content): string
    {
        // Remove truncated issue strings without eating earlier parentheses
        $content = \preg_replace('/\s*\([^)]*…/u', '…', $content) ?? $content;

        // Convert to link (skip HTML entities like &#039;, URL fragments, and 7+ digit numbers)
        $replacement = '<a href="https://github.com/dkfans/keeperfx/issues/$1" target="_blank" rel="noopener noreferrer">#$1</a>';
        $content     = \preg_replace('/(?<![&\w])#(\d{1,6})\b/', $replacement, $content) ?? $content;

        return $content;
    }
}
