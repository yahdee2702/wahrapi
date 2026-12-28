<?php
use App\Models\Chat;
use App\Models\WhatsappSession;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\On;
use App\Services\WhatsappSessionService;

new class extends Component {
    use WithPagination;

    public WhatsappSession $session;
    public string $search = '';
    public string $filter = 'all'; // 'all' | 'group' | 'contact'
    public array $selected = [];
    public int $max_page = 10;

    public function mount(WhatsappSession $session): void
    {
        $this->session = $session;
        $this->selected = Chat::where('whatsapp_session_id', $this->session->id)->where('is_tracked', true)->pluck('id')->toArray();
    }

    #[On('synchronize-chats')]
    public function synchronize(): void {
        app(WhatsappSessionService::class)->syncChats($this->session, true);
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    #[Computed]
    public function chats()
    {
        return Chat::query()
            ->where('whatsapp_session_id', $this->session->id)
            ->when($this->filter !== 'all', fn($q) => $q->where('type', $this->filter))
            ->when($this->search !== '', fn($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->orderBy('is_tracked', 'desc')
            ->orderBy('priority', 'desc')
            ->orderBy('name')
            ->paginate($this->max_page);
    }

    public function updatePriority(int $chatId, int $priority): void
    {
        if (!in_array($priority, [1, 2, 3], true)) {
            return;
        }

        Chat::where('whatsapp_session_id', $this->session->id)
            ->where('id', $chatId)
            ->update(['priority' => $priority]);
    }

    public function batchToggleChats(array $changes): void
    {
        $checkedIds = [];
        $uncheckedIds = [];

        foreach ($changes as $chatId => $checked) {
            $chatId = (int) $chatId;

            if ($checked) {
                $checkedIds[] = $chatId;
                if (!in_array($chatId, $this->selected)) {
                    $this->selected[] = $chatId;
                }
            } else {
                $uncheckedIds[] = $chatId;
                $this->selected = array_values(array_diff($this->selected, [$chatId]));
            }
        }

        if (!empty($checkedIds)) {
            Chat::where('whatsapp_session_id', $this->session->id)
                ->whereIn('id', $checkedIds)
                ->update(['is_tracked' => true]);
        }

        if (!empty($uncheckedIds)) {
            Chat::where('whatsapp_session_id', $this->session->id)
                ->whereIn('id', $uncheckedIds)
                ->update(['is_tracked' => false]);
        }
    }
};
?>

<div class="flex flex-col gap-6">
    {{-- Filter & Search --}}
    <div class="flex flex-wrap items-center gap-3">
        <x-search wire:model.live.debounce.300ms="search" placeholder="Cari kontak atau grup…" class="w-full sm:w-80 [&_input]:h-11 lg:[&_input]:h-10" />

        <div class="flex flex-wrap gap-2">
            <x-filter-chip class="min-h-11 lg:min-h-8" label="Semua" :active="$this->filter === 'all'" wire:click="setFilter('all')" />
            <x-filter-chip class="min-h-11 lg:min-h-8" label="Grup" :active="$this->filter === 'group'" wire:click="setFilter('group')" />
            <x-filter-chip class="min-h-11 lg:min-h-8" label="Kontak" :active="$this->filter === 'contact'" wire:click="setFilter('contact')" />
        </div>
    </div>

    {{-- Daftar kontak & grup --}}
    <div x-data="{
        pending: {},
        timer: null,
        // Debounce toggle selama .5 detik
        queueToggle(id, checked) {
            this.pending[id] = checked;

            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                const payload = { ...this.pending };
                this.pending = {};
                $wire.batchToggleChats(payload);
            }, 500);
        }
    }" class="flex flex-col gap-2">
        @forelse ($this->chats as $chat)
            <x-chat-list-item
                wire:key="chat-{{ $chat->id }}"
                :name="$chat->name"
                :type="$chat->type"
                :priority="$chat->priority"
                :checked="in_array($chat->id, $this->selected)"
                on-priority-change="$wire.updatePriority({{ $chat->id }}, Number($event.detail))"
                on-checked-change="queueToggle({{ $chat->id }}, $event.target.checked)" />
        @empty
            <div class="rounded-lg border border-border-default p-6 text-center text-body text-text-muted">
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
