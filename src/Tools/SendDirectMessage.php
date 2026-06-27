<?php

namespace Convoro\Ext\Mcp\Tools;

use App\Events\MessageCreated;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\DirectMessageNotification;
use App\Support\Notifier;
use App\Support\Present;
use Convoro\Ext\Mcp\Support\Html;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class SendDirectMessage extends Tool
{
    protected string $description = 'Send a private direct message to another member (by their user id). Creates the 1:1 conversation if one does not exist. Sends as the connected member.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'user_id' => $schema->integer()->description('The recipient member\'s id.')->required(),
            'body' => $schema->string()->description('The message text (plain text).')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();
        if ($user->isBanned()) {
            return Response::error('This account is suspended and cannot send messages.');
        }

        $me = (int) $user->id;
        $other = (int) $request->get('user_id');
        if (! $other || $other === $me) {
            return Response::error('Provide a valid recipient "user_id" (not yourself).');
        }

        $recipient = User::find($other);
        if (! $recipient) {
            return Response::error('No member with id '.$other.'.');
        }

        $html = Html::fromText((string) $request->get('body', ''));
        if (trim(strip_tags($html)) === '') {
            return Response::error('The message body is empty.');
        }

        $conversation = Conversation::where('is_group', false)
            ->whereHas('participants', fn ($q) => $q->where('users.id', $me))
            ->whereHas('participants', fn ($q) => $q->where('users.id', $other))
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create(['is_group' => false]);
            $conversation->participants()->attach([$me, $other]);
        }

        $message = $conversation->messages()->create(['user_id' => $me, 'body_html' => $html]);
        $conversation->update(['last_message_at' => now()]);
        $message->load('user');

        broadcast(new MessageCreated(Present::message($message, 0), $conversation->id));
        Notifier::send($recipient, new DirectMessageNotification($message));

        return Response::text((string) json_encode([
            'ok' => true,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'sent_to' => $recipient->name,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
