<?php

use App\Models\Attachment;
use App\Models\Message;
use App\Models\Link;
use App\Models\WhatsappSession;
use App\Services\EmbeddingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'mode', except: 'keyword')]
    public string $searchMode = 'keyword';

    public bool $semanticSearchUnavailable = false;

    #[Url(except: 'all')]
    public string $type = 'all'; // 'all' | 'document' | 'image' | 'link' | 'other'

    #[Url(as: 'akun', except: 'all')]
    public string $session = 'all';

    /** @var list<string> */
    public array $selected = [];

    public function updatedSearch(): void
    {
        $this->semanticSearchUnavailable = false;
        $this->resetList();
    }

    public function setSearchMode(string $mode): void
    {
        $this->searchMode = in_array($mode, ['keyword', 'semantic'], true) ? $mode : 'keyword';
        $this->semanticSearchUnavailable = false;
        $this->resetList();
    }

    public function updatedSession(): void
    {
        $this->resetList();
    }

    public function setType(string $type): void
    {
        $this->type = in_array($type, ['document', 'image', 'link', 'other'], true) ? $type : 'all';
        $this->semanticSearchUnavailable = false;
        $this->resetList();
    }

    public function toggleSelectAll(): void
    {
        $pageIds = $this->pageIds;

        $this->selected = array_diff($pageIds, $this->selected) === []
            ? array_values(array_diff($this->selected, $pageIds))
            : array_values(array_unique([...$this->selected, ...$pageIds]));
    }

    #[Computed]
    public function sessions(): Collection
    {
        return WhatsappSession::where('user_id', Auth::id())->orderBy('created_at')->get();
    }

    /**
     * Ringkasan per jenis: jumlah, total ukuran, dan jumlah chat sumber.
     *
     * @return array<string, array{title: string, icon: string, variant: string, total: int, size: int, chats: int, unit: string}>
     */
    #[Computed]
    public function stats(): array
    {
        $cards = [
            'document' => ['title' => 'Dokumen', 'icon' => 'file', 'variant' => 'warning', 'unit' => 'file'],
            'image' => ['title' => 'Gambar', 'icon' => 'image', 'variant' => 'danger', 'unit' => 'file'],
            'link' => ['title' => 'Link', 'icon' => 'link', 'variant' => 'success', 'unit' => 'link'],
            'other' => ['title' => 'Lainnya', 'icon' => 'folder', 'variant' => 'accent', 'unit' => 'file'],
        ];

        foreach ($cards as $type => $card) {
            $row = $type === 'link'
                ? $this->linkQuery()
                    ->selectRaw('count(*) as total, 0 as total_size, count(distinct messages.chat_id) as chat_count')
                    ->toBase()->first()
                : $this->attachmentQuery()->ofType($type)
                    ->selectRaw('count(*) as total, coalesce(sum(attachments.size), 0) as total_size, count(distinct messages.chat_id) as chat_count')
                    ->toBase()->first();

            $cards[$type] += [
                'total' => (int) $row->total,
                'size' => (int) $row->total_size,
                'chats' => (int) $row->chat_count,
            ];
        }

        return $cards;
    }

    #[Computed]
    public function recentFiles(): Collection
    {
        return $this->filteredAttachments()->limit(5)->get();
    }

    #[Computed]
    public function items(): LengthAwarePaginator
    {
        if ($this->searchMode === 'semantic' && $this->search !== '' && $this->type !== 'link') {
            try {
                return $this->semanticItems(app(EmbeddingService::class));
            } catch (Throwable $exception) {
                Log::warning('Pencarian semantik file tidak tersedia.', ['exception' => $exception::class]);
                $this->semanticSearchUnavailable = true;
            }
        }

        if ($this->type === 'link') {
            return $this->linkQuery()
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('messages.body', 'like', "%{$this->search}%")
                    ->orWhere('chats.name', 'like', "%{$this->search}%")))
                ->select('messages.id', 'messages.body', 'messages.sent_at', 'chats.name as chat_name')
                ->withCasts(['sent_at' => 'datetime'])
                ->orderByDesc('messages.sent_at')
                ->paginate(10);
        }

        return $this->filteredAttachments()->paginate(10);
    }

    private function semanticItems(EmbeddingService $embeddings): LengthAwarePaginator
    {
        $queryVector = $embeddings->embed($this->search);
        $query = $this->attachmentQuery()
            ->when($this->type !== 'all', fn (Builder $builder) => $builder->ofType($this->type))
            ->whereNotNull('attachments.embedding');

        if (DB::connection()->getDriverName() !== 'sqlite') {
            return $query
                ->whereVectorSimilarTo('attachments.embedding', $queryVector, 0.5)
                ->select([
                    'attachments.id',
                    'attachments.user_id',
                    'attachments.message_id',
                    'attachments.filename',
                    'attachments.mime_type',
                    'attachments.size',
                    'attachments.disk',
                    'attachments.path',
                    'attachments.is_starred',
                    'attachments.created_at',
                    'attachments.updated_at',
                    'chats.name as chat_name',
                    'messages.sent_at',
                ])
                ->withCasts(['sent_at' => 'datetime'])
                ->paginate(10);
        }

        $matches = $query
            ->select('attachments.*', 'chats.name as chat_name', 'messages.sent_at')
            ->withCasts(['sent_at' => 'datetime'])
            ->get()
            ->map(function (Attachment $attachment) use ($embeddings, $queryVector): ?Attachment {
                $storedVector = $attachment->embedding;

                if (! is_array($storedVector) || count($storedVector) !== EmbeddingService::DIMENSIONS) {
                    return null;
                }

                $attachment->setAttribute('semantic_score', $embeddings->cosineSimilarity($queryVector, $storedVector));

                return $attachment;
            })
            ->filter(fn (?Attachment $attachment): bool => $attachment !== null && $attachment->semantic_score >= 0.5)
            ->sortByDesc('semantic_score')
            ->values();

        $page = Paginator::resolveCurrentPage();

        return new Paginator(
            $matches->forPage($page, 10)->values(),
            $matches->count(),
            10,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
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

    private function resetList(): void
    {
        $this->selected = [];
        $this->resetPage();
    }

    /**
     * ID file di halaman tabel saat ini yang bisa diunduh.
     *
     * @return list<string>
     */
    #[Computed]
    public function pageIds(): array
    {
        if ($this->type === 'link') {
            return [];
        }

        return $this->items->getCollection()
            ->filter(fn (Attachment $attachment) => $attachment->path)
            ->map(fn (Attachment $attachment) => (string) $attachment->id)
            ->values()
            ->all();
    }

    private function attachmentQuery(): Builder
    {
        return Attachment::query()
            ->join('messages', 'messages.id', '=', 'attachments.message_id')
            ->join('chats', 'chats.id', '=', 'messages.chat_id')
            ->where('attachments.user_id', Auth::id())
            ->when($this->session !== 'all', fn (Builder $query) => $query->where('chats.whatsapp_session_id', (int) $this->session));
    }

    private function filteredAttachments(): Builder
    {
        return $this->attachmentQuery()
            ->when($this->type !== 'all', fn (Builder $query) => $query->ofType($this->type))
            ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('attachments.filename', 'like', "%{$this->search}%")
                ->orWhere('messages.body', 'like', "%{$this->search}%")
                ->orWhere('chats.name', 'like', "%{$this->search}%")))
            ->select([
                'attachments.id',
                'attachments.user_id',
                'attachments.message_id',
                'attachments.filename',
                'attachments.mime_type',
                'attachments.size',
                'attachments.disk',
                'attachments.path',
                'attachments.is_starred',
                'attachments.created_at',
                'attachments.updated_at',
                'chats.name as chat_name',
                'messages.sent_at',
            ])
            ->withCasts(['sent_at' => 'datetime'])
            ->orderByDesc('messages.sent_at')
            ->orderByDesc('attachments.id');
    }

    /**
     * shortcut: link dicari dengan LIKE pada isi pesan, ganti ke tabel/kolom link jika data sudah besar.
     */
    private function linkQuery(): Builder
    {
        return Link::query()
            ->join('messages', 'messages.id', '=', 'links.message_id')
            ->join('chats', 'chats.id', '=', 'messages.chat_id')
            ->where('links.user_id', Auth::id())
            ->when($this->session !== 'all', fn (Builder $query) => $query->where('chats.whatsapp_session_id', (int) $this->session));
    }
};
?>

@php
    $totalItems = array_sum(array_column($this->stats, 'total'));
    $pageIds = $this->pageIds;
    $allSelected = $pageIds !== [] && array_diff($pageIds, $selected) === [];
    $disconnected = $this->sessions->filter(fn ($session) => $session->completed_at && $session->status !== 'connected');
    $typeLabels = ['all' => 'Semua', 'document' => 'Dokumen', 'image' => 'Gambar', 'link' => 'Link', 'other' => 'Lainnya'];
@endphp

<div class="flex min-w-0 flex-col gap-8">
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-h1 text-text-primary">File</h1>
            <p class="mt-1 text-body text-text-muted">
                Semua file dari chat yang dilacak, tersimpan otomatis walau sudah expired di WhatsApp.
            </p>
        </div>

        @if ($this->sessions->isNotEmpty())
            <x-select class="w-full md:w-56 max-md:[&_button]:min-h-11 max-md:[&_li]:py-3" :default="$session"
                :options="['all' => 'Semua akun ('.$this->sessions->count().')'] + $this->sessions->pluck('display_name', 'id')->all()"
                x-on:change="$wire.set('session', String($event.detail))" aria-label="Filter akun WhatsApp" />
        @endif
    </div>

    @if ($disconnected->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3 rounded-lg border border-status-warning/30 bg-status-warning/15 p-4" role="alert">
            <x-icons.alert-circle class="size-5 shrink-0 text-status-warning" />
            <p class="min-w-0 flex-1 basis-48 text-body text-text-primary wrap-break-word">
                Session WhatsApp <span class="font-medium">{{ $disconnected->pluck('display_name')->join(', ') }}</span>
                terputus. File baru dari akun ini tidak tersimpan sampai dihubungkan lagi.
            </p>
            <a href="{{ route('koneksi.index') }}" class="inline-flex items-center text-label font-medium text-text-link hover:underline max-md:min-h-11">Buka Koneksi</a>
        </div>
    @endif

    {{-- Pencarian & filter --}}
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <x-search wire:model.live.debounce.600ms="search"
                class="w-full max-w-md max-md:[&_input]:min-h-11 max-md:[&_button]:right-0 max-md:[&_button]:flex max-md:[&_button]:size-11 max-md:[&_button]:items-center max-md:[&_button]:justify-center"
                placeholder='Cari berdasarkan isi, mis. "modul praktikum minggu 10"' />

            <div class="flex flex-wrap gap-2" role="group" aria-label="Mode pencarian">
                <x-filter-chip class="max-md:min-h-11" label="Kata kunci" :active="$searchMode === 'keyword'" wire:click="setSearchMode('keyword')" />
                <x-filter-chip class="max-md:min-h-11" label="Semantik" :active="$searchMode === 'semantic'" wire:click="setSearchMode('semantic')" />
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($typeLabels as $value => $label)
                    <x-filter-chip class="max-md:min-h-11" :label="$label" :active="$type === $value" wire:click="setType('{{ $value }}')" />
                @endforeach
            </div>
        </div>

        @if ($search !== '' && $searchMode === 'semantic' && $type === 'link')
            <p class="text-caption text-text-muted">Pencarian link tetap memakai kata kunci; pencarian semantik hanya untuk file.</p>
        @elseif ($search !== '' && $searchMode === 'semantic' && $this->semanticSearchUnavailable)
            <p class="text-caption text-status-warning" role="status">Pencarian semantik belum tersedia. Hasil kata kunci ditampilkan sementara; pastikan Ollama dan model embedding aktif.</p>
        @elseif ($searchMode === 'semantic' && $search !== '')
            <p class="text-caption text-text-muted">Hasil file diurutkan berdasarkan kemiripan makna.</p>
        @endif

        {{-- Ringkasan per jenis --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($this->stats as $statType => $stat)
                <x-stat-card wire:key="stat-{{ $statType }}" :title="$stat['title']" :icon="$stat['icon']" :variant="$stat['variant']"
                    :count="$stat['total'].' '.$stat['unit']"
                    :usage="($statType === 'link' ? '' : $this->formatSize($stat['size']).' · ').'dari '.$stat['chats'].' chat'"
                    :percentage="$totalItems ? $stat['total'] / $totalItems * 100 : 0" />
            @endforeach
        </div>
    </div>

    <div class="flex flex-col gap-8" wire:loading.class="opacity-60" wire:target="search, setSearchMode, setType, session, gotoPage, nextPage, previousPage">
        {{-- File terbaru --}}
        @if ($type !== 'link' && $search === '' && $this->recentFiles->isNotEmpty())
            <section class="flex flex-col gap-4">
                <h2 class="text-h3 text-text-primary">File terbaru</h2>

                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
                    @foreach ($this->recentFiles as $file)
                        <a wire:key="recent-{{ $file->id }}"
                            @if ($file->path) href="{{ route('file.show', $file) }}" target="_blank" rel="noopener" @endif
                            class="min-w-0 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring">
                            <x-file-card :name="$file->filename" :preview="$file->isImage() && $file->path ? route('file.show', $file) : null">
                                @if ($file->isImage())
                                    <x-slot:icon><x-icons.image class="size-4" /></x-slot:icon>
                                @endif
                            </x-file-card>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Semua file --}}
        <section class="flex flex-col gap-4">
            <div class="flex min-h-8 flex-wrap items-center justify-between gap-4">
                <h2 class="text-h3 text-text-primary">{{ $type === 'link' ? 'Semua link' : 'Semua file' }}</h2>

                @if ($selected !== [])
                    <form method="POST" action="{{ route('file.zip') }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        @foreach ($selected as $id)
                            <input type="hidden" name="ids[]" value="{{ $id }}">
                        @endforeach
                        <x-button variant="ghost" size="small" class="max-md:min-h-11" wire:click="$set('selected', [])">Batal</x-button>
                        <x-button type="submit" variant="secondary" size="small" icon="download" class="max-md:min-h-11">
                            Unduh ZIP ({{ count($selected) }})
                        </x-button>
                    </form>
                @endif
            </div>

            <x-table :class="$this->items->isEmpty() ? 'max-md:[&_thead]:hidden' : 'max-md:[&_table]:min-w-3xl'">
                <x-slot:head>
                    <th class="w-12 max-md:[&_label]:size-11 max-md:[&_label]:justify-center">
                        @if ($type !== 'link')
                            <x-checkbox wire:key="select-all-{{ (int) $allSelected }}-{{ $this->items->currentPage() }}"
                                :checked="$allSelected" :disabled="$pageIds === []" wire:click="toggleSelectAll"
                                aria-label="Pilih semua file di halaman ini" />
                        @endif
                    </th>
                    <th>{{ $type === 'link' ? 'Link' : 'Nama file' }}</th>
                    <th class="w-28">Ukuran</th>
                    <th class="w-48">Dari chat</th>
                    <th class="w-36">Diterima</th>
                    <th class="relative w-14"><span class="sr-only">Aksi</span></th>
                </x-slot:head>

                @forelse ($this->items as $item)
                    @if ($type === 'link')
                        @php
                            $url = \Illuminate\Support\Str::match('~https?://[^\s<>"]+~', (string) $item->body);
                        @endphp
                        <x-table-row wire:key="link-{{ $item->id }}">
                            <td></td>
                            <td class="max-w-0">
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
                                    class="flex items-center gap-2 text-text-link hover:underline max-md:min-h-11" title="{{ $item->body }}">
                                    <x-icons.link class="size-4 shrink-0" />
                                    <span class="truncate">{{ $url }}</span>
                                </a>
                            </td>
                            <td class="text-text-muted">—</td>
                            <td class="truncate">{{ $item->chat_name }}</td>
                            <td class="whitespace-nowrap">{{ $this->formatReceivedAt($item->sent_at) }}</td>
                            <td></td>
                        </x-table-row>
                    @else
                        <x-table-row wire:key="file-{{ $item->id }}" :selected="in_array((string) $item->id, $selected, true)">
                            <td class="max-md:[&_label]:size-11 max-md:[&_label]:justify-center">
                                <x-checkbox wire:model.live="selected" value="{{ $item->id }}" :disabled="! $item->path"
                                    aria-label="Pilih {{ $item->filename }}" />
                            </td>
                            <td class="max-w-0">
                                <div class="flex items-center gap-2 text-text-primary">
                                    <x-dynamic-component :component="$item->isImage() ? 'icons.image' : 'icons.file'" class="size-4 shrink-0 text-text-secondary" />
                                    @if ($item->path)
                                        <a href="{{ route('file.show', $item) }}" target="_blank" rel="noopener"
                                            class="truncate hover:underline max-md:py-3" title="{{ $item->filename }}">{{ $item->filename }}</a>
                                    @else
                                        <span class="truncate" title="{{ $item->filename }}">{{ $item->filename }}</span>
                                        <x-badge tone="warning" class="shrink-0">Belum tersimpan</x-badge>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap">{{ $item->size !== null ? $this->formatSize($item->size) : '—' }}</td>
                            <td class="truncate">{{ $item->chat_name }}</td>
                            <td class="whitespace-nowrap">{{ $this->formatReceivedAt($item->sent_at) }}</td>
                            <td>
                                @if ($item->path)
                                    <a href="{{ route('file.download', $item) }}" aria-label="Unduh {{ $item->filename }}"
                                        class="inline-flex size-8 max-md:size-11 items-center justify-center rounded-md text-text-secondary transition-colors hover:bg-bg-hover hover:text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring">
                                        <x-icons.download class="size-4" />
                                    </a>
                                @endif
                            </td>
                        </x-table-row>
                    @endif
                @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center">
                            @if ($searchMode === 'semantic' && $search !== '' && $type !== 'link' && ! $this->semanticSearchUnavailable)
                                <p class="text-body text-text-muted">Belum ada file dengan kemiripan makna yang cukup. File lama bisa diindeks dengan perintah backfill embedding.</p>
                            @elseif ($search !== '' || $type !== 'all')
                                <p class="text-body text-text-muted">Tidak ada {{ $type === 'link' ? 'link' : 'file' }} yang cocok dengan pencarian atau filter.</p>
                            @elseif ($this->sessions->isEmpty())
                                <div class="flex flex-col items-center gap-3">
                                    <p class="text-body font-medium text-text-primary">Belum ada akun WhatsApp terhubung</p>
                                    <p class="text-body text-text-muted">Hubungkan akun dan pilih chat yang dilacak agar file tersimpan otomatis.</p>
                                    <a href="{{ route('koneksi.index') }}"><x-button icon="plus" tabindex="-1" class="max-md:min-h-11">Hubungkan Akun</x-button></a>
                                </div>
                            @else
                                <p class="text-body font-medium text-text-primary">Belum ada file</p>
                                <p class="mt-1 text-body text-text-muted">File dari chat yang dilacak akan muncul di sini begitu masuk.</p>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </x-table>

            @if ($this->items->hasPages())
                <div class="max-md:[&_button]:min-h-11">
                    {{ $this->items->links() }}
                </div>
            @endif
        </section>
    </div>
</div>
