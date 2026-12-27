{{--
    Template email brand Neoskara (gelap, streetwear). Gaya ditulis inline dan tata letak pakai tabel
    supaya tampil sama di Gmail, Outlook, dan aplikasi email HP. Lebar maks. 600px.
--}}
@php
    $bg = '#0b0b0c';
    $card = '#141416';
    $ink = '#f1ece4';
    $muted = '#9b968e';
    $line = '#2a2a2d';
@endphp
<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="dark">
    <meta name="supported-color-schemes" content="dark">
    <title>{{ $subjectLine ?? config('app.name') }}</title>
    <style>
        @media (max-width: 620px) {
            .container { width: 100% !important; }
            .px { padding-left: 20px !important; padding-right: 20px !important; }
            .product-cell { display: block !important; width: 100% !important; }
            .heading { font-size: 30px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:{{ $bg }};color:{{ $ink }};-webkit-text-size-adjust:100%;">
    @if (filled($preheader ?? null))
        {{-- Teks pratinjau di daftar kotak masuk; disembunyikan di badan email. --}}
        <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">{{ $preheader }}&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;&#8204;&nbsp;</div>
    @endif
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $bg }};">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;background-color:{{ $card }};border:1px solid {{ $line }};">
                    <tr>
                        <td class="px" style="padding:28px 40px;border-bottom:3px solid #e0301e;">
                            <a href="{{ $homeUrl ?? url('/') }}" style="text-decoration:none;">
                                <img src="{{ asset('images/brand/logo-white.png') }}" width="150" alt="{{ config('app.name') }}" style="display:block;width:150px;height:auto;border:0;outline:none;color:{{ $ink }};font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:800;letter-spacing:3px;">
                            </a>
                        </td>
                    </tr>

                    @yield('content')

                    <tr>
                        <td class="px" style="padding:28px 40px;border-top:1px solid {{ $line }};font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;color:{{ $muted }};">
                            <p style="margin:0 0 6px 0;">{{ __('mail.footer.address') }}</p>
                            @if (filled($reason ?? null))
                                <p style="margin:0 0 6px 0;">{{ $reason }}</p>
                            @endif
                            @if (filled($unsubscribeUrl ?? null))
                                <p style="margin:0;"><a href="{{ $unsubscribeUrl }}" style="color:{{ $ink }};text-decoration:underline;">{{ __('mail.footer.unsubscribe') }}</a></p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
