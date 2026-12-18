# DECISIONS.md

Semua keputusan berstatus **Final** (konfirmasi pengguna).

| # | Keputusan | Status |
|---|-----------|--------|
| 1 | Fee 5% dipotong dari talenta; UMKM bayar = anggaran; fee & talent_net dibekukan saat dibuat; biaya Midtrans ditanggung platform | Final |
| 2 | Menu admin ke-7 Transaksi & Payout (ikon dompet) | Final |
| 3 | Tabel tambahan portfolio_media, project_attachments, issue_reports | Final |
| 4 | Environment belum diisi; target PHP 8.2+, Laravel 12, MySQL 8 | Final |
| 5 | ManualPayoutGateway; Iris via interface | Final |
| 6 | Ilustrasi SVG sementara lewat helper/config dengan nama file tetap | Final |
| 7 | Blog disembunyikan | Final |
| 8 | URL /talenta dan /kreator/{username} | Final |
| 9 | Pisah apply_until dan deadline; apply_until lewat + ≥1 diterima → in_progress | Final |
| 10 | payment_due_hours 48, slot dilepas bila tidak bayar | Final |
| 11 | Disk public (profil, logo, portofolio); disk private (hasil kerja, lampiran, bukti payout) | Final |
| 12 | Anggaran Rp50.000–Rp1.000.000, kelipatan Rp5.000, configurable | Final |
| 13 | UMKM hanya Kota & Kab. Bogor (is_umkm_area); talenta seluruh Jabodetabek | Final |
| 14 | Kategori Photographer pada mockup dihapus; sparkline ungu → hijau; oranye teks kecil pakai accent-700 | Final |
| 15 | Grafik SVG murni tanpa library | Final |
| 16 | bank_accounts dimigrasi sebelum payouts (dependensi FK) | Final |
| 17 | cache_locks dan job_batches-tidak-dipakai: cache & cache_locks masing-masing satu file | Final |
| 18 | Project tetap `published` selama masih menerima lamaran; pindah ke `in_progress` saat slot penuh, UMKM menutup rekrutmen, atau `apply_until` lewat dengan ≥1 diterima. Pelamar yang belum terpilih otomatis ditolak + diberi notifikasi. Anggaran & jumlah talenta terkunci sejak talenta pertama diterima (accepted_count > 0) | Final |
| 19 | Lampiran proyek di disk `local` (privat), diunduh lewat `attachments.show` + policy | Final |
| 20 | Seeder demo digabung dalam satu `DemoSeeder` (bukan satu seeder per tabel) | Final |

| 21 | Email (verifikasi, reset, notifikasi) lewat queue database; notifikasi dalam aplikasi memakai koneksi `sync` agar langsung tampil; preferensi `users.notify_email` | Final |
| 22 | Mode demo lokal: tombol "Simulasikan pembayaran" (hanya `APP_ENV=local/testing`) memanggil handler webhook dengan signature sah | Final |
| 23 | Refund = status `refunded` + lepas slot (kolaborasi `cancelled`); pengembalian uang manual di Midtrans | Final |
| 24 | Enum `CollaborationStatus` ditambah `cancelled`; `ProjectStatus` `in_progress → published` hanya saat slot dilepas | Final |
| 25 | Template email memakai warna inline (client email tidak mendukung CSS variable) sebagai satu-satunya pengecualian aturan token | Final |
