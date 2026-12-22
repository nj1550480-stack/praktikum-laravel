@extends('layouts.publik')

@section('title', 'Peta Panas Sekolah')

@section('content')
    <div class="toolbar">
        <label for="mode-bobot">Bobot</label>
        <select id="mode-bobot">
            <option value="sekolah">Sekolah</option>
            <option value="siswa">Siswa</option>
        </select>
        <label for="filter-jenjang">Jenjang</label>
        <select id="filter-jenjang">
            <option value="">Semua</option>
            <option value="SD">SD</option>
            <option value="SMP">SMP</option>
            <option value="SMA">SMA</option>
            <option value="SMK">SMK</option>
        </select>
        <label for="radius">Radius: <span id="radius-val">30</span></label>
        <input type="range" id="radius" min="10" max="60" value="30">
        <span id="jumlah" class="info"></span>
    </div>
    <div id="peta" class="peta"></div>
    <div class="panel" style="bottom: 16px; left: 16px;">
        <div style="font-weight: 700; margin-bottom: 6px;">Kepadatan</div>
        <div style="width: 180px; height: 12px; border-radius: 6px; background: linear-gradient(to right, #2563eb, #06b6d4, #84cc16, #facc15, #dc2626);"></div>
        <div style="display: flex; justify-content: space-between; font-size: 12px; color: #475569; margin-top: 4px;">
            <span>Rendah</span><span>Tinggi</span>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
    <script>
        const map = Peta.buat('peta');
        let heatLayer = null;
        let semuaFitur = [];

        function gambarPanas() {
            const mode = document.getElementById('mode-bobot').value;
            const radius = parseInt(document.getElementById('radius').value, 10);
            document.getElementById('radius-val').textContent = String(radius);

            let maxSiswa = 1;
            semuaFitur.forEach((fitur) => {
                const siswa = fitur.properties.jumlah_siswa;
                const nilai = (typeof siswa === 'number' && !Number.isNaN(siswa)) ? siswa : 0;
                if (nilai > maxSiswa) maxSiswa = nilai;
            });
            if (maxSiswa < 1) maxSiswa = 1;

            const points = semuaFitur.map((fitur) => {
                const latlng = Peta.latlng(fitur);
                let bobot = 0.35;
                if (mode === 'siswa') {
                    const siswa = fitur.properties.jumlah_siswa;
                    const nilai = (typeof siswa === 'number' && !Number.isNaN(siswa)) ? siswa : 0;
                    bobot = Math.max(nilai / maxSiswa, 0.1);
                }
                return [latlng[0], latlng[1], bobot];
            });

            if (heatLayer) {
                map.removeLayer(heatLayer);
            }
            heatLayer = L.heatLayer(points, {
                radius: radius,
                blur: 25,
                maxZoom: 17,
                max: 1.0,
                gradient: { 0.2: '#2563eb', 0.4: '#06b6d4', 0.6: '#84cc16', 0.8: '#facc15', 1.0: '#dc2626' }
            }).addTo(map);

            if (points.length > 0) {
                const bounds = points.map((p) => [p[0], p[1]]);
                map.fitBounds(L.latLngBounds(bounds).pad(0.1));
            }
            document.getElementById('jumlah').textContent = semuaFitur.length + ' sekolah';
        }

        async function muatData() {
            const jenjang = document.getElementById('filter-jenjang').value;
            const jumlahEl = document.getElementById('jumlah');
            try {
                semuaFitur = await Peta.ambilSekolah(jenjang);
                jumlahEl.classList.remove('status-error');
                gambarPanas();
            } catch (err) {
                console.error(err);
                jumlahEl.textContent = 'Gagal memuat data';
                jumlahEl.classList.add('status-error');
            }
        }

        document.getElementById('mode-bobot').addEventListener('change', gambarPanas);
        document.getElementById('radius').addEventListener('input', gambarPanas);
        document.getElementById('filter-jenjang').addEventListener('change', muatData);
        muatData();
    </script>
@endpush
