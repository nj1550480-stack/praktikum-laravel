<?php

namespace Database\Seeders;

use App\Models\Sekolah;
use Illuminate\Database\Seeder;

class SekolahDemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);

        $kecamatan = [
            ['nama' => 'Banjarmasin Utara', 'lat' => -3.2900, 'lng' => 114.5950, 'jumlah' => 30],
            ['nama' => 'Banjarmasin Timur', 'lat' => -3.3150, 'lng' => 114.6150, 'jumlah' => 22],
            ['nama' => 'Banjarmasin Tengah', 'lat' => -3.3250, 'lng' => 114.5900, 'jumlah' => 16],
            ['nama' => 'Banjarmasin Selatan', 'lat' => -3.3550, 'lng' => 114.5900, 'jumlah' => 26],
            ['nama' => 'Banjarmasin Barat', 'lat' => -3.3200, 'lng' => 114.5650, 'jumlah' => 12],
        ];

        $jenjangOpsi = ['SD', 'SD', 'SD', 'SMP', 'SMP', 'SMA', 'SMK'];
        $nomor = 1;

        foreach ($kecamatan as $kec) {
            for ($i = 0; $i < $kec['jumlah']; $i++) {
                $jenjang = $jenjangOpsi[mt_rand(0, count($jenjangOpsi) - 1)];
                $status = (mt_rand(1, 3) <= 2) ? 'Negeri' : 'Swasta';
                $lat = round($kec['lat'] + (mt_rand(-100, 100) / 10000), 7);
                $lng = round($kec['lng'] + (mt_rand(-100, 100) / 10000), 7);

                $sekolah = Sekolah::updateOrCreate(
                    ['npsn' => sprintf('9%07d', $nomor)],
                    [
                        'nama' => $jenjang . ' Demo ' . $nomor,
                        'jenjang' => $jenjang,
                        'status' => $status,
                        'alamat' => 'Jl. Contoh No. ' . $nomor,
                        'kecamatan' => $kec['nama'],
                        'telepon' => '0511-' . str_pad((string) $nomor, 6, '0', STR_PAD_LEFT),
                        'latitude' => $lat,
                        'longitude' => $lng,
                    ]
                );

                $sekolah->profil()->updateOrCreate([], [
                    'kepala_sekolah' => 'Kepala Sekolah ' . $nomor,
                    'akreditasi' => ['A', 'B', 'C'][mt_rand(0, 2)],
                    'jumlah_siswa' => mt_rand(80, 900),
                    'jumlah_guru' => mt_rand(8, 60),
                ]);

                $nomor++;
            }
        }
    }
}
