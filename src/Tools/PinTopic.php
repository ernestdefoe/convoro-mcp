<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Topic;
use App\Support\AuditLog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class PinTopic extends Tool
{
    protected string $description = 'Pin or unpin a discussion (toggles). A pinned discussion sorts to the top of its list. Requires the topic.pin permission — moderators only.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('The topic slug or its numeric id.')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user->hasPermission('topic.pin')) {
            return Response::error('You do not have permission to pin or unpin discussions.');
        }

        $key = trim((string) $request->get('slug', ''));
        $query = Topic::query()->visible();
        $topic = is_numeric($key) ? $query->find((int) $key) : $query->where('slug', $key)->first();
        if (! $topic) {
            return Response::error('No discussion found for "'.$key.'".');
        }

        $topic->update(['is_pinned' => ! $topic->is_pinned]);
        AuditLog::record($topic->is_pinned ? 'topic.pin' : 'topic.unpin', $topic);

        return Response::text((string) json_encode([
            'ok' => true,
            'topic' => $topic->title,
            'is_pinned' => (bool) $topic->is_pinned,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
