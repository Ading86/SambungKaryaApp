# SambungKarya

SambungKarya merupakan platform kolaborasi berbasis web yang menghubungkan UMKM di Kota dan Kabupaten Bogor dengan Talenta Kreatif dari wilayah Jabodetabek untuk memenuhi kebutuhan konten kreatif, desain grafis, dan video editing.

## Panduan Login

Untuk mencoba fitur SambungKarya, silakan akses halaman login melalui:

**URL:** `/login`

Gunakan akun demo berikut sesuai dengan peran pengguna.

### 1. Super Admin

| Keterangan | Kredensial |
|---|---|
| Email | `admin@sambungkarya.test` |
| Password | `password` |
| Dashboard | `/admin` |

### 2. UMKM

Seluruh akun UMKM menggunakan password yang sama, yaitu **`password`**.

| Email | Nama Usaha | Status |
|---|---|---|
| `umkm1@sambungkarya.test` | Roti Lestari | Terverifikasi |
| `umkm2@sambungkarya.test` | Kopi Kita Bogor | Terverifikasi |
| `umkm3@sambungkarya.test` | Batik Nusantara | Terverifikasi |
| `umkm4@sambungkarya.test` | Anyaman Ciapus | Terverifikasi |
| `umkm5@sambungkarya.test` | Sambal Bu Ida | Terverifikasi |
| `umkm6@sambungkarya.test` | Tani Segar Cisarua | Terverifikasi |
| `umkm7@sambungkarya.test` | Kriya Kayu Bogor | Terverifikasi |
| `umkm8@sambungkarya.test` | Salon Cantik Alami | Pending |

**Dashboard:** `/umkm`

### 3. Talenta Kreatif

Seluruh akun Talenta Kreatif menggunakan password yang sama, yaitu **`password`**.

| Email | Nama | Kategori | Status |
|---|---|---|---|
| `talenta1@sambungkarya.test` | Bima Pratama | Content Creator | Terverifikasi |
| `talenta2@sambungkarya.test` | Dina Setiawati | Content Creator | Terverifikasi |
| `talenta3@sambungkarya.test` | Rizky Ramadhan | Content Creator | Terverifikasi |
| `talenta4@sambungkarya.test` | Nabila Putri | Content Creator | Terverifikasi |
| `talenta5@sambungkarya.test` | Fajar Nugroho | Content Creator | Terverifikasi |
| `talenta6@sambungkarya.test` | Alya Rahma | Desain Grafis | Terverifikasi |
| `talenta7@sambungkarya.test` | Reza Mahendra | Desain Grafis | Terverifikasi |
| `talenta8@sambungkarya.test` | Salsa Maharani | Desain Grafis | Terverifikasi |
| `talenta9@sambungkarya.test` | Yoga Aditya | Desain Grafis | Terverifikasi |
| `talenta10@sambungkarya.test` | Intan Permata | Desain Grafis | Terverifikasi |
| `talenta11@sambungkarya.test` | Andi Pratama | Video Editor | Terverifikasi |
| `talenta12@sambungkarya.test` | Kevin Wijaya | Video Editor | Terverifikasi |
| `talenta13@sambungkarya.test` | Laras Ayu | Video Editor | Terverifikasi |
| `talenta14@sambungkarya.test` | Gilang Saputra | Video Editor | Terverifikasi |
| `talenta15@sambungkarya.test` | Tiara Kusuma | Video Editor | Pending |

**Dashboard:** `/talenta`

---

## Panduan Pengujian Pembayaran Midtrans

SambungKarya menggunakan Midtrans sebagai payment gateway untuk memproses pembayaran. Untuk keperluan demonstrasi dan pengujian transaksi, pembayaran dapat dilakukan menggunakan **Midtrans Sandbox Payment Simulator**.

Pengujian dilakukan tanpa menggunakan uang sungguhan.

**Link Midtrans Payment Simulator:**

https://simulator.sandbox.midtrans.com/

### 1. Pengujian Pembayaran QRIS

Apabila memilih metode pembayaran QRIS, ikuti langkah berikut:

1. Login ke SambungKarya menggunakan akun demo.
2. Lakukan proses transaksi hingga halaman pembayaran QRIS muncul.
3. Salin **URL gambar QRIS (QR Code Image URL)** yang digunakan pada halaman pembayaran.
4. Buka QRIS Simulator melalui link berikut:

   https://simulator.sandbox.midtrans.com/v2/qris/index

5. Tempelkan URL gambar QRIS yang sudah disalin ke kolom **QR Code Image Url**.
6. Klik tombol **Scan QR**.
7. Lanjutkan proses simulasi pembayaran hingga selesai.
8. Kembali ke SambungKarya dan periksa status transaksi.

**Catatan penting QRIS:**
- Yang harus disalin adalah URL/link gambar QRIS, bukan kode atau teks yang tercetak di atas gambar QRIS.
- Pastikan URL yang dimasukkan merupakan URL gambar QRIS dari transaksi yang sedang diuji.
- Jangan memasukkan kode QRIS secara manual ke kolom URL simulator.

### 2. Pengujian Pembayaran Virtual Account (VA)

Apabila memilih metode pembayaran melalui Bank Transfer atau Virtual Account, penguji dapat menggunakan nomor VA yang dihasilkan oleh Midtrans.

Langkah pengujian:

1. Pilih metode pembayaran Virtual Account pada halaman pembayaran SambungKarya.
2. Tunggu hingga nomor Virtual Account ditampilkan.
3. Salin nomor Virtual Account yang diberikan.
4. Buka simulator sesuai dengan bank yang dipilih.

| Bank | Link Simulator |
|---|---|
| BCA | https://simulator.sandbox.midtrans.com/bca/va/index |
| BNI | https://simulator.sandbox.midtrans.com/bni/va/index |
| BRI | https://simulator.sandbox.midtrans.com/openapi/va/index?bank=bri |
| Permata | https://simulator.sandbox.midtrans.com/openapi/va/index?bank=permata |
| CIMB | https://simulator.sandbox.midtrans.com/openapi/va/index?bank=cimb |
| Mandiri | https://simulator.sandbox.midtrans.com/openapi/va/index?bank=mandiri |

5. Masukkan nomor Virtual Account yang sudah disalin ke simulator.
6. Untuk Mandiri Bill Payment, masukkan Bill Code dan Bill Key sesuai informasi yang diberikan Midtrans.
7. Klik **Inquire** apabila tersedia.
8. Lanjutkan proses simulasi hingga pembayaran berhasil.
9. Kembali ke SambungKarya dan periksa perubahan status pembayaran.

**Catatan penting Virtual Account:**
- Berbeda dengan QRIS, metode Virtual Account menggunakan nomor VA yang dapat disalin secara langsung.
- Gunakan simulator sesuai dengan bank yang dipilih.
- Khusus Mandiri, gunakan kode dan informasi tagihan sesuai kolom yang diminta simulator.

### 3. Hal yang Perlu Diperhatikan

- Pastikan transaksi dibuat menggunakan environment **Sandbox**, bukan Production.
- Seluruh pembayaran pengujian dilakukan melalui simulator resmi Midtrans.
- Jangan melakukan pembayaran transaksi Sandbox menggunakan aplikasi perbankan atau uang sungguhan.
- Setelah simulasi berhasil, periksa kembali status transaksi pada website SambungKarya.
- Jika status pembayaran belum berubah, tunggu beberapa saat dan periksa kembali status transaksi.

Dokumentasi resmi Midtrans:

https://docs.midtrans.com/docs/testing-payment-on-sandbox

---

## Catatan

- Password akun demo UMKM dan Talenta Kreatif adalah `password`.
- Akun berstatus **Pending** masih menunggu verifikasi Super Admin.
- Kredensial di atas digunakan untuk keperluan demonstrasi dan pengujian fitur website.
- Tidak diperlukan publikasi API Key, token, maupun kredensial layanan pihak ketiga untuk mencoba login.
- Pengujian pembayaran menggunakan Midtrans Sandbox tidak memerlukan transaksi dengan uang sungguhan.