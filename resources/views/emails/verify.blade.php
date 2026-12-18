@extends('emails.layout')
@section('content')
<h1 style="margin:0 0 8px;font-size:20px;">Selamat datang di SambungKarya</h1>
<p style="line-height:1.6;">Halo {{ $name }}, satu langkah lagi. Verifikasi email Anda untuk mengaktifkan akun.</p>
<p style="margin:20px 0;"><a href="{{ $url }}" style="background:#14573F;color:#fff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px;display:inline-block;">Verifikasi email</a></p>
<p style="font-size:13px;color:#51665c;">Jika Anda tidak mendaftar, abaikan email ini.</p>
@endsection
