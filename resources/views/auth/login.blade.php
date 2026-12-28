<x-auth-layout title="Masuk">
    <div class="flex flex-col gap-2">
        <p class="text-label text-text-link">Langkah 1 dari 2</p>
        <h1 class="text-h1 font-bold text-text-primary sm:text-display">Masuk ke WAhRapi</h1>
        <p class="text-body text-text-muted">Gunakan nomor yang terhubung dengan WhatsApp Anda.</p>
    </div>

    <form method="POST" action="{{ route('login.send') }}" class="flex flex-col gap-6"
        x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
        @csrf

        <x-phone-input size="large" id="phone" name="phone" label="Nomor WhatsApp" placeholder="812 3456 7890"
            helper="Kode OTP akan dikirim ke nomor ini." :error="$errors->first('phone')"
            :value="Str::chopStart((string) old('phone'), '62')"
            inputmode="numeric" autocomplete="tel-national" required autofocus />

        <x-button type="submit" size="large" class="w-full" x-bind:disabled="sending">
            <span x-text="sending ? 'Mengirim kode...' : 'Kirim kode OTP'">Kirim kode OTP</span>
        </x-button>
    </form>

    <p class="text-center text-caption text-text-muted">
        Dengan masuk, Anda menyetujui Ketentuan Layanan dan Kebijakan Privasi.
    </p>
</x-auth-layout>
