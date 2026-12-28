<x-auth-layout title="Masukkan kode OTP">
    <a href="{{ route('login') }}"
        class="inline-flex min-h-11 items-center self-start rounded-md px-3 text-label text-text-primary transition-colors hover:bg-bg-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus-ring lg:min-h-8">
        ← Ubah nomor
    </a>

    <div class="flex flex-col gap-2">
        <p class="text-label text-text-link">Langkah 2 dari 2</p>
        <h1 class="text-h1 font-bold text-text-primary sm:text-display">Masukkan kode OTP</h1>
        <p class="text-body text-text-muted">Kode 6 digit sudah dikirim lewat WhatsApp ke <span class="whitespace-nowrap">{{ $maskedPhone }}</span>.</p>
    </div>

    <form method="POST" action="{{ route('login.verify') }}" class="flex flex-col gap-6"
        x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
        @csrf

        <x-otp-input size="large" name="code" :error="$errors->first('code') ?: $errors->first('phone')" autofocus />

        <x-button type="submit" size="large" class="w-full" x-bind:disabled="sending">
            <span x-text="sending ? 'Memverifikasi...' : 'Verifikasi & masuk'">Verifikasi &amp; masuk</span>
        </x-button>
    </form>

    <form method="POST" action="{{ route('login.resend') }}" class="flex justify-center"
        x-data="{
            remaining: {{ $resendIn }},
            init() {
                const endsAt = Date.now() + this.remaining * 1000;
                const timer = setInterval(() => {
                    this.remaining = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));
                    if (this.remaining === 0) clearInterval(timer);
                }, 1000);
            },
        }">
        @csrf

        <p class="text-body text-text-muted" x-show="remaining > 0">
            Kirim ulang kode dalam
            <span x-text="`${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`">{{ sprintf('%02d:%02d', intdiv($resendIn, 60), $resendIn % 60) }}</span>
        </p>

        <x-button type="submit" variant="ghost" class="min-h-11 lg:min-h-10" x-show="remaining === 0" x-cloak>Kirim ulang kode</x-button>
    </form>
</x-auth-layout>
