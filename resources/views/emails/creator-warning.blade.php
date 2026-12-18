@extends('emails.layout')
@section('content')
<div style="display:inline-block;background:#fdecec;color:#b42318;font-size:11px;font-weight:800;letter-spacing:0.08em;padding:5px 12px;border-radius:999px;margin-bottom:14px;">
    PERINGATAN RESMI TIM SAMBUNGKARYA
</div>

<h1 style="margin:0 0 12px;font-size:20px;line-height:1.35;color:#0f3b2b;">Halo {{ $fullName }},</h1>

@if($projectTitle)
<p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#51665c;">
    Proyek terkait: <strong style="color:#0f3b2b;">{{ $projectTitle }}</strong>
</p>
@endif

<div style="background:#fff9f1;border:1px solid #f5d0a9;border-left:4px solid #f58a2e;border-radius:12px;padding:14px 16px;margin:0 0 16px;">
    <div style="font-size:11px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#b45309;margin-bottom:4px;">Alasan Peringatan</div>
    <div style="font-size:15px;font-weight:700;color:#0f3b2b;">{{ $reason }}</div>
</div>

<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#0f3b2b;white-space:pre-line;">{{ $messageBody }}</p>

<p style="margin:0 0 22px;font-size:13px;line-height:1.6;color:#51665c;">
    Apabila ada kendala teknis di lapangan, segera komunikasikan dengan pihak UMKM atau balas koordinasi dengan tim admin SambungKarya melalui WhatsApp agar solusi terbaik bisa segera disepakati.
</p>

<p style="margin:0 0 24px;">
    <a href="{{ $jobsUrl }}" style="background:#14573F;color:#fff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px;display:inline-block;">Buka Pekerjaan Saya</a>
</p>

<p style="margin:0;font-size:13px;line-height:1.6;color:#51665c;border-top:1px solid #e6ece8;padding-top:14px;">
    Hormat kami,<br>
    <strong style="color:#0f3b2b;">Tim Super Admin SambungKarya</strong>
</p>
@endsection
