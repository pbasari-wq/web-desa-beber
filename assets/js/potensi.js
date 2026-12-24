// Peta potensi (Leaflet + OpenStreetMap) dan grafik data potensi (Chart.js)
(function () {
    var data = window.DATA_POTENSI || {};
    var warna = { lahan: '#4f6b3a', olahan: '#b07a12', umkm: '#b07a12', eduwisata: '#8a2e1c', fasilitas: '#3b6e8f', sejarah: '#5b4d8a', lainnya: '#6e6259' };

    // ---------- Peta ----------
    var el = document.getElementById('peta');
    if (el && window.L) {
        var peta = L.map(el, { scrollWheelZoom: false }).setView(data.pusat, data.zoom);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; kontributor OpenStreetMap'
        }).addTo(peta);

        var teks = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
        var penanda = [];
        (data.titik || []).forEach(function (t) {
            var m = L.circleMarker([t.lat, t.lng], {
                radius: 10, weight: 3, color: '#fff', fillColor: warna[t.kategori] || '#6e6259', fillOpacity: 1
            }).addTo(peta);
            var isi = '<strong>' + teks(t.nama) + '</strong>';
            if (t.url) isi += '<br><a href="' + t.url + '">Lihat detail</a>';
            m.bindPopup(isi);
            m.kategori = t.kategori;
            penanda.push(m);
        });
        if (penanda.length > 1) {
            peta.fitBounds(L.featureGroup(penanda).getBounds().pad(0.3));
        } else if (penanda.length === 1) {
            peta.setView(penanda[0].getLatLng(), 16);
        }

        document.querySelectorAll('.filter-kategori [data-kategori]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                var k = tombol.getAttribute('data-kategori');
                document.querySelectorAll('.filter-kategori .btn').forEach(function (b) {
                    b.classList.toggle('btn-sorgum', b === tombol);
                    b.classList.toggle('btn-outline-sorgum', b !== tombol);
                });
                penanda.forEach(function (m) { if (!k || m.kategori === k) m.addTo(peta); else peta.removeLayer(m); });
                document.querySelectorAll('.item-potensi').forEach(function (item) {
                    item.style.display = (!k || item.getAttribute('data-kategori') === k) ? '' : 'none';
                });
            });
        });
    }

    // ---------- Grafik ----------
    if (!window.Chart || !data.grafik) return;
    var warnaGrafik = { lahan: '#4f6b3a', air: '#3b6e8f', ternak: '#b07a12', penduduk: '#8a2e1c', lainnya: '#6e6259' };
    var fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

    // Plugin kecil: tulis nilai di ujung batang, agar angka terbaca tanpa harus menyentuh grafik
    var labelNilai = {
        id: 'labelNilai',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            ctx.save();
            ctx.font = '600 12px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.fillStyle = '#2a221c';
            ctx.textBaseline = 'middle';
            chart.getDatasetMeta(0).data.forEach(function (bar, i) {
                ctx.fillText(fmt.format(chart.data.datasets[0].data[i]), bar.x + 6, bar.y);
            });
            ctx.restore();
        }
    };

    document.querySelectorAll('canvas[data-grafik]').forEach(function (kanvas) {
        var k = kanvas.getAttribute('data-grafik');
        var g = data.grafik[k];
        if (!g) return;
        var maks = Math.max.apply(null, g.nilai);
        new Chart(kanvas, {
            type: 'bar',
            data: { labels: g.label, datasets: [{ data: g.nilai, backgroundColor: warnaGrafik[k] || '#6e6259', borderRadius: 4, barPercentage: 0.75, categoryPercentage: 0.9 }] },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 500 },
                layout: { padding: { right: 56 } },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function (c) { return fmt.format(c.parsed.x) + ' ' + g.satuan; } } }
                },
                scales: {
                    x: { beginAtZero: true, suggestedMax: maks * 1.05, grid: { color: '#efe7da' }, border: { display: false },
                         ticks: { color: '#6e6259', callback: function (v) { return fmt.format(v); } } },
                    y: { grid: { display: false }, border: { display: false }, ticks: { color: '#2a221c', font: { size: 13 } } }
                }
            },
            plugins: [labelNilai]
        });
    });
})();
