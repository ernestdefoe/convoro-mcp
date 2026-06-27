<?php

namespace Convoro\Ext\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class Whoami extends Tool
{
    protected string $description = 'Return the Convoro account this connection is acting as — id, name, and key flags. Call this first to confirm who you are connected as before taking actions.';

    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user) {
            return Response::error('Not authenticated — the personal access token is missing or invalid.');
        }

        return Response::text((string) json_encode([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'joined' => optional($user->created_at)->toDateString(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
