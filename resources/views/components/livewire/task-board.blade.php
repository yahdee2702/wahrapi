<?php

use App\Models\Task;
use App\Models\WhatsappSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    public bool $onlyThisWeek = false;

    public bool $onlyFromLecturer = false;

    public ?int $selectedSessionId = null;

    public ?int $editingTaskId = null;

    public string $formTitle = '';

    public string $formCourse = '';

    public string $formStatus = Task::STATUS_TODO;

    public string $formDueAt = '';

    public string $formSourceLabel = '';

    public string $formSessionId = '';

    public bool $formFromLecturer = false;

    public ?string $formMessagePreview = null;

    public ?int $deletingTaskId = null;

    public ?string $toastMessage = null;

    public string $toastTone = 'success';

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

    /**
     * @return Collection<int, Task>
     */
    #[Computed]
    public function filteredTasks(): Collection
    {
        $term = trim($this->search);

        return Task::query()
            ->with(['message.chat', 'whatsappSession'])
            ->where('user_id', Auth::id())
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('course', 'like', $like)
                        ->orWhere('source_label', 'like', $like)
                        ->orWhereHas('message', function ($msg) use ($like) {
                            $msg->where('sender_name', 'like', $like)
                                ->orWhereHas('chat', fn ($chat) => $chat->where('name', 'like', $like));
                        });
                });
            })
            ->when($this->onlyThisWeek, function ($query) {
                $query->whereBetween('due_at', [
                    now()->startOfWeek(),
                    now()->endOfWeek(),
                ]);
            })
            ->when($this->onlyFromLecturer, fn ($query) => $query->where('from_lecturer', true))
            ->when($this->selectedSessionId !== null, function ($query) {
                $sessionId = $this->selectedSessionId;
                $query->where(function ($sub) use ($sessionId) {
                    $sub->where('whatsapp_session_id', $sessionId)
                        ->orWhereHas('message.chat', fn ($chat) => $chat->where('whatsapp_session_id', $sessionId));
                });
            })
            ->orderBy('position')
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, Collection<int, Task>>
     */
    #[Computed]
    public function tasksByColumn(): array
    {
        $grouped = [];
        foreach (array_keys(Task::KANBAN_COLUMNS) as $status) {
            $grouped[$status] = collect();
        }

        foreach ($this->filteredTasks as $task) {
            $grouped[$task->columnStatus()]->push($task);
        }

        return $grouped;
    }

    public function resetFilters(): void
    {
        $this->onlyThisWeek = false;
        $this->onlyFromLecturer = false;
        $this->selectedSessionId = null;
    }

    public function toggleWeekFilter(): void
    {
        $this->onlyThisWeek = ! $this->onlyThisWeek;
    }

    public function toggleLecturerFilter(): void
    {
        $this->onlyFromLecturer = ! $this->onlyFromLecturer;
    }

    public function toggleSessionFilter(int $sessionId): void
    {
        $ownsSession = $this->sessions->contains('id', $sessionId);
        if (! $ownsSession) {
            return;
        }

        $this->selectedSessionId = $this->selectedSessionId === $sessionId ? null : $sessionId;
    }

    public function openCreateModal(string $status = Task::STATUS_TODO): void
    {
        $this->resetForm();
        $this->formStatus = array_key_exists($status, Task::KANBAN_COLUMNS)
            ? $status
            : Task::STATUS_TODO;

        $this->dispatch('open-modal', 'task-form-modal');
    }

    public function openEditModal(int $taskId): void
    {
        $task = Task::query()
            ->with('message.chat')
            ->where('user_id', Auth::id())
            ->findOrFail($taskId);

        $this->resetErrorBag();
        $this->editingTaskId = $task->id;
        $this->formTitle = $task->title;
        $this->formCourse = $task->course ?? '';
        $this->formStatus = $task->columnStatus();
        $this->formDueAt = $task->due_at?->format('Y-m-d\TH:i') ?? '';
        $this->formSourceLabel = $task->source_label ?? '';
        $this->formSessionId = $task->whatsapp_session_id ? (string) $task->whatsapp_session_id : '';
        $this->formFromLecturer = $task->from_lecturer;
        $this->formMessagePreview = $task->message?->body;

        $this->dispatch('open-modal', 'task-form-modal');
    }

    public function saveTask(): void
    {
        $validated = $this->validate(
            [
                'formTitle' => ['required', 'string', 'max:255'],
                'formCourse' => ['nullable', 'string', 'max:100'],
                'formStatus' => ['required', Rule::in(array_keys(Task::KANBAN_COLUMNS))],
                'formDueAt' => ['nullable', 'date'],
                'formSourceLabel' => ['nullable', 'string', 'max:255'],
                'formSessionId' => [
                    'nullable',
                    Rule::exists('whatsapp_sessions', 'id')->where('user_id', Auth::id()),
                ],
                'formFromLecturer' => ['boolean'],
            ],
            [
                'formTitle.required' => 'Judul tugas wajib diisi.',
                'formTitle.max' => 'Judul tugas maksimal 255 karakter.',
                'formCourse.max' => 'Nama mata kuliah maksimal 100 karakter.',
                'formDueAt.date' => 'Format deadline tidak valid.',
                'formSourceLabel.max' => 'Sumber tugas maksimal 255 karakter.',
                'formSessionId.exists' => 'Akun WhatsApp tidak valid.',
            ],
        );

        $sessionId = filled($validated['formSessionId']) ? (int) $validated['formSessionId'] : null;
        $dueAt = filled($validated['formDueAt']) ? $validated['formDueAt'] : null;
        $isDone = $validated['formStatus'] === Task::STATUS_DONE;

        if ($this->editingTaskId !== null) {
            $task = Task::query()
                ->where('user_id', Auth::id())
                ->findOrFail($this->editingTaskId);

            $wasDone = $task->columnStatus() === Task::STATUS_DONE;
            $completedAt = match (true) {
                $isDone && ! $wasDone => now(),
                ! $isDone => null,
                default => $task->completed_at,
            };

            $task->update([
                'title' => trim($validated['formTitle']),
                'course' => filled($validated['formCourse']) ? trim($validated['formCourse']) : null,
                'status' => $validated['formStatus'],
                'due_at' => $dueAt,
                'source_label' => filled($validated['formSourceLabel']) ? trim($validated['formSourceLabel']) : null,
                'whatsapp_session_id' => $sessionId,
                'from_lecturer' => $validated['formFromLecturer'],
                'confirmed_at' => $task->confirmed_at ?? now(),
                'completed_at' => $completedAt,
            ]);

            $this->showToast('Tugas berhasil diperbarui');
        } else {
            $nextPosition = (int) Task::query()
                ->where('user_id', Auth::id())
                ->whereIn('status', $this->statusesForColumn($validated['formStatus']))
                ->max('position') + 1;

            Task::create([
                'user_id' => Auth::id(),
                'message_id' => null,
                'whatsapp_session_id' => $sessionId,
                'title' => trim($validated['formTitle']),
                'course' => filled($validated['formCourse']) ? trim($validated['formCourse']) : null,
                'source_label' => filled($validated['formSourceLabel']) ? trim($validated['formSourceLabel']) : null,
                'from_lecturer' => $validated['formFromLecturer'],
                'due_at' => $dueAt,
                'status' => $validated['formStatus'],
                'position' => $nextPosition,
                'confirmed_at' => now(),
                'completed_at' => $isDone ? now() : null,
            ]);

            $this->showToast('Tugas berhasil ditambahkan');
        }

        $this->resetForm();
        $this->invalidateComputed();
        $this->dispatch('close-modal', 'task-form-modal');
    }

    public function sortTask(int|string $item, int $position, string $targetStatus = Task::STATUS_TODO): void
    {
        if (! array_key_exists($targetStatus, Task::KANBAN_COLUMNS)) {
            return;
        }

        $task = Task::query()
            ->where('user_id', Auth::id())
            ->findOrFail((int) $item);

        DB::transaction(function () use ($task, $position, $targetStatus) {
            $isDone = $targetStatus === Task::STATUS_DONE;

            $task->update([
                'status' => $targetStatus,
                'confirmed_at' => $task->confirmed_at ?? now(),
                'completed_at' => $isDone ? ($task->completed_at ?? now()) : null,
            ]);

            $siblings = Task::query()
                ->where('user_id', Auth::id())
                ->whereIn('status', $this->statusesForColumn($targetStatus))
                ->where('id', '!=', $task->id)
                ->orderBy('position')
                ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_at')
                ->orderBy('id')
                ->get()
                ->values();

            $clampedPosition = max(0, min($position, $siblings->count()));
            $siblings->splice($clampedPosition, 0, [$task]);

            foreach ($siblings as $index => $orderedTask) {
                if ($orderedTask->position !== $index) {
                    $orderedTask->update(['position' => $index]);
                }
            }
        });

        $this->invalidateComputed();
    }

    public function confirmDetectedTask(int $taskId): void
    {
        $task = Task::query()
            ->where('user_id', Auth::id())
            ->findOrFail($taskId);

        $task->update([
            'status' => Task::STATUS_TODO,
            'confirmed_at' => now(),
        ]);

        $this->invalidateComputed();
        $this->showToast('Tugas dikonfirmasi');
    }

    public function confirmDelete(int $taskId): void
    {
        $task = Task::query()
            ->where('user_id', Auth::id())
            ->findOrFail($taskId);

        $this->deletingTaskId = $task->id;
        $this->dispatch('close-modal', 'task-form-modal');
        $this->dispatch('open-modal', 'task-delete-modal');
    }

    public function deleteTask(): void
    {
        if ($this->deletingTaskId === null) {
            return;
        }

        $task = Task::query()
            ->where('user_id', Auth::id())
            ->findOrFail($this->deletingTaskId);

        $task->delete();

        $this->deletingTaskId = null;
        $this->resetForm();
        $this->invalidateComputed();
        $this->dispatch('close-modal', 'task-delete-modal');
        $this->showToast('Tugas berhasil dihapus');
    }

    /**
     * @return array<int, string>
     */
    private function statusesForColumn(string $column): array
    {
        return $column === Task::STATUS_TODO
            ? [Task::STATUS_TODO, Task::STATUS_DETECTED]
            : [$column];
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->editingTaskId = null;
        $this->formTitle = '';
        $this->formCourse = '';
        $this->formStatus = Task::STATUS_TODO;
        $this->formDueAt = '';
        $this->formSourceLabel = '';
        $this->formSessionId = '';
        $this->formFromLecturer = false;
        $this->formMessagePreview = null;
    }

    private function invalidateComputed(): void
    {
        unset($this->filteredTasks, $this->tasksByColumn, $this->nearestDeadlines);
    }

    private function showToast(string $message, string $tone = 'success'): void
    {
        $this->toastMessage = $message;
        $this->toastTone = $tone;
    }
};
?>

<div>
    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-h1 font-bold text-text-primary">Tugas</h1>
            <p class="mt-1 text-body text-text-muted">
                Tugas terdeteksi otomatis dari percakapan. Seret kartu untuk mengubah status.
            </p>
        </div>

        <x-button variant="primary" icon="plus" class="max-md:min-h-11 max-md:w-full" wire:click="openCreateModal('{{ \App\Models\Task::STATUS_TODO }}')">
            Tambah tugas
        </x-button>
    </div>

    {{-- Pencarian & Filter --}}
    <div class="mt-6 flex flex-wrap items-center gap-3">
        <x-search
            wire:model.live.debounce.300ms="search"
            placeholder="Cari tugas atau mata kuliah…"
            class="w-full sm:w-80 max-md:[&_input]:min-h-11 max-md:[&_button]:right-0 max-md:[&_button]:flex max-md:[&_button]:size-11 max-md:[&_button]:items-center max-md:[&_button]:justify-center"
        />

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter tugas">
            <x-filter-chip
                class="max-md:min-h-11"
                label="Semua"
                :active="! $onlyThisWeek && ! $onlyFromLecturer && $selectedSessionId === null"
                wire:click="resetFilters"
            />
            <x-filter-chip
                class="max-md:min-h-11"
                label="Minggu ini"
                :active="$onlyThisWeek"
                wire:click="toggleWeekFilter"
            />
            <x-filter-chip
                class="max-md:min-h-11"
                label="Dari dosen"
                :active="$onlyFromLecturer"
                wire:click="toggleLecturerFilter"
            />

            @foreach ($this->sessions as $session)
                <x-filter-chip
                    wire:key="session-chip-{{ $session->id }}"
                    class="max-w-full max-md:min-h-11"
                    :label="$session->display_name ?: $session->session_name"
                    :active="$selectedSessionId === $session->id"
                    wire:click="toggleSessionFilter({{ $session->id }})"
                />
            @endforeach
        </div>
    </div>

    {{-- Deadline terdekat --}}
    <section class="mt-6" aria-labelledby="nearest-deadlines-heading">
        <h2 id="nearest-deadlines-heading" class="text-h3 font-semibold text-text-primary">
            Deadline terdekat
        </h2>

        @if ($this->nearestDeadlines->isNotEmpty())
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($this->nearestDeadlines as $deadlineTask)
                    <x-deadline-card
                        wire:key="deadline-{{ $deadlineTask->id }}"
                        :title="$deadlineTask->title"
                        :schedule="$deadlineTask->formattedNearestDeadline()"
                        :overdue="$deadlineTask->isOverdue()"
                        wire:click="openEditModal({{ $deadlineTask->id }})"
                    />
                @endforeach
            </div>
        @else
            <div class="mt-3 rounded-lg border border-border-default bg-bg-surface px-4 py-3 text-body text-text-muted">
                Belum ada deadline terdekat.
            </div>
        @endif
    </section>

    {{-- Papan Kanban --}}
    <div id="kanban-board" class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
        @foreach (\App\Models\Task::KANBAN_COLUMNS as $columnKey => $columnLabel)
            @php
                $columnTasks = $this->tasksByColumn[$columnKey] ?? collect();
            @endphp

            <x-kanban-column
                wire:key="column-{{ $columnKey }}"
                :title="$columnLabel"
                :count="$columnTasks->count()"
                :status="$columnKey"
                class="min-w-0 wrap-break-word"
            >
                @forelse ($columnTasks as $task)
                    <x-kanban-card
                        wire:key="task-{{ $task->id }}"
                        :task-id="$task->id"
                        :title="$task->title"
                        :course="$task->course"
                        :schedule="$task->formattedScheduleLabel()"
                        :source="$task->resolvedSourceLabel()"
                        :overdue="$task->isOverdue()"
                        :detected="$task->isDetected()"
                        :from-lecturer="$task->from_lecturer"
                    >
                        <x-slot:actions>
                            @if ($task->isDetected())
                                <button
                                    type="button"
                                    wire:click="confirmDetectedTask({{ $task->id }})"
                                    title="Konfirmasi tugas"
                                    aria-label="Konfirmasi tugas {{ $task->title }}"
                                    class="rounded-md p-1 text-status-success transition-colors hover:bg-bg-hover cursor-pointer max-md:inline-flex max-md:size-11 max-md:items-center max-md:justify-center"
                                >
                                    <x-icons.check-circle class="size-4" />
                                </button>
                            @endif

                            <button
                                type="button"
                                wire:click="openEditModal({{ $task->id }})"
                                title="Ubah tugas"
                                aria-label="Ubah tugas {{ $task->title }}"
                                class="rounded-md p-1 text-text-muted transition-colors hover:bg-bg-hover hover:text-text-primary cursor-pointer max-md:inline-flex max-md:size-11 max-md:items-center max-md:justify-center"
                            >
                                <x-icons.edit class="size-4" />
                            </button>

                            <button
                                type="button"
                                wire:click="confirmDelete({{ $task->id }})"
                                title="Hapus tugas"
                                aria-label="Hapus tugas {{ $task->title }}"
                                class="rounded-md p-1 text-text-muted transition-colors hover:bg-bg-hover hover:text-status-danger cursor-pointer max-md:inline-flex max-md:size-11 max-md:items-center max-md:justify-center"
                            >
                                <x-icons.trash class="size-4" />
                            </button>
                        </x-slot:actions>
                    </x-kanban-card>
                @empty
                    <div class="flex flex-1 items-center justify-center rounded-lg border border-dashed border-border-default p-4 text-center text-caption text-text-muted">
                        Belum ada tugas di kolom ini.
                    </div>
                @endforelse

                <x-slot:footer>
                    <x-button
                        variant="ghost"
                        size="small"
                        icon="plus"
                        class="max-md:min-h-11 max-md:w-full"
                        wire:click="openCreateModal('{{ $columnKey }}')"
                    >
                        Tambah tugas
                    </x-button>
                </x-slot:footer>
            </x-kanban-column>
        @endforeach
    </div>

    {{-- Modal Tambah / Ubah Tugas --}}
    <x-modal id="task-form-modal" class="max-lg:[&_[role=dialog]]:max-h-full max-lg:[&_[role=dialog]]:overflow-y-auto max-md:[&_[role=dialog]>div:last-child]:flex-wrap max-md:[&_button]:min-h-11 max-md:[&_input:not([type=checkbox])]:min-h-11 max-md:[&_li]:py-3" :title="$editingTaskId ? 'Ubah tugas' : 'Tambah tugas'">
        <form wire:submit="saveTask" class="flex flex-col gap-4">
            @if ($formMessagePreview)
                <div class="rounded-md border border-border-default bg-bg-surface p-3">
                    <p class="text-caption font-medium text-text-muted">Pesan sumber</p>
                    <p class="mt-1 text-body text-text-secondary">{{ $formMessagePreview }}</p>
                </div>
            @endif

            <x-input
                id="task-title"
                class="min-w-0"
                label="Judul tugas"
                placeholder="Contoh: Laporan praktikum Modul 10"
                wire:model="formTitle"
                :error="$errors->first('formTitle')"
                required
            />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-input
                    id="task-course"
                    class="min-w-0"
                    label="Mata kuliah"
                    placeholder="Contoh: Basis Data"
                    wire:model="formCourse"
                    :error="$errors->first('formCourse')"
                />

                <x-select
                    id="task-status"
                    label="Status"
                    wire:model="formStatus"
                    :options="\App\Models\Task::KANBAN_COLUMNS"
                    :default="$formStatus"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-input
                    id="task-due-at"
                    class="min-w-0"
                    type="datetime-local"
                    label="Deadline"
                    wire:model="formDueAt"
                    :error="$errors->first('formDueAt')"
                />

                @if ($this->sessions->isNotEmpty())
                    @php
                        $sessionOptions = ['' => 'Tanpa akun'] + $this->sessions
                            ->mapWithKeys(fn ($s) => [(string) $s->id => ($s->display_name ?: $s->session_name)])
                            ->all();
                    @endphp
                    <x-select
                        id="task-session"
                        label="Akun WhatsApp"
                        wire:model="formSessionId"
                        :options="$sessionOptions"
                        :default="$formSessionId"
                    />
                @endif
            </div>

            <x-input
                id="task-source"
                class="min-w-0"
                label="Sumber / Pengirim"
                placeholder="Contoh: Dari Budi · Basis Data A"
                wire:model="formSourceLabel"
                :error="$errors->first('formSourceLabel')"
            />

            <div class="max-md:[&_label]:min-h-11">
                <x-checkbox
                    id="task-from-lecturer"
                    label="Tugas dari dosen"
                    wire:model="formFromLecturer"
                />
            </div>

            <div class="mt-2 flex items-center justify-end gap-3 max-md:flex-col-reverse max-md:items-stretch">
                @if ($editingTaskId)
                    <x-button
                        variant="danger"
                        wire:click="confirmDelete({{ $editingTaskId }})"
                        class="md:mr-auto"
                    >
                        Hapus
                    </x-button>
                @endif

                <x-button
                    variant="secondary"
                    @click="$dispatch('close-modal', 'task-form-modal')"
                >
                    Batal
                </x-button>

                <x-button type="submit" variant="primary">
                    {{ $editingTaskId ? 'Simpan perubahan' : 'Simpan tugas' }}
                </x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Konfirmasi Hapus --}}
    <x-modal id="task-delete-modal" class="max-lg:[&_[role=dialog]]:max-h-full max-lg:[&_[role=dialog]]:overflow-y-auto max-md:[&_[role=dialog]>div:last-child]:flex-wrap max-md:[&_button]:min-h-11 max-md:[&_input:not([type=checkbox])]:min-h-11" title="Hapus tugas?">
        Tugas yang dihapus tidak dapat dikembalikan.

        <x-slot:actions>
            <x-button
                variant="secondary"
                @click="$dispatch('close-modal', 'task-delete-modal')"
            >
                Batal
            </x-button>
            <x-button variant="danger" wire:click="deleteTask">
                Hapus
            </x-button>
        </x-slot:actions>
    </x-modal>

    {{-- Toast Notifikasi --}}
    @if ($toastMessage)
        <div
            wire:key="toast-{{ md5($toastMessage) }}-{{ now()->timestamp }}"
            x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 3500)"
            x-show="show"
            x-transition
            class="fixed right-6 bottom-6 z-50 max-md:inset-x-4 max-md:bottom-24"
        >
            <x-toast :tone="$toastTone" :message="$toastMessage" />
        </div>
    @endif
</div>
