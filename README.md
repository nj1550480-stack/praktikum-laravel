# Sig-sekolah

Sistem Informasi Geografis Sekolah. Proyek praktikum mata kuliah Pemrograman Web menggunakan Laravel.

## Fitur
- Login dan manajemen pengguna berdasarkan peran
- Data dan profil sekolah (tambah, ubah, hapus)
- Peta sekolah

## Teknologi
- Laravel (PHP)
- MySQL melalui XAMPP
- Blade, JavaScript, dan Vite

## Cara Menjalankan
1. Clone repository ini, lalu masuk ke foldernya
2. Jalankan `composer install`
3. Salin `.env.example` menjadi `.env`, lalu atur nama database di `.env`
4. Jalankan `php artisan key:generate`
5. Buat database kosong lewat phpMyAdmin
6. Jalankan `php artisan migrate:fresh --seed`
7. Jalankan `npm install` lalu `npm run build`
8. Jalankan `php artisan serve`, lalu buka alamat yang muncul di browser

Catatan: repository ini dipakai untuk latihan Git dan GitHub.
