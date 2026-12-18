# SambungKarya: PLAN.md (Fase 1)

> Connect · Create · Grow. Marketplace UMKM × talenta kreatif digital (UMKM: Kota & Kabupaten Bogor · Kreator: seluruh Jabodetabek).
> Status: **DIKONFIRMASI (revisi final) · SELURUH FASE SUDAH DITULIS** (lihat README untuk status verifikasi). Semua keputusan di bagian 12 dan DECISIONS.md berstatus Final.

---

## 1. Ringkasan Arah Visual (hasil membaca 2 mockup)

Karakter yang dipertahankan: hijau hutan tua + krem hangat + satu aksen oranye, kartu putih radius besar, tombol pill, headline tebal dengan satu kata oranye, siluet Bogor (Tugu Kujang + Gunung Salak), blob organik, foto orang Indonesia.

### Perbaikan terhadap mockup (supaya lebih profesional & sesuai aturan bisnis)
| # | Di mockup | Masalah | Keputusan |
|---|-----------|---------|-----------|
| 1 | Landing punya 4 kartu termasuk **Photographer** | Melanggar aturan: hanya 3 kategori | Jadi 3 kartu, lebih lebar, dari DB |
| 2 | Kartu statistik ke-4 pakai sparkline **ungu** | Palet hanya 1 aksen, hindari ungu | Ganti hijau terang/teal-hijau + ikon centang |
| 3 | Label Inggris (Discover Talents, How It Works, Graphic Designer) | UMKM awam | Semua Bahasa Indonesia ("Temukan Talenta", "Cara Kerja", "Desain Grafis") |
| 4 | Tanggal "8 Des 2025" & angka statis | Harus dari DB | Dinamis |
| 5 | Teks oranye kecil di atas krem | Kontras < AA | Oranye terang hanya untuk fill/headline besar; teks kecil pakai `accent-700` |
| 6 | Kartu "Menunggu Verifikasi" memakai kategori "Fotografi" | Bukan kategori sah | Pakai 3 kategori resmi |
| 7 | Dashboard admin padat | Kurang hierarki | Baris 1 KPI, baris 2 tren+wilayah, baris 3 tindakan. Badge angka di menu "perlu tindakan" |
| 8 | Tidak ada state kosong/error/loading | Wajib | Skeleton, empty-state ber-ilustrasi lanskap, error ramah + tombol "Coba lagi" |
| 9 | Hero hanya statis | Kurang bukti sosial | Tambah strip angka nyata (UMKM, kreator, proyek selesai) + testimoni dari DB |
| 10 | Navbar banyak item | Mobile | Drawer penuh di mobile, selector wilayah masuk drawer |

---

## 2. Design Tokens

CSS variable di `resources/css/tokens.css`, dipetakan ke `tailwind.config.js`. **Tidak ada hex di view.**

```
Warna
--color-forest-900: #0F3B2B   /* judul gelap */
--color-forest-700: #14573F   /* primer, sidebar, tombol, footer */
--color-forest-600: #1B6B4E   /* hover */
--color-forest-500: #2E8560   /* sparkline/grafik sekunder */
--color-mint-100:   #DDEBDD   /* blok section, ikon bg, eyebrow */
--color-mint-50:    #EEF5EC
--color-cream-50:   #FFF9F1   /* latar halaman */
--color-cream-100:  #FBF1E1
--color-accent-500: #F58A2E   /* aksen oranye (fill, kata sorot) */
--color-accent-400: #F4A340   /* hover/blob */
--color-accent-700: #B85A0B   /* teks oranye kecil (AA di atas krem/putih) */
--color-ink-600:    #51665C   /* teks sekunder abu-hijau (AA) */
--color-ink-400:    #8A9A91   /* placeholder/ikon pasif (bukan teks utama) */
--color-line:       #E6E9E0   /* border halus */
--color-white:      #FFFFFF

Status (variasi palet + ikon + label, tidak hanya warna)
success: forest-700 / mint-100  · centang
warning: accent-700 / cream-100 · jam
danger : #B3372B / #FBE9E6      · silang
info   : #2F6B7A / #E3F0F2      · info
neutral: ink-600 / #EEF1EC      · titik

Tipografi: Plus Jakarta Sans (400/500/600/700/800), self-host via @fontsource, Vite.
  display 56/60 (mobile 36/40) · h1 40 · h2 30 · h3 22 · body 16/26 · small 14 (min untuk metadata)
Radius: sm 10 · md 16 · lg 24 · pill 999
Shadow: card 0 1px 2px rgba(15,59,43,.04), 0 8px 24px rgba(15,59,43,.06) · hover +4px lift
Spacing: skala 4px. Container 1200px (landing), 1440 (admin).
Motion: 200–300ms, ease-out; reveal on scroll (IntersectionObserver); count-up; semua mati di prefers-reduced-motion.
Breakpoint: 360 / 768 / 1024 / 1440 (mobile-first)
Ikon: Lucide inline SVG via Blade component <x-icon name="..."/> (tanpa emoji)
```

Aset dekoratif yang dibuat sendiri sebagai SVG: blob organik, dedaunan, siluet lanskap Bogor (3 varian: banner, kartu sidebar, footer), pola batik halus untuk empty state.
Foto: file nyata di `storage/app/seed-media` (dibutuhkan dari Anda, lihat pertanyaan #6).

---

## 3. Sitemap per Role

### Publik (guest)
`/` Landing · `/jelajahi` (proyek) · `/proyek/{slug}` · `/kreator` · `/kreator/{username}` (profil publik) · `/umkm` · `/cara-kerja` · `/tentang` · `/blog` (statis sederhana, lihat #8) · `/masuk` `/daftar` `/lupa-password` `/reset-password/{token}` · `/auth/google/*` · `/pilih-peran`

### Super Admin: `/admin` (6 menu sidebar, sesuai mockup)
1. **Dashboard** (beranda)
2. **Manajemen UMKM**: daftar · detail · tambah · ubah · verifikasi · suspend · hapus
3. **Manajemen Kreator**: daftar (filter kategori/wilayah) · detail + portofolio · tambah · ubah · verifikasi · suspend · hapus
4. **Manajemen Proyek**: daftar · detail (pelamar, kolaborasi) · sembunyikan · tutup paksa
5. **Manajemen Wilayah**: CRUD wilayah
6. **Ulasan & Laporan**: tab Ulasan / Laporan Masalah / Transaksi & Payout / Ekspor
7. **Pengaturan**: fee, auto-confirm, require_verification, 3 kategori

> Mockup punya 6 menu; "Transaksi & Payout" saya gabung ke "Ulasan & Laporan" sebagai tab "Keuangan" atau jadi menu ke-7 (lihat #4).

### UMKM: `/umkm` (maks 6 menu)
Beranda · Proyek Saya · Pelamar · Kolaborasi · Pembayaran · Profil Bisnis
(Ulasan = bagian dalam Kolaborasi yang selesai + tab di Profil Bisnis, supaya menu tetap 6.)

### Talenta: layout publik, **tanpa sidebar & tanpa dashboard**
Navbar: Jelajahi Proyek · Lamaran Saya · Pekerjaan Saya · lonceng · avatar-menu (Profil & Portofolio, Penghasilan, Pengaturan Akun, Keluar)
Rute: `/talenta/jelajahi` (landing setelah login) · `/talenta/lamaran` · `/talenta/pekerjaan` · `/talenta/profil` · `/talenta/portofolio` · `/talenta/onboarding` · `/talenta/penghasilan` · `/talenta/notifikasi`

---

## 4. User Flow Utama

```
Daftar (Google/email) → [pilih peran] → verifikasi email → (admin verifikasi: pending)
UMKM : lengkapi profil → wizard proyek → published → terima lamaran → bandingkan → shortlist → pilih
       → bayar Midtrans → (webhook) collab active → terima hasil / minta revisi → konfirmasi → ulasan
Talenta: onboarding profil → jelajah → lamar (pesan + portofolio, tanpa harga) → diterima
       → (UMKM bayar) → kerjakan → kirim hasil → revisi? → selesai → payout
Admin  : verifikasi akun → moderasi proyek/ulasan/laporan → proses payout
```

Alur debug "lamar terkunci": tombol disabled + panel "Yang masih kurang" (checklist: foto, bio, kategori, wilayah, ≥1 portofolio, verifikasi akun) tiap item ada tautan ke langkahnya.

---

## 5. State Machine

**Project**: `draft → published → in_progress → completed | closed | cancelled`
- published → in_progress: saat talenta pertama diterima. Otomatis **"terisi"** (lamaran ditutup) ketika accepted_count = talent_needed.
- `apply_until` (batas lamaran) ≠ `deadline` (batas penyerahan hasil). Scheduler `projects:close-expired` memakai `apply_until`:
  - apply_until lewat & ≥1 talenta diterima → `in_progress` (accepted_count boleh < talent_needed); UMKM bisa menutup rekrutmen atau memperpanjang apply_until.
  - apply_until lewat & belum ada yang diterima → `closed`.
- in_progress → completed: semua collaboration completed.
- Proyek dengan talenta diterima: `budget_per_talent` & `talent_needed` terkunci.
- Admin: sembunyikan (`is_hidden`), tutup paksa (→ closed/cancelled + log).

**Application**: `submitted → shortlisted → accepted | rejected | withdrawn` (shortlisted opsional; submitted bisa langsung accepted/rejected). Unique (project_id, talent_id).

**Collaboration**: `awaiting_payment → active → submitted → revision_requested ⇄ submitted → completed`
- revisi maks `settings.max_revisions` (default 2).
- auto-confirm: submitted > N hari tanpa respons → completed (scheduler).
- "Laporkan masalah" membuat `issue_reports` (open→reviewing→resolved), dana ditahan selama laporan terbuka.

**Payment**: `pending → paid | expired | failed | cancelled → refunded(opsional)`
**Payout**: `queued → processing → transferred | failed`

Semua transisi lewat `*StateService` + Enum `canTransitionTo()`; tiap transisi menulis `activity_logs` (actor, subject, from, to, meta).

---

## 6. ERD (urutan migrasi, satu file = satu tabel)

Urutan: users · password_reset_tokens · sessions · cache · jobs · failed_jobs · regions · categories · business_types · umkm_profiles · talent_profiles · portfolio_items · **portfolio_media***· projects · **project_attachments*** · applications · application_portfolio_items · collaborations · submissions · payments · payouts · bank_accounts · reviews · **issue_reports*** · notifications · activity_logs · settings
(* = tabel tambahan di luar daftar prompt, lihat DECISIONS.md)

```
users(id, name, email unique, password nullable, role[super_admin|umkm|talent], status[pending|verified|rejected|suspended],
      google_id nullable unique, avatar_path, email_verified_at, remember_token, softDeletes)
regions(id, name, slug, type[kota|kabupaten], is_umkm_area bool, is_active)  -- is_umkm_area hanya true utk Kota & Kab. Bogor; hanya diubah lewat pengaturan
categories(id, slug unique, name, description, icon, is_active)            -- 3 baris seed
business_types(id, name, slug, icon)
umkm_profiles(id, user_id FK, business_name, business_type_id FK, region_id FK, logo_path, description, phone, address)
talent_profiles(id, user_id FK, username unique, display_name, tagline, bio, category_id FK, region_id FK,
      skills json, experience_years, availability[open|busy], social_links json, completed_at)
portfolio_items(id, talent_profile_id FK, category_id FK, title, description, year, client_name nullable, sort_order, softDeletes)
portfolio_media(id, portfolio_item_id FK, type[image|video_link|pdf], path_or_url, thumb_path, sort_order)
projects(id, umkm_profile_id FK, category_id FK, region_id FK nullable, title, slug, description, expected_output,
      talent_needed, budget_per_talent unsignedBigInt (kelipatan 5.000, dalam min/max settings), work_mode[onsite|remote|hybrid], apply_until, deadline, status, is_hidden,
      accepted_count, published_at, softDeletes)  idx: category_id, region_id, status, apply_until, deadline
project_attachments(id, project_id FK, path, original_name, mime, size)
applications(id, project_id FK, talent_profile_id FK, message, status, shortlisted_at, decided_at)  unique(project_id, talent_profile_id)
application_portfolio_items(id, application_id FK, portfolio_item_id FK)  unique pair
collaborations(id, project_id FK, application_id FK unique, talent_profile_id FK, status, amount, platform_fee, talent_net, payment_due_at,
      revision_count, submitted_at, completed_at, auto_confirm_at)
submissions(id, collaboration_id FK, note, file_path nullable, link_url nullable, round)
payments(id, collaboration_id FK, order_id unique, amount, platform_fee, talent_net, gross_amount(=amount), status, snap_token, midtrans_txn_id,
      payment_type, paid_at, raw_notification json, invoice_no unique)
payouts(id, collaboration_id FK unique, talent_profile_id FK, bank_account_id FK, amount(=talent_net), status, gateway_ref, proof_path, processed_by FK nullable, processed_at)
bank_accounts(id, talent_profile_id FK, provider, account_name, account_number [encrypted cast], is_default)
reviews(id, collaboration_id FK unique, reviewer_id FK, reviewee_id FK, rating 1-5, body, is_hidden)
issue_reports(id, collaboration_id FK, reporter_id FK, reason, detail, status, resolution_note, handled_by FK nullable)
notifications(Laravel database notifications)
activity_logs(id, actor_id, subject_type, subject_id, action, from_status, to_status, meta json, created_at)
settings(key unique, value, type)   -- platform_fee_percent(5), auto_confirm_days, require_verification, max_revisions, payment_due_hours(48), min_budget_per_talent(50000), max_budget_per_talent(1000000), budget_step(5000)
```
Semua uang `unsignedBigInteger` (rupiah). FK `onDelete` eksplisit (cascade untuk anak murni, restrict untuk data keuangan).

---

## 7. Alur Pembayaran (Midtrans Snap)

1. UMKM menekan "Pilih talenta ini" → Application accepted → Collaboration `awaiting_payment`.
2. `PaymentService::createFor(collaboration)` → hitung server-side: `amount = budget_per_talent`, `fee = round(amount × platform_fee_percent / 100)`, `talent_net = amount − fee`, `gross = amount` (UMKM bayar tepat sebesar anggaran, tanpa biaya tambahan). `fee` & `talent_net` dibekukan di collaborations dan payments saat dibuat (perubahan persentase tidak mengubah transaksi lama). Biaya transaksi Midtrans ditanggung platform dari fee. Contoh: Rp200.000 → fee Rp10.000 → talenta Rp190.000. Simpan Payment `pending` → `Snap::getSnapToken` → tampil Snap popup.
3. `POST /webhooks/midtrans` (publik, tanpa CSRF, throttle): verifikasi `sha512(order_id+status_code+gross_amount+ServerKey)` == `signature_key`, lalu cocokkan gross_amount ke DB. Idempotent (cek status terakhir + lock row). settlement/capture → paid → collaboration `active`. expire/cancel/deny → status sesuai. Redirect browser **tidak** dipercaya.
4. Dana ditahan platform sampai completed (konfirmasi manual atau auto-confirm).
5. completed → `PayoutService` membuat Payout `queued`. `PayoutGateway` (interface) → `ManualPayoutGateway` (Super Admin "tandai sudah ditransfer" + unggah bukti), `IrisPayoutGateway` (opsional, bila akses Iris ada).
6. Refund/batal sederhana: sebelum bayar = batalkan; setelah bayar & belum ada hasil = refund penuh oleh admin; lainnya lewat moderasi laporan. Semua tercatat di activity_logs.
7. Invoice sederhana (HTML cetak/PDF-ready) untuk UMKM; bukti terima untuk talenta.

---

## 8. Arsitektur Kode

```
app/Enums/            ProjectStatus, ApplicationStatus, CollaborationStatus, PaymentStatus, PayoutStatus, UserRole, UserStatus, WorkMode
app/Services/         ProjectService, ApplicationService, CollaborationService, PaymentService, PayoutService, ProfileCompletenessService, ReviewService, StatsService
app/Actions/          (aksi tunggal: AcceptApplication, SubmitWork, ConfirmCompletion, VerifyUser, ...)
app/Contracts/        PayoutGateway
app/Policies/         Project, Application, Collaboration, Payment, PortfolioItem, ...
app/Http/Middleware/  EnsureRole, EnsureVerifiedIfRequired
app/Http/Requests/    per form
app/Console/Commands/ projects:close-expired, collaborations:auto-confirm
```
Controller tipis. Queue driver database. Rate limit: login, lamaran, webhook. Upload ke disk privat, tampil via signed route/controller dengan cek policy. Thumbnail dibuat di GD/Intervention bila diizinkan, jika tidak pakai GD bawaan PHP (tanpa package tambahan).

---

## 9. Daftar Komponen Blade

button · link-arrow · input · select · textarea · file-upload · field-error · eyebrow-pill · status-pill · stat-card(+sparkline) · chart-card · category-tile · talent-card · project-card · project-ticket · portfolio-tile(+lightbox) · profile-completeness · avatar · modal · drawer · tabs · stepper · empty-state · skeleton · toast · pagination · rupiah · data-table · sidebar-nav · topbar · region-selector · icon · landscape-svg · blob
Layout: `layouts.public` (juga talenta) · `layouts.auth` · `layouts.umkm` · `layouts.admin`

Grafik: SVG murni + JS kecil (tanpa library tambahan), sparkline & donut dari data DB.

---

## 10. Wireframe Teks Halaman Kunci

**Landing**
```
[Navbar: Logo | Beranda Jelajahi▾ CaraKerja Tentang | label statis "Kota & Kab. Bogor" 🔍 Masuk Daftar]  (Blog disembunyikan)
[Hero 2 kol: eyebrow | H1 "Bisnismu Punya Potensi. Temukan *Kreator* yang Tepat..." | 2 CTA | 3 poin     |  foto mask organik]
[Strip angka dinamis: UMKM · Kreator · Proyek selesai · Wilayah]
[Temukan Talenta: teks kiri | 3 kartu kategori foto (Content Creator, Desain Grafis, Video Editor)]
[Proyek Terbaru: 3 project-card dari DB]   <- tambahan, agar hidup
[Semua Jenis Usaha: kolase produk | grid tile business_types]
[Cara Kerja: band mint 3 langkah]
[Kreator Pilihan + ulasan: kartu talenta rating tertinggi]  <- tambahan
[Banner CTA hijau + lanskap Bogor]
[Footer hijau tua]
```
**Dashboard Admin** (sesuai mockup): sidebar → header (search ⌘K, lonceng, tanggal) → judul + filter periode → 4 stat-card → [tren 2/3 | donut wilayah 1/3 + lanskap] → [aktivitas | menunggu verifikasi | aksi cepat]

**Dashboard UMKM**
```
Halo, {nama usaha}.  (sapaan ramah)
[Perlu tindakan sekarang]  3 kartu: Pelamar baru (n) · Hasil kerja menunggu (n) · Pembayaran tertunda (n)  -> tombol jelas
[Proyek aktif]  daftar dengan progress bar + langkah timeline
[2–3 angka]  Proyek berjalan · Total dibayarkan · Rating rata-rata
```
**Jelajahi Proyek**: kiri filter (kategori, wilayah, anggaran, deadline, mode) · kanan daftar kartu horizontal · mobile: tombol "Filter" → bottom sheet.
**Detail Proyek**: kolom baca kiri (deskripsi, hasil diharapkan, lampiran, profil UMKM) · panel kanan lengket (anggaran/talenta, jumlah slot terisi, deadline, lokasi, tombol Lamar / daftar kekurangan).
**Profil Talenta**: header besar (foto, nama, tagline, ketersediaan, rating, wilayah) → portofolio masonry + lightbox → ulasan.
**Wizard Proyek (4 langkah)**: Kebutuhan → Detail & Hasil → Anggaran & Jumlah → Tinjau. Panel kanan: pratinjau total anggaran (anggaran × talenta), rentang umum Rp50.000–Rp1.000.000, kelipatan Rp5.000, contoh isian, hint singkat.
**Bandingkan Pelamar**: maks 3 kolom berdampingan (foto, rating, portofolio, pesan, tombol Pilih).
**Auth**: split 50/50, kiri formulir, kanan visual hijau + lanskap + kutipan.
**Onboarding Talenta**: stepper 4 langkah + indikator %, bisa dilewati.

---

## 11. Rencana Fase

| Fase | Isi | Selesai bila |
|------|-----|---------------|
| 0 | Audit/init Laravel 12 | `php artisan` jalan |
| 1 | Dokumen ini | Dikonfirmasi |
| 2 | Migrasi (±27 file), model, factory, seeder, auth + Google, RBAC, 4 layout, token, komponen | `migrate:fresh --seed` OK |
| 3 | Fitur UMKM → Talenta → Admin | Alur sampai "lamar & pilih" jalan |
| 4 | Midtrans + payout | Webhook ter-test |
| 5 | Polish, test, README | Alur demo penuh tanpa error |

---

## 12. Keputusan Final (menggantikan pertanyaan terbuka)

1. **Fee**: 5% dipotong dari talenta (`settings.platform_fee_percent`). UMKM bayar tepat sebesar anggaran. Fee & talent_net dibekukan saat dibuat. Biaya Midtrans ditanggung platform. Admin dashboard menampilkan pendapatan platform dari fee. Talenta melihat: "Anggaran Rp200.000 · Potongan platform 5% (Rp10.000) · Kamu terima Rp190.000" di detail proyek dan form lamaran.
2. Menu admin ke-7 "Transaksi & Payout" (ikon dompet).
3. Tabel tambahan portfolio_media, project_attachments, issue_reports disetujui.
4. Environment: belum diisi (placeholder kosong). Kode ditulis kompatibel PHP 8.2+, Laravel 12, MySQL 8.
5. Payout: `ManualPayoutGateway`; Iris hanya lewat interface.
6. Gambar: ilustrasi SVG sementara lewat helper `asset_image('hero')` / config `config/images.php` dengan nama file tetap (`public/images/hero.jpg`, `kategori-*.jpg`, ...). Foto asli cukup menimpa file.
7. Blog disembunyikan, tidak dibuat.
8. URL: `/talenta`, `/kreator/{username}`.

### Revisi tambahan
- **A** `apply_until` vs `deadline` (lihat state machine Project).
- **B** `settings.payment_due_hours` (48): collaboration `awaiting_payment` yang lewat batas → slot dilepas, application kembali `shortlisted`, accepted_count berkurang, notifikasi ke UMKM (scheduler `collaborations:release-unpaid`).
- **C** Disk `public` (storage:link): foto profil, logo, media portofolio. Disk `private`: submissions, lampiran proyek, bukti payout, diakses lewat controller + policy.
- **D** Anggaran per talenta: min 50.000, maks 1.000.000 (settings), kelipatan 5.000, divalidasi di FormRequest + stepper di wizard.
- **E** Wilayah: UMKM hanya Kota & Kab. Bogor (`is_umkm_area`); talenta seluruh Jabodetabek boleh melamar semua proyek. Proyek onsite/hybrid menampilkan "Pengerjaan di [Kota/Kab. Bogor]"; filter "Remote saja". Landing: label statis "Kota & Kab. Bogor". Admin: donut "Sebaran UMKM" (Kota vs Kab.) dan donut/bar "Asal Kreator". Filter wilayah Manajemen UMKM = 2 wilayah, Manajemen Kreator = semua.
- Urutan migrasi: `bank_accounts` dipindah sebelum `payouts` (dependensi FK).
