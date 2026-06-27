<?php

namespace Convoro\Ext\Mcp\Servers;

use Convoro\Ext\Mcp\Tools\CreateTopic;
use Convoro\Ext\Mcp\Tools\ForumStats;
use Convoro\Ext\Mcp\Tools\GetTopic;
use Convoro\Ext\Mcp\Tools\ListCategories;
use Convoro\Ext\Mcp\Tools\ListTags;
use Convoro\Ext\Mcp\Tools\LockTopic;
use Convoro\Ext\Mcp\Tools\PinTopic;
use Convoro\Ext\Mcp\Tools\RecentActivity;
use Convoro\Ext\Mcp\Tools\Reply;
use Convoro\Ext\Mcp\Tools\SearchTopics;
use Convoro\Ext\Mcp\Tools\SendDirectMessage;
use Convoro\Ext\Mcp\Tools\Whoami;
use Laravel\Mcp\Server;

class ConvoroServer extends Server
{
    protected string $name = 'Convoro';

    protected string $version = '1.0.0';

    protected string $instructions = <<<'MARKDOWN'
        This MCP server connects you to a Convoro community forum.

        You are acting as a specific member (call the `whoami` tool first to see
        who, and what you're allowed to do). Every action runs as that member and
        is limited by their permissions — if a tool returns a permission error,
        the connected account simply isn't allowed to do that.

        Use the read tools to search and understand discussions before posting,
        and prefer concise, on-topic contributions. Anything you post is public
        and attributed to the connected member.
        MARKDOWN;

    /**
     * @var array<int, class-string<\Laravel\Mcp\Server\Tool>>
     */
    protected array $tools = [
        // Read
        Whoami::class,
        SearchTopics::class,
        GetTopic::class,
        ListCategories::class,
        ListTags::class,
        RecentActivity::class,
        ForumStats::class,
        // Write (as the connected member, permission-gated)
        CreateTopic::class,
        Reply::class,
        SendDirectMessage::class,
        // Moderation (require the matching permission)
        LockTopic::class,
        PinTopic::class,
    ];
}
