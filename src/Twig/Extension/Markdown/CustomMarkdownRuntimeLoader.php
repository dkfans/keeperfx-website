<?php

declare(strict_types=1);

namespace App\Twig\Extension\Markdown;

use Twig\Extra\Markdown\MarkdownRuntime;
use Twig\RuntimeLoader\RuntimeLoaderInterface;

class CustomMarkdownRuntimeLoader implements RuntimeLoaderInterface
{
    /**
     * @param class-string $class
     */
    public function load(string $class): ?MarkdownRuntime
    {
        if ($class === MarkdownRuntime::class) {
            return new MarkdownRuntime(new CustomMarkdownConverter());
        }

        return null;
    }
}
