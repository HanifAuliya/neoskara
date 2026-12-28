{{-- Kode masuk 6 angka. Tanpa tautan: kode diketik di halaman yang sama tempat pembeli meminta. --}}
@extends('mail.layout')

@section('content')
    <tr>
        <td class="px" style="padding:36px 40px 8px 40px;font-family:Arial,Helvetica,sans-serif;">
            <h1 class="heading" style="margin:0;font-size:34px;line-height:36px;font-weight:800;letter-spacing:-0.5px;text-transform:uppercase;color:#f1ece4;">{{ $heading }}</h1>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:16px 40px 0 40px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:25px;color:#f1ece4;">
            <p style="margin:0 0 14px 0;">{{ $line }}</p>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:8px 40px 28px 40px;">
            <p style="margin:0;display:inline-block;padding:14px 22px;background:#141416;border:1px solid #333;font-family:'Courier New',Courier,monospace;font-size:34px;line-height:38px;font-weight:700;letter-spacing:10px;color:#f1ece4;">{{ $code }}</p>
        </td>
    </tr>
    <tr>
        <td class="px" style="padding:0 40px 32px 40px;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:20px;color:#9b968e;">
            <p style="margin:0;">{{ $footnote }}</p>
        </td>
    </tr>
@endsection
