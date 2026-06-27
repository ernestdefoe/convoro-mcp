<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Tag;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class ListTags extends Tool
{
    protected string $description = 'List the tags used to organize discussions across categories, with how many topics use each.';

    public function handle(Request $request): Response
    {
        $tags = Tag::query()->withCount('topics')->orderBy('name')->get()
            ->map(fn (Tag $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'color' => $t->color,
                'parent_id' => $t->parent_id,
                'topics' => (int) $t->topics_count,
            ])->all();

        return Response::text((string) json_encode([
            'count' => count($tags),
            'tags' => $tags,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
