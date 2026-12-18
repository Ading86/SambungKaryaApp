{{-- Catatan: email client tidak mendukung CSS variable, jadi warna di template email ditulis inline (pengecualian aturan token). --}}
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#fff9f1;font-family:Manrope,Arial,sans-serif;color:#0f3b2b;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr><td align="center" style="padding:24px 12px;">
<table width="560" cellpadding="0" cellspacing="0" role="presentation" style="max-width:560px;width:100%;">
<tr><td style="padding:0 0 16px;font-size:22px;font-weight:800;color:#14573F;">Sambung<span style="color:#f58a2e;">Karya</span><div style="font-size:10px;letter-spacing:2px;color:#51665c;font-weight:600;">CONNECT · CREATE · GROW</div></td></tr>
<tr><td style="background:#ffffff;border-radius:20px;padding:28px;box-shadow:0 8px 24px rgba(15,59,43,.06);">@yield('content')</td></tr>
<tr><td style="padding:16px 8px;font-size:12px;color:#51665c;">Email ini dikirim otomatis oleh SambungKarya. Anda bisa mematikan notifikasi email di Pengaturan Akun.<br>© {{ date('Y') }} SambungKarya · Kota &amp; Kabupaten Bogor</td></tr>
</table></td></tr></table></body></html>
