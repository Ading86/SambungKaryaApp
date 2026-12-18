# Design System SambungKarya

Panduan ini menetapkan aturan visual untuk halaman publik, autentikasi, dashboard UMKM, kreator, dan admin. Gunakan komponen dan token bersama sebelum menambahkan gaya khusus halaman.

## Prinsip

- **Jelas sebelum dekoratif:** hierarki, status, tindakan utama, dan informasi penting harus mudah dipindai.
- **Konsisten lintas peran:** pola navigasi, formulir, kartu, status, dan tombol mengikuti bahasa visual yang sama.
- **Ramah sentuh dan aksesibel:** target interaksi minimal 44 px, fokus keyboard selalu terlihat, kontras teks terjaga, dan animasi menghormati `prefers-reduced-motion`.
- **Responsif sejak awal:** konten mengalir satu kolom di layar kecil dan hanya memakai grid multi-kolom bila lebar cukup.

## Warna dan permukaan

Gunakan token CSS di `resources/css/app.css` dan warna Tailwind di `tailwind.config.js`; jangan menambahkan nilai hex baru pada view.

| Peran | Token |
| --- | --- |
| Judul dan teks utama | `forest-900` |
| Aksi utama / navigasi aktif | `forest-700` |
| Hover / aksen hijau | `forest-600`, `forest-500` |
| Aksen tindakan dan perhatian | `accent-500` |
| Latar kanvas | `cream-50` |
| Latar lembut | `cream-100`, `mint-50` |
| Permukaan kartu | Putih dengan garis `line` |
| Teks sekunder | `ink-600` |

Hijau menandai tindakan utama dan navigasi aktif; oranye dipakai selektif sebagai aksen, bukan sebagai warna paragraf panjang. Status sukses, informasi, peringatan, dan bahaya harus memakai warna status semantik yang sudah tersedia.

## Tipografi

Gunakan **Manrope** secara konsisten untuk teks antarmuka dan judul. Bentuknya bersih dan mudah dibaca pada layar kecil maupun dashboard padat; variasi berat font membangun hierarki tanpa perlu memasangkan serif dekoratif. Font dimuat lokal melalui Vite; jangan menambah font eksternal/CDN.

| Tingkat | Ukuran panduan | Berat / aturan |
| --- | --- | --- |
| Display / hero | `clamp(2.35rem, 4.8vw, 4rem)` | 700, line-height sekitar 1.08 |
| Judul halaman | `clamp(1.875rem, 3.8vw, 3rem)` | 700, line-height sekitar 1.12 |
| Judul bagian | `clamp(1.375rem, 2.8vw, 2rem)` | 600–700, line-height sekitar 1.2 |
| Judul kartu | 1.125–1.25rem | 600–700 |
| Isi / formulir | 1rem | 400–600, line-height 1.5–1.65 |
| Label / metadata | 0.75–0.875rem | 600–700 |

Gunakan maksimal tiga tingkat heading dalam satu layar. Judul singkat dan seimbang; paragraf isi idealnya dibatasi sekitar 65–75 karakter per baris. Angka uang, jumlah, dan tanggal harus mudah dibandingkan dan tidak memakai ukuran display kecuali angka ringkasan.

## Grid, lebar, dan jarak

- Lebar konten utama maksimal **1200 px** (`max-w-page` / `--layout-content`); dashboard admin boleh melebar hingga batas khususnya.
- Gunakan gutter responsif 16 px di ponsel dan 24–32 px pada layar lebih lebar.
- Ikuti skala jarak 4, 8, 12, 16, 24, 32, 48, dan 64 px; jarak antarbagian memakai `--space-section` agar tumbuh secara responsif.
- Ponsel: satu kolom dan tindakan utama mudah dijangkau. Tablet: dua kolom bila konten setara. Desktop: grid lebih rapat untuk konten yang memang dapat dibandingkan.
- Hindari lebar tetap untuk teks, kartu, dan formulir; gunakan `minmax`, `max-width`, dan wrapping.
- Halaman publik memakai `.content-shell` hingga 1200 px; area admin dapat melebar hingga 1440 px dengan sidebar 264 px yang berubah menjadi drawer di bawah breakpoint 1024 px.
- Header publik setinggi 72 px dan header dashboard 64 px; konten harus memiliki scroll offset agar judul tidak tertutup saat mengikuti tautan jangkar.

## Bentuk dan elevasi

- Kontrol: radius `--radius-control` (12 px); kartu: `--radius-card` (16 px); permukaan besar: `--radius-surface` (24 px).
- Pakai garis halus untuk membatasi permukaan. Bayangan `card` untuk pemisahan ringan dan `lift` hanya untuk dropdown, drawer, atau hover.
- Utamakan permukaan datar dan batas yang jelas; pakai bayangan ringan hanya untuk memisahkan lapisan yang benar-benar interaktif.
- Hindari menumpuk gradient, blur, border, dan bayangan dalam satu komponen. Gunakan aksen dekoratif hanya bila memperkuat konteks.

## Komponen dan interaksi

- Tombol memakai `<x-button>` atau komponen Breeze yang telah diselaraskan (`<x-primary-button>`, `<x-secondary-button>`, dan `<x-danger-button>`); varian visualnya bersumber dari `.btn`. Pertahankan tinggi minimal 44 px, satu tindakan primer per area, serta label tindakan yang spesifik.
- Form memakai `.field`, `.field-label`, `.field-hint`, dan `.field-error`; tampilkan kesalahan dekat input terkait.
- Field kata sandi menyediakan kontrol tampil/sembunyikan yang berlabel dan dapat dijangkau keyboard; jangan mengambil alih fokus otomatis saat halaman dibuka di perangkat mobile.
- Kartu gunakan `.card`; tambahkan `.card-hover` hanya bila seluruh kartu atau isinya benar-benar dapat dibuka. Gunakan permukaan lembut untuk baris data di dalam kartu, bukan kartu bertingkat berulang.
- Navigasi menggunakan `.site-nav-link` untuk header, `.mobile-nav-link` untuk menu ponsel, dan `.sidebar-nav-link` untuk navigasi peran. Tandai halaman aktif dengan `aria-current="page"` dan jangan membedakan status hanya melalui warna.
- Shell akun lama (`layouts.app` dan `layouts.guest`) menggunakan font lokal, token warna, favicon, dan navigasi SambungKarya yang sama dengan shell lainnya; hindari memuat font dari CDN.
- Footer publik memakai warna forest pekat, logo berwarna di atas permukaan terang, tautan yang dikelompokkan, dan satu CTA utama; kolom harus menumpuk dengan nyaman pada layar ponsel.
- Panel autentikasi boleh memakai foto lokal dengan overlay forest yang cukup untuk menjaga kontras; foto tidak menggantikan informasi atau label formulir.
- Dashboard admin memakai sidebar terang, indikator aktif forest yang tipis, ruang konten lega, dan efek kaca ringan hanya pada header sticky.
- Dashboard menampilkan metrik sebagai satu kelompok ringkas, lalu memisahkan antrean tindakan dari analitik; jangan menyusun kartu identik bertingkat untuk setiap baris data.
- CTA dan kontrol harus memakai komponen HTML, bukan gambar teks; foto dan ilustrasi disediakan untuk memperjelas konteks, bukan menyamarkan aksi.
- Hover memberi umpan balik halus, bukan satu-satunya cara menyampaikan status. Sediakan keadaan fokus, aktif, disabled, sukses, dan error.
- Animasi masuk hanya untuk konten di bawah lipatan: gunakan `data-reveal` atau `.card-hover`. Implementasi memakai `IntersectionObserver`, hanya mengubah `opacity`/`transform`, berhenti mengamati setelah tampil, dan tidak menyembunyikan elemen yang sedang menerima fokus.
- Gambar non-kritis memakai `loading="lazy"` dan `decoding="async"`; tetapkan `width`/`height` atau rasio aspek untuk mencegah layout shift. Gambar hero/LCP harus tetap eager dan boleh memakai `fetchpriority="high"`.
- Drawer/dropdown harus dapat ditutup dengan Escape, menjaga fokus, menyatakan status melalui ARIA, dan mengeluarkan konten tertutup dari urutan tab keyboard.
- Durasi gerak cepat 160 ms dan standar 220 ms; tidak ada animasi penting yang menghalangi tugas pengguna.

## Aksesibilitas dan responsif

- Semua kontrol bisa dioperasikan dengan keyboard dan mempunyai fokus yang terlihat.
- Ikon dekoratif memakai `aria-hidden`; gambar informatif memiliki alt yang menjelaskan fungsi/konteksnya.
- Jangan menyampaikan status hanya melalui warna. Pastikan ukuran teks, kontras, dan target sentuh memadai.
- Uji sekurangnya pada lebar 360 px, 768 px, 1024 px, dan 1440 px; periksa overflow horizontal, formulir, tabel, navigasi, serta dialog.
- Hormati preferensi reduced motion. Gunakan animasi untuk umpan balik, bukan untuk menyembunyikan konten.
