# Pusat Pelayanan Pengaduan Sosial

Aplikasi web PHP dan MySQL untuk pengelolaan pengaduan sosial secara terpusat, dengan dukungan multi-role dan alur kerja layanan publik.

## Ringkasan

- Role pengguna: Superadmin, Admin Kabupaten, Admin Kecamatan, Admin Desa, Pemohon
- Dashboard sesuai role + statistik pengaduan
- Manajemen pengaduan (status, catatan, riwayat)
- Tema dapat dikonfigurasi
- Import data penerima bantuan

## Fitur Utama

### Landing Page
- Informasi layanan, tujuan, peran tim, dan alur pelayanan
- Desain responsif

### Autentikasi dan Role
- Superadmin: kelola seluruh sistem dan admin
- Admin Kabupaten/Kecamatan/Desa: kelola pengaduan sesuai wilayah
- Pemohon: ajukan dan pantau pengaduan

### Pengelolaan Pengaduan
- Form pengaduan: nama, alamat, no. HP, kategori, permasalahan
- Status: Diterima, Diproses, Diteruskan, Selesai
- Riwayat perubahan status

### Laporan
- Laporan pengaduan dan penerima bantuan

## Persyaratan

- PHP 7.4+
- MySQL 5.7+
- Apache/Nginx (atau XAMPP/Laragon)
- Ekstensi PDO MySQL aktif

## Instalasi

1. Salin proyek ke root web server.
2. Buat database `db_pengaduan_sosial`.
3. Import skema database:

```bash
mysql -u username -p db_pengaduan_sosial < db_pengaduan_sosial.sql
```

4. Atur koneksi database pada file [config/koneksi.php](config/koneksi.php).
5. Akses aplikasi melalui browser:

```
http://localhost/pengaduan_sosial/
```

## Konfigurasi

- Koneksi DB: [config/koneksi.php](config/koneksi.php)
- Pengaturan tema: [config/theme_config.php](config/theme_config.php)
- Data tema: [config/theme_settings.json](config/theme_settings.json)

## Akun Default

> Catatan: ganti password setelah login pertama.

- Superadmin: `superadmin` / `password123`
- Admin Kabupaten (contoh): `admin_tuban` / `password123`
- Admin Kecamatan (contoh): `admin_tuban_kec` / `password123`
- Admin Desa (contoh): `admin_desa` / `password123`

## Struktur Proyek

```
pengaduan_sosial/
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
├── config/
│   ├── koneksi.php
│   ├── theme_config.php
│   └── theme_settings.json
├── db/
│   └── create_penerima_bantuan.sql
├── pages/
│   ├── dashboard.php
│   ├── dashboard_superadmin.php
│   ├── dashboard_kabupaten.php
│   ├── dashboard_kecamatan.php
│   ├── dashboard_desa.php
│   ├── dashboard_pemohon.php
│   ├── data_warga.php
│   ├── import_penerima.php
│   ├── kelola_admin.php
│   ├── kelola_admin_edit.php
│   ├── kelola_pengaduan.php
│   ├── laporan.php
│   ├── laporan_penerima.php
│   ├── login.php
│   ├── logout.php
│   ├── pengaturan.php
│   ├── pengaturan_tema.php
│   └── register.php
├── uploads/
│   └── pengaduan/
├── index.php
├── db_pengaduan_sosial.sql
└── README.md
```

## Panduan Penggunaan

### Pemohon
1. Daftar akun di halaman Register.
2. Login dan pilih "Ajukan Pengaduan".
3. Isi form pengaduan.
4. Pantau status pada dashboard.

### Admin
1. Login menggunakan akun admin.
2. Kelola pengaduan sesuai wilayah.
3. Perbarui status dan catatan penanganan.

### Superadmin
1. Kelola seluruh admin dan pengguna.
2. Kelola pengaturan dan tema.
3. Pantau seluruh laporan.

## Alur Layanan

```
Masyarakat Mengajukan Pengaduan
        ↓
Pilar Sosial Menerima dan Menganalisa
        ↓
Screening Data dan Riwayat Bantuan
        ↓
Integrasi dengan Pihak Terkait
        ↓
Pemberian Solusi dan Penerbitan Dokumen
        ↓
Pengaduan Selesai
```

## Keamanan

- Password di-hash dengan bcrypt
- Session management untuk autentikasi
- Sanitasi input dan prepared statements

## Catatan Pengembangan

- PHP native tanpa framework
- JavaScript murni tanpa library eksternal
- CSS custom tanpa Bootstrap

## Lisensi

Aplikasi ini dibuat untuk tujuan edukasi dan dapat dimodifikasi sesuai kebutuhan.
