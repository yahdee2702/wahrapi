<?php

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Message;
use App\Models\Task;
use App\Models\Link;
use App\Models\WhatsappSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component {
    /** Jumlah pesan per sekali muat. */
    public const MESSAGE_PER_PAGE = 30;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'akun', except: 'all')]
    public string $session = 'all';

    public string $priorityFilter = 'all'; // all | high | medium | low

    public string $infoTab = 'media'; // media | dokumen | link

    public ?Chat $selectedChat = null;

    /** Jumlah pesan yang sedang ditampilkan. */
    public int $messageLimit = self::MESSAGE_PER_PAGE;

    /**
     * @return Collection<int, WhatsappSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        return WhatsappSession::query()
            ->where('user_id', Auth::id())
            ->orderBy('display_name')
            ->get();
    }

    /**
     * Daftar chat yang dilacak untuk kolom kiri.
     *
     * @return Collection<int, Chat>
     */
    #[Computed]
    public function chats(): Collection
    {
        return Chat::query()
            ->where('user_id', Auth::id())
            ->where('is_tracked', true)
            ->when($this->session !== 'all', fn (Builder $query) => $query->where('whatsapp_session_id', (int) $this->session))
            ->when($this->search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$this->search}%"))
            ->when($this->priorityFilter !== 'all', fn (Builder $query) => $query->where('priority', $this->priorityValue()))
            ->orderBy('name')
            ->get();
    }

    /**
     * Pesan terbaru lebih dulu. Ambil 1 ekstra untuk tahu masih ada pesan lama.
     *
     * @return Collection<int, Message>
     */
    #[Computed]
    public function messages(): Collection
    {
        if (! $this->selectedChat) {
            return collect();
        }

        return Message::query()
            ->with('attachments')
            ->where('chat_id', $this->selectedChat->id)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->limit($this->messageLimit + 1)
            ->get();
    }

    /**
     * Muat pesan yang lebih lama (dipanggil saat user scroll ke atas).
     */
    public function loadMoreMessages(): void
    {
        $this->messageLimit += self::MESSAGE_PER_PAGE;
    }

    /**
     * Lampiran pada chat yang terpilih untuk tab Media dan Dokumen.
     *
     * @return Collection<int, Attachment>
     */
    #[Computed]
    public function chatAttachments(): Collection
    {
        $chatId = $this->selectedChat?->id;

        if (! $chatId) {
            return collect();
        }

        return Attachment::query()
            ->where('user_id', Auth::id())
            ->whereHas('message', fn (Builder $query) => $query->where('chat_id', $chatId))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Link pada chat yang terpilih untuk tab Link.
     *
     * @return Collection<int, Link>
     */
    #[Computed]
    public function chatLinks(): Collection
    {
        $chatId = $this->selectedChat?->id;

        if (! $chatId) {
            return collect();
        }

        return Link::query()
            ->where('user_id', Auth::id())
            ->whereHas('message', fn (Builder $query) => $query->where('chat_id', $chatId))
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Deadline terdekat dari tugas yang belum selesai.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function nearestDeadlines(): Collection
    {
        return Task::query()
            ->where('user_id', Auth::id())
            ->where('status', '!=', Task::STATUS_DONE)
            ->whereNotNull('due_at')
            ->orderBy('due_at')
            ->limit(3)
            ->get();
    }

    public function selectChat(int $chatId): void
    {
        $this->selectedChat = Chat::query()
            ->where('user_id', Auth::id())
            ->findOrFail($chatId);

        $this->reset('messageLimit');
    }

    public function setSession(string $session): void
    {
        $this->session = $session;
        $this->selectedChat = null;
        $this->reset('messageLimit');
    }

    public function setPriorityFilter(string $filter): void
    {
        $this->priorityFilter = in_array($filter, ['all', 'high', 'medium', 'low'], true) ? $filter : 'all';
        $this->selectedChat = null;
        $this->reset('messageLimit');
    }

    public function setInfoTab(string $tab): void
    {
        $this->infoTab = in_array($tab, ['media', 'dokumen', 'link'], true) ? $tab : 'media';
    }

    private function priorityValue(): int
    {
        return match ($this->priorityFilter) {
            'high' => 3,
            'medium' => 2,
            'low' => 1,
            default => 0,
        };
    }

    public function formatSize(int $bytes): string
    {
        return Number::withLocale('id', fn () => Number::fileSize($bytes, maxPrecision: 1));
    }

    public function formatReceivedAt(Carbon $date): string
    {
        $date = $date->copy()->locale('id');

        return match (true) {
            $date->isToday() => 'Hari ini, '.$date->format('H.i'),
            $date->isYesterday() => 'Kemarin, '.$date->format('H.i'),
            $date->isCurrentYear() => $date->translatedFormat('j M'),
            default => $date->translatedFormat('j M Y'),
        };
    }
};
?>

@php
    $activeSession = $this->sessions->firstWhere('id', (int) $session) ?? $this->sessions->first();
    $chatTabs = [
        'media' => ['label' => 'Media', 'icon' => 'image'],
        'dokumen' => ['label' => 'Dokumen', 'icon' => 'file'],
        'link' => ['label' => 'Link', 'icon' => 'link'],
    ];
@endphp

<div x-data="{ mobilePane: 'list' }" class="flex h-[calc(100dvh-8rem-env(safe-area-inset-bottom))] min-h-0 lg:h-dvh">
    {{-- Kolom kiri: daftar chat --}}
    <div x-show="mobilePane === 'list'" class="flex w-full min-w-0 shrink-0 flex-col gap-4 border-r border-border-default bg-bg-surface p-4 lg:!flex lg:w-96">
        @if ($this->sessions->isNotEmpty())
            <x-account-switcher
                :session-name="$activeSession->session_name ?? ''"
                :display-name="$activeSession->display_name ?? 'Akun WhatsApp'"
                :status="$activeSession->status ?? 'disconnected'"
                :options="$this->sessions->map(fn ($s) => ['id' => (string) $s->id, 'label' => $s->display_name])->all()"
            />
        @endif

        <x-search wire:model.live.debounce.300ms="search" placeholder="Cari chat…" />

        <div class="flex flex-wrap gap-2">
            <x-filter-chip label="Semua" :active="$priorityFilter === 'all'" wire:click="setPriorityFilter('all')" />
            <x-filter-chip label="Tinggi" :active="$priorityFilter === 'high'" wire:click="setPriorityFilter('high')" />
            <x-filter-chip label="Sedang" :active="$priorityFilter === 'medium'" wire:click="setPriorityFilter('medium')" />
            <x-filter-chip label="Rendah" :active="$priorityFilter === 'low'" wire:click="setPriorityFilter('low')" />
        </div>

        <div class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto pr-1">
            @forelse ($this->chats as $chat)
                <button type="button" wire:key="chat-{{ $chat->id }}" wire:click="selectChat({{ $chat->id }})"
                    @click="mobilePane = 'conversation'"
                    @class([
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-left transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring hover:bg-bg-hover',
                        'bg-bg-raised' => $selectedChat?->id === $chat->id,
                        'bg-bg-surface' => $selectedChat?->id !== $chat->id,
                    ])>
                    <x-default-avatar :name="$chat->name" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-body font-medium text-text-primary">{{ $chat->name }}</span>
                        <span class="block text-caption text-text-muted">
                            {{ $chat->type === 'group' ? 'Grup' : 'Kontak' }} ·
                            {{ ['Rendah', 'Sedang', 'Tinggi'][$chat->priority - 1] ?? 'Tanpa prioritas' }}
                        </span>
                    </span>
                </button>
            @empty
                <div class="flex flex-col items-center gap-3 rounded-lg border border-border-default bg-bg-surface p-6 text-center">
                    <p class="text-body font-medium text-text-primary">Belum ada chat yang dilacak</p>
                    <p class="text-body text-text-muted">Pilih chat saat menghubungkan akun WhatsApp agar muncul di sini.</p>
                    <a href="{{ route('koneksi.index') }}"><x-button icon="plus" tabindex="-1">Hubungkan Akun</x-button></a>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Kolom tengah: percakapan --}}
    <div x-cloak x-show="mobilePane === 'conversation'" class="flex min-h-0 min-w-0 flex-1 flex-col gap-4 lg:!flex">
        @if ($selectedChat)
            <div class="flex items-center gap-2 border-b border-border-default p-3 sm:gap-3 sm:p-4">
                <x-icon-button
                    variant="ghost"
                    aria-label="Kembali ke daftar chat"
                    class="size-11 shrink-0 lg:hidden"
                    @click="mobilePane = 'list'"
                >
                    <x-icons.arrow-left class="size-5" />
                </x-icon-button>
                <x-default-avatar :name="$selectedChat->name" class="size-10" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-body font-medium text-text-primary">{{ $selectedChat->name }}</p>
                    <p class="text-caption text-text-muted">{{ $selectedChat->type === 'group' ? 'Grup' : 'Kontak' }}</p>
                </div>
                <button type="button" @click="mobilePane = 'info'" aria-label="Lihat info chat" class="flex size-11 shrink-0 items-center justify-center rounded-md text-text-primary hover:bg-bg-hover lg:hidden">
                    <span class="text-label font-medium">Info</span>
                </button>
                <x-icon-button variant="ghost" aria-label="Opsi chat" class="hidden lg:flex">
                    <x-icons.more class="size-4" />
                </x-icon-button>
            </div>

            {{-- flex-col-reverse: anak pertama (pesan terbaru) tampil paling bawah --}}
            <div
                wire:key="conversation-{{ $selectedChat->id }}"
                class="flex min-h-0 flex-1 flex-col-reverse gap-3 overflow-y-auto p-4"
            >
                @forelse ($this->messages->take($messageLimit) as $message)
                    <div wire:key="message-{{ $message->id }}">
                        <x-chat-bubble :sender="$message->sender_name ?: 'Kontak'" :time="$this->formatReceivedAt($message->sent_at)">
                            @if ($message->body)
                                <p class="text-body text-text-primary">{{ $message->body }}</p>
                            @endif
                            @foreach ($message->attachments as $attachment)
                                <x-file-list-item
                                    :name="$attachment->filename"
                                    :meta="$attachment->size !== null ? $this->formatSize($attachment->size) : null"
                                    :icon="$attachment->isImage() ? 'image' : 'file'"
                                    :href="$attachment->path ? route('file.show', $attachment) : null"
                                />
                            @endforeach
                        </x-chat-bubble>
                    </div>
                @empty
                    <p class="text-body text-text-muted">Belum ada pesan tersimpan di chat ini.</p>
                @endforelse

                {{-- Elemen terakhir = posisi paling atas. Saat terlihat, muat pesan lama. --}}
                @if ($this->messages->count() > $messageLimit)
                    <div
                        wire:key="load-more-{{ $messageLimit }}"
                        x-data
                        x-intersect.once="$wire.loadMoreMessages()"
                        class="flex shrink-0 justify-center py-2"
                    >
                        <span class="text-caption text-text-muted">Memuat pesan lama…</span>
                    </div>
                @endif
            </div>

            <x-readonly-bar class="m-4" />
        @else
            <div class="flex min-h-0 flex-1 flex-col items-center justify-center gap-3 text-center">
                <x-icons.message class="size-8 text-text-muted" />
                <p class="text-body font-medium text-text-primary">Pilih chat di sebelah kiri</p>
                <p class="text-body text-text-muted">Pesan dari chat yang dilacak akan tampil di sini.</p>
            </div>
        @endif
    </div>

    {{-- Kolom kanan: info chat --}}
    <div x-cloak x-show="mobilePane === 'info'" class="flex w-full min-w-0 shrink-0 flex-col gap-4 overflow-y-auto border-l border-border-default p-4 lg:!flex lg:w-72">
        <div class="flex items-center gap-3">
            <x-icon-button
                variant="ghost"
                aria-label="Kembali ke percakapan"
                class="size-11 shrink-0 lg:hidden"
                @click="mobilePane = 'conversation'"
            >
                <x-icons.arrow-left class="size-5" />
            </x-icon-button>
            <h2 class="text-h3 font-semibold text-text-primary">Info chat</h2>
        </div>

        <div class="flex gap-3" role="tablist" aria-label="Jenis lampiran">
            @foreach ($chatTabs as $tab => $meta)
                <x-tab :label="$meta['label']" :active="$infoTab === $tab" wire:click="setInfoTab('{{ $tab }}')" />
            @endforeach
        </div>

        @if ($selectedChat)
            @if ($infoTab === 'media')
                <section class="flex flex-col gap-2">
                    @forelse ($this->chatAttachments->filter(fn ($attachment) => $attachment->isImage())->take(5) as $attachment)
                        <x-file-list-item
                            :name="$attachment->filename"
                            :meta="$attachment->size !== null ? $this->formatSize($attachment->size) : null"
                            icon="image"
                            :href="$attachment->path ? route('file.show', $attachment) : null"
                        />
                    @empty
                        <p class="text-caption text-text-muted">Belum ada media di chat ini.</p>
                    @endforelse
                </section>
            @elseif ($infoTab === 'dokumen')
                <section class="flex flex-col gap-2">
                    @forelse ($this->chatAttachments->filter(fn ($attachment) => ! $attachment->isImage())->take(5) as $attachment)
                        <x-file-list-item
                            :name="$attachment->filename"
                            :meta="$attachment->size !== null ? $this->formatSize($attachment->size) : null"
                            icon="file"
                            :href="$attachment->path ? route('file.show', $attachment) : null"
                        />
                    @empty
                        <p class="text-caption text-text-muted">Belum ada dokumen di chat ini.</p>
                    @endforelse
                </section>
            @else
                <section class="flex flex-col gap-2">
                    @forelse ($this->chatLinks as $link)
                        <x-file-list-item
                            :name="$link->url"
                            :meta="$selectedChat->name"
                            icon="link"
                        />
                    @empty
                        <p class="text-caption text-text-muted">Belum ada link di chat ini.</p>
                    @endforelse
                </section>
            @endif

            <section class="flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-h3 font-semibold text-text-primary">Deadline terdekat</h3>
                    <a href="{{ route('tugas.index') }}" class="text-label font-medium text-text-link hover:underline">Lihat semua</a>
                </div>
                @forelse ($this->nearestDeadlines as $task)
                    <x-deadline-card :title="$task->title" :schedule="$task->formattedNearestDeadline() ?? ''" :overdue="$task->isOverdue()" />
                @empty
                    <p class="text-caption text-text-muted">Belum ada deadline aktif.</p>
                @endforelse
            </section>
        @else
            <div class="flex flex-1 flex-col items-center justify-center gap-2 text-center">
                <p class="text-body text-text-muted">Pilih chat untuk melihat detailnya.</p>
            </div>
        @endif
    </div>
</div>
