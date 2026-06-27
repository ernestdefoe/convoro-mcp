<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Topic;
use App\Support\AuditLog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class LockTopic extends Tool
{
    protected string $description = 'Lock or unlock a discussion (toggles). A locked discussion accepts no new replies. Requires the topic.lock permission — moderators only.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('The topic slug or its numeric id.')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();
        if (! $user->hasPermission('topic.lock')) {
            return Response::error('You do not have permission to lock or unlock discussions.');
        }

        $key = trim((string) $request->get('slug', ''));
        $query = Topic::query()->visible();
        $topic = is_numeric($key) ? $query->find((int) $key) : $query->where('slug', $key)->first();
        if (! $topic) {
            return Response::error('No discussion found for "'.$key.'".');
        }

        $topic->update(['is_locked' => ! $topic->is_locked]);
        AuditLog::record($topic->is_locked ? 'topic.lock' : 'topic.unlock', $topic);

        return Response::text((string) json_encode([
            'ok' => true,
            'topic' => $topic->title,
            'is_locked' => (bool) $topic->is_locked,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
