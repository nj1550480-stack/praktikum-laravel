<?php

namespace Tests\Feature;

use App\Models\Sekolah;
use App\Models\User;
use App\Support\Geometri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetaMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (method_exists($this, 'withoutVite')) {
            $this->withoutVite();
        }
    }

    private function buatSekolah(array $overrides = [], array $profil = []): Sekolah
    {
        $defaults = [
            'npsn' => '12345678',
            'nama' => 'SD Contoh',
            'jenjang' => 'SD',
            'status' => 'Negeri',
            'alamat' => 'Jl. Contoh',
            'kecamatan' => 'Banjarmasin Tengah',
            'telepon' => '0511-000000',
            'latitude' => -3.3250,
            'longitude' => 114.5900,
        ];

        $sekolah = Sekolah::create(array_merge($defaults, $overrides));
        $sekolah->profil()->create(array_merge([
            'kepala_sekolah' => 'Kepala Contoh',
            'email' => 'sekolah@example.test',
            'website' => 'https://contoh.test',
            'akreditasi' => 'A',
            'jumlah_siswa' => 200,
            'jumlah_guru' => 20,
        ], $profil));

        return $sekolah;
    }

    public function test_ketujuh_halaman_menu_berstatus_200_untuk_tamu(): void
    {
        $urls = ['/', '/pencarian', '/klaster', '/peta-panas', '/wilayah', '/rute', '/cek-alamat'];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_halaman_memuat_tautan_menu_lain_dan_tautan_masuk_bagi_tamu(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee(route('peta.index'));
        $response->assertSee(route('peta.cari'));
        $response->assertSee(route('peta.klaster'));
        $response->assertSee(route('peta.panas'));
        $response->assertSee(route('peta.wilayah'));
        $response->assertSee(route('peta.rute'));
        $response->assertSee(route('peta.alamat'));
        $response->assertSee(route('login'));
        $response->assertDontSee('Dashboard');
    }

    public function test_pengguna_login_melihat_tautan_dashboard_bukan_masuk(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee(route('dashboard'));
        $response->assertDontSee('Masuk');
    }

    public function test_data_sekolah_mengembalikan_feature_collection_dengan_koordinat_lng_lat_angka(): void
    {
        $this->buatSekolah();

        $response = $this->getJson('/data/sekolah');

        $response->assertOk();
        $response->assertJsonPath('type', 'FeatureCollection');
        $data = $response->json();
        $this->assertCount(1, $data['features']);
        $coords = $data['features'][0]['geometry']['coordinates'];
        $this->assertIsFloat($coords[0] + 0.0);
        $this->assertIsFloat($coords[1] + 0.0);
        $this->assertEquals(114.59, $coords[0]);
        $this->assertEquals(-3.325, $coords[1]);
    }

    public function test_data_sekolah_filter_jenjang_hanya_memuat_fitur_sesuai(): void
    {
        $this->buatSekolah(['npsn' => '10000001', 'jenjang' => 'SD', 'nama' => 'SD A']);
        $this->buatSekolah(['npsn' => '10000002', 'jenjang' => 'SMA', 'nama' => 'SMA B']);

        $response = $this->getJson('/data/sekolah?jenjang=SMA');

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data['features']);
        $this->assertSame('SMA', $data['features'][0]['properties']['jenjang']);
    }

    public function test_data_sekolah_memuat_profil_dan_tidak_memuat_email_website(): void
    {
        $this->buatSekolah();

        $response = $this->getJson('/data/sekolah');
        $response->assertOk();

        $props = $response->json('features.0.properties');
        $this->assertArrayHasKey('jumlah_siswa', $props);
        $this->assertArrayHasKey('kepala_sekolah', $props);
        $this->assertArrayHasKey('akreditasi', $props);
        $this->assertSame(200, $props['jumlah_siswa']);
        $this->assertSame('Kepala Contoh', $props['kepala_sekolah']);
        $this->assertSame('A', $props['akreditasi']);
        $this->assertArrayNotHasKey('email', $props);
        $this->assertArrayNotHasKey('website', $props);
    }

    public function test_data_wilayah_mengembalikan_polygon_tertutup_dengan_jumlah_sekolah_benar(): void
    {
        $this->buatSekolah(['npsn' => '20000001', 'kecamatan' => 'Banjarmasin Tengah', 'latitude' => -3.3200, 'longitude' => 114.5900], ['jumlah_siswa' => 100]);
        $this->buatSekolah(['npsn' => '20000002', 'kecamatan' => 'Banjarmasin Tengah', 'latitude' => -3.3300, 'longitude' => 114.5800], ['jumlah_siswa' => 150]);
        $this->buatSekolah(['npsn' => '20000003', 'kecamatan' => 'Banjarmasin Tengah', 'latitude' => -3.3300, 'longitude' => 114.6000], ['jumlah_siswa' => 50]);

        $response = $this->getJson('/data/wilayah');

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data['features']);
        $feature = $data['features'][0];
        $this->assertSame('Polygon', $feature['geometry']['type']);
        $ring = $feature['geometry']['coordinates'][0];
        $this->assertGreaterThanOrEqual(4, count($ring));
        $this->assertSame($ring[0], $ring[count($ring) - 1]);
        $this->assertSame(3, $feature['properties']['jumlah_sekolah']);
        $this->assertSame(300, $feature['properties']['jumlah_siswa']);
    }

    public function test_data_wilayah_mengabaikan_kecamatan_dengan_dua_sekolah(): void
    {
        $this->buatSekolah(['npsn' => '30000001', 'kecamatan' => 'Banjarmasin Timur', 'latitude' => -3.31, 'longitude' => 114.61]);
        $this->buatSekolah(['npsn' => '30000002', 'kecamatan' => 'Banjarmasin Timur', 'latitude' => -3.32, 'longitude' => 114.62]);

        $response = $this->getJson('/data/wilayah');

        $response->assertOk();
        $this->assertCount(0, $response->json('features'));
    }

    public function test_geometri_convex_hull_mengembalikan_titik_sudut_dan_menolak_titik_segaris(): void
    {
        $hull = Geometri::convexHull([[0, 0], [2, 0], [2, 2], [0, 2], [1, 1]]);
        $this->assertCount(4, $hull);

        $normalized = array_map(fn ($p) => [$p[0] + 0.0, $p[1] + 0.0], $hull);
        $this->assertContains([0.0, 0.0], $normalized);
        $this->assertContains([2.0, 0.0], $normalized);
        $this->assertContains([2.0, 2.0], $normalized);
        $this->assertContains([0.0, 2.0], $normalized);
        $this->assertNotContains([1.0, 1.0], $normalized);

        $segaris = Geometri::convexHull([[0, 0], [1, 1], [2, 2]]);
        $this->assertLessThan(3, count($segaris));
    }

    public function test_data_wilayah_filter_jenjang_menyaring_poligon(): void
    {
        $this->buatSekolah(['npsn' => '40000001', 'jenjang' => 'SD', 'kecamatan' => 'Banjarmasin Utara', 'latitude' => -3.2900, 'longitude' => 114.5900]);
        $this->buatSekolah(['npsn' => '40000002', 'jenjang' => 'SD', 'kecamatan' => 'Banjarmasin Utara', 'latitude' => -3.3000, 'longitude' => 114.6000]);
        $this->buatSekolah(['npsn' => '40000003', 'jenjang' => 'SD', 'kecamatan' => 'Banjarmasin Utara', 'latitude' => -3.3000, 'longitude' => 114.5800]);
        $this->buatSekolah(['npsn' => '40000004', 'jenjang' => 'SMA', 'kecamatan' => 'Banjarmasin Selatan', 'latitude' => -3.3500, 'longitude' => 114.5900]);
        $this->buatSekolah(['npsn' => '40000005', 'jenjang' => 'SMA', 'kecamatan' => 'Banjarmasin Selatan', 'latitude' => -3.3600, 'longitude' => 114.6000]);
        $this->buatSekolah(['npsn' => '40000006', 'jenjang' => 'SMA', 'kecamatan' => 'Banjarmasin Selatan', 'latitude' => -3.3600, 'longitude' => 114.5800]);

        $response = $this->getJson('/data/wilayah?jenjang=SD');

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(1, $data['features']);
        $this->assertSame('Banjarmasin Utara', $data['features'][0]['properties']['kecamatan']);
        $this->assertSame(3, $data['features'][0]['properties']['jumlah_sekolah']);
    }
}
