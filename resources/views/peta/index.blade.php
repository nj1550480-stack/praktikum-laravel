@extends('layouts.publik')

@section('title', 'Peta Sekolah')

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
<script>
    const map = Peta.buat('peta');
    const markers = L.layerGroup().addTo(map);

    async function muatData() {
        const jenjang = document.getElementById('filter-jenjang').value;
        const jumlahEl = document.getElementById('jumlah');
        try {
            const features = await Peta.ambilSekolah(jenjang);
            markers.clearLayers();
            const bounds = [];
            features.forEach((fitur) => {
                const latlng = Peta.latlng(fitur);
                L.marker(latlng).bindPopup(Peta.popup(fitur)).addTo(markers);
                bounds.push(latlng);
            });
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
