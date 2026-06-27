<?php

namespace Convoro\Ext\Mcp\Http;

use Closure;
use Illuminate\Http\Request;

/**
 * Authenticate an MCP request with a Sanctum personal access token.
 *
 * Unlike the stock `auth:sanctum` middleware (which redirects unauthenticated
 * browser-ish requests to the login page → a 302 that confuses MCP clients),
 * this returns a clean JSON-RPC 401 so the client knows to supply a token. On
 * success it sets the default guard's user, so every tool sees $request->user().
 */
class AuthenticateMcp
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user('sanctum');

        if (! $user) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => null,
                'error' => [
                    'code' => -32001,
                    'message' => 'Unauthorized. Supply a Convoro personal access token as a Bearer token (Authorization: Bearer <token>).',
                ],
            ], 401);
        }

        auth()->setUser($user);

        return $next($request);
    }
}
