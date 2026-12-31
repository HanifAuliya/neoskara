{{-- Ikon media sosial sederhana (garis), ikut warna teks. $platform dari BlockSchema::SOCIAL_PLATFORMS. --}}
<svg class="{{ $class ?? 'size-6' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($platform)
        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4.2" /><circle cx="17.4" cy="6.6" r="0.9" fill="currentColor" stroke="none" />
            @break
        @case('youtube')
            <rect x="2.5" y="5.5" width="19" height="13" rx="4" /><path d="m10 9.2 5 2.8-5 2.8Z" fill="currentColor" />
            @break
        @case('facebook')
            <circle cx="12" cy="12" r="9.5" /><path d="M13.4 21.4v-7.6h2.4l.4-2.8h-2.8V9.3c0-.8.3-1.4 1.4-1.4h1.5V5.4a19 19 0 0 0-2.2-.1c-2.2 0-3.6 1.3-3.6 3.7V11H8.1v2.8h2.4v7.6" />
            @break
        @case('tiktok')
            <path d="M14.5 3v11.2a3.8 3.8 0 1 1-3.8-3.8" /><path d="M14.5 3c.4 2.6 2.1 4.3 4.8 4.6" />
            @break
        @case('threads')
            <path d="M17.6 8.4C16.7 5.6 14.6 4 11.9 4 7.6 4 5 7.1 5 12s2.6 8 6.9 8c3.6 0 6.1-2.1 6.1-5.1 0-2.6-1.9-4.3-5-4.3-2.3 0-3.8 1.2-3.8 2.9 0 1.5 1.2 2.6 3 2.6 2.6 0 3.8-2 3.8-5.6" />
            @break
        @case('x')
            <path d="M4 4l16 16M20 4 4 20" />
            @break
        @case('whatsapp')
            <path d="M4.5 19.5 5.6 16A8.5 8.5 0 1 1 8.4 18.6Z" /><path d="M9.2 8.6c.2-.5.5-.5.8-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2 0 .5-.1.6l-.5.6c-.1.2-.1.4 0 .5.6 1 1.4 1.8 2.4 2.4.2.1.4.1.5 0l.6-.5c.2-.2.4-.2.6-.1l1.7.7c.3.1.4.3.4.5v.5c0 .3 0 .6-.5.8-.9.5-2.4.4-4.3-.9a10 10 0 0 1-3.2-3.4c-.9-1.6-.9-2.7-.1-3.3Z" fill="currentColor" stroke="none" />
            @break
    @endswitch
</svg>
