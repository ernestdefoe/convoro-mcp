<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Category;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class ListCategories extends Tool
{
    protected string $description = 'List the community\'s categories with topic counts. Categories are where discussions live and where new topics are posted (use a category id with create_topic).';

    public function handle(Request $request): Response
    {
        $cats = Category::query()->withCount('topics')->orderBy('name')->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
                'color' => $c->color,
                'icon' => $c->icon,
                'parent_id' => $c->parent_id,
                'topics' => (int) $c->topics_count,
            ])->all();

        return Response::text((string) json_encode([
            'count' => count($cats),
            'categories' => $cats,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
