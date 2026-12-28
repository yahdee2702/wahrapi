<?php

use App\Models\Attachment;
use App\Models\Chat;
use App\Models\Link;
use App\Models\Message;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    private const QUOTA_BYTES = 5 * 1024 * 1024 * 1024;

    public string $name = '';

    public string $phone = '';

    public string $retentionDays = '90';

    public bool $autoDownloadMedia = true;

    public bool $autoDetectTasks = true;

    public bool $notifySessionDisconnected = true;

    public string $deleteConfirmation = '';

    public ?string $toastMessage = null;

    public string $toastTone = 'success';

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = (string) ($user->name ?? '');
        $this->phone = (string) $user->phone;
        $this->retentionDays = $user->retention_days === null ? 'forever' : (string) $user->retention_days;
        $this->autoDownloadMedia = (bool) ($user->auto_download_media ?? true);
        $this->autoDetectTasks = (bool) ($user->auto_detect_tasks ?? true);
        $this->notifySessionDisconnected = (bool) ($user->notify_session_disconnected ?? true);
    }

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
     * @return array<string, int|float|string>
     */
    #[Computed]
    public function summary(): array
    {
        $userId = Auth::id();
        $sessions = $this->sessions;
        $storageBytes = (int) Attachment::query()->where('user_id', $userId)->sum('size');
        $percentage = self::QUOTA_BYTES > 0
            ? min(100, (int) round(($storageBytes / self::QUOTA_BYTES) * 100))
            : 0;

        return [
            'sessions' => $sessions->count(),
            'connectedSessions' => $sessions->where('status', 'connected')->count(),
            'trackedChats' => Chat::query()->where('user_id', $userId)->where('is_tracked', true)->count(),
            'attachments' => Attachment::query()->where('user_id', $userId)->count(),
            'tasks' => Task::query()->where('user_id', $userId)->count(),
            'storageBytes' => $storageBytes,
            'storageFormatted' => $this->formatBytes($storageBytes),
            'quotaFormatted' => $this->formatBytes(self::QUOTA_BYTES),
            'storagePercentage' => $percentage,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function retentionOptions(): array
    {
        return [
            '30' => '30 hari terakhir',
            '90' => '90 hari terakhir',
            '180' => '180 hari terakhir',
            '365' => '1 tahun terakhir',
            'forever' => 'Simpan selamanya',
        ];
    }

    public function initials(): string
    {
        $source = trim($this->name) !== '' ? trim($this->name) : 'WA';
        $parts = preg_split('/\s+/', $source) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'WA';
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB', 'TB'];
        $value = $bytes / 1024;

        foreach ($units as $unit) {
            if ($value < 1024 || $unit === 'TB') {
                return number_format($value, $value >= 100 ? 0 : 1, ',', '.').' '.$unit;
            }

            $value /= 1024;
        }

        return '0 B';
    }

    public function formatPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?: $phone;

        if (str_starts_with($digits, '62')) {
            return '+62 '.substr($digits, 2);
        }

        return $phone;
    }

    public function retentionLabel(): string
    {
        return $this->retentionOptions()[$this->retentionDays] ?? '90 hari terakhir';
    }

    public function saveProfile(): void
    {
        $validated = $this->validate(
            [
                'name' => ['nullable', 'string', 'max:100'],
            ],
            [
                'name.max' => 'Nama tampilan maksimal 100 karakter.',
            ],
        );

        $trimmedName = trim((string) ($validated['name'] ?? ''));

        $user = User::query()->findOrFail(Auth::id());
        $user->update([
            'name' => $trimmedName !== '' ? $trimmedName : null,
        ]);

        $this->name = $trimmedName;
        $this->showToast('Profil berhasil diperbarui.');
    }

    public function savePreferences(): void
    {
        $validated = $this->validate(
            [
                'retentionDays' => ['required', Rule::in(array_keys($this->retentionOptions()))],
                'autoDownloadMedia' => ['boolean'],
                'autoDetectTasks' => ['boolean'],
                'notifySessionDisconnected' => ['boolean'],
            ],
            [
                'retentionDays.in' => 'Pilihan batas penyimpanan tidak valid.',
            ],
        );

        $user = User::query()->findOrFail(Auth::id());
        $user->update([
            'retention_days' => $validated['retentionDays'] === 'forever' ? null : (int) $validated['retentionDays'],
            'auto_download_media' => (bool) $validated['autoDownloadMedia'],
            'auto_detect_tasks' => (bool) $validated['autoDetectTasks'],
            'notify_session_disconnected' => (bool) $validated['notifySessionDisconnected'],
        ]);

        $this->showToast('Preferensi berhasil disimpan.');
    }

    public function clearUserData(): void
    {
        $userId = Auth::id();
        $this->purgeUserRecords($userId, false);

        unset($this->summary, $this->sessions);
        $this->dispatch('close-modal', 'confirm-clear-data');
        $this->showToast('Semua riwayat chat, file, dan tugas Anda berhasil dibersihkan.');
    }

    public function deleteAccount(): mixed
    {
        if (trim($this->deleteConfirmation) !== 'HAPUS') {
            $this->addError('deleteConfirmation', 'Ketik HAPUS dengan huruf kapital untuk mengonfirmasi penghapusan akun.');

            return null;
        }

        $userId = Auth::id();
        $this->purgeUserRecords($userId, true);

        Auth::logout();
        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }

        return $this->redirectRoute('login');
    }

    private function purgeUserRecords(int $userId, bool $deleteUser): void
    {
        $attachments = Attachment::query()
            ->where('user_id', $userId)
            ->get(['disk', 'path']);

        foreach ($attachments as $attachment) {
            if (filled($attachment->path)) {
                Storage::disk($attachment->disk ?: 'local')->delete($attachment->path);
            }
        }

        DB::transaction(function () use ($userId, $deleteUser): void {
            Attachment::query()->where('user_id', $userId)->delete();
            Task::query()->where('user_id', $userId)->delete();
            Link::query()->where('user_id', $userId)->delete();
            Message::query()->where('user_id', $userId)->delete();
            Chat::query()->where('user_id', $userId)->delete();

            if ($deleteUser) {
                WhatsappSession::query()->where('user_id', $userId)->delete();
                User::query()->whereKey($userId)->delete();
            }
        });
    }

    private function showToast(string $message, string $tone = 'success'): void
    {
        $this->toastMessage = $message;
        $this->toastTone = $tone;
    }
};
?>

<div class="flex flex-col gap-6 pb-8">
    <div class="flex flex-col gap-1">
        <h1 class="text-h1 font-bold text-text-primary">Pengaturan</h1>
        <p class="text-body text-text-muted">Kelola profil akun, preferensi pelacakan WhatsApp, dan privasi data Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-5">
            <div class="flex items-center justify-between">
                <span class="text-label font-medium text-text-muted">Sesi WhatsApp</span>
                <span class="flex size-8 items-center justify-center rounded-md bg-accent-subtle text-text-link">
                    <x-icons.smartphone class="size-4" />
                </span>
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="text-h1 font-bold text-text-primary">{{ $this->summary['sessions'] }}</span>
                <span class="text-caption text-text-muted">{{ $this->summary['connectedSessions'] }} terhubung aktif</span>
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-5">
            <div class="flex items-center justify-between">
                <span class="text-label font-medium text-text-muted">Chat Dilacak</span>
                <span class="flex size-8 items-center justify-center rounded-md bg-status-success/15 text-status-success">
                    <x-icons.message class="size-4" />
                </span>
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="text-h1 font-bold text-text-primary">{{ $this->summary['trackedChats'] }}</span>
                <span class="text-caption text-text-muted">Grup & kontak aktif</span>
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-5">
            <div class="flex items-center justify-between">
                <span class="text-label font-medium text-text-muted">Penyimpanan Lokal</span>
                <span class="flex size-8 items-center justify-center rounded-md bg-status-warning/15 text-status-warning">
                    <x-icons.folder class="size-4" />
                </span>
            </div>
            <div class="flex flex-col gap-2">
                <div class="flex items-baseline justify-between gap-2">
                    <span class="text-h2 font-semibold text-text-primary">{{ $this->summary['storageFormatted'] }}</span>
                    <span class="text-caption text-text-muted">{{ $this->summary['attachments'] }} file</span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-bg-raised">
                    <div class="h-full rounded-full bg-accent-default" style="width: {{ max($this->summary['storageBytes'] > 0 ? 2 : 0, $this->summary['storagePercentage']) }}%"></div>
                </div>
                <span class="text-caption text-text-muted">Dari kuota {{ $this->summary['quotaFormatted'] }}</span>
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-lg border border-border-default bg-bg-surface p-5">
            <div class="flex items-center justify-between">
                <span class="text-label font-medium text-text-muted">Tugas Tersimpan</span>
                <span class="flex size-8 items-center justify-center rounded-md bg-status-danger/15 text-status-danger">
                    <x-icons.tasks class="size-4" />
                </span>
            </div>
            <div class="flex flex-col gap-0.5">
                <span class="text-h1 font-bold text-text-primary">{{ $this->summary['tasks'] }}</span>
                <span class="text-caption text-text-muted">Deadline & tindak lanjut</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            <form wire:submit="saveProfile" class="flex flex-col gap-6 rounded-lg border border-border-default bg-bg-surface p-4 md:p-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-border-default pb-5">
                    <div class="flex min-w-0 items-center gap-4">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full border border-accent-default bg-accent-subtle text-h3 font-semibold text-text-link">
                            {{ $this->initials() }}
                        </span>
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <h2 class="text-h2 font-semibold text-text-primary">Profil Akun</h2>
                            <p class="text-body text-text-muted">Informasi dasar akun yang digunakan di WAhRapi.</p>
                        </div>
                    </div>
                    <x-badge tone="accent">{{ $this->formatPhone($phone) }}</x-badge>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <x-input
                        id="settings-name"
                        label="Nama tampilan"
                        placeholder="Masukkan nama tampilan Anda"
                        wire:model="name"
                        :error="$errors->first('name')"
                        helper="Ditampilkan sebagai identitas akun di dalam dashboard."
                    />

                    <x-input
                        id="settings-phone"
                        label="Nomor WhatsApp"
                        :value="$this->formatPhone($phone)"
                        disabled
                        helper="Nomor terverifikasi melalui login OTP dan tidak dapat diubah di sini."
                    />
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-border-default pt-4">
                    <x-button type="submit" variant="primary" class="max-md:min-h-11 max-md:w-full" wire:loading.attr="disabled">
                        Simpan profil
                    </x-button>
                </div>
            </form>

            <form wire:submit="savePreferences" class="flex flex-col gap-6 rounded-lg border border-border-default bg-bg-surface p-4 md:p-6">
                <div class="flex flex-col gap-1 border-b border-border-default pb-5">
                    <h2 class="text-h2 font-semibold text-text-primary">Preferensi Pelacakan & Privasi</h2>
                    <p class="text-body text-text-muted">Atur cara WAhRapi menyimpan file, mendeteksi deadline, dan menjaga retensi data Anda.</p>
                </div>

                <div class="flex flex-col gap-5">
                    <div class="max-w-sm max-md:[&_button]:min-h-11 max-md:[&_li]:py-3">
                        <x-select
                            id="settings-retention"
                            label="Batas lama penyimpanan data"
                            wire:model="retentionDays"
                            :options="$this->retentionOptions()"
                            :default="$retentionDays"
                            x-on:change="$wire.set('retentionDays', String($event.detail))"
                        />
                        @error('retentionDays')
                            <p class="mt-1 text-caption text-status-danger">{{ $message }}</p>
                        @enderror
                        <p class="mt-1.5 text-caption text-text-muted">Menentukan periode retensi pesan dan lampiran dari chat yang dilacak.</p>
                    </div>

                    <div class="flex flex-col divide-y divide-border-default rounded-lg border border-border-default bg-bg-canvas/40">
                        <div class="flex items-center justify-between gap-4 p-4">
                            <label for="toggle-auto-download" class="flex min-h-11 min-w-0 flex-1 cursor-pointer flex-col justify-center gap-0.5">
                                <span class="text-body font-medium text-text-primary">Unduh media dan dokumen otomatis</span>
                                <span class="text-caption text-text-muted">Simpan lampiran dari chat yang dilacak ke penyimpanan lokal agar tidak kedaluwarsa.</span>
                            </label>
                            <x-toggle id="toggle-auto-download" wire:model="autoDownloadMedia" />
                        </div>

                        <div class="flex items-center justify-between gap-4 p-4">
                            <label for="toggle-auto-detect" class="flex min-h-11 min-w-0 flex-1 cursor-pointer flex-col justify-center gap-0.5">
                                <span class="text-body font-medium text-text-primary">Deteksi tugas dan deadline otomatis</span>
                                <span class="text-caption text-text-muted">Tandai pesan berisi kata kunci tugas atau tanggal agar masuk ke daftar tindak lanjut.</span>
                            </label>
                            <x-toggle id="toggle-auto-detect" wire:model="autoDetectTasks" />
                        </div>

                        <div class="flex items-center justify-between gap-4 p-4">
                            <label for="toggle-notify-disconnect" class="flex min-h-11 min-w-0 flex-1 cursor-pointer flex-col justify-center gap-0.5">
                                <span class="text-body font-medium text-text-primary">Peringatan saat session WhatsApp terputus</span>
                                <span class="text-caption text-text-muted">Tampilkan banner pengingat di dashboard ketika koneksi WAHA berhenti bekerja.</span>
                            </label>
                            <x-toggle id="toggle-notify-disconnect" wire:model="notifySessionDisconnected" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-border-default pt-4">
                    <x-button type="submit" variant="primary" class="max-md:min-h-11 max-md:w-full" wire:loading.attr="disabled">
                        Simpan preferensi
                    </x-button>
                </div>
            </form>

            <section class="flex flex-col gap-5 rounded-lg border border-status-danger/30 bg-bg-surface p-4 md:p-6">
                <div class="flex flex-col gap-1 border-b border-border-default pb-4">
                    <div class="flex items-center gap-2">
                        <x-icons.alert-circle class="size-5 text-status-danger" />
                        <h2 class="text-h2 font-semibold text-text-primary">Zona Bahaya</h2>
                    </div>
                    <p class="text-body text-text-muted">Tindakan di bawah ini bersifat permanen dan hanya berdampak pada akun Anda sendiri.</p>
                </div>

                <div class="flex flex-col gap-4">
                    <div class="flex flex-col justify-between gap-4 rounded-lg border border-border-default bg-bg-canvas/40 p-4 sm:flex-row sm:items-center">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-body font-medium text-text-primary">Bersihkan semua data</span>
                            <span class="text-caption text-text-muted">Hapus seluruh chat, pesan, link, lampiran file, dan tugas milik Anda. Akun dan sesi WhatsApp tetap ada.</span>
                        </div>
                        <x-button
                            variant="danger"
                            size="small"
                            icon="trash"
                            class="shrink-0 max-md:min-h-11"
                            @click="$dispatch('open-modal', 'confirm-clear-data')"
                        >
                            Bersihkan data
                        </x-button>
                    </div>

                    <div class="flex flex-col justify-between gap-4 rounded-lg border border-status-danger/30 bg-bg-canvas/40 p-4 sm:flex-row sm:items-center">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-body font-medium text-text-primary">Hapus akun permanen</span>
                            <span class="text-caption text-text-muted">Hapus akun beserta seluruh sesi WhatsApp dan data yang pernah tersimpan secara permanen.</span>
                        </div>
                        <x-button
                            variant="danger"
                            size="small"
                            icon="trash"
                            class="shrink-0 max-md:min-h-11"
                            @click="$dispatch('open-modal', 'confirm-delete-account')"
                        >
                            Hapus akun
                        </x-button>
                    </div>
                </div>
            </section>
        </div>

        <aside class="flex flex-col gap-6">
            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-4 md:p-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-h3 font-semibold text-text-primary">Koneksi WhatsApp</h2>
                    <x-badge tone="neutral">{{ $this->sessions->count() }} sesi</x-badge>
                </div>

                @if ($this->sessions->isEmpty())
                    <div class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-border-default bg-bg-canvas/40 p-6 text-center">
                        <x-icons.wifi-off class="size-6 text-text-muted" />
                        <p class="text-body font-medium text-text-primary">Belum ada akun terhubung</p>
                        <p class="text-caption text-text-muted">Hubungkan WhatsApp Anda melalui menu Koneksi untuk mulai melacak grup kuliah.</p>
                    </div>
                @else
                    <div class="flex flex-col gap-3">
                        @foreach ($this->sessions as $session)
                            @php
                                $isConnected = $session->status === 'connected';
                            @endphp
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-border-default bg-bg-raised p-3.5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-md {{ $isConnected ? 'bg-status-success/15 text-status-success' : 'bg-status-warning/15 text-status-warning' }}">
                                        @if ($isConnected)
                                            <x-icons.wifi class="size-4" />
                                        @else
                                            <x-icons.wifi-off class="size-4" />
                                        @endif
                                    </span>
                                    <div class="flex min-w-0 flex-col">
                                        <span class="truncate text-body font-medium text-text-primary">{{ $session->display_name ?: $session->session_name }}</span>
                                        <span class="truncate text-caption text-text-muted">{{ $session->connected_phone ? $this->formatPhone(explode('@', $session->connected_phone)[0]) : $session->session_name }}</span>
                                    </div>
                                </div>
                                <x-badge :tone="$isConnected ? 'success' : 'warning'" class="shrink-0">
                                    {{ $isConnected ? 'Terhubung' : 'Terputus' }}
                                </x-badge>
                            </div>
                        @endforeach
                    </div>
                @endif

                <a
                    href="{{ route('koneksi.index') }}"
                    class="inline-flex h-10 w-full max-md:min-h-11 items-center justify-center gap-2 rounded-md border border-border-default bg-bg-raised px-4 text-body font-medium text-text-primary transition-colors hover:bg-bg-hover"
                >
                    <x-icons.smartphone class="size-4" />
                    Kelola koneksi WhatsApp
                </a>
            </section>

            <section class="flex flex-col gap-4 rounded-lg border border-border-default bg-bg-surface p-4 md:p-6">
                <div class="flex items-center gap-2">
                    <x-icons.lock class="size-4 text-text-link" />
                    <h2 class="text-h3 font-semibold text-text-primary">Ringkasan Privasi</h2>
                </div>

                <div class="flex flex-col gap-3 text-body text-text-secondary">
                    <div class="flex items-start gap-2.5">
                        <x-icons.check-circle class="mt-0.5 size-4 shrink-0 text-status-success" />
                        <span>Mode <strong class="font-medium text-text-primary">hanya baca</strong>: WAhRapi tidak pernah mengirim atau membalas pesan WhatsApp.</span>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <x-icons.check-circle class="mt-0.5 size-4 shrink-0 text-status-success" />
                        <span>Seluruh chat, file, dan tugas diisolasi khusus untuk akun Anda sendiri.</span>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <x-icons.clock class="mt-0.5 size-4 shrink-0 text-text-link" />
                        <span>Retensi data aktif saat ini: <strong class="font-medium text-text-primary">{{ $this->retentionLabel() }}</strong>.</span>
                    </div>
                </div>
            </section>
        </aside>
    </div>

    <x-modal id="confirm-clear-data" class="max-lg:[&_[role=dialog]]:max-h-full max-lg:[&_[role=dialog]]:overflow-y-auto max-md:[&_[role=dialog]>div:last-child]:flex-wrap max-md:[&_button]:min-h-11 max-md:[&_input:not([type=checkbox])]:min-h-11" title="Bersihkan semua data?">
        Semua riwayat chat, pesan, link, lampiran file, dan tugas milik Anda akan dihapus permanen. Akun serta koneksi sesi WhatsApp Anda tidak ikut terhapus.

        <x-slot:actions>
            <x-button
                variant="secondary"
                @click="$dispatch('close-modal', 'confirm-clear-data')"
            >
                Batal
            </x-button>
            <x-button
                variant="danger"
                wire:click="clearUserData"
                wire:loading.attr="disabled"
            >
                Ya, bersihkan data
            </x-button>
        </x-slot:actions>
    </x-modal>

    <x-modal id="confirm-delete-account" class="max-lg:[&_[role=dialog]]:max-h-full max-lg:[&_[role=dialog]]:overflow-y-auto max-md:[&_[role=dialog]>div:last-child]:flex-wrap max-md:[&_button]:min-h-11 max-md:[&_input:not([type=checkbox])]:min-h-11" title="Hapus akun permanen?">
        <div class="flex flex-col gap-4">
            <p>Semua sesi WhatsApp, chat, file, tugas, dan akun Anda akan dihapus secara permanen dan tidak dapat dipulihkan.</p>
            <x-input
                id="settings-delete-confirm"
                label="Ketik HAPUS untuk konfirmasi"
                placeholder="HAPUS"
                wire:model="deleteConfirmation"
                :error="$errors->first('deleteConfirmation')"
            />
        </div>

        <x-slot:actions>
            <x-button
                variant="secondary"
                @click="$dispatch('close-modal', 'confirm-delete-account')"
            >
                Batal
            </x-button>
            <x-button
                variant="danger"
                wire:click="deleteAccount"
                wire:loading.attr="disabled"
            >
                Hapus akun saya
            </x-button>
        </x-slot:actions>
    </x-modal>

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
