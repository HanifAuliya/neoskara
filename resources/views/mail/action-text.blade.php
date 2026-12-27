{{-- Versi teks biasa: tidak di-escape HTML supaya tautan dengan & tetap utuh. --}}
{!! $heading !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
{!! $actionText !!}: {!! $actionUrl !!}

@if (filled($footnote ?? null))
{!! $footnote !!}

@endif
--
{!! __('mail.footer.address') !!}
