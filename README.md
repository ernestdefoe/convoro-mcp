# MCP Server — Connect your AI (Convoro)

Turn your Convoro community into an [MCP](https://modelcontextprotocol.io) server, so you can connect an AI assistant (Claude or any MCP client) directly to your forum.

Generate a personal access token, point your AI client at your forum's MCP endpoint, and it can search and read discussions, post and reply, send messages, and — if you're a moderator — lock and pin topics. Everything runs **as you** and is limited to what your account is allowed to do.

## Connect

1. Enable this extension, then visit **`/mcp/tokens`** on your forum.
2. Create a token and copy it.
3. In your AI client, add an MCP server of type **HTTP (streamable)**:
   - **URL:** `https://your-forum/mcp`
   - **Authorization:** `Bearer <your token>`

## Tools

**Read:** `whoami`, `search_topics`, `get_topic`, `list_categories`, `list_tags`, `recent_activity`, `forum_stats`
**Write (as you):** `create_topic`, `reply`, `send_direct_message`
**Moderation (permission-gated):** `lock_topic`, `pin_topic`

Each tool respects your account's permissions — a tool returns an error if your account isn't allowed to do that.

## Security

- Authentication is a Sanctum personal access token; unauthenticated requests get a clean `401`.
- Tokens act as the issuing member. Revoke them any time at `/mcp/tokens`.
- Treat a token like a password.

## Requirements

Convoro ≥ 1.42.12 (ships the `laravel/mcp` runtime). Free / MIT licensed.
