<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Post;
use App\Models\Topic;
use App\Support\Present;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class GetTopic extends Tool
{
    protected string $description = 'Read one discussion in full: the topic plus its posts in order. Identify it by slug (from search_topics) or by numeric id passed as a string.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('The topic slug (preferred) or its numeric id as a string.')->required(),
            'limit' => $schema->integer()->description('Maximum posts to return (1–50, default 20).')->min(1)->max(50),
        ];
    }

    public function handle(Request $request): Response
    {
        $key = trim((string) $request->get('slug', ''));
        if ($key === '') {
            return Response::error('Provide a topic "slug" (or numeric id).');
        }

        $query = Topic::query()->visible()->with(['user', 'category', 'tags', 'firstPost']);
        $topic = is_numeric($key) ? $query->find((int) $key) : $query->where('slug', $key)->first();

        if (! $topic) {
            return Response::error('No discussion found for "'.$key.'".');
        }

        $limit = (int) ($request->get('limit') ?: 20);
        $limit = max(1, min(50, $limit));

        $actorId = optional($request->user())->id;
        $actor = $request->user();

        $posts = $topic->posts()->with('user')->orderBy('id')->limit($limit)->get()
            ->map(fn (Post $p) => Present::post($p, $actorId, $actor))->all();

        return Response::text((string) json_encode([
            'topic' => Present::topicCard($topic, $actorId),
            'isLocked' => (bool) $topic->is_locked,
            'postsShown' => count($posts),
            'totalReplies' => (int) $topic->reply_count,
            'posts' => $posts,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
