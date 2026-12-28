<?php
use App\Models\WhatsappSession;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Computed]
    public function sessions()
    {
        $user = Auth::user();
        return WhatsappSession::query()
            ->where('user_id', $user->id)
            ->orderBy('connected_at', 'desc')
            ->orderBy('display_name', 'desc')
            ->paginate(6);
    }
};
?>

<div class="flex flex-col gap-4 mt-6">
    @forelse($this->sessions as $session)
        <x-connected-account class="flex-1"
            :session_name="$session->session_name"
            :display_name="$session->display_name"
            :phone="$session->connected_phone ? Str::before($session->connected_phone, '@') : 'Tidak terhubung'"
            :status="$session->status"
            :group="$session->chats()->tracked()->where('type', 'group')->count()"
            :contact="$session->chats()->tracked()->where('type', 'contact')->count()"
            :time="$session?->connected_at?->locale('id')?->diffForHumans() ?: 'belum pernah'"
        />
    @empty
        <div class="flex flex-col items-center gap-3 mt-6 rounded-lg border border-border-default bg-bg-surface p-4 text-center sm:p-6">
            <h4 class="flex-1 text-body font-medium">Belum ada akun terhubung</h4>
            <p class="flex-1 text-body text-text-muted">Tambahkan akun pertama untuk mulai melacak chat WhatsApp.</p>
            <x-button icon="plus" class="min-h-11 lg:min-h-10" x-data @click="window.location.href = '{{ route('koneksi.create') }}'">Tambahkan Akun</x-button>
        </div>
    @endforelse
</div>
