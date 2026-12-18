@extends('emails.layout')
@section('content')
<h1 style="margin:0 0 8px;font-size:20px;color:#0f3b2b;">Verifikasi Email Anda</h1>
<p style="margin:0 0 16px;line-height:1.6;color:#0f3b2b;">
    Halo <strong>{{ $name }}</strong>, gunakan kode OTP 6 digit di bawah ini untuk memverifikasi alamat email akun SambungKarya Anda:
</p>
<div style="margin:22px 0;padding:18px 20px;background:#eef5ec;border:1px solid #ddebdd;border-radius:16px;text-align:center;">
    <span style="display:inline-block;font-family:'Courier New',Courier,monospace;font-size:32px;font-weight:800;letter-spacing:10px;color:#14573f;">{{ $code }}</span>
</div>
<p style="margin:0 0 10px;font-size:14px;line-height:1.6;color:#0f3b2b;">
    Kode ini berlaku selama <strong>{{ $expiresMinutes }} menit</strong> dan hanya dapat digunakan <strong>satu kali</strong>.
</p>
<p style="margin:0;font-size:13px;line-height:1.6;color:#51665c;">
    Demi keamanan akun, jangan bagikan kode OTP ini kepada siapa pun termasuk pihak yang mengaku dari SambungKarya. Jika Anda tidak merasa mendaftar, abaikan email ini.
</p>
@endsection
