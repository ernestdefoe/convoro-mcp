<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Topic;
use App\Support\Present;
use App\Support\Search\SearchManager;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class SearchTopics extends Tool
{
    protected string $description = 'Search the community for discussions (topics) matching a query. Returns matching topics with title, slug, author, category, tags, reply/view counts and a short excerpt. Use a result\'s slug with get_topic to read the whole discussion.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('What to search for — keywords, a phrase, or a member name.')->required(),
            'limit' => $schema->integer()->description('Maximum results to return (1–30, default 10).')->min(1)->max(30),
        ];
    }

    public function handle(Request $request): Response
    {
        $q = trim((string) $request->get('query', ''));
        if ($q === '') {
            return Response::error('Provide a non-empty "query".');
        }

        $limit = (int) ($request->get('limit') ?: 10);
        $limit = max(1, min(30, $limit));

        $ids = collect(app(SearchManager::class)->topicIds($q, $limit))->all();
        if ($ids === []) {
            return Response::text('No discussions matched "'.$q.'".');
        }

        $actorId = optional($request->user())->id;
        $topics = Topic::query()->visible()->whereIn('id', $ids)
            ->with(['user', 'category', 'tags', 'firstPost'])
            ->get()
            ->sortBy(fn (Topic $t) => array_search($t->id, $ids, true))
            ->values();

        return Response::text((string) json_encode([
            'count' => $topics->count(),
            'topics' => $topics->map(fn (Topic $t) => Present::topicCard($t, $actorId))->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
