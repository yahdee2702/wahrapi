export async function postForRedirect(url) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        });

        if (response.redirected || response.ok) {
            window.location.href = response.url;
        }
    } catch (err) {
        this.error = 'Gagal melanjutkan ke tahap berikutnya.';
    }
}
