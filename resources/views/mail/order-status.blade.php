{{-- Email status pesanan: judul, pesan, resi (kalau dikirim), daftar barang, total, alamat, tombol lihat pesanan. --}}
@extends('mail.layout')

@section('content')
    <tr>
        <td class="px" style="padding:36px 40px 8px 40px;font-family:Arial,Helvetica,sans-serif;">
            <h1 class="heading" style="margin:0;font-size:34px;line-height:36px;font-weight:800;letter-spacing:-0.5px;text-transform:uppercase;color:#f1ece4;">{{ $heading }}</h1>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:16px 40px 0 40px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:25px;color:#f1ece4;">
            @foreach ($lines as $line)
                <p style="margin:0 0 14px 0;">{{ $line }}</p>
            @endforeach
        </td>
    </tr>

    @if ($tracking)
        <tr>
            <td class="px" style="padding:4px 40px 20px 40px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e0301e;">
                    <tr>
                        <td style="padding:16px 20px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:22px;color:#f1ece4;">
                            <p style="margin:0;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#9b968e;">{{ __('mail.order.tracking_label') }}</p>
                            <p style="margin:4px 0 0 0;font-size:18px;font-weight:700;">{{ $tracking['courier'] }} · <span style="font-family:'Courier New',Courier,monospace;letter-spacing:1px;">{{ $tracking['number'] }}</span></p>
                            @if ($tracking['url'])
                                <p style="margin:8px 0 0 0;"><a href="{{ $tracking['url'] }}" style="color:#f39a2b;">{{ __('mail.order.track') }}</a></p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    @endif

    <tr>
        <td class="px" style="padding:4px 40px 0 40px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:20px;color:#f1ece4;">
                @foreach ($items as $item)
                    <tr>
                        <td style="padding:12px 0;border-bottom:1px solid #2a2a2d;">
                            <p style="margin:0;font-weight:700;">{{ $item['name'] }}</p>
                            <p style="margin:2px 0 0 0;color:#9b968e;font-size:13px;">{{ $item['variant'] }}</p>
                        </td>
                        <td align="right" style="padding:12px 0 12px 12px;border-bottom:1px solid #2a2a2d;white-space:nowrap;font-weight:700;">{{ $item['total'] }}</td>
                    </tr>
                @endforeach
                @foreach ($summary as $label => $value)
                    <tr>
                        <td style="padding:8px 0 0 0;{{ $loop->last ? 'font-weight:700;font-size:16px;' : 'color:#9b968e;' }}">{{ $label }}</td>
                        <td align="right" style="padding:8px 0 0 12px;white-space:nowrap;{{ $loop->last ? 'font-weight:700;font-size:16px;' : '' }}">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:20px 40px 0 40px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:20px;color:#9b968e;">
            <p style="margin:0;">{{ __('mail.order.address_label') }}: {{ $address }}</p>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:24px 40px 28px 40px;">
            @include('mail.partials.button', ['url' => $actionUrl, 'text' => $actionText])
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:0 40px 32px 40px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:20px;color:#9b968e;">
            <p style="margin:0;">{{ $footnote }}</p>
        </td>
    </tr>
@endsection
