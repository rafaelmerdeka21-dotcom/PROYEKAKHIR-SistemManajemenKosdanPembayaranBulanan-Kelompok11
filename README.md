# KosKu — Sistem Manajemen Kos & Pembayaran Bulanan

**KosKu** adalah aplikasi web manajemen rumah kos berbasis **Laravel** yang dirancang untuk membantu pemilik kos, penjaga/petugas, dan penghuni mengelola data kamar, tagihan sewa bulanan, konfirmasi bukti pembayaran, laporan kebersihan, serta komunikasi keluhan dalam satu sistem yang terintegrasi.

- **Link Hosting (Production):** https://kospembayaran.vercel.app/
- **Repository GitHub:** https://github.com/rafaelmerdeka21-dotcom/PROYEKAKHIR-SistemManajemenKosdanPembayaranBulanan-Kelompok11.git

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3+, Laravel 13, Laravel Breeze, Laravel Sanctum
- **Frontend:** Blade Templates, Tailwind CSS 3, Alpine.js 3, Vite 8
- **Database:** PostgreSQL (Supabase) / SQLite
- **Deployment:** Vercel (`vercel-php`)

---

## Petunjuk Instalasi Lokal

1. **Clone repository:**
   ```bash
   git clone https://github.com/rafaelmerdeka21-dotcom/PROYEKAKHIR-SistemManajemenKosdanPembayaranBulanan-Kelompok11.git
   cd PROYEKAKHIR-SistemManajemenKosdanPembayaranBulanan-Kelompok11/kos_pembayaran
   ```

2. **Install dependensi PHP & Node.js:**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment (`.env`):**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) pada file `.env`.

4. **Jalankan migrasi & seeder database:**
   ```bash
   php artisan migrate --seed
   ```
   > Akun default Pemilik dari seeder:
   > - Email: `pemilik@kosku.id`
   > - Password: sesuai `ADMIN_PASSWORD` di `.env` (default `password123`)

5. **Build aset frontend & jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```
   Atau untuk mode pengembangan (*hot reload*):
   ```bash
   npm run dev
   ```
   Buka aplikasi di browser melalui `http://127.0.0.1:8000`.

---

## Daftar Fitur Berdasarkan Role

### 1. Pemilik (`owner`)
- **Dashboard & Grafik Pendapatan:**
  - Ringkasan status bayar bulanan (*Belum Tertagih*, *Total Ditagih*, *Terkonfirmasi*) per properti kos dan per periode bulan.
  - Grafik batang perbandingan pendapatan sewa 6 bulan terakhir (terpisah untuk setiap properti kos).
  - Pencarian cepat kamar/penghuni dan filter status (*Semua*, *Terlambat*, *Sebagian*, *Belum bayar*, *Lunas*, *Kosong*).
- **Kamar & Penyewa:**
  - Kelola properti kos dan kamar (tambah, ubah tipe/tarif kamar, foto kamar, hapus kamar kosong).
  - **Catat Penghuni Masuk (Check-In)** dengan pemilih cepat dari daftar akun penghuni terdaftar (auto-fill email & WhatsApp), tarif otomatis sesuai tipe kamar, dan pencatatan deposit.
  - **Pindah Kamar** (tarif sewa otomatis menyesuaikan tarif asli kamar tujuan), **Checkout**, dan **Penyelesaian Deposit**.
- **Direktori Penghuni Terdaftar:**
  - Melihat seluruh akun penghuni yang sudah registrasi beserta email, nomor WhatsApp, dan status huniannya (*Belum terhubung kamar* / *Menghuni kamar*).
- **Pembayaran & Tagihan:**
  - Daftar tagihan *Perlu Ditagih* + pengiriman pengingat tagihan via WhatsApp.
  - Melihat bukti foto transfer yang diunggah penghuni, lalu **Konfirmasi** atau **Batalkan** pembayaran.
  - Pengelolaan denda keterlambatan (termasuk penghapusan/waive denda) dan pembatalan tagihan (*void*).
- **Laporan Keuangan:**
  - Rekap pemasukan bulanan dan ekspor laporan ke format CSV.
- **Komunikasi & Monitoring:**
  - **Laporan Penghuni:** Membaca keluhan/laporan dari penghuni dan mengirim respon/balasan.
  - **Laporan Kebersihan:** Memantau riwayat & foto bukti pembersihan mingguan yang dikirim petugas.
  - **Laporan Petugas:** Membaca laporan kebutuhan/kerusakan dari petugas dan mengirim respon/balasan.
- **Pengaturan & Kelola Petugas:**
  - Mengatur data kos (rekening tujuan transfer, aturan denda, template pesan WhatsApp).
  - Mengundang petugas baru melalui tautan undangan, mengatur penugasan properti, reset password petugas, dan aktif/nonaktifkan akun petugas.
- **Konfirmasi Logout:** Pop-up validasi sebelum keluar dari sesi akun.

### 2. Penghuni (`resident`)
- **Registrasi & Login Mandiri:**
  - Pendaftaran akun mandiri dengan Nama Lengkap, Email, Nomor WhatsApp, dan Kata Sandi.
- **Dashboard Hunian:**
  - Ringkasan kamar yang ditempati, properti kos, tagihan aktif, total sisa tagihan, dan pembayaran menunggu konfirmasi.
- **Tagihan Kamar:**
  - Melihat rincian tagihan bulanan (sewa kamar, listrik/tambahan, denda), jumlah terbayar, sisa tagihan, dan status (*Belum bayar*, *Sebagian*, *Terlambat*, *Lunas*).
- **Pembayaran & Unggah Bukti Transfer:**
  - Melihat informasi rekening tujuan transfer milik kos.
  - Mengirim bukti transfer (1–3 foto JPG/PNG) dengan nominal, tanggal transfer, dan catatan, disertai pop-up konfirmasi pengiriman dan pantauan status (*Menunggu konfirmasi* / *Terkonfirmasi*).
- **Laporan kepada Pemilik:**
  - Mengirim laporan/keluhan terkait kamar atau hunian, serta melihat status laporan (*Menunggu respon* / *Sudah direspon*) beserta balasan dari pemilik.
- **Kelola Profil (Tersinkronisasi):**
  - Memperbarui Nama Lengkap, Email, Nomor WhatsApp, dan Kata Sandi. Perubahan nama & nomor WhatsApp otomatis tersinkron ke data penyewa pada akun pemilik.
- **Konfirmasi Logout:** Pop-up validasi sebelum keluar dari sesi akun.

### 3. Penjaga / Petugas (`staff`)
- **Masuk via Undangan Pemilik:**
  - Aktivasi akun petugas menggunakan tautan undangan resmi yang diberikan pemilik kos.
- **Dashboard Operasional:**
  - Memantau status kamar, penghuni, dan tagihan pada properti kos yang ditugaskan.
  - Melihat detail tagihan dan membantu mencatat pembayaran tunai serta mengonfirmasi pembayaran sesuai hak akses penugasan.
- **Kebersihan (Laporan Mingguan):**
  - Indikator status mingguan (*Minggu ini sudah lapor* / *Belum lapor minggu ini*).
  - Mengunggah bukti foto pembersihan area kos (1x seminggu), tanggal, area yang dibersihkan, dan catatan.
- **Lapor Petugas:**
  - Mengirim laporan kebutuhan alat kebersihan atau kerusakan fasilitas umum di luar penghuni kepada pemilik kos, lengkap dengan status & balasan dari pemilik.
- **Profil Petugas & Konfirmasi Logout:** Melihat profil akun petugas serta pop-up konfirmasi saat logout.

---

## Alur Penggunaan

### A. Alur Pemilik
1. **Login** menggunakan akun Pemilik melalui halaman `/login`.
2. **Atur Kos & Rekening:** Buka menu **Pengaturan kos** untuk memastikan informasi rekening bank, aturan denda, dan template pesan WhatsApp sudah sesuai.
3. **Tambah Kamar:** Buka menu **Kamar & penyewa**, tambahkan kamar beserta tipe, tarif bulanan, dan foto kamar.
4. **Terima Penghuni Masuk:**
   - Cek menu **Penghuni terdaftar** untuk melihat calon penyewa yang sudah registrasi.
   - Pilih kamar kosong di **Kamar & penyewa** → klik **Catat Penghuni Masuk** → pilih calon penghuni dari dropdown (Email & No. WhatsApp terisi otomatis) → isi tanggal masuk & deposit → simpan.
5. **Pantau & Validasi Pembayaran:**
   - Tagihan bulanan dibuat otomatis oleh sistem.
   - Saat penghuni mengunggah bukti transfer, buka detail tagihan → **Lihat bukti** → klik **Konfirmasi pembayaran**.
6. **Kelola Petugas & Laporan:**
   - Undang penjaga melalui **Kelola petugas** dan tentukan properti yang ditugaskan.
   - Tinjau serta balas **Laporan penghuni** dan **Laporan petugas**, serta pantau foto bukti di **Laporan kebersihan**.

### B. Alur Penghuni
1. **Daftar Akun:** Buka halaman `/register`, isi Nama Lengkap, Email, No. WhatsApp, dan Password, lalu daftar.
2. **Penautan Kamar:** Setelah mendaftar, penghuni dapat masuk ke dashboard penghuni; informasi kamar & tagihan akan tampil setelah pemilik menautkan akun ke kamar.
3. **Cek & Bayar Tagihan:**
   - Buka menu **Tagihan** untuk melihat rincian biaya dan jatuh tempo.
   - Buka menu **Bayar**, lihat rekening tujuan transfer, lalu unggah foto bukti transfer dan klik **Kirim untuk diperiksa**.
   - Setelah muncul pop-up konfirmasi pengiriman, tunggu pemilik memvalidasi pembayaran hingga status berubah menjadi **Terkonfirmasi / Lunas**.
4. **Lapor Kendala & Kelola Profil:**
   - Gunakan menu **Laporan** untuk mengirim keluhan ke pemilik dan memantau balasannya.
   - Gunakan menu **Profil** jika perlu memperbarui nomor WhatsApp, nama, email, atau password.

### C. Alur Penjaga / Petugas
1. **Aktivasi Akun:** Buka tautan undangan dari pemilik (`/undangan-petugas/{token}`), buat kata sandi, lalu login di `/login`.
2. **Pantau Hunian:** Buka **Dashboard** untuk melihat status kamar dan tagihan pada kos yang ditugaskan.
3. **Laporan Kebersihan Mingguan:** Buka menu **Kebersihan**, pilih properti kos, isi tanggal & area yang dibersihkan, lalu unggah foto bukti pembersihan.
4. **Lapor Kebutuhan / Kerusakan:** Buka menu **Lapor petugas** jika ada perlengkapan kebersihan yang habis atau kerusakan area umum, lalu pantau respon pemilik pada halaman yang sama.
