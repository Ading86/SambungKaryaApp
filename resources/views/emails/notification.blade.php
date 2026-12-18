@extends('emails.layout')
@section('content')
<h1 style="margin:0 0 8px;font-size:20px;">{{ $title }}</h1>
<p style="margin:0 0 16px;line-height:1.6;">Halo {{ $name }},<br>{{ $body }}</p>
@if($url)<p style="margin:20px 0 0;"><a href="{{ $url }}" style="background:#14573F;color:#fff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px;display:inline-block;">Buka SambungKarya</a></p>@endif
@endsection
