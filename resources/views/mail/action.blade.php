{{-- Email transaksional berisi satu tombol: verifikasi akun, reset password, konfirmasi newsletter. --}}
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
    <tr>
        <td class="px" style="padding:12px 40px 32px 40px;">
            @include('mail.partials.button', ['url' => $actionUrl, 'text' => $actionText])
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:0 40px 32px 40px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:20px;color:#9b968e;">
            @if (filled($footnote ?? null))
                <p style="margin:0 0 10px 0;">{{ $footnote }}</p>
            @endif
            <p style="margin:0;">{{ __('mail.fallback_link') }}<br><a href="{{ $actionUrl }}" style="color:#f39a2b;word-break:break-all;">{{ $actionUrl }}</a></p>
        </td>
    </tr>
@endsection
