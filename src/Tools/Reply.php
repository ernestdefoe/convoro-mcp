<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Topic;
use App\Support\PostGuard;
use App\Support\ReplyPoster;
use Convoro\Ext\Mcp\Support\Html;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class Reply extends Tool
{
    protected string $description = 'Post a reply to an existing discussion. Identify the topic by slug (from search_topics) or numeric id. Posts publicly as the connected member.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'slug' => $schema->string()->description('The topic slug or its numeric id.')->required(),
            'body' => $schema->string()->description('The reply text (plain text; blank lines start new paragraphs).')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();
        if ($user->isBanned()) {
            return Response::error('This account is suspended and cannot post.');
        }

        $key = trim((string) $request->get('slug', ''));
        $body = trim((string) $request->get('body', ''));
        if ($key === '' || $body === '') {
            return Response::error('Both "slug" and "body" are required.');
        }

        $query = Topic::query()->visible();
        $topic = is_numeric($key) ? $query->find((int) $key) : $query->where('slug', $key)->first();
        if (! $topic) {
            return Response::error('No discussion found for "'.$key.'".');
        }
        if ($topic->is_locked) {
            return Response::error('That discussion is locked — no new replies are allowed.');
        }

        $html = Html::fromText($body);
        if (trim(strip_tags($html)) === '') {
            return Response::error('The reply is empty after formatting.');
        }

        $guard = PostGuard::inspect($user, $html, 'reply', $topic->category);
        if ($guard['block'] ?? false) {
            return Response::error($guard['message'] ?? 'Your reply was blocked by the community\'s posting rules.');
        }

        $post = ReplyPoster::create($user, $topic, $html);

        return Response::text((string) json_encode([
            'ok' => true,
            'post_id' => $post->id,
            'topic' => $topic->title,
            'url' => url('/t/'.$topic->slug),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
