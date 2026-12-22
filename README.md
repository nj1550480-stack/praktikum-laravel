# SIG Sekolah

Aplikasi Sistem Informasi Geografis (SIG) Sekolah berbasis Laravel. Frontend publik menampilkan tujuh menu peta interaktif yang seluruhnya memakai data tabel `sekolahs` dan `profil_sekolahs`.

## Menu Peta Publik

| Menu | URL | Nama route | Fungsi |
|---|---|---|---|
| Peta Sekolah | `/` | `peta.index` | Marker sekolah, popup, filter jenjang |
| Pencarian | `/pencarian` | `peta.cari` | Cari nama, NPSN, kecamatan; hasil dapat diklik |
| Klaster | `/klaster` | `peta.klaster` | Marker berdekatan digabung (`leaflet.markercluster`) |
| Peta Panas | `/peta-panas` | `peta.panas` | Kepadatan sekolah atau siswa (`leaflet.heat`) |
| Wilayah | `/wilayah` | `peta.wilayah` | Poligon perkiraan sebaran sekolah per kecamatan |
| Rute | `/rute` | `peta.rute` | Rute antar sekolah pilihan (OSRM demo) |
| Cek Lokasi | `/cek-alamat` | `peta.alamat` | Alamat titik dan tiga sekolah terdekat |

Data peta tersedia pada:

- `GET /data/sekolah` &rarr; `peta.data`
- `GET /data/wilayah` &rarr; `peta.data.wilayah`

## Menjalankan Aplikasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## Data Demo

Seeder demo membuat 106 sekolah pada lima kecamatan Banjarmasin. Jalankan secara manual (tidak dipanggil dari `DatabaseSeeder`):

```bash
php artisan db:seed --class=SekolahDemoSeeder
```

Seeder memakai `mt_srand(2026)` dan `updateOrCreate` pada `npsn`, sehingga aman dijalankan berulang tanpa menggandakan data.

Untuk menghapus data demo:

```sql
DELETE FROM sekolahs WHERE npsn LIKE '9%';
```

## Pengujian

```bash
php artisan test
```

Pengujian menu peta ada di `tests/Feature/PetaMenuTest.php` dan memakai SQLite in-memory sesuai `phpunit.xml`.

## Batasan Layanan Eksternal

- Tile peta: OpenStreetMap (`https://tile.openstreetmap.org`), tanpa API key.
- Geocoding: Nominatim (`https://nominatim.openstreetmap.org`), hanya untuk pemakaian ringan dan maksimal satu permintaan per detik.
- Routing: OSRM demo (`https://router.project-osrm.org`), bukan layanan produksi. Jika gagal, menu Rute memakai cadangan garis lurus.
- Plugin peta dimuat dari unpkg: Leaflet 1.9.4, leaflet.markercluster 1.4.1, leaflet.heat 0.2.0, dan leaflet-polylinedecorator 1.6.0.
- Poligon menu Wilayah adalah perkiraan sebaran titik sekolah, bukan batas administrasi resmi.

Untuk aplikasi produksi, sediakan layanan geocoding/routing sendiri dan simpan aset plugin secara lokal.

## Lisensi

Laravel open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
