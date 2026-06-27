<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Topic;
use App\Support\Present;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class RecentActivity extends Tool
{
    protected string $description = 'List the most recently active discussions (newest activity first). Use this to see what is happening in the community right now.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()->description('Maximum discussions to return (1–30, default 10).')->min(1)->max(30),
        ];
    }

    public function handle(Request $request): Response
    {
        $limit = (int) ($request->get('limit') ?: 10);
        $limit = max(1, min(30, $limit));

        $actorId = optional($request->user())->id;
        $topics = Topic::query()->visible()
            ->with(['user', 'category', 'tags', 'firstPost'])
            ->orderByDesc('last_post_at')
            ->limit($limit)
            ->get();

        return Response::text((string) json_encode([
            'count' => $topics->count(),
            'topics' => $topics->map(fn (Topic $t) => Present::topicCard($t, $actorId))->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
