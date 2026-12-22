@extends('layouts.publik')

@section('title', 'Pencarian Sekolah')

@section('content')
    <div class="toolbar">
        <label for="kata-kunci">Cari</label>
        <input type="text" id="kata-kunci" placeholder="Nama, NPSN, kecamatan">
        <label for="filter-jenjang">Jenjang</label>
        <select id="filter-jenjang">
            <option value="">Semua</option>
            <option value="SD">SD</option>
            <option value="SMP">SMP</option>
            <option value="SMA">SMA</option>
            <option value="SMK">SMK</option>
        </select>
        <button type="button" id="btn-hapus">Hapus</button>
        <span id="jumlah" class="info"></span>
    </div>
    <div id="peta" class="peta"></div>
    <div id="panel-hasil" class="panel" style="top: 70px; right: 12px; width: 320px;">
        <div style="font-weight: 700; margin-bottom: 8px;">Hasil Pencarian</div>
        <div id="daftar-hasil"></div>
    </div>
@endsection

@push('scripts')
<script>
    const map = Peta.buat('peta');
    const markers = L.layerGroup().addTo(map);
    let semuaData = [];
    let markerByNpsn = {};
    let timer = null;

    function cocok(fitur, kata, jenjang) {
        const p = fitur.properties;
        if (jenjang && p.jenjang !== jenjang) return false;
        if (!kata) return true;
        const k = kata.toLowerCase();
        return (p.nama || '').toLowerCase().includes(k)
            || (p.npsn || '').toLowerCase().includes(k)
            || (p.kecamatan || '').toLowerCase().includes(k);
    }

    function render() {
        const kata = document.getElementById('kata-kunci').value.trim();
        const jenjang = document.getElementById('filter-jenjang').value;
        const hasil = semuaData.filter((f) => cocok(f, kata, jenjang));

        markers.clearLayers();
        markerByNpsn = {};
        const bounds = [];
        hasil.forEach((fitur) => {
            const latlng = Peta.latlng(fitur);
            const marker = L.marker(latlng).bindPopup(Peta.popup(fitur));
            marker.addTo(markers);
            markerByNpsn[fitur.properties.npsn] = marker;
            bounds.push(latlng);
        });

        const daftar = document.getElementById('daftar-hasil');
        daftar.textContent = '';
        if (hasil.length === 0) {
            const kosong = document.createElement('div');
            kosong.textContent = 'Tidak ada hasil.';
            kosong.style.color = '#64748b';
            daftar.appendChild(kosong);
        } else {
            hasil.forEach((fitur) => {
                const p = fitur.properties;
                const item = document.createElement('button');
                item.type = 'button';
                item.style.display = 'block';
                item.style.width = '100%';
                item.style.textAlign = 'left';
                item.style.padding = '8px';
                item.style.border = '1px solid #e2e8f0';
                item.style.borderRadius = '4px';
                item.style.background = '#fff';
                item.style.marginBottom = '6px';
                item.style.cursor = 'pointer';

                const nama = document.createElement('div');
                nama.style.fontWeight = '600';
                nama.textContent = p.nama || '-';
                const meta = document.createElement('div');
                meta.style.fontSize = '12px';
                meta.style.color = '#64748b';
                meta.textContent = (p.npsn || '-') + ' Â· ' + (p.jenjang || '-') + ' Â· ' + (p.kecamatan || '-');

                item.appendChild(nama);
                item.appendChild(meta);
                item.addEventListener('click', () => {
                    const latlng = Peta.latlng(fitur);
                    map.flyTo(latlng, 17);
                    const marker = markerByNpsn[p.npsn];
                    if (marker) marker.openPopup();
                });
                daftar.appendChild(item);
            });
        }

        document.getElementById('jumlah').textContent = hasil.length + ' dari ' + semuaData.length + ' sekolah';
        if (bounds.length > 0) {
            map.fitBounds(L.latLngBounds(bounds).pad(0.1));
        }
    }

    async function muatData() {
        const jumlahEl = document.getElementById('jumlah');
        try {
            semuaData = await Peta.ambilSekolah('');
            jumlahEl.classList.remove('status-error');
            render();
        } catch (err) {
            console.error(err);
            jumlahEl.textContent = 'Gagal memuat data';
            jumlahEl.classList.add('status-error');
        }
    }

    document.getElementById('kata-kunci').addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(render, 300);
    });
    document.getElementById('filter-jenjang').addEventListener('change', render);
    document.getElementById('btn-hapus').addEventListener('click', () => {
        document.getElementById('kata-kunci').value = '';
        document.getElementById('filter-jenjang').value = '';
        render();
    });

    muatData();
</script>
@endpush
