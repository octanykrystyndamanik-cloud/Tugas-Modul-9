# Klinik Sehat — Sistem Informasi Rekam Medis Elektronik (Modul 8)

Aplikasi web manajemen klinik berbasis **Laravel**, **MySQL**, **CSS (`clinic.css`)**, dan **JavaScript (`clinic-ux.js`)** yang dirancang untuk mempercepat pendaftaran pasien, pengelolaan antrean, pemeriksaan klinis, serta layanan farmasi. Aplikasi mencakup **4 peran pengguna** dengan navigasi dinamis serta penerapan *UX states* **Modul 8**.

## Identitas Tim & Tautan Proyek

- **Program:** Vinix Batch 5 — Divisi Web & UI/UX Developer Beginner
- **Kelompok:** Kelompok 6
- **Anggota:**
  - Muhammad Rafli Rinaldy
  - Stanislaus Mattew Nathaniel Dinarta
  - Rifky Andrean
  - Octany Krystyn Br Damanik
- **Repositori GitHub:** https://github.com/mattewdinarta4/Tugas-Modul-7
- **Link Live Web (Produksi):** https://tugas-modul-7-production.up.railway.app
- **Desain Figma (Modul 5):** https://www.figma.com/design/qlz0LK5quzFae4y6pBnpdz/wireframe?node-id=170-228

---

## Penjelasan Sumber Data & Layanan Form

Aplikasi menggunakan arsitektur **two-way (Read & Write)** yang menghubungkan antarmuka interaktif dengan database relasional di cloud:

1. **Database MySQL (`klinik_sehat`) via Laravel Eloquent & Query Builder (Hosting: Railway)**
   - **Autentikasi & Manajemen Akun:** Tabel `users` (Login berbasis peran, Register pengajuan akun staf baru, dan pemulihan kata sandi pada `password_reset_tokens`).
   - **Operasional Resepsionis & Antrean:** Tabel `patients`, `departments`, `doctors`, `visits`, dan `clinic_notifications` mendukung pendaftaran pasien baru, pembaruan data pasien, pencarian (*search*), filter status/poli, *check-in*, dan transisi status antrean secara langsung ke database.
   - **Layanan Klinis & Farmasi Lintas Peran:** Tabel `vital_signs`, `medical_records`, `prescriptions`, `prescription_items`, dan `medicines` terhubung ke controller backend (`TtvController`, `ClinicalController`, `PharmacyController`) untuk pencatatan TTV, pemeriksaan dokter, pembuatan E-Resep, pembaruan status obat, pengelolaan stok obat, serta laporan harian.
2. **Interaktivitas Klien & UX States (`clinic-ux.js` & `clinic.css`)**
   - Menangani validasi input *inline* beserta sanitasi spasi (`.trim()`), animasi *loading skeleton*, penguncian tombol saat submit, *empty state* dengan tombol reset pencarian, *banner* deteksi koneksi terputus, dan *toast notification*.
3. **Keamanan Konfigurasi**
   - Seluruh kredensial database (`DB_HOST`, `DB_PASSWORD`, `APP_KEY`) disimpan di *Environment Variables* Railway dan dikecualikan dari repositori publik melalui `.gitignore` (`.env` tidak ikut ter-upload).

---

## Akun Demo (Password Semua Peran: `Sehat2026`)

| Peran | Email | Fokus Fitur |
| :--- | :--- | :--- |
| **Resepsionis** | `resepsionis@kliniksihat.id` | Dashboard kunjungan, registrasi pasien baru, pendaftaran kunjungan, antrean & *check-in*, laporan harian |
| **Perawat** | `perawat@kliniksihat.id` | Dashboard TTV, input tanda vital (`/ttv`), anamnesis awal (`/pemeriksaan`), antrean & riwayat medis |
| **Dokter** | `dokter@kliniksihat.id` | Dashboard pasien berikutnya & peringatan alergi, pemeriksaan & diagnosis (`/pemeriksaan`), riwayat medis, pantau status E-Resep |
| **Apoteker** | `apoteker@kliniksihat.id` | Dashboard resep masuk & stok menipis, proses E-Resep (`/resep`), kelola stok obat (`/stok`), laporan harian farmasi |

---

## Panduan Singkat Uji Coba untuk Mentor

Mentor dapat mencoba alur fungsional aplikasi secara langsung melalui link produksi (`https://tugas-modul-7-production.up.railway.app`) dengan langkah berikut:

1. **Uji Autentikasi & Validasi Form (`/login` & `/register`)**
   - Coba klik tombol **Masuk** dalam keadaan kosong atau format email salah untuk melihat **validasi inline** di bawah kolom dan sanitasi spasi (`.trim()`).
   - Login menggunakan salah satu akun demo di atas (misalnya `resepsionis@kliniksihat.id` / `Sehat2026`, pilih peran **Resepsionis**) untuk melihat status tombol *loading* (`Memproses masuk...`) dan **Toast Notification**.
2. **Uji Form Tambah Data & Database (`/pasien/baru` & `/kunjungan/baru`)**
   - Pada peran **Resepsionis**, buka menu **Data Pasien → + Pasien Baru**, isi identitas pasien, lalu simpan. Data baru akan tersimpan ke MySQL Railway dan langsung muncul di tabel `/pasien`.
   - Buka **Daftarkan Kunjungan** untuk menambahkan pasien ke antrean hari ini di `/antrean`.
3. **Uji Search, Filter, Loading Skeleton & Empty State (`/pasien` & `/antrean`)**
   - Gunakan kolom pencarian nama/NIK/No. RM atau filter status. Saat mengetik kata kunci yang tidak cocok (misalnya `zzzzz`), sistem menampilkan **Empty State** informatif beserta tombol **Reset**.
4. **Uji Alur Multi-Peran (Perawat, Dokter, Apoteker)**
   - *Logout* lalu login sebagai **Perawat** untuk menguji form **Input Tanda Vital (`/ttv`)**.
   - Login sebagai **Dokter** untuk melihat kartu peringatan alergi pasien dan halaman **Pemeriksaan (`/pemeriksaan`)** serta **Riwayat Medis (`/riwayat`)**.
   - Login sebagai **Apoteker** untuk memproses status obat pada **E-Resep (`/resep`)**, memperbarui stok pada **Stok Obat (`/stok`)**, serta menyalin/mencetak ringkasan di **Laporan Harian (`/laporan-harian`)**.

---

## Peran & Halaman Utama

- **Autentikasi:** `/login`, `/register`, `/lupa-password`
- **Resepsionis:** `/dashboard`, `/antrean`, `/pasien`, `/pasien/baru`, `/kunjungan/baru`, `/laporan-harian`, `/profil-pengaturan`
- **Perawat:** `/dashboard`, `/antrean`, `/pasien`, `/ttv`, `/pemeriksaan` (Anamnesis Awal), `/riwayat`, `/profil-pengaturan`
- **Dokter:** `/dashboard`, `/antrean`, `/pasien`, `/pemeriksaan`, `/riwayat`, `/resep` (lihat status), `/profil-pengaturan`
- **Apoteker:** `/dashboard`, `/resep`, `/stok`, `/laporan-harian` (farmasi), `/profil-pengaturan`

---

## UX States (Modul 8)

- **Toast Notification:** Umpan balik visual halus di pojok kanan bawah untuk setiap aksi pengguna dan pesan *flash* sesi (menggantikan `alert()` bawaan browser).
- **Loading Skeleton & Loading Button:** Animasi *skeleton* saat memuat/menyaring data serta penguncian tombol otomatis dengan *spinner* saat form dikirim agar tidak terjadi *double submit*.
- **Empty State:** Tampilan kosong yang ramah pengguna lengkap dengan tombol **Reset** ketika hasil pencarian atau filter tidak ditemukan.
- **Error & Offline State:** Banner notifikasi otomatis saat koneksi ke server terputus beserta tombol **Coba Lagi**, serta pesan error yang jelas saat validasi gagal.
- **Validasi Form Inline & Sanitasi:** Pemeriksaan kolom wajib, format email, nomor HP, kecocokan kata sandi, dan pembersihan spasi berlebih (`.trim()`).

---

## Log Prompt AI & Catatan Perbaikan Manual

Selama pengembangan Modul 8, AI digunakan sebagai asisten pengkodean bertahap dengan tetap mengunci konsistensi visual dari Modul 7:

| Tahap | Ringkasan Prompt AI | Catatan Verifikasi & Perbaikan Manual |
| :--- | :--- | :--- |
| **1. UX States Global** | *"Pertahankan seluruh class styling `clinic.css` yang sudah ada. Tambahkan script `clinic-ux.js` untuk Loading Skeleton, tombol loading saat submit, Empty State dengan tombol reset, offline error banner, Toast Notification, serta validasi inline & `.trim()`."* | Diuji langsung di browser pada form Login, Register, Pasien Baru, dan Antrean; disesuaikan posisi toast agar tidak menumpuk dengan tombol *logout* di layar kecil (*mobile*). |
| **2. Sidebar & Dashboard Dinamis 4 Peran** | *"Ubah layout sidebar dan dashboard agar otomatis menyesuaikan `session('user_role')` untuk Resepsionis, Perawat, Dokter, dan Apoteker tanpa merusak tampilan Resepsionis yang sudah berjalan."* | Memisahkan rute klinis & farmasi ke view Blade masing-masing (`/ttv`, `/pemeriksaan`, `/riwayat`, `/resep`, `/stok`) serta menambahkan kondisi tampilan khusus Apoteker pada `/laporan-harian`. |
| **3. Penyelarasan Database SQL & Backend Controller** | *"Perbarui `klinik_sehat.sql` agar menyertakan 4 akun demo (resepsionis, dokter, perawat, apoteker) dengan password seragam dan hubungkan seluruh rute operasional ke controller Laravel."* | Ditemukan kolom `nohp` bertipe `int(10)` yang memotong angka nol di depan nomor HP; diperbaiki manual menjadi `varchar(20)` dan nilai `AUTO_INCREMENT` tabel `users` dinaikkan ke `5`. |
| **4. Integrasi Logo & Perbaikan Halaman Auth** | *"Pasang logo `public/images/logo-klinik.png` dan favicon di layout utama serta halaman autentikasi."* | Ditemukan *bug* pada file `forget-password.blade.php` yang sempat tertimpa kode dashboard, typo selector CSS `- {` menjadi `* {`, serta tag penutup `</html>` ganda di `register.blade.php`; seluruhnya diperbaiki dan diuji ulang di browser. |
| **5. Deployment Cloud Railway & Perbaikan Skema HTTPS** | *"Konfigurasikan deployment Laravel dan database MySQL `klinik_sehat.sql` ke Railway agar dapat diakses publik tanpa error aset CSS maupun peringatan keamanan browser pada form."* | Menambahkan variabel `ASSET_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}` di Railway agar aset CSS/JS termuat sempurna, serta menambahkan `URL::forceScheme('https')` pada `routes/web.php` untuk mengatasi peringatan *mixed content* saat submit form di balik proxy Railway. |

---

## Alur Git & Kolaborasi

- Pengembangan dikerjakan pada branch fitur terpisah (**`feat/dynamic-data`** dan **`feat/backend-klinik`**) tanpa mengubah branch `main` secara langsung.
- Seluruh perubahan digabungkan ke branch `main` melalui mekanisme **Pull Request** setelah pengujian fitur dan verifikasi deployment selesai.

---

## Menjalankan Proyek Secara Lokal

1. Pastikan XAMPP (MySQL) dan PHP/Composer berjalan, lalu *import* file `klinik_sehat.sql` ke phpMyAdmin.
2. Salin `.env.example` menjadi `.env` (jika belum ada), sesuaikan konfigurasi database `klinik_sehat`, lalu jalankan `php artisan key:generate`.
3. Jalankan `php artisan serve` lalu buka `http://127.0.0.1:8000`.