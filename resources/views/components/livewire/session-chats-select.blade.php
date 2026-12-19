<?php

use Livewire\Component;
use App\Models\WhatsappSession;
use App\Models\Chat;
use App\Services\WhatsappSessionService;

new class extends Component {
    public WhatsappSession $session;
    public bool $loaded = false;
    public array $chats = [];

    private WhatsappSessionService $whatsappSessionService;

    public function boot(
        WhatsappSessionService $whatsappSessionService
    ): void {
        $this->whatsappSessionService = $whatsappSessionService;
    }

    public function loadChats(bool $refresh = false): void
    {
        $this->loaded = false;
        $this->whatsappSessionService->syncChats($this->session, $refresh);

        $this->chats = Chat::where('whatsapp_session_id', $this->session->id)->get()->toArray();
        $this->loaded = true;
    }
};
?>


<div wire:init="loadChats" class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center gap-3">
        <x-search placeholder="Cari kontak atau grup…" class="w-80" />

        <div class="flex flex-wrap gap-2">
            <x-filter-chip label="Semua" active />
            <x-filter-chip label="Grup" />
            <x-filter-chip label="Kontak" />
        </div>
    </div>
    <div class="flex flex-col gap-2">
        @unless ($loaded)
            <p class="text-body text-text-muted">Memuat kontak & grup...</p>
        @endunless

        @foreach ($chats as $i => $chat)
            <x-chat-list-item wire:key="chat-{{ $chat['id'] }}" :name="$chat['name']" :type="$chat['type']"
                :priority="$chat['priority']" />
        @endforeach
    </div>
</div>
