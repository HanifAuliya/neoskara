/*
 * Efek kecil untuk tampilan. Halaman tetap utuh tanpa JavaScript:
 * kelas .js baru dipasang di sini, jadi konten tidak tersembunyi kalau skrip gagal.
 */
function setupReveal() {
    const targets = document.querySelectorAll('[data-reveal]:not(.is-in)');

    if (!('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-in'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px' },
    );

    targets.forEach((el) => observer.observe(el));
}

document.documentElement.classList.add('js');

/*
 * Tanda foto sudah dimuat (untuk .img-skeleton). Event load tidak menggelembung, jadi didengar di fase capture;
 * foto yang sudah ada di cache (complete) ditandai langsung. Foto gagal dimuat juga ditandai supaya kilau berhenti.
 */
function markLoaded(img) {
    img.setAttribute('data-loaded', '');
}

document.addEventListener('load', (event) => {
    if (event.target instanceof HTMLImageElement) markLoaded(event.target);
}, true);
document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement) markLoaded(event.target);
}, true);

function markCompleteImages() {
    document.querySelectorAll('.img-skeleton img:not([data-loaded])').forEach((img) => {
        if (img.complete) markLoaded(img);
    });
}

document.addEventListener('DOMContentLoaded', markCompleteImages);
document.addEventListener('livewire:navigated', markCompleteImages);
document.addEventListener('DOMContentLoaded', setupReveal);
document.addEventListener('livewire:navigated', setupReveal);

// Kartu produk baru dari filter/paginasi Livewire juga perlu dimunculkan.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => {
        succeed(() => queueMicrotask(() => { setupReveal(); markCompleteImages(); }));
    });
});

/*
 * Editor visual CMS (admin/pages/editor). Pratinjau dimuat di iframe dari origin yang sama;
 * pesan dari iframe hanya diterima dari origin ini.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('pageEditor', (options = {}) => ({
        selectable: options.selectable !== false,
        // Editor tema bisa berpindah halaman pratinjau (beranda, shop, produk).
        urls: options.urls || {},
        page: Object.keys(options.urls || {})[0] || null,
        device: 'desktop',
        widths: { desktop: '100%', tablet: '768px', mobile: '390px' },
        other: null,
        loading: false,
        scroll: 0,
        last: null,

        init() {
            this.onMessage = (event) => {
                if (event.origin !== window.location.origin || !event.data || !event.data.neoskara) return;
                if (event.data.type === 'select' && this.selectable) {
                    this.other = null;
                    this.$wire.selectFromPreview(event.data.region || 'page', event.data.block, event.data.element || null);
                }
                if (event.data.type === 'ready') this.restore();
            };
            window.addEventListener('message', this.onMessage);
        },

        destroy() {
            window.removeEventListener('message', this.onMessage);
        },

        reload() {
            const frame = this.$refs.frame;
            if (!frame || !frame.contentWindow) return;
            this.scroll = frame.contentWindow.scrollY || 0;
            this.loading = true;
            frame.contentWindow.location.reload();
        },

        restore() {
            this.loading = false;
            const frame = this.$refs.frame;
            if (this.scroll) frame.contentWindow.scrollTo(0, this.scroll);
            if (this.last) this.post({ ...this.last, scroll: false });
        },

        highlight(detail) {
            this.last = detail;
            this.post(detail);
        },

        post(detail) {
            const frame = this.$refs.frame;
            if (!frame || !frame.contentWindow) return;
            frame.contentWindow.postMessage({ neoskara: true, type: 'highlight', ...detail }, window.location.origin);
        },
    }));

    // Paragraf dengan format sederhana. HTML disanitasi di server (App\Support\RichText) sebelum disimpan.
    window.Alpine.data('richText', (initial, model) => ({
        init() {
            this.$refs.editor.innerHTML = initial;
        },

        command(name) {
            document.execCommand(name);
            this.sync();
        },

        link(question) {
            const href = window.prompt(question, 'https://');
            if (!href) return;
            document.execCommand('createLink', false, href.trim());
            this.sync();
        },

        sync() {
            this.$wire.set(model, this.$refs.editor.innerHTML);
        },
    }));
});
