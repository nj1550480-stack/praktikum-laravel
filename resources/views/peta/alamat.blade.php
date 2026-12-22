@extends('layouts.publik')

@section('title', 'Cek Lokasi Sekolah')

@section('content')
    <div class="toolbar">
        <span>Klik peta untuk melihat alamat titik dan tiga sekolah terdekat.</span>
        <span id="status" class="info"></span>
    </div>
    <div id="peta" class="peta"></div>
    <div class="panel" style="top: 70px; right: 12px; width: 340px;">
        <div style="font-weight: 700; margin-bottom: 8px;">Informasi Lokasi</div>
        <div id="info-lokasi" style="font-size: 13px; color: #334155; margin-bottom: 10px;">Belum ada titik dipilih.</div>
        <div style="font-weight: 700; margin-bottom: 6px;">Tiga Sekolah Terdekat</div>
        <div id="daftar-terdekat"></div>
    </div>
@endsection

@push('scripts')
<script>
    const map = Peta.buat('peta');
    const layerSekolah = L.layerGroup().addTo(map);
    const layerKlik = L.layerGroup().addTo(map);
    let semuaData = [];
    let markerByNpsn = {};
    let klikTerakhir = 0;

    function formatCoord(n) {
        return Number(n).toFixed(6);
    }

    function ambilDetailAlamat(address) {
        const a = address || {};
        return {
            jalan: a.road || a.pedestrian || a.footway || a.path || '-',
            kelurahan: a.suburb || a.neighbourhood || a.village || a.hamlet || '-',
            kota: a.city || a.town || a.municipality || a.county || '-',
            provinsi: a.state || '-',
            kodePos: a.postcode || '-'
        };
    }

    function renderInfo(latlng, displayName, detail, pesanError) {
        const info = document.getElementById('info-lokasi');
        info.textContent = '';

        const koordinat = document.createElement('div');
        koordinat.textContent = 'Koordinat: ' + formatCoord(latlng[0]) + ', ' + formatCoord(latlng[1]);
        info.appendChild(koordinat);

        if (pesanError) {
            const err = document.createElement('div');
            err.style.color = '#b91c1c';
            err.style.marginTop = '6px';
            err.textContent = pesanError;
            info.appendChild(err);
        }

        const alamat = document.createElement('div');
        alamat.style.marginTop = '6px';
        alamat.textContent = 'Alamat: ' + (displayName || '-');
        info.appendChild(alamat);

        const rincian = [
            ['Jalan', detail.jalan],
            ['Kelurahan/Desa', detail.kelurahan],
            ['Kota/Kabupaten', detail.kota],
            ['Provinsi', detail.provinsi],
            ['Kode pos', detail.kodePos]
        ];
        rincian.forEach((item) => {
            const row = document.createElement('div');
            row.textContent = item[0] + ': ' + (item[1] || '-');
            info.appendChild(row);
        });
    }

    function renderTerdekat(terdekat) {
        const daftar = document.getElementById('daftar-terdekat');
        daftar.textContent = '';
        if (terdekat.length === 0) {
            const kosong = document.createElement('div');
            kosong.style.color = '#64748b';
            kosong.textContent = 'Data sekolah belum tersedia.';
            daftar.appendChild(kosong);
            return;
        }

        terdekat.forEach((item) => {
            const p = item.fitur.properties;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.npsn = p.npsn || '';
            btn.style.display = 'block';
            btn.style.width = '100%';
            btn.style.textAlign = 'left';
            btn.style.padding = '8px';
            btn.style.border = '1px solid #e2e8f0';
            btn.style.borderRadius = '4px';
            btn.style.background = '#fff';
            btn.style.marginBottom = '6px';
            btn.style.cursor = 'pointer';

            const nama = document.createElement('div');
            nama.style.fontWeight = '600';
            nama.textContent = p.nama || '-';
            const meta = document.createElement('div');
            meta.style.fontSize = '12px';
            meta.style.color = '#475569';
            meta.textContent = (p.jenjang || '-') + ' Â· ' + (p.kecamatan || '-');
            const jarak = document.createElement('div');
            jarak.style.fontSize = '12px';
            jarak.style.color = '#1d4ed8';
            jarak.textContent = item.jarak.toFixed(2).replace('.', ',') + ' km (garis lurus)';

            btn.appendChild(nama);
            btn.appendChild(meta);
            btn.appendChild(jarak);
            daftar.appendChild(btn);
        });
    }

    async function reverseGeocode(latlng) {
        const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&accept-language=id&lat='
            + encodeURIComponent(latlng[0]) + '&lon=' + encodeURIComponent(latlng[1]);
        const respon = await fetch(url);
        if (!respon.ok) {
            throw new Error('Nominatim gagal');
        }
        return await respon.json();
    }

    function gambarTerdekat(latlng) {
        const denganJarak = semuaData.map((fitur) => ({
            fitur: fitur,
            jarak: Peta.jarakKm(latlng, Peta.latlng(fitur))
        }));
        denganJarak.sort((a, b) => a.jarak - b.jarak);
        const terdekat = denganJarak.slice(0, 3);

        layerKlik.clearLayers();
        L.circleMarker(latlng, {
            radius: 8,
            color: '#dc2626',
            weight: 2,
            fillColor: '#ef4444',
            fillOpacity: 0.9
        }).bindPopup('Titik yang dipilih').addTo(layerKlik).openPopup();

        terdekat.forEach((item) => {
            const tujuan = Peta.latlng(item.fitur);
            L.polyline([latlng, tujuan], {
                color: '#2563eb',
                weight: 2,
                dashArray: '6 6',
                opacity: 0.8
            }).addTo(layerKlik);
        });

        renderTerdekat(terdekat);
        return terdekat;
    }

    async function handleKlik(e) {
        const sekarang = Date.now();
        if (sekarang - klikTerakhir < 1200) {
            return;
        }
        klikTerakhir = sekarang;

        const latlng = [e.latlng.lat, e.latlng.lng];
        document.getElementById('status').textContent = 'Memuat alamat...';
        gambarTerdekat(latlng);

        let data = null;
        let pesanError = '';
        try {
            data = await reverseGeocode(latlng);
        } catch (err) {
            console.error(err);
            pesanError = 'Alamat tidak dapat dimuat.';
        }

        const detail = ambilDetailAlamat(data ? data.address : null);
        renderInfo(latlng, data ? data.display_name : '-', detail, pesanError);
        document.getElementById('status').textContent = '';
    }

    async function muatData() {
        const status = document.getElementById('status');
        try {
            semuaData = await Peta.ambilSekolah('');
            layerSekolah.clearLayers();
            markerByNpsn = {};
            semuaData.forEach((fitur) => {
                const latlng = Peta.latlng(fitur);
                const marker = L.marker(latlng).bindPopup(Peta.popup(fitur));
                marker.addTo(layerSekolah);
                markerByNpsn[fitur.properties.npsn] = marker;
            });
            status.textContent = semuaData.length + ' sekolah dimuat';
        } catch (err) {
            console.error(err);
            status.textContent = 'Gagal memuat data';
        }
    }

    document.getElementById('daftar-terdekat').addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-npsn]');
        if (!btn) return;
        const npsn = btn.dataset.npsn;
        const marker = markerByNpsn[npsn];
        if (marker) {
            map.flyTo(marker.getLatLng(), 17);
            marker.openPopup();
        }
    });

    map.on('click', handleKlik);
    muatData();
</script>
@endpush
