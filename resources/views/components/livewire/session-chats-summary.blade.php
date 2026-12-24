<?php

use App\Models\Chat;
use App\Models\WhatsappSession;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public WhatsappSession $session;

    public function mount(WhatsappSession $session): void
    {
        $this->session = $session;
    }

    #[Computed]
    public function chats()
    {
        return Chat::query()
            ->where('whatsapp_session_id', $this->session->id)
            ->where('is_tracked', true)
            ->where('priority', '>', '0')
            ->orderBy('name')
            ->paginate(6);
    }
};
?>

<div class="flex flex-col min-h-96">
    <div class="flex flex-col gap-2">
        @forelse ($this->chats as $chat)
            <x-summary-item
                :name="$chat['name']"
                :type="$chat['type']"
                :priority="$chat['priority']"
            />
        @empty
        <div class="p-6 text-center text-body text-text-muted">
            Tidak ada kontak atau grup ditemukan.
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if ($this->chats->hasPages())
        <div class="mt-2">
            {{ $this->chats->links() }}
        </div>
    @endif
</div>
