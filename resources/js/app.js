//

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';
import { postForRedirect } from './helper';

window.postForRedirect = postForRedirect;

function listenForSessionDisconnects() {
    const userId = window.wahrapiUserId;
    const container = document.getElementById('realtime-notifications');

    if (!userId || !window.Echo || !container) return;

    window.Echo.private(`users.${userId}`).listen('.whatsapp.session.disconnected', (event) => {
        const toast = document.createElement('div');
        toast.setAttribute('role', 'alert');
        toast.className = 'flex items-start gap-3 rounded-lg border border-status-warning/30 bg-bg-surface p-4 shadow-lg';

        const content = document.createElement('div');
        content.className = 'min-w-0 flex-1';

        const title = document.createElement('p');
        title.className = 'text-label font-medium text-status-warning';
        title.textContent = 'Koneksi WhatsApp terputus';

        const message = document.createElement('p');
        message.className = 'mt-1 text-body text-text-primary';
        message.textContent = `Akun ${event.display_name} terputus. Buka Koneksi untuk menghubungkannya kembali.`;

        const link = document.createElement('a');
        link.href = container.dataset.connectionUrl;
        link.className = 'mt-2 inline-block text-label text-text-link hover:underline';
        link.textContent = 'Buka Koneksi';

        const dismiss = document.createElement('button');
        dismiss.type = 'button';
        dismiss.className = 'rounded-sm p-1 text-text-muted hover:text-text-primary';
        dismiss.setAttribute('aria-label', 'Tutup peringatan');
        dismiss.textContent = '×';
        dismiss.addEventListener('click', () => toast.remove());

        content.append(title, message, link);
        toast.append(content, dismiss);
        container.prepend(toast);
    });
}

document.addEventListener('DOMContentLoaded', listenForSessionDisconnects);
