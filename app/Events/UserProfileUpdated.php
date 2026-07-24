<?php
namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserProfileUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $name,
        public string $username,
        public ?string $avatarUrl,
        public ?string $bio = ''
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('presence');
    }

    public function broadcastAs(): string
    {
        return 'user.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'user_id'    => $this->userId,
            'name'       => $this->name,
            'username'   => $this->username,
            'avatar_url' => $this->avatarUrl,
            'bio'        => $this->bio,
        ];
    }
}
