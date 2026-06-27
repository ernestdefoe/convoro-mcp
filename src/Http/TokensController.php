<?php

namespace Convoro\Ext\Mcp\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Self-service MCP token management for the logged-in member: list, create and
 * revoke the personal access tokens used to connect an AI client to this forum.
 */
class TokensController
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('convoro-mcp::tokens', [
            'tokens' => $user->tokens()->latest()->get(),
            'endpoint' => url('/mcp'),
            'newToken' => session('mcp_new_token'),
            'userName' => $user->name,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['name' => ['required', 'string', 'max:60']]);

        $token = $request->user()->createToken(trim($request->input('name')), ['mcp'])->plainTextToken;

        return back()->with('mcp_new_token', $token);
    }

    public function revoke(Request $request, string $id): RedirectResponse
    {
        $request->user()->tokens()->where('id', (int) $id)->delete();

        return back()->with('status', 'Token revoked.');
    }
}
