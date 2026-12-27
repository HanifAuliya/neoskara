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
document.addEventListener('DOMContentLoaded', setupReveal);
document.addEventListener('livewire:navigated', setupReveal);

// Kartu produk baru dari filter/paginasi Livewire juga perlu dimunculkan.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ succeed }) => {
        succeed(() => queueMicrotask(setupReveal));
    });
});
