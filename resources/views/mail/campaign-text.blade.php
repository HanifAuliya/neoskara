{!! $heading !!}

@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
@foreach ($products as $product)
- {!! $product['name'] !!} ({!! $product['price'] !!}): {!! $product['url'] !!}
@endforeach
@if ($buttonUrl && $buttonText)

{!! $buttonText !!}: {!! $buttonUrl !!}
@endif

--
{!! __('mail.footer.address') !!}
@if (filled($reason ?? null))
{!! $reason !!}
@endif
@if (filled($unsubscribeUrl ?? null))
{!! __('mail.footer.unsubscribe') !!}: {!! $unsubscribeUrl !!}
@endif
