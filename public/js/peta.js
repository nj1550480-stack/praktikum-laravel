const Peta = {
    pusat: [-3.3194, 114.5908],

    buat(idElemen, zoom = 12) {
        const map = L.map(idElemen).setView(Peta.pusat, zoom);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        return map;
    },

    esc(teks) {
        const d = document.createElement('div');
        d.textContent = teks ?? '';
        return d.innerHTML;
    },

    async ambilSekolah(jenjang = '') {
        const url = window.PETA_URL.data + '?jenjang=' + encodeURIComponent(jenjang);
        const respon = await fetch(url);
        if (!respon.ok) {
            throw new Error('Gagal memuat data');
        }
        const data = await respon.json();
        return data.features;
    },

    latlng(fitur) {
        return [fitur.geometry.coordinates[1], fitur.geometry.coordinates[0]];
    },

    popup(fitur) {
        const p = fitur.properties;
        const [lng, lat] = fitur.geometry.coordinates;
        return `
            <strong>${Peta.esc(p.nama) || '-'}</strong><br>
            NPSN: ${Peta.esc(p.npsn) || '-'}<br>
            ${Peta.esc(p.jenjang) || '-'} - ${Peta.esc(p.status) || '-'}<br>
            ${Peta.esc(p.alamat) || '-'}, ${Peta.esc(p.kecamatan) || '-'}<br>
            Telp: ${Peta.esc(p.telepon) || '-'}<br>
            Kepala sekolah: ${Peta.esc(p.kepala_sekolah) || '-'}<br>
            Akreditasi: ${Peta.esc(p.akreditasi) || '-'}<br>
            Siswa: ${p.jumlah_siswa ?? '-'} | Guru: ${p.jumlah_guru ?? '-'}<br>
            <small>Koordinat: ${lat}, ${lng}</small>
        `;
    },

    jarakKm(a, b) {
        const R = 6371;
        const toRad = (deg) => deg * Math.PI / 180;
        const dLat = toRad(b[0] - a[0]);
        const dLng = toRad(b[1] - a[1]);
        const lat1 = toRad(a[0]);
        const lat2 = toRad(b[0]);
        const h = Math.sin(dLat / 2) * Math.sin(dLat / 2)
            + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.sqrt(h));
    },

    ikonAngka(angka, warna) {
        return L.divIcon({
            className: '',
            html: `<div style="background:${warna};color:#fff;width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);">${Peta.esc(String(angka))}</div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -15]
        });
    }
};
