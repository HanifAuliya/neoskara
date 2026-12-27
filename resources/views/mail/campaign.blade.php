{{-- Email kampanye promo. Semua isi dari CMS di-escape; badan teks dipecah per paragraf. --}}
@extends('mail.layout')

@section('content')
    @if ($heroUrl)
        <tr>
            <td style="padding:0;">
                <img src="{{ $heroUrl }}" width="600" alt="{{ $heroAlt }}" style="display:block;width:100%;max-width:600px;height:auto;border:0;">
            </td>
        </tr>
    @endif
    <tr>
        <td class="px" style="padding:36px 40px 8px 40px;font-family:Arial,Helvetica,sans-serif;">
            <h1 class="heading" style="margin:0;font-size:38px;line-height:40px;font-weight:800;letter-spacing:-0.5px;text-transform:uppercase;color:#f1ece4;">{{ $heading }}</h1>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:16px 40px 8px 40px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:25px;color:#f1ece4;">
            @foreach ($paragraphs as $paragraph)
                <p style="margin:0 0 14px 0;">{!! nl2br(e($paragraph), false) !!}</p>
            @endforeach
        </td>
    </tr>

    @if ($products !== [])
        <tr>
            <td class="px" style="padding:8px 30px 8px 30px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @foreach (array_chunk($products, 2) as $row)
                        <tr>
                            @foreach ($row as $product)
                                <td class="product-cell" width="50%" valign="top" style="width:50%;padding:10px;">
                                    <a href="{{ $product['url'] }}" style="text-decoration:none;color:#f1ece4;">
                                        @if ($product['image'])
                                            <img src="{{ $product['image'] }}" width="250" alt="{{ $product['name'] }}" style="display:block;width:100%;height:auto;border:0;background-color:#1c1c1f;">
                                        @endif
                                        <p style="margin:12px 0 4px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:19px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#f1ece4;">{{ $product['name'] }}</p>
                                        <p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:19px;color:#f1ece4;">
                                            {{ $product['price'] }}
                                            @if ($product['compare_at'])
                                                <span style="color:#9b968e;text-decoration:line-through;margin-left:6px;">{{ $product['compare_at'] }}</span>
                                            @endif
                                        </p>
                                    </a>
                                </td>
                            @endforeach
                            @if (count($row) === 1)
                                <td class="product-cell" width="50%" style="width:50%;padding:10px;">&nbsp;</td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    @endif

    @if ($buttonUrl && $buttonText)
        <tr>
            <td class="px" style="padding:20px 40px 40px 40px;">
                @include('mail.partials.button', ['url' => $buttonUrl, 'text' => $buttonText])
            </td>
        </tr>
    @else
        <tr><td style="padding:0 0 24px 0;font-size:0;line-height:0;">&nbsp;</td></tr>
    @endif
@endsection
