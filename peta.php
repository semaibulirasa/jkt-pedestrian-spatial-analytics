<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemodelan Pergeseran Ruang - Jakarta Walkability Geoportal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet-minimap/3.6.1/Control.MiniMap.min.css" />
    <link rel="stylesheet" href="https://api.mapbox.com/mapbox.js/plugins/leaflet-fullscreen/v1.0.1/leaflet.fullscreen.css" />
    <style>
        body, html { height: 100%; margin: 0; background-color: #f3efe6; font-family: 'Segoe UI', system-ui, sans-serif; overflow: hidden; }
        
        .top-nav {
            height: 58px; background: #0b2545; color: white; border-bottom: 3px solid #f77f00;
            display: flex; align-items: center; justify-content: space-between; padding: 0 24px;
        }

        .workspace {
            height: calc(100vh - 58px); display: flex; gap: 16px; padding: 16px;
        }

        .map-wrapper {
            flex: 1.55; position: relative; border-radius: 16px; overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.12); border: 1px solid #dcd6c8; background: #1e293b;
        }
        #map { height: 100%; width: 100%; }

        /* filter bar di atas peta */
        .map-filter-bar {
            position: absolute;
            top: 14px;
            left: 54px;
            right: auto;
            z-index: 999;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 6px 10px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.7);
            box-shadow: 0 8px 28px rgba(11, 37, 69, 0.16);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }

        .filter-divider {
            width: 1px;
            height: 22px;
            background: #cbd5e1;
        }

        .filter-select-modern {
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            border-radius: 999px;
            padding: 5px 32px 5px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .filter-select-modern:hover,
        .filter-select-modern:focus {
            border-color: #0b2545;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(11, 37, 69, 0.08);
            outline: none;
        }

        /* tombol kategori */
        .cat-pills {
            display: flex;
            align-items: center;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 999px;
            gap: 2px;
        }
        .cat-pill-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 12.5px;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .cat-pill-btn:hover {
            color: #0f172a;
            background: rgba(255, 255, 255, 0.6);
        }
        .cat-pill-btn.active {
            background: #0b2545;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(11, 37, 69, 0.25);
        }
        .cat-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .map-loading {
            position: absolute; bottom: 16px; left: 50%; transform: translateX(-50%);
            z-index: 1000; background: rgba(11, 37, 69, 0.92); color: white;
            padding: 8px 18px; border-radius: 30px; font-size: 12.5px; font-weight: 600;
            display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.25);
            transition: opacity 0.3s ease;
        }

        .story-panel {
            flex: 1; max-width: 460px; background: #faf8f3; border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1); border: 1px solid #e0d9c8;
            padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px;
        }

        .highlight-box {
            background: #fff3cd; border-left: 5px solid #d9534f; border-radius: 10px; padding: 12px 14px;
        }

        .rank-card {
            background: white; border-radius: 10px; padding: 10px 14px; margin-bottom: 8px;
            border: 1px solid #ebe6da; cursor: pointer; transition: all 0.2s;
        }
        .rank-card:hover { transform: translateX(4px); border-color: #d9534f; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        .rank-card.active-wilayah { border: 2px solid #0b2545; background: #eef4ff; }

        .legend-choropleth {
            background: rgba(255, 255, 255, 0.95); padding: 10px 14px; border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15); font-size: 11.5px; line-height: 1.6;
        }
        .legend-choropleth i {
            width: 16px; height: 12px; float: left; margin-right: 8px; margin-top: 3px; border-radius: 2px;
        }
        .popup-img { width: 100%; height: 125px; object-fit: cover; border-radius: 8px; margin-bottom: 8px; }
    </style>
</head>
<body>

<!-- navbar -->
<div class="top-nav">
    <div class="d-flex align-items-center gap-2">
        <span class="bg-warning text-dark px-2 py-1 rounded fw-bolder small">JKT-SATU</span>
        <span class="fw-bold">Pemodelan Spasial Pergeseran Ruang & Walkability DKI Jakarta</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="index.php" class="btn btn-outline-light btn-sm"><i class="bi bi-house-door"></i> Beranda</a>
        <a href="tabel.php" class="btn btn-outline-light btn-sm"><i class="bi bi-table"></i> Tabel Data</a>
        <button class="btn btn-warning btn-sm fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-circle-fill"></i> Tambah Titik</button>
    </div>
</div>

<!-- layout 2 kolom: peta & panel kanan -->
<div class="workspace">
    
    <div class="map-wrapper">
        <div class="map-filter-bar">
            <div class="d-flex align-items-center gap-2 ps-1">
                <i class="bi bi-geo-alt-fill text-primary"></i>
                <select id="filterWilayah" class="form-select form-select-sm filter-select-modern" style="width: 175px;">
                    <option value="ALL">Semua DKI Jakarta</option>
                    <option value="Jakarta Pusat">Jakarta Pusat</option>
                    <option value="Jakarta Selatan">Jakarta Selatan</option>
                    <option value="Jakarta Barat">Jakarta Barat</option>
                    <option value="Jakarta Timur">Jakarta Timur</option>
                    <option value="Jakarta Utara">Jakarta Utara</option>
                </select>
                <button id="btnResetWilayah" class="btn btn-light btn-sm rounded-circle border d-none" onclick="pilihWilayah('ALL')" title="Reset ke Semua Wilayah" style="width:30px; height:30px; padding:0;">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>

            <div class="filter-divider d-none d-sm-block"></div>

            <div class="cat-pills">
                <button type="button" class="cat-pill-btn active" onclick="filterKategori('ALL', this)">Semua</button>
                <button type="button" class="cat-pill-btn" onclick="filterKategori('Revitalisasi', this)">
                    <span class="cat-dot" style="background:#10b981;"></span>TOD
                </button>
                <button type="button" class="cat-pill-btn" onclick="filterKategori('Okupasi', this)">
                    <span class="cat-dot" style="background:#f59e0b;"></span>Ruko
                </button>
                <button type="button" class="cat-pill-btn" onclick="filterKategori('Terputus', this)">
                    <span class="cat-dot" style="background:#ef4444;"></span>Industri
                </button>
            </div>
        </div>

        <div id="map"></div>

        <!-- indikator loading wms -->
        <div id="mapLoading" class="map-loading d-none">
            <span class="spinner-border spinner-border-sm text-warning"></span>
            <span id="mapLoadingText">Memuat layer wilayah...</span>
        </div>
    </div>

    <!-- panel info kanan -->
    <div class="story-panel">
        <div>
            <span class="badge bg-danger mb-1" id="badgeModeWilayah">CAKUPAN: SELURUH DKI JAKARTA</span>
            <h4 class="fw-bold mb-1" id="judulPanelKanan">Wilayah Mana yang Paling Tergeser?</h4>
            <p class="small text-muted mb-0">Pilih wilayah kota untuk mengaktifkan shapefile batas administrasi serta jaringan jalan hasil clip di wilayah tersebut.</p>
        </div>

        <div class="highlight-box" id="boxSorotan">
            <div class="small fw-bold text-danger text-uppercase mb-1"><i class="bi bi-exclamation-octagon-fill"></i> Analisis Spasial Wilayah</div>
            <div class="small text-dark" id="teksSorotan">
                Memuat analisis perbandingan antar wilayah kota administrasi DKI Jakarta...
            </div>
        </div>

        <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small text-uppercase text-secondary">Peringkat Indeks Pergeseran Wilayah</span>
                <span class="small text-muted">Klik untuk isolasi peta</span>
            </div>
            <div id="listPeringkatWilayah"></div>
        </div>

        <div>
            <div class="fw-bold small text-uppercase text-secondary mb-2">Koridor Sampel Audit Lapangan</div>
            <div id="daftarKoridor" class="small"></div>
        </div>
    </div>
</div>

<!-- modal tambah titik baru -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formTambah" enctype="multipart/form-data">
                <div class="modal-header text-white" style="background: #0b2545;">
                    <h5 class="modal-title fs-6"><i class="bi bi-geo-alt-fill text-warning"></i> Tambah Titik Audit Pedestrian</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-1 px-2 small mb-2">
                        💡 <strong>Klik pada peta</strong> terlebih dahulu untuk mengisi koordinat otomatis!
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Nama Lokasi / Koridor</label>
                        <input type="text" name="nama_lokasi" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Wilayah Kota</label>
                            <select name="wilayah_kota" class="form-select form-select-sm">
                                <option>Jakarta Pusat</option>
                                <option>Jakarta Selatan</option>
                                <option>Jakarta Barat</option>
                                <option>Jakarta Timur</option>
                                <option>Jakarta Utara</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Zona Radius</label>
                            <select name="zona_radius" class="form-select form-select-sm">
                                <option>Dalam 5 Km (Core)</option>
                                <option>Luar 5 Km (Periphery)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Kategori Ruang</label>
                        <select name="kategori_ruang" class="form-select form-select-sm">
                            <option>Revitalisasi Complete Street</option>
                            <option>Okupasi Komersial & Parkir</option>
                            <option>Trotoar Terputus & Utilitas</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Lebar Efektif (m)</label>
                            <input type="number" step="0.01" name="lebar_efektif_m" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Skor Lokal (0-100)</label>
                            <input type="number" name="skor_lokal" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Latitude</label>
                            <input type="text" id="inputLat" name="latitude" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Longitude</label>
                            <input type="text" id="inputLng" name="longitude" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Upload Foto Lapangan</label>
                        <input type="file" name="foto_file" accept="image/*" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Keterangan Kondisi</label>
                        <textarea name="keterangan" class="form-control form-control-sm" rows="2" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary btn-sm">Simpan ke Database</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-minimap/3.6.1/Control.MiniMap.min.js"></script>
<script src="https://api.mapbox.com/mapbox.js/plugins/leaflet-fullscreen/v1.0.1/Leaflet.fullscreen.min.js"></script>

<script>
    var map = L.map('map', { fullscreenControl: true }).setView([-6.205, 106.845], 11);

    // basemap citra satelit esri
    var satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '&copy; Esri World Imagery'
    }).addTo(map);

    // minimap pojok kiri bawah
    var osmMini = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png');
    new L.Control.MiniMap(osmMini, { toggleDisplay: true, minimized: true, position: 'bottomleft' }).addTo(map);

    // mapping layer wms geoserver per kota
    var wmsUrl = "/geoserver/pgweb_jakarta/wms";

    var configLayerWilayah = {
        "ALL": {
            poligon: "pgweb_jakarta:jakarta_raya",
            jalan: "pgweb_jakarta:jalan_jakarta",
            kunciPoligon: ["jakarta_raya"],
            kunciJalan: ["jalan_jakarta"],
            center: [-6.205, 106.845],
            zoom: 11
        },
        "Jakarta Pusat": {
            poligon: "pgweb_jakarta:Jakarta_Pusat",
            jalan: "pgweb_jakarta:jalan_jakpus",
            kunciPoligon: ["pusat"],
            kunciJalan: ["jalan", "pusat", "jakpus"],
            center: [-6.182, 106.834],
            zoom: 13
        },
        "Jakarta Selatan": {
            poligon: "pgweb_jakarta:Jakarta_Selatan",
            jalan: "pgweb_jakarta:jalan_jaksel",
            kunciPoligon: ["selatan"],
            kunciJalan: ["jalan", "selatan", "jaksel"],
            center: [-6.265, 106.810],
            zoom: 12
        },
        "Jakarta Barat": {
            poligon: "pgweb_jakarta:Jakarta_Barat",
            jalan: "pgweb_jakarta:jalan_jakbar",
            kunciPoligon: ["barat"],
            kunciJalan: ["jalan", "barat", "jakbar"],
            center: [-6.168, 106.755],
            zoom: 12
        },
        "Jakarta Timur": {
            poligon: "pgweb_jakarta:Jakarta_Timur",
            jalan: "pgweb_jakarta:jalan_jaktim",
            kunciPoligon: ["timur"],
            kunciJalan: ["jalan", "timur", "jaktim"],
            center: [-6.225, 106.900],
            zoom: 12
        },
        "Jakarta Utara": {
            poligon: "pgweb_jakarta:Jakarta_Utara",
            jalan: "pgweb_jakarta:jalan_jakut",
            kunciPoligon: ["utara"],
            kunciJalan: ["jalan", "utara", "jakut"],
            center: [-6.135, 106.880],
            zoom: 12
        }
    };

    var daftarLayerGeoServer = [];

    // cek nama layer asli di geoserver biar ga salah panggil
    fetch(wmsUrl + "?service=WMS&version=1.1.1&request=GetCapabilities")
        .then(r => r.text())
        .then(xmlText => {
            var parser = new DOMParser();
            var xmlDoc = parser.parseFromString(xmlText, "text/xml");
            var nameNodes = xmlDoc.querySelectorAll("Layer > Name");
            nameNodes.forEach(n => {
                if (n.textContent && n.textContent.includes(":")) {
                    daftarLayerGeoServer.push(n.textContent);
                }
            });

            Object.keys(configLayerWilayah).forEach(wil => {
                if (wil === "ALL") return;
                var cfg = configLayerWilayah[wil];
                var arah = cfg.kunciPoligon[0];
                var singkatan = wil === "Jakarta Pusat" ? "jakpus" :
                                wil === "Jakarta Selatan" ? "jaksel" :
                                wil === "Jakarta Barat" ? "jakbar" :
                                wil === "Jakarta Timur" ? "jaktim" : "jakut";

                var foundPoly = daftarLayerGeoServer.find(l => {
                    var low = l.toLowerCase();
                    return low.includes(arah) && !low.includes("jalan");
                });
                if (foundPoly) cfg.poligon = foundPoly;

                var foundRoad = daftarLayerGeoServer.find(l => {
                    var low = l.toLowerCase();
                    return low.includes("jalan") && (low.includes(arah) || low.includes(singkatan));
                });
                if (foundRoad) cfg.jalan = foundRoad;
            });

            gantiLayerWilayahWMS(wilayahAktif);
        })
        .catch(err => console.warn("GetCapabilities gagal, pakai default:", err));

    var layerBuffer = L.tileLayer.wms(wmsUrl, {
        layers: 'pgweb_jakarta:buffer_walkable_jkt',
        format: 'image/png',
        transparent: true,
        opacity: 0.35
    }).addTo(map);

    var groupPoligonWMS = L.layerGroup().addTo(map);
    var groupJalanWMS   = L.layerGroup().addTo(map);
    var layerTitik      = L.layerGroup().addTo(map);
    var layerHeatmap    = L.layerGroup();

    function gantiLayerWilayahWMS(namaWilayah) {
        var cfg = configLayerWilayah[namaWilayah] || configLayerWilayah["ALL"];
        var loader = document.getElementById('mapLoading');
        var loaderText = document.getElementById('mapLoadingText');

        loaderText.innerText = namaWilayah === "ALL"
            ? "Memuat seluruh wilayah DKI Jakarta..."
            : "Memuat batas & jalan " + namaWilayah + "...";
        loader.classList.remove('d-none');

        groupPoligonWMS.clearLayers();
        groupJalanWMS.clearLayers();

        L.tileLayer.wms(wmsUrl, {
            layers: cfg.poligon,
            format: 'image/png',
            transparent: true,
            opacity: 0.85,
            zIndex: 200
        }).addTo(groupPoligonWMS);

        var wmsJalan = L.tileLayer.wms(wmsUrl, {
            layers: cfg.jalan,
            format: 'image/png',
            transparent: true,
            opacity: 1.0,
            zIndex: 300
        }).addTo(groupJalanWMS);

        var hideLoader = () => loader.classList.add('d-none');
        wmsJalan.on('load', hideLoader);
        setTimeout(hideLoader, 1500);

        map.flyTo(cfg.center, cfg.zoom, { duration: 1.1 });
    }

    gantiLayerWilayahWMS("ALL");

    // load ranking & statistik dari mysql
    var dataStatistikWilayah = {};
    var semuaFiturTitik = [];
    var kategoriAktif = 'ALL';
    var wilayahAktif = 'ALL';
    var topStatGlobal = null;

    function getChoroplethColor(indeks) {
        if (indeks >= 85) return '#99000d';
        if (indeks >= 75) return '#d7301f';
        if (indeks >= 65) return '#fc8d59';
        return '#fee08b';
    }

    fetch('api_wilayah.php')
        .then(r => r.json())
        .then(stats => {
            stats.forEach(s => {
                dataStatistikWilayah[s.wilayah_kota.toUpperCase()] = s;
            });

            if (stats.length > 0) {
                topStatGlobal = stats[0];
                updatePanelInfo('ALL');
            }

            var rankContainer = document.getElementById('listPeringkatWilayah');
            rankContainer.innerHTML = '';
            stats.forEach((s, idx) => {
                var warna = getChoroplethColor(parseFloat(s.indeks_pergeseran));
                var card = document.createElement('div');
                card.className = 'rank-card';
                card.id = 'card-' + s.wilayah_kota.replace(/\s+/g, '');
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small">${idx + 1}. ${s.wilayah_kota}</span>
                        <span class="badge" style="background:${warna};">Indeks: ${s.indeks_pergeseran}</span>
                    </div>
                    <div class="progress mb-1" style="height: 6px;">
                        <div class="progress-bar" style="width: ${s.rata_kepadatan}%; background-color: ${warna};"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                        <span>Kepadatan Building: <strong>${s.rata_kepadatan}%</strong></span>
                        <span>Lebar Trotoar: <strong>${s.rata_lebar} m</strong></span>
                    </div>
                `;
                card.onclick = function() {
                    if (wilayahAktif === s.wilayah_kota) {
                        pilihWilayah('ALL');
                    } else {
                        pilihWilayah(s.wilayah_kota);
                    }
                };
                rankContainer.appendChild(card);
            });
        });

    function updatePanelInfo(wilayah) {
        var badge = document.getElementById('badgeModeWilayah');
        var judul = document.getElementById('judulPanelKanan');
        var teks  = document.getElementById('teksSorotan');
        var btnReset = document.getElementById('btnResetWilayah');

        document.querySelectorAll('#listPeringkatWilayah .rank-card').forEach(c => c.classList.remove('active-wilayah'));

        if (wilayah === 'ALL') {
            badge.innerText = 'CAKUPAN: SELURUH DKI JAKARTA';
            badge.className = 'badge bg-danger mb-1';
            judul.innerText = 'Wilayah Mana yang Paling Tergeser?';
            btnReset.classList.add('d-none');
            if (topStatGlobal) {
                teks.innerHTML = `<strong>${topStatGlobal.wilayah_kota}</strong> menempati posisi tertinggi terdampak pergeseran ruang dengan <strong>Indeks ${topStatGlobal.indeks_pergeseran}</strong> (kepadatan bangunan <strong>${topStatGlobal.rata_kepadatan}%</strong> & rata-rata lebar trotoar <strong>${topStatGlobal.rata_lebar} m</strong>).`;
            }
        } else {
            var st = dataStatistikWilayah[wilayah.toUpperCase()];
            badge.innerText = 'MODE ISOLASI WILAYAH: ' + wilayah.toUpperCase();
            badge.className = 'badge bg-primary mb-1';
            judul.innerText = 'Profil Jaringan & Ruang ' + wilayah;
            btnReset.classList.remove('d-none');

            var cardEl = document.getElementById('card-' + wilayah.replace(/\s+/g, ''));
            if (cardEl) cardEl.classList.add('active-wilayah');

            if (st) {
                teks.innerHTML = `Menampilkan shapefile <strong>${st.wilayah_kota}</strong> beserta <strong>jaringan jalan hasil clip</strong>. Tingkat kepadatan bangunan tercatat <strong>${st.rata_kepadatan}%</strong> dengan skor walkability rata-rata <strong>${st.rata_skor}/100</strong> (lebar trotoar <strong>${st.rata_lebar} m</strong>).`;
            }
        }
    }

    function pilihWilayah(wilayah) {
        wilayahAktif = wilayah;
        document.getElementById('filterWilayah').value = wilayah;
        updatePanelInfo(wilayah);
        gantiLayerWilayahWMS(wilayah);
        terapkanFilterTitik();
    }

    document.getElementById('filterWilayah').addEventListener('change', function() {
        pilihWilayah(this.value);
    });

    // titik audit & popup foto
    function getMarkerColor(kategori) {
        if (kategori.includes("Revitalisasi")) return "#198754";
        if (kategori.includes("Okupasi")) return "#fd7e14";
        return "#dc3545";
    }

    function renderTitik(fiturList) {
        layerTitik.clearLayers();
        var listContainer = document.getElementById('daftarKoridor');
        listContainer.innerHTML = '';

        fiturList.forEach(feature => {
            var p = feature.properties;
            var latlng = [feature.geometry.coordinates[1], feature.geometry.coordinates[0]];
            var warna = getMarkerColor(p.kategori_ruang);
            var foto = p.foto_url || 'https://images.unsplash.com/photo-1513635269975-59663e0ac1ad?auto=format&fit=crop&w=600&q=80';

            var marker = L.circleMarker(latlng, {
                radius: 8, fillColor: warna, color: "#0b2545", weight: 2, opacity: 1, fillOpacity: 1
            });

            marker.bindPopup(`
                <div style="width: 245px;">
                    <img src="${foto}" class="popup-img" onerror="this.src='https://placehold.co/400x250?text=Foto+Lapangan'">
                    <h6 class="fw-bold mb-1">${p.nama_lokasi}</h6>
                    <span class="badge bg-dark mb-2">${p.wilayah_kota} • ${p.zona_radius}</span>
                    <table class="table table-sm table-bordered small mb-2">
                        <tr><th>Fungsi Lahan</th><td>${p.fungsi_lahan || '-'}</td></tr>
                        <tr><th>Building</th><td><strong>${p.kepadatan_bangunan_persen || 75}%</strong> terbangun</td></tr>
                        <tr><th>Trotoar</th><td><strong>${p.lebar_efektif_m} m</strong> (Skor ${p.skor_lokal})</td></tr>
                    </table>
                    <p class="small text-muted mb-0"><em>"${p.keterangan}"</em></p>
                </div>
            `, { maxWidth: 270 });
            marker.addTo(layerTitik);

            var item = document.createElement('div');
            item.className = 'rank-card py-2 px-3 d-flex justify-content-between align-items-center';
            item.innerHTML = `
                <div>
                    <div class="fw-semibold text-dark" style="font-size:12.5px;">${p.nama_lokasi}</div>
                    <div class="text-muted" style="font-size:11px;">${p.wilayah_kota} • Lebar ${p.lebar_efektif_m}m</div>
                </div>
                <span class="badge" style="background:${warna};">${p.skor_lokal}</span>
            `;
            item.onclick = () => {
                map.flyTo(latlng, 15, { duration: 1.1 });
                setTimeout(() => marker.openPopup(), 1100);
            };
            listContainer.appendChild(item);
        });
    }

    function terapkanFilterTitik() {
        var hasil = semuaFiturTitik.filter(f => {
            var p = f.properties;
            var cocokWil = (wilayahAktif === 'ALL') || (p.wilayah_kota === wilayahAktif);
            var cocokKat = (kategoriAktif === 'ALL') || p.kategori_ruang.includes(kategoriAktif);
            return cocokWil && cocokKat;
        });
        renderTitik(hasil);
    }

    function filterKategori(kat, btn) {
        kategoriAktif = kat;
        document.querySelectorAll('.cat-pill-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        terapkanFilterTitik();
    }

    // ambil titik geojson sekalian bikin heatmap
    fetch('api_titik.php')
        .then(res => res.json())
        .then(data => {
            semuaFiturTitik = data.features;
            terapkanFilterTitik();

            var heatPoints = data.features.map(f => {
                var lat = f.geometry.coordinates[1];
                var lng = f.geometry.coordinates[0];
                var skor = parseFloat(f.properties.skor_lokal) || 50;
                var intensitas = Math.max(0.2, (100 - skor) / 100);
                return [lat, lng, intensitas];
            });

            layerHeatmap.clearLayers();
            L.heatLayer(heatPoints, {
                radius: 50,
                blur: 25,
                maxZoom: 14,
                gradient: { 0.2: '#fee08b', 0.5: '#fc8d59', 0.8: '#d7301f', 1.0: '#99000d' }
            }).addTo(layerHeatmap);
        });

    // layer control
    var overlayMaps = {
        "Batas Wilayah / Choropleth (Shapefile)": groupPoligonWMS,
        "Jaringan Jalan Terclip (Shapefile)": groupJalanWMS,
        "Titik Sampel Audit (MySQL)": layerTitik,
        "Heatmap Kerawanan Walkability": layerHeatmap,
        "Zona Buffer Klaim 2.5 & 5 Km (WMS)": layerBuffer
    };
    L.control.layers(null, overlayMaps, { collapsed: true, position: 'bottomright' }).addTo(map);

    // legenda choropleth
    var legend = L.control({ position: 'bottomleft' });
    legend.onAdd = function(map) {
        var div = L.DomUtil.create('div', 'legend-choropleth');
        div.innerHTML += '<strong class="d-block mb-1">Tingkat Pergeseran Ruang (Choropleth)</strong>';
        div.innerHTML += '<i style="background:#99000d"></i> Sangat Parah (Utara & Timur)<br>';
        div.innerHTML += '<i style="background:#fc8d59"></i> Tinggi / Okupasi Ruko (Selatan & Barat)<br>';
        div.innerHTML += '<i style="background:#fee08b"></i> Terkendali / TOD (Pusat)<br>';
        return div;
    };
    legend.addTo(map);

    // klik peta buat isi koordinat otomatis di form
    map.on('click', function(e) {
        document.getElementById('inputLat').value = e.latlng.lat.toFixed(6);
        document.getElementById('inputLng').value = e.latlng.lng.toFixed(6);
    });

    // submit form tambah titik
    document.getElementById('formTambah').addEventListener('submit', function(e) {
        e.preventDefault();
        var formData = new FormData(this);
        fetch('api_titik.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    alert(res.message);
                    this.reset();
                    bootstrap.Modal.getInstance(document.getElementById('modalTambah')).hide();
                    location.reload();
                } else {
                    alert("Gagal: " + res.message);
                }
            });
    });
</script>
</body>
</html>