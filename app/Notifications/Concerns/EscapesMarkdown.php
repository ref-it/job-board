<?php

namespace App\Notifications\Concerns;

/**
 * The lines of an email are Markdown: text entered by others must not bring
 * links or images of its own.
 */
trait EscapesMarkdown
{
    private function escape(?string $text): string
    {
        return addcslashes((string) $text, '\\`*_{}[]()#+-.!');
    }
}
