<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Category;
use App\Support\PostGuard;
use App\Support\TopicPublisher;
use Convoro\Ext\Mcp\Support\Html;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class CreateTopic extends Tool
{
    protected string $description = 'Start a new discussion (topic). Provide a title and the opening message; optionally a category id (from list_categories) and comma-separated tag ids (from list_tags). Posts publicly as the connected member.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The discussion title.')->required(),
            'body' => $schema->string()->description('The opening message (plain text; blank lines start new paragraphs).')->required(),
            'category_id' => $schema->integer()->description('Category to post in (from list_categories). Optional.'),
            'tags' => $schema->string()->description('Comma-separated tag ids to apply (from list_tags). Optional.'),
        ];
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();
        if ($user->isBanned()) {
            return Response::error('This account is suspended and cannot post.');
        }

        $title = trim((string) $request->get('title', ''));
        $body = trim((string) $request->get('body', ''));
        if ($title === '' || $body === '') {
            return Response::error('Both "title" and "body" are required.');
        }

        $html = Html::fromText($body);
        if (trim(strip_tags($html)) === '') {
            return Response::error('The body is empty after formatting.');
        }

        $categoryId = (int) $request->get('category_id') ?: null;
        $category = $categoryId ? Category::find($categoryId) : null;
        if ($categoryId && ! $category) {
            return Response::error('No category with id '.$categoryId.'. Use list_categories.');
        }

        $tagIds = collect(explode(',', (string) $request->get('tags', '')))
            ->map(fn ($t) => (int) trim($t))->filter()->values()->all();

        $guard = PostGuard::inspect($user, $html, 'topic', $category);
        if ($guard['block'] ?? false) {
            return Response::error($guard['message'] ?? 'Your topic was blocked by the community\'s posting rules.');
        }

        $topic = TopicPublisher::publish($user, [
            'title' => $title,
            'body_html' => $html,
            'category_id' => $categoryId,
            'tags' => $tagIds,
        ]);

        return Response::text((string) json_encode([
            'ok' => true,
            'id' => $topic->id,
            'title' => $topic->title,
            'slug' => $topic->slug,
            'url' => url('/t/'.$topic->slug),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
