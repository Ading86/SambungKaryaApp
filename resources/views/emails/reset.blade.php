@extends('emails.layout')
@section('content')
<h1 style="margin:0 0 8px;font-size:20px;color:#0f3b2b;">Buat kata sandi baru</h1>
<p style="line-height:1.6;color:#0f3b2b;">Halo <strong>{{ $name }}</strong>, kami menerima permintaan untuk membuat kata sandi baru akun SambungKarya Anda. Klik tombol di bawah ini (tautan berlaku selama <strong>{{ $minutes }} menit</strong>):</p>
<p style="margin:22px 0;"><a href="{{ $url }}" style="background:#14573F;color:#fff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px;display:inline-block;">Buat kata sandi baru</a></p>
<p style="font-size:12px;color:#51665c;line-height:1.6;word-break:break-all;">Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:<br><a href="{{ $url }}" style="color:#14573F;">{{ $url }}</a></p>
<p style="font-size:13px;color:#51665c;line-height:1.6;">Jika Anda tidak memintanya, abaikan email ini. Kata sandi Anda tidak berubah.</p>
@endsection
