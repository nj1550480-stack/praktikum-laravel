@extends('layouts.publik')

@section('title', 'Rute Sekolah')

@section('content')
    <div class="toolbar">
        <label for="cari-rute">Cari sekolah</label>
        <input type="text" id="cari-rute" placeholder="Nama sekolah">
        <button type="button" id="btn-buat">Buat Rute</button>
        <button type="button" id="btn-reset">Reset</button>
        <span id="jumlah" class="info"></span>
    </div>
    <div id="peta" class="peta"></div>
    <div class="panel" style="top: 70px; left: 12px; width: 320px;">
        <div style="font-weight: 700; margin-bottom: 8px;">Pilih Sekolah (maks. 10)</div>
        <div id="daftar-pilih" style="max-height: 260px; overflow: auto; border: 1px solid #e2e8f0; border-radius: 4px; padding: 6px; margin-bottom: 10px;"></div>
        <div style="font-weight: 700; margin-bottom: 4px;">Urutan rute</div>
        <div id="urutan-rute" style="font-size: 13px; color: #334155; margin-bottom: 10px;">Belum ada pilihan.</div>
        <div style="font-weight: 700; margin-bottom: 4px;">Informasi rute</div>
        <div id="info-rute" style="font-size: 13px; color: #334155;">Pilih minimal 2 sekolah.</div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet-polylinedecorator@1.6.0/dist/leaflet.polylineDecorator.js"></script>
    <script>
        const map = Peta.buat('peta');
        const layerKonteks = L.layerGroup().addTo(map);
        const layerRute = L.layerGroup().addTo(map);
        let semuaData = [];
        let pilihan = [];
        let sedangMemuat = false;

        function renderDaftar() {
            const kata = document.getElementById('cari-rute').value.trim().toLowerCase();
            const daftar = document.getElementById('daftar-pilih');
            daftar.textContent = '';
            const dataTampil = semuaData.filter((f) => {
                if (!kata) return true;
                return (f.properties.nama || '').toLowerCase().includes(kata);
            });

            dataTampil.forEach((fitur) => {
                const p = fitur.properties;
                const label = document.createElement('label');
                label.style.display = 'block';
                label.style.padding = '4px 2px';
                label.style.fontSize = '13px';
                label.style.cursor = 'pointer';

                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.value = p.npsn;
                cb.style.marginRight = '6px';
                cb.checked = pilihan.some((x) => x.properties.npsn === p.npsn);
                cb.addEventListener('change', () => onPilih(fitur, cb.checked, cb));

                const teks = document.createElement('span');
                teks.textContent = (p.nama || '-') + ' (' + (p.jenjang || '-') + ')';

                label.appendChild(cb);
                label.appendChild(teks);
                daftar.appendChild(label);
            });
        }

        function onPilih(fitur, checked, cb) {
            const npsn = fitur.properties.npsn;
            if (checked) {
                if (pilihan.length >= 10) {
                    cb.checked = false;
                    alert('Maksimal 10 sekolah.');
                    return;
                }
                if (!pilihan.some((x) => x.properties.npsn === npsn)) {
                    pilihan.push(fitur);
                }
            } else {
                pilihan = pilihan.filter((x) => x.properties.npsn !== npsn);
            }
            renderUrutan();
        }

        function renderUrutan() {
            const el = document.getElementById('urutan-rute');
            if (pilihan.length === 0) {
                el.textContent = 'Belum ada pilihan.';
                return;
            }
            el.textContent = pilihan.map((f, i) => (i + 1) + '. ' + (f.properties.nama || '-')).join(' â†’ ');
        }

        function warnaMarker(index, total) {
            if (index === 0) return '#16a34a';
            if (index === total - 1) return '#dc2626';
            return '#2563eb';
        }

        function formatKm(km) {
            return km.toFixed(2).replace('.', ',') + ' km';
        }

        async function ambilRute(titik) {
            const coords = titik.map((t) => t[1] + ',' + t[0]).join(';');
            const url = 'https://router.project-osrm.org/route/v1/driving/' + coords + '?overview=full&geometries=geojson';
            try {
                const respon = await fetch(url);
                if (!respon.ok) {
                    throw new Error('OSRM gagal');
                }
                const data = await respon.json();
                if (!data.routes || !data.routes[0]) {
                    throw new Error('Rute tidak ditemukan');
                }
                const route = data.routes[0];
                const garis = route.geometry.coordinates.map((c) => [c[1], c[0]]);
                const legs = (route.legs || []).map((leg) => ({
                    jarak: (leg.distance || 0) / 1000,
                    durasi: (leg.duration || 0) / 60
                }));
                return {
                    garis: garis,
                    jarak: (route.distance || 0) / 1000,
                    durasi: (route.duration || 0) / 60,
                    legs: legs,
                    sumber: 'OSRM demo'
                };
            } catch (err) {
                console.error(err);
                const garis = titik.slice();
                const legs = [];
                let total = 0;
                for (let i = 1; i < titik.length; i++) {
                    const d = Peta.jarakKm(titik[i - 1], titik[i]);
                    legs.push({ jarak: d, durasi: null });
                    total += d;
                }
                return {
                    garis: garis,
                    jarak: total,
                    durasi: null,
                    legs: legs,
                    sumber: 'Garis lurus'
                };
            }
        }

        function tampilkanRute(hasil) {
            layerRute.clearLayers();
            const garis = L.polyline(hasil.garis, { color: '#2563eb', weight: 4, opacity: 0.85 }).addTo(layerRute);
            L.polylineDecorator(garis, {
                patterns: [
                    {
                        offset: '5%',
                        repeat: 100,
                        symbol: L.Symbol.arrowHead({ pixelSize: 10, polygon: false, pathOptions: { stroke: true, color: '#1d4ed8', weight: 2 } })
                    }
                ]
            }).addTo(layerRute);

            pilihan.forEach((fitur, index) => {
                const latlng = Peta.latlng(fitur);
                const marker = L.marker(latlng, { icon: Peta.ikonAngka(index + 1, warnaMarker(index, pilihan.length)) });
                const p = fitur.properties;
                let jarakDariSebelumnya = '-';
                if (index > 0 && hasil.legs[index - 1]) {
                    jarakDariSebelumnya = formatKm(hasil.legs[index - 1].jarak);
                }
                marker.bindPopup(
                    `<strong>${Peta.esc(p.nama)}</strong><br>` +
                    `Alamat: ${Peta.esc(p.alamat) || '-'}<br>` +
                    `Jarak dari titik sebelumnya: ${jarakDariSebelumnya}`
                );
                marker.addTo(layerRute);
            });

            map.fitBounds(garis.getBounds().pad(0.1));

            const info = document.getElementById('info-rute');
            info.textContent = '';
            const baris = [
                'Jumlah titik: ' + pilihan.length,
                'Total jarak: ' + formatKm(hasil.jarak),
                'Perkiraan waktu: ' + (hasil.durasi != null ? Math.round(hasil.durasi) + ' menit' : '-'),
                'Sumber rute: ' + hasil.sumber
            ];
            baris.forEach((t) => {
                const div = document.createElement('div');
                div.textContent = t;
                info.appendChild(div);
            });
        }

        async function buatRute() {
            if (pilihan.length < 2) {
                alert('Pilih minimal 2 sekolah.');
                return;
            }
            if (sedangMemuat) return;
            sedangMemuat = true;
            const btn = document.getElementById('btn-buat');
            btn.disabled = true;
            btn.textContent = 'Memuat...';
            try {
                const titik = pilihan.map((f) => Peta.latlng(f));
                const hasil = await ambilRute(titik);
                tampilkanRute(hasil);
            } finally {
                sedangMemuat = false;
                btn.disabled = false;
                btn.textContent = 'Buat Rute';
            }
        }

        function resetRute() {
            pilihan = [];
            layerRute.clearLayers();
            renderDaftar();
            renderUrutan();
            const info = document.getElementById('info-rute');
            info.textContent = 'Pilih minimal 2 sekolah.';
        }

        async function muatData() {
            const jumlahEl = document.getElementById('jumlah');
            try {
                semuaData = await Peta.ambilSekolah('');
                layerKonteks.clearLayers();
                const bounds = [];
                semuaData.forEach((fitur) => {
                    const latlng = Peta.latlng(fitur);
                    L.circleMarker(latlng, {
                        radius: 5,
                        color: '#64748b',
                        weight: 1,
                        fillColor: '#94a3b8',
                        fillOpacity: 0.8
                    }).bindTooltip(Peta.esc(fitur.properties.nama || '-')).addTo(layerKonteks);
                    bounds.push(latlng);
                });
                if (bounds.length > 0) {
                    map.fitBounds(L.latLngBounds(bounds).pad(0.1));
                }
                jumlahEl.textContent = semuaData.length + ' sekolah';
                jumlahEl.classList.remove('status-error');
                renderDaftar();
            } catch (err) {
                console.error(err);
                jumlahEl.textContent = 'Gagal memuat data';
                jumlahEl.classList.add('status-error');
            }
        }

        document.getElementById('cari-rute').addEventListener('input', renderDaftar);
        document.getElementById('btn-buat').addEventListener('click', buatRute);
        document.getElementById('btn-reset').addEventListener('click', resetRute);
        muatData();
    </script>
@endpush
