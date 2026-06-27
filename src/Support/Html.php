<?php

namespace Convoro\Ext\Mcp\Support;

use App\Support\Content;

/** Turn an AI-supplied plain-text body into the sanitized HTML Convoro stores. */
class Html
{
    public static function fromText(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $paragraphs = preg_split('/\n{2,}/', $text) ?: [$text];
        $html = collect($paragraphs)
            ->map(fn ($p) => trim($p) === '' ? '' : '<p>'.nl2br(e(trim($p))).'</p>')
            ->filter()
            ->implode('');

        return Content::clean($html);
    }
}
