@extends('emails.layout')
@section('content')
@php
    $isPayout = $kind === 'payout';
@endphp
<div style="display:inline-block;background:{{ $isPayout ? '#e6f4ee' : '#fef3e7' }};color:{{ $isPayout ? '#14573F' : '#b45309' }};font-size:11px;font-weight:800;letter-spacing:0.08em;padding:5px 12px;border-radius:999px;margin-bottom:14px;">
    {{ $isPayout ? 'BUKTI PENCAIRAN PAYOUT' : 'BUKTI PENGEMBALIAN DANA (REFUND)' }}
</div>

<h1 style="margin:0 0 12px;font-size:20px;line-height:1.35;color:#0f3b2b;">Halo {{ $fullName }},</h1>

<p style="margin:0 0 16px;font-size:14px;line-height:1.65;color:#0f3b2b;">
    @if($isPayout)
        Dana pencairan (payout) untuk proyek <strong style="color:#14573F;">{{ $projectTitle }}</strong> telah berhasil ditransfer oleh tim admin SambungKarya.
    @else
        Dana pengembalian (refund) untuk proyek <strong style="color:#14573F;">{{ $projectTitle }}</strong> telah berhasil ditransfer oleh tim admin SambungKarya.
    @endif
</p>

<div style="background:#f8faf9;border:1px solid #d7e3dd;border-radius:12px;padding:14px 16px;margin:0 0 16px;">
    <table role="presentation" style="width:100%;border-collapse:collapse;font-size:13px;color:#0f3b2b;">
        @if($invoiceNo)
        <tr>
            <td style="padding:4px 0;color:#51665c;width:140px;">No. Invoice</td>
            <td style="padding:4px 0;font-weight:700;">{{ $invoiceNo }}</td>
        </tr>
        @endif
        <tr>
            <td style="padding:4px 0;color:#51665c;">Nominal</td>
            <td style="padding:4px 0;font-size:16px;font-weight:800;color:#14573F;">{{ $amountFormatted }}</td>
        </tr>
        @if($detailNote)
        <tr>
            <td style="padding:4px 0;color:#51665c;vertical-align:top;">{{ $isPayout ? 'Rekening Tujuan' : 'Alasan Refund' }}</td>
            <td style="padding:4px 0;font-weight:600;">{{ $detailNote }}</td>
        </tr>
        @endif
    </table>
</div>

@if($hasAttachment)
<p style="margin:0 0 18px;font-size:13px;line-height:1.6;color:#51665c;">
    Bukti transfer pembayaran telah kami lampirkan langsung pada email ini. Silakan periksa lampiran untuk mengunduh bukti transaksi.
</p>
@endif

@if($actionUrl)
<p style="margin:0 0 24px;">
    <a href="{{ $actionUrl }}" style="background:#14573F;color:#fff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:999px;display:inline-block;">
        {{ $isPayout ? 'Lihat Penghasilan' : 'Lihat Detail Kolaborasi' }}
    </a>
</p>
@endif

<p style="margin:0;font-size:13px;line-height:1.6;color:#51665c;border-top:1px solid #e6ece8;padding-top:14px;">
    Hormat kami,<br>
    <strong style="color:#0f3b2b;">Tim Super Admin SambungKarya</strong>
</p>
@endsection
