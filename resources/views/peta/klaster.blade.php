@extends('layouts.publik')

@section('title', 'Klaster Sekolah')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css">
@endpush

@section('content')
    <div class="toolbar">
        <label for="filter-jenjang">Jenjang</label>
        <select id="filter-jenjang">
            <option value="">Semua</option>
            <option value="SD">SD</option>
            <option value="SMP">SMP</option>
            <option value="SMA">SMA</option>
            <option value="SMK">SMK</option>
        </select>
        <span id="jumlah" class="info"></span>
    </div>
    <div id="peta" class="peta"></div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <script>
        const map = Peta.buat('peta');
        const cluster = L.markerClusterGroup({
            showCoverageOnHover: false,
            maxClusterRadius: 60,
            spiderfyOnMaxZoom: true,
            disableClusteringAtZoom: 17,
            chunkedLoading: true
        });
        map.addLayer(cluster);

        async function muatData() {
            const jenjang = document.getElementById('filter-jenjang').value;
            const jumlahEl = document.getElementById('jumlah');
            try {
                const features = await Peta.ambilSekolah(jenjang);
                cluster.clearLayers();
                const markers = [];
                const bounds = [];
                features.forEach((fitur) => {
                    const latlng = Peta.latlng(fitur);
                    markers.push(L.marker(latlng).bindPopup(Peta.popup(fitur)));
                    bounds.push(latlng);
                });
                cluster.addLayers(markers);
                jumlahEl.textContent = features.length + ' sekolah';
                jumlahEl.classList.remove('status-error');
                if (bounds.length > 0) {
                    map.fitBounds(L.latLngBounds(bounds).pad(0.1));
                }
            } catch (err) {
                console.error(err);
                jumlahEl.textContent = 'Gagal memuat data';
                jumlahEl.classList.add('status-error');
            }
        }

        document.getElementById('filter-jenjang').addEventListener('change', muatData);
        muatData();
    </script>
@endpush
