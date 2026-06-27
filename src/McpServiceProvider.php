<?php

namespace Convoro\Ext\Mcp;

use Convoro\Ext\Mcp\Http\AuthenticateMcp;
use Convoro\Ext\Mcp\Http\TokensController;
use Convoro\Ext\Mcp\Servers\ConvoroServer;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;

class McpServiceProvider extends ServiceProvider
{
    /**
     * Register the remote, streamable-HTTP MCP server.
     *
     * Auth is a Sanctum personal access token (Authorization: Bearer <token>),
     * so the connection is stateless (no session/CSRF). Every tool runs AS the
     * token's user and is gated by that user's normal Convoro permissions — an
     * AI connected with a member's token can't do anything the member couldn't.
     */
    public function boot(): void
    {
        if (! class_exists(Mcp::class)) {
            return;
        }

        Mcp::web('mcp', ConvoroServer::class)->middleware([AuthenticateMcp::class]);

        // Self-service token management UI (session-authenticated, the logged-in
        // member): create/revoke the personal access tokens used to connect an AI
        // client, and see the endpoint URL + how to connect.
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'convoro-mcp');

        Route::middleware(['web', 'auth'])->prefix('mcp')->group(function () {
            Route::get('tokens', [TokensController::class, 'index'])->name('mcp.tokens');
            Route::post('tokens', [TokensController::class, 'store'])->name('mcp.tokens.store');
            Route::post('tokens/{id}/revoke', [TokensController::class, 'revoke'])->name('mcp.tokens.revoke');
        });
    }
}
