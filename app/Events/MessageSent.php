<?php
namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message) {}

    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('conversation.' . $this->message->conversation_id)];

        $participantIds = $this->message->conversation
            ->participants()
            ->pluck('users.id');

        foreach ($participantIds as $participantId) {
            $channels[] = new PrivateChannel('notifications.' . $participantId);
        }

        return $channels;
    }

    public function broadcastAs(): string { return 'message.sent'; }

    public function broadcastWith(): array
    {
        $this->message->load([
            'sender:id,name,username,avatar,status',
            'replyTo.sender:id,name',
            'reactions.user:id,name',
            'reads:message_id,user_id,read_at',
            'conversation.participants:id,name,username,avatar,status,last_seen_at,bio',
        ]);

        $conversation = $this->message->conversation;
        $groupAvatar = null;
        if ($conversation && $conversation->type === 'group') {
            $groupAvatar = $conversation->avatar
                ? asset('storage/' . $conversation->avatar)
                : 'https://ui-avatars.com/api/?name=' . urlencode($conversation->name ?? 'G') . '&background=8b5cf6&color=fff';
        }

        return [
            'message' => [
                'id'              => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
                'sender_id'       => $this->message->sender_id,
                'type'            => $this->message->type,
                'content'         => $this->message->content,
                'display_content' => $this->message->display_content,
                'file_name'       => $this->message->file_name,
                'file_size'       => $this->message->file_size,
                'file_size_human' => $this->message->file_size_human,
                'file_mime'       => $this->message->file_mime,
                'file_url'        => $this->message->file_url,
                'duration'        => $this->message->duration,
                'metadata'        => $this->message->metadata,
                'is_edited'       => $this->message->is_edited,
                'is_deleted'      => $this->message->is_deleted,
                'delivered_at'    => $this->message->delivered_at?->toISOString(),
                'reply_to'        => $this->message->replyTo,
                'reactions'       => $this->message->reactions,
                'reads'           => $this->message->reads
                    ->where('user_id', '!=', $this->message->sender_id)
                    ->values(),
                'sender'          => $this->message->sender,
                'created_at'      => $this->message->created_at->toISOString(),
            ],
            'conversation' => $conversation ? [
                'id'              => $conversation->id,
                'type'            => $conversation->type,
                'name'            => $conversation->name,
                'avatar'          => $groupAvatar,
                'description'     => $conversation->description,
                'last_message_at' => $conversation->last_message_at?->toISOString(),
                'participants'    => $conversation->participants->map(fn($p) => [
                    'id'         => $p->id,
                    'name'       => $p->name,
                    'username'   => $p->username,
                    'avatar_url' => $p->avatar_url,
                    'status'     => $p->status,
                    'last_seen'  => $p->last_seen_text,
                    'bio'        => $p->bio ?? '',
                ])->values(),
            ] : null,
        ];
    }
}
