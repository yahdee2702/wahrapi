<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhatsappSessionStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $sessionName,
        public string $status,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("whatsapp.{$this->sessionName}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'session.status';
    }

    public function broadcastWith(): array
    {
        return [
            'status' => $this->status,
        ];
    }
}
