<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Peringatan privat realtime saat sesi pengguna benar-benar terputus. */
class WhatsappSessionDisconnected implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $sessionName,
        public string $displayName,
        public string $status,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("users.{$this->userId}")];
    }

    public function broadcastAs(): string
    {
        return 'whatsapp.session.disconnected';
    }

    /** @return array{session_name: string, display_name: string, status: string} */
    public function broadcastWith(): array
    {
        return [
            'session_name' => $this->sessionName,
            'display_name' => $this->displayName,
            'status' => $this->status,
        ];
    }
}
