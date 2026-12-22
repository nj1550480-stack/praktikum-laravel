@extends('layouts.publik')

@section('title', 'Wilayah Sebaran Sekolah')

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
    <div class="panel" style="bottom: 16px; left: 16px; max-width: 260px;">
        <div style="font-weight: 700; margin-bottom: 6px;">Sebaran per Kecamatan</div>
        <div style="font-size: 12px; color: #475569; margin-bottom: 8px;">
            Poligon adalah perkiraan sebaran titik sekolah, bukan batas administrasi resmi.
        </div>
        <div style="display: grid; gap: 4px; font-size: 13px;">
            <div><span style="display:inline-block;width:14px;height:14px;background:#dc2626;opacity:.6;margin-right:6px;vertical-align:middle;"></span>Padat (>= 80%)</div>
            <div><span style="display:inline-block;width:14px;height:14px;background:#ea580c;opacity:.6;margin-right:6px;vertical-align:middle;"></span>Sedang-tinggi (>= 60%)</div>
            <div><span style="display:inline-block;width:14px;height:14px;background:#f59e0b;opacity:.6;margin-right:6px;vertical-align:middle;"></span>Sedang (>= 40%)</div>
            <div><span style="display:inline-block;width:14px;height:14px;background:#3b82f6;opacity:.6;margin-right:6px;vertical-align:middle;"></span>Rendah (&lt; 40%)</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const map = Peta.buat('peta');
    let layerWilayah = null;

    function warnaUntuk(rasio) {
        if (rasio >= 0.8) return '#dc2626';
        if (rasio >= 0.6) return '#ea580c';
        if (rasio >= 0.4) return '#f59e0b';
        return '#3b82f6';
    }

    async function muatData() {
        const jenjang = document.getElementById('filter-jenjang').value;
        const jumlahEl = document.getElementById('jumlah');
        try {
            const url = window.PETA_URL.wilayah + '?jenjang=' + encodeURIComponent(jenjang);
            const respon = await fetch(url);
            if (!respon.ok) {
                throw new Error('Gagal memuat data');
            }
            const data = await respon.json();
            if (layerWilayah) {
                map.removeLayer(layerWilayah);
            }

            let maxSekolah = 1;
            data.features.forEach((f) => {
                const n = f.properties.jumlah_sekolah || 0;
                if (n > maxSekolah) maxSekolah = n;
            });

            layerWilayah = L.geoJSON(data, {
                style: (fitur) => {
                    const rasio = (fitur.properties.jumlah_sekolah || 0) / maxSekolah;
                    const warna = warnaUntuk(rasio);
                    return { color: warna, fillColor: warna, fillOpacity: 0.3, weight: 3 };
                },
                onEachFeature: (fitur, layer) => {
                    const p = fitur.properties;
                    layer.bindTooltip(Peta.esc(p.kecamatan || '-'), { sticky: true });
                    layer.bindPopup(
                        `<strong>${Peta.esc(p.kecamatan || '-')}</strong><br>` +
                        `Jumlah sekolah: ${p.jumlah_sekolah ?? 0}<br>` +
                        `Jumlah siswa: ${p.jumlah_siswa ?? 0}<br>` +
                        `<small>Perkiraan sebaran, bukan batas administrasi resmi.</small>`
                    );
                }
            }).addTo(map);

            jumlahEl.textContent = data.features.length + ' kecamatan';
            jumlahEl.classList.remove('status-error');
            const bounds = layerWilayah.getBounds();
            if (bounds.isValid()) {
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
