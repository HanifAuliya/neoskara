{{--
    Hanya di pratinjau CMS (iframe editor). Klik pada blok/elemen dikirim ke editor lewat postMessage
    (hanya ke origin yang sama), tautan & form tidak dijalankan, dan editor bisa menandai blok terpilih.
--}}
<style>
    [data-block-id] { cursor: pointer; }
    [data-block-id]:hover { outline: 2px dashed color-mix(in srgb, var(--color-flame) 75%, transparent); outline-offset: -2px; }
    [data-element-id]:hover { outline: 2px dashed var(--color-flame); outline-offset: 3px; }
    [data-block-id].preview-selected { outline: 3px solid var(--color-flame) !important; outline-offset: -3px; }
    [data-element-id].preview-selected { outline: 3px solid var(--color-flame) !important; outline-offset: 3px; }
    [data-block-hidden] { opacity: 0.35; }
</style>
<script>
    (() => {
        const send = (message) => window.parent.postMessage({ neoskara: true, ...message }, window.location.origin);

        document.addEventListener('click', (event) => {
            // Tombol tetap menjalankan efek Alpine (menu, filter), tapi tidak berpindah halaman / mengirim form.
            event.preventDefault();

            const block = event.target.closest('[data-block-id]');
            if (!block) return;
            const element = event.target.closest('[data-element-id]');

            send({
                type: 'select',
                region: block.dataset.blockRegion,
                block: block.dataset.blockId,
                element: element && block.contains(element) ? element.dataset.elementId : null,
            });
        }, true);

        document.addEventListener('submit', (event) => event.preventDefault(), true);

        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin || !event.data || !event.data.neoskara) return;
            if (event.data.type !== 'highlight') return;

            document.querySelectorAll('.preview-selected').forEach((node) => node.classList.remove('preview-selected'));
            const selector = event.data.element
                ? `[data-element-id="${CSS.escape(event.data.element)}"]`
                : event.data.block ? `[data-block-id="${CSS.escape(event.data.block)}"]` : null;
            const node = selector ? document.querySelector(selector) : null;
            if (!node) return;
            node.classList.add('preview-selected');
            if (event.data.scroll) node.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        send({ type: 'ready' });
    })();
</script>
