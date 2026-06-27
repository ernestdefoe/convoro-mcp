<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connect your AI — MCP</title>
    <style>
        :root { --ink:#1f2330; --muted:#6b7280; --line:#e6e8f0; --indigo:#5b5bd6; --bg:#f5f6fa; --card:#fff; }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--bg); color:var(--ink); font:15px/1.6 ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; }
        .wrap { max-width:680px; margin:0 auto; padding:32px 20px 64px; }
        h1 { font-size:22px; font-weight:600; margin:0 0 4px; }
        h2 { font-size:15px; font-weight:600; margin:0 0 10px; }
        .sub { color:var(--muted); margin:0 0 24px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:18px 20px; margin-bottom:18px; }
        code, .mono { font-family:ui-monospace,Menlo,Consolas,monospace; }
        .endpoint { display:flex; gap:8px; align-items:center; background:#f0f1f6; border-radius:8px; padding:10px 12px; font-size:13px; word-break:break-all; }
        ol { margin:8px 0 0; padding-left:20px; } ol li { margin:4px 0; }
        input[type=text] { width:100%; padding:9px 12px; border:1px solid var(--line); border-radius:8px; font-size:14px; }
        button { background:var(--indigo); color:#fff; border:0; border-radius:8px; padding:9px 16px; font-size:14px; font-weight:600; cursor:pointer; }
        button.ghost { background:transparent; color:var(--muted); border:1px solid var(--line); padding:5px 12px; font-size:13px; }
        .row { display:flex; gap:10px; align-items:center; }
        table { width:100%; border-collapse:collapse; font-size:14px; }
        td, th { text-align:left; padding:9px 6px; border-bottom:1px solid var(--line); }
        th { color:var(--muted); font-weight:500; font-size:12px; text-transform:uppercase; letter-spacing:.04em; }
        .new { background:#0f2a23; color:#dcfce7; border:1px solid #1d9e75; border-radius:10px; padding:14px 16px; margin-bottom:18px; }
        .new code { color:#fff; background:rgba(255,255,255,.12); padding:3px 8px; border-radius:6px; display:inline-block; margin-top:6px; word-break:break-all; }
        .warn { color:#b45309; font-size:13px; }
        .flash { background:#eef2ff; color:#3c3489; border-radius:8px; padding:8px 12px; margin-bottom:16px; font-size:14px; }
        a { color:var(--indigo); }
        .empty { color:var(--muted); font-size:14px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Connect your AI</h1>
    <p class="sub">Generate a token and connect Claude (or any MCP client) to this community as <strong>{{ $userName }}</strong>. The AI can do what you can do — nothing more.</p>

    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif

    @if ($newToken)
        <div class="new">
            <strong>Your new token — copy it now, it won't be shown again:</strong>
            <code>{{ $newToken }}</code>
            <div class="warn" style="color:#fbbf24; margin-top:6px;">Treat it like a password. Anyone with it can act as you.</div>
        </div>
    @endif

    <div class="card">
        <h2>Your MCP endpoint</h2>
        <div class="endpoint mono">{{ $endpoint }}</div>
        <h2 style="margin-top:18px;">How to connect</h2>
        <ol>
            <li>Create a token below and copy it.</li>
            <li>In your AI client, add a new <strong>MCP server</strong> of type <em>HTTP</em> (streamable).</li>
            <li>URL: <code>{{ $endpoint }}</code></li>
            <li>Authorization header: <code>Bearer &lt;your token&gt;</code></li>
            <li>Start chatting — try asking it to “summarize recent activity”.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Create a token</h2>
        <form method="POST" action="{{ route('mcp.tokens.store') }}">
            @csrf
            <div class="row">
                <input type="text" name="name" placeholder="Name (e.g. Claude desktop)" maxlength="60" required>
                <button type="submit">Create</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Your tokens</h2>
        @if ($tokens->isEmpty())
            <p class="empty">No tokens yet. Create one above to connect your AI.</p>
        @else
            <table>
                <thead><tr><th>Name</th><th>Last used</th><th>Created</th><th></th></tr></thead>
                <tbody>
                @foreach ($tokens as $tok)
                    <tr>
                        <td>{{ $tok->name }}</td>
                        <td>{{ $tok->last_used_at ? $tok->last_used_at->diffForHumans() : 'never' }}</td>
                        <td>{{ $tok->created_at?->toDateString() }}</td>
                        <td style="text-align:right;">
                            <form method="POST" action="{{ route('mcp.tokens.revoke', $tok->id) }}" onsubmit="return confirm('Revoke this token? Any client using it will stop working.');">
                                @csrf
                                <button type="submit" class="ghost">Revoke</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <p class="sub" style="margin-top:8px;"><a href="/">&larr; Back to the community</a></p>
</div>
</body>
</html>
