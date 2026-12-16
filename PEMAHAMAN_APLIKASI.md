# Pemahaman Aplikasi — Klinik Sehat

Catatan konteks kode untuk membantu pekerjaan lanjutan tanpa perlu membaca seluruh repository kembali. Aplikasi adalah sistem informasi klinik berbasis Laravel 12, PHP 8.2+, Blade, CSS/JavaScript khusus, dan MySQL. Domainnya pendaftaran pasien, antrean kunjungan, layanan klinis, rekam medis, resep, dan stok farmasi.

## Peta singkat

- `routes/web.php`: semua halaman dan aksi; halaman operasional dikelompokkan di middleware `receptionist`.
- `app/Http/Controllers`: alur autentikasi, pasien, kunjungan/antrean, tanda vital, pemeriksaan, dan farmasi.
- `app/Models`: relasi Eloquent inti; `Visit` menjadi penghubung pasien, poli/dokter, tanda vital, rekam medis, dan resep.
- `resources/views`: halaman Blade per domain dan layout bersama `layouts/app.blade.php`.
- `public/css/clinic.css`, `public/js/clinic-ux.js`: desain dan interaksi UX global.
- `klinik_sehat.sql`: skema beserta data awal; migration yang ada tidak tampak meliputi seluruh tabel klinis/farmasi.
- `README.md`: ringkasan fitur, akun demo, deployment, dan panduan uji; sebagian keterangan perlu dicocokkan dengan kode aktual.

## Alur bisnis utama

1. **Masuk dan peran:** login mencari akun berdasarkan email + peran lalu memverifikasi hash kata sandi. Sesi menyimpan `user_id`, `user_name`, `user_role`. Registrasi membuat staf dengan peran yang dipilih.
2. **Pendaftaran:** resepsionis mencari atau menambahkan pasien. Sistem membuat nomor RM `RM-#####`. Kunjungan hari ini menyimpan pasien, poli/dokter, jadwal, keluhan, nomor antrean, status check-in, dan prioritas.
3. **Antrean → perawat:** status kunjungan bergerak antara `Belum hadir`, `Menunggu TTV`, `Siap diperiksa`, `Dipanggil`/`Diperiksa`, `Selesai`, atau `Batal`. Perawat menyimpan tanda vital dan anamnesis awal; kunjungan menjadi siap diperiksa.
4. **Pemeriksaan dokter:** dokter mencatat keluhan, pemeriksaan fisik, diagnosis, tindakan, dan ringkasan TTV. Sistem membuat rekam medis. Resep dapat dibuat dari pilihan obat atau teks; resep terstruktur masuk antrean farmasi. Kunjungan ditandai selesai.
5. **Farmasi:** apoteker mengubah status resep (`Menunggu` → `Disiapkan` → `Siap` → `Diserahkan`, atau `Dikembalikan`). Ketika diserahkan, stok item obat berkurang dalam transaksi dan dikunci saat dibaca; kekurangan stok membatalkan transaksi. Halaman stok mendukung restock dan penambahan obat.
6. **Riwayat/laporan:** rekam medis dapat ditelusuri; laporan merangkum kunjungan harian dan farmasi, obat terpakai, dan stok rendah.

## Data inti

`users`, `patients`, `departments`, `doctors`, `visits`, `vital_signs`, `medical_records`, `medicines`, `prescriptions`, `prescription_items`, `clinic_notifications`, serta `password_reset_tokens`. Relasi utamanya: pasien memiliki banyak kunjungan/rekam medis/resep; kunjungan memiliki satu tanda vital dan satu rekam medis serta dapat memiliki resep; resep memiliki item yang dapat terhubung ke obat.

## Antarmuka dan UX

Layout mengubah navigasi berdasarkan `session('user_role')` untuk resepsionis, perawat, dokter, dan apoteker. `clinic-ux.js` menangani toast, deteksi offline, dropdown, sanitasi spasi, validasi inline untuk form bertanda `data-validate="true"`, skeleton untuk pencarian/filter tertentu, dan penguncian tombol submit. Layout juga memuat tag Microsoft Clarity. Beberapa dashboard/notifikasi dapat memakai data contoh yang ditulis langsung di view/controller, jadi tidak semua konten berarti data operasional langsung.

## Batasan dan hal yang perlu diverifikasi

- **Otorisasi peran belum ditegakkan di backend:** `ReceptionistMiddleware` hanya memeriksa adanya `user_id`; semua rute operasional berada di grup itu tanpa cek role. Navigasi Blade menyembunyikan menu menurut peran, tetapi URL/action dapat tetap dipanggil akun lain yang sudah login. Jangan menganggap UI role sebagai kontrol akses.
- **Seeder dan SQL berbeda:** `DatabaseSeeder` membuat satu akun resepsionis dan data kunjungan, sementara dump `klinik_sehat.sql` menyertakan empat akun demo (semua hash sama; README menyebut kata sandi `Sehat2026`). Hasil setup bergantung pada apakah DB diisi dari SQL atau seeder.
- **Klaim README vs kode:** README menyebut pencarian antrean berdasarkan nama/No. RM, tetapi query `QueueController` yang dibaca hanya mencari nama dan nomor RM, tidak NIK. Uji langsung sebelum menjanjikan perilaku tertentu.
- **Validasi domain:** pembuatan kunjungan memvalidasi keberadaan `doctor_id` dan `department_id` secara terpisah, belum memastikan dokter benar-benar milik poli terpilih. Perubahan status kunjungan juga tidak semuanya memvalidasi transisi yang sah.
- **Password reset:** endpoint meminta Laravel mengirim reset link; keberhasilan bergantung pada konfigurasi mail/token store, yang tidak dapat dipastikan dari source saja.
- Jangan menampilkan atau menyalin rahasia environment. `.env` tidak menjadi bagian dokumentasi ini.

## Lokasi kode untuk perubahan umum

| Perubahan | Titik masuk |
|---|---|
| Login/register dan sesi | `AuthController`, `auth/*.blade.php` |
| Akses dan alur URL | `routes/web.php`, `ReceptionistMiddleware` |
| Pasien | `PatientController`, `Patient`, `patients/*.blade.php` |
| Kunjungan dan antrean | `VisitController`, `QueueController`, `Visit`, `visits/`, `queue/` |
| TTV dan pemeriksaan | `TtvController`, `ClinicalController`, model klinis, `nurse/`, `clinical/` |
| E-resep dan stok | `PharmacyController`, model farmasi, `pharmacy/` |
| Navigasi dan interaksi global | `layouts/app.blade.php`, `clinic.css`, `clinic-ux.js` |

