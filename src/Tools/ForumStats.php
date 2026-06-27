<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class ForumStats extends Tool
{
    protected string $description = 'High-level community statistics: total members, public discussions and posts.';

    public function handle(Request $request): Response
    {
        return Response::text((string) json_encode([
            'members' => User::query()->count(),
            'discussions' => Topic::query()->visible()->count(),
            'posts' => Post::query()->count(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
