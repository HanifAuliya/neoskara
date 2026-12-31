{{-- Versi teks biasa: tidak di-escape HTML supaya tautan dengan & tetap utuh. --}}
{!! $heading !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
@if ($tracking)
{!! __('mail.order.tracking_label') !!}: {!! $tracking['courier'] !!} {!! $tracking['number'] !!}
@if ($tracking['url'])
{!! __('mail.order.track') !!}: {!! $tracking['url'] !!}
@endif

@endif
@foreach ($items as $item)
- {!! $item['name'] !!} ({!! $item['variant'] !!}): {!! $item['total'] !!}
@endforeach

@foreach ($summary as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach

{!! __('mail.order.address_label') !!}: {!! $address !!}

{!! $actionText !!}: {!! $actionUrl !!}

{!! $footnote !!}

--
{!! __('mail.footer.address') !!}
