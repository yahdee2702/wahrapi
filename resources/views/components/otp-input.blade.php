@props([
    'label' => null,
    'helper' => null,
    'error' => null,
    'cells' => 6,
    'name' => 'otp',
    'size' => 'medium', // large | medium
    'autofocus' => false,
])

<div
    data-otp-container
    {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1']) }}
>
    @if ($label)
        <span class="text-label font-medium text-text-secondary">{{ $label }}</span>
    @endif

    {{-- Hidden input untuk menampung gabungan semua digit saat form di-submit --}}
    <input type="hidden" name="{{ $name }}" data-otp-value {{ $attributes->except(['class', 'name', 'id']) }}>

    <div class="flex {{ $size === 'large' ? 'justify-center gap-2 sm:gap-3' : 'gap-2' }}">
        @for ($i = 1; $i <= $cells; $i++)
            <input
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="{{ $i === 1 ? $cells : 1 }}"
                @if ($autofocus && $i === 1) autofocus @endif
                autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
                aria-label="Digit OTP {{ $i }}"
                data-otp-input
                class="{{ $size === 'large' ? 'h-14 w-full min-w-0 max-w-12' : 'size-12' }} rounded-md border bg-bg-raised text-center text-h2 font-semibold text-text-primary focus:outline-none focus:ring-2 focus:ring-focus-ring {{ $error ? 'border-status-danger' : 'border-border-default' }}"
            >
        @endfor
    </div>

    @if ($error)
        <p class="text-caption text-status-danger">{{ $error }}</p>
    @elseif ($helper)
        <p class="text-caption text-text-muted">{{ $helper }}</p>
    @endif
</div>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-otp-container]').forEach((container) => {
                const inputs = Array.from(container.querySelectorAll('[data-otp-input]'));
                const hiddenInput = container.querySelector('[data-otp-value]');

                const syncValue = () => {
                    if (hiddenInput) {
                        hiddenInput.value = inputs.map((el) => el.value).join('');
                        hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                };

                inputs.forEach((input, index) => {
                    // Saat mengetik atau memasukkan karakter
                    input.addEventListener('input', (e) => {
                        const value = e.target.value.replace(/\D/g, '');

                        // Isi otomatis kode OTP memasukkan semua digit ke satu sel
                        if (value.length === inputs.length) {
                            inputs.forEach((el, i) => el.value = value[i]);
                            syncValue();
                            inputs[inputs.length - 1].focus();

                            return;
                        }

                        e.target.value = value ? value[value.length - 1] : '';

                        syncValue();

                        if (e.target.value && index < inputs.length - 1) {
                            inputs[index + 1].focus();
                        }
                    });

                    // Navigasi Backspace dan tombol panah
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Backspace') {
                            if (!input.value && index > 0) {
                                e.preventDefault();
                                inputs[index - 1].value = '';
                                inputs[index - 1].focus();
                                syncValue();
                            }
                        } else if (e.key === 'ArrowLeft' && index > 0) {
                            e.preventDefault();
                            inputs[index - 1].focus();
                        } else if (e.key === 'ArrowRight' && index < inputs.length - 1) {
                            e.preventDefault();
                            inputs[index + 1].focus();
                        }
                    });

                    // Select teks saat fokus supaya menimpa angka lama dengan mudah
                    input.addEventListener('focus', () => {
                        input.select();
                    });

                    // Dukungan paste kode OTP langsung (misal: "123456")
                    input.addEventListener('paste', (e) => {
                        e.preventDefault();
                        const pasted = (e.clipboardData || window.clipboardData)
                            .getData('text')
                            .replace(/\D/g, '')
                            .slice(0, inputs.length);

                        if (!pasted) return;

                        pasted.split('').forEach((char, i) => {
                            if (inputs[i]) {
                                inputs[i].value = char;
                            }
                        });

                        syncValue();

                        const nextIndex = Math.min(pasted.length, inputs.length - 1);
                        inputs[nextIndex].focus();
                    });
                });
            });
        });
    </script>
@endonce
