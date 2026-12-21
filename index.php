<?php
include 'koneksi.php';

// hitung ringkasan skor & lebar trotoar
$qTotal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total, AVG(skor_lokal) as rata_skor FROM audit_pedestrian"));
$qCore  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(skor_lokal) as skor, AVG(lebar_efektif_m) as lebar FROM audit_pedestrian WHERE zona_radius LIKE '%Core%'"));
$qPeri  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(skor_lokal) as skor, AVG(lebar_efektif_m) as lebar FROM audit_pedestrian WHERE zona_radius LIKE '%Periphery%'"));

$skorCore = round($qCore['skor'] ?? 0, 1);
$skorPeri = round($qPeri['skor'] ?? 0, 1);
$selisih  = round($skorCore - $skorPeri, 1);

// ambil data koridor tertinggi, terendah, sama 3 entri terbaru
$qBest   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM audit_pedestrian ORDER BY skor_lokal DESC LIMIT 1"));
$qWorst  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM audit_pedestrian ORDER BY skor_lokal ASC LIMIT 1"));
$qGaleri = mysqli_query($conn, "SELECT * FROM audit_pedestrian ORDER BY id DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jakarta Walkability Portal - How Walkable DKI Jakarta?</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: #f6f8fc;
            color: #0f172a;
        }
        .navbar-geoportal {
            background: rgba(11, 37, 69, 0.96);
            backdrop-filter: blur(10px);
            border-bottom: 3px solid #f77f00;
        }
        .hero-fun {
            background: 
                radial-gradient(circle at 85% 20%, rgba(247, 127, 0, 0.25) 0%, transparent 45%),
                radial-gradient(circle at 15% 80%, rgba(56, 189, 248, 0.18) 0%, transparent 45%),
                linear-gradient(135deg, #0b2545 0%, #133c6e 60%, #1d4e89 100%);
            color: white;
            padding: 65px 0 100px 0;
            position: relative;
            overflow: hidden;
        }
        .hero-fun::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
            background-size: 36px 36px;
            pointer-events: none;
        }
        .text-gradient {
            background: linear-gradient(90deg, #ffb703, #fb8500);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .badge-pulse {
            background: rgba(255, 183, 3, 0.18);
            border: 1px solid rgba(255, 183, 3, 0.5);
            color: #ffd166;
            font-weight: 700;
            letter-spacing: 0.4px;
        }
        .btn-cta-fun {
            background: linear-gradient(90deg, #ffb703, #fb8500);
            border: none;
            color: #0b2545;
            font-weight: 800;
            border-radius: 12px;
            transition: all 0.2s ease;
        }
        .btn-cta-fun:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 25px rgba(251, 133, 0, 0.4);
            color: #0b2545;
        }
        .card-glass-chart {
            background: rgba(255, 255, 255, 0.96);
            border-radius: 22px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.6);
        }
        /* bar statistik */
        .stats-floating-wrap {
            margin-top: -48px;
            position: relative;
            z-index: 10;
        }
        .stats-floating-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(15, 23, 42, 0.06);
            box-shadow: 0 20px 45px rgba(11, 37, 69, 0.12);
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .stats-floating-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 24px 55px rgba(11, 37, 69, 0.16);
        }
        .stat-item {
            padding: 24px 26px;
            transition: background 0.2s ease;
        }
        .stat-item:hover {
            background: #f8fafc;
        }
        @media (min-width: 768px) {
            .stat-divider {
                border-left: 1px solid #e2e8f0;
            }
        }
        .icon-pill {
            width: 54px; height: 54px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px;
        }
        /* kartu faktor penyebab */
        .factor-card {
            position: relative;
            overflow: hidden;
            border-radius: 20px;
            padding: 28px 24px;
            border: none;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .factor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
        }
        .factor-num {
            position: absolute;
            top: -10px;
            right: 14px;
            font-size: 4.5rem;
            font-weight: 800;
            opacity: 0.08;
            line-height: 1;
            pointer-events: none;
        }
        .factor-tod {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            color: #065f46;
        }
        .factor-ruko {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            color: #92400e;
        }
        .factor-industri {
            background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
            color: #9f1239;
        }
        .card-stat {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            background: white;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.04);
            transition: all 0.25s ease;
        }
        .card-stat:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 32px rgba(15, 23, 42, 0.08);
            border-color: #cbd5e1;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- navbar -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-geoportal sticky-top shadow-sm py-2">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <span class="bg-warning text-dark px-2 py-1 rounded-3 fw-bolder small">JKT-SATU</span>
            <span>Jakarta Walkability Portal</span>
        </a>
        <div class="navbar-nav ms-auto gap-2">
            <a class="nav-link active fw-bold text-warning px-3 rounded-pill bg-white bg-opacity-10" href="index.php"><i class="bi bi-house-door-fill"></i> Beranda</a>
            <a class="nav-link text-white px-3" href="peta.php"><i class="bi bi-map-fill"></i> Peta Interaktif</a>
            <a class="nav-link text-white px-3" href="tabel.php"><i class="bi bi-table"></i> Tabel Database</a>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    <!-- hero -->
    <section class="hero-fun">
        <div class="container position-relative" style="z-index: 2;">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge badge-pulse rounded-pill px-3 py-2 mb-3">
                        🚶‍♂️ GEOPORTAL TEMATIK SPASIAL DKI JAKARTA
                    </span>
                    <h1 class="display-4 mb-3" style="font-weight: 800; line-height: 1.15;">
                        Seberapa Ramah <span class="text-gradient">Pejalan Kaki</span> Kota Jakarta?
                    </h1>
                    <p class="lead text-light opacity-75 mb-4" style="font-size: 1.08rem;">
                        Yuk bongkar ketimpangan trotoar antara zona inti TOD (radius ≤ 5 Km Monas) dengan kawasan penyangga lewat peta interaktif GeoServer, <em>heatmap</em> kerawanan, dan audit lapangan langsung!
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="peta.php" class="btn btn-cta-fun btn-lg px-4 py-3 shadow">
                            <i class="bi bi-compass-fill me-1"></i> Jelajahi Peta Interaktif
                        </a>
                        <a href="tabel.php" class="btn btn-outline-light btn-lg px-4 py-3 rounded-3 fw-semibold">
                            <i class="bi bi-database-fill me-1"></i> Lihat Data Tabel
                        </a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card card-glass-chart text-dark p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Duel Skor Walkability</h6>
                                <p class="small text-muted mb-0">Pusat vs Penyangga (skala 0–100)</p>
                            </div>
                            <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-2 py-1 fw-bold">
                                Gap <?= $selisih ?> poin
                            </span>
                        </div>
                        <canvas id="chartWalkability" height="190"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ringkasan statistik -->
    <section class="container stats-floating-wrap">
        <div class="stats-floating-card">
            <div class="row g-0 align-items-center">
                <div class="col-md-4 stat-item">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-pill bg-primary-subtle text-primary"><i class="bi bi-geo-alt-fill"></i></div>
                        <div>
                            <div class="small text-muted fw-bold text-uppercase">Titik Audit Aktif</div>
                            <h2 class="mb-0" style="font-weight:800;"><?= $qTotal['total'] ?> <span class="fs-5 text-muted fw-semibold">Koridor</span></h2>
                            <div class="small text-muted mt-1">Sudirman–Thamrin hingga pinggiran Jakarta</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 stat-item stat-divider">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-pill bg-success-subtle text-success"><i class="bi bi-emoji-smile-fill"></i></div>
                        <div>
                            <div class="small text-muted fw-bold text-uppercase">Zona Inti (≤ 5 Km)</div>
                            <h2 class="text-success mb-0" style="font-weight:800;"><?= $skorCore ?> <span class="fs-6 text-muted fw-semibold">/ 100</span></h2>
                            <div class="small text-muted mt-1">Rata-rata lebar <strong><?= number_format($qCore['lebar'] ?? 0, 2) ?> m</strong> (ramah TOD)</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 stat-item stat-divider">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-pill bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle-fill"></i></div>
                        <div>
                            <div class="small text-muted fw-bold text-uppercase">Zona Penyangga (> 5 Km)</div>
                            <h2 class="text-danger mb-0" style="font-weight:800;"><?= $skorPeri ?> <span class="fs-6 text-muted fw-semibold">/ 100</span></h2>
                            <div class="small text-muted mt-1">Menyusut hingga <strong><?= number_format($qPeri['lebar'] ?? 0, 2) ?> m</strong> (terokupasi)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- foto bukti lapangan dari db -->
    <section class="container mt-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <span class="badge bg-danger-subtle text-danger fw-bold px-3 py-1 rounded-pill mb-2">BUKTI LAPANGAN</span>
                <h3 class="fw-bold mb-1">Potret Nyata & Kontras Ekstrem Jakarta</h3>
                <p class="text-muted small mb-0">Diambil langsung secara dinamis dari tabel <code>audit_pedestrian</code> di MySQL</p>
            </div>
            <a href="tabel.php" class="btn btn-outline-dark btn-sm fw-semibold">Lihat Semua Data →</a>
        </div>

        <!-- skor tertinggi vs terendah -->
        <div class="row g-3 mb-4">
            <?php if ($qBest): ?>
            <div class="col-md-6">
                <div class="p-3 bg-white rounded-4 border-start border-4 border-success shadow-sm d-flex align-items-center gap-3">
                    <img src="<?= htmlspecialchars($qBest['foto_url']) ?>" class="rounded-3" style="width:90px; height:70px; object-fit:cover;" onerror="this.src='https://placehold.co/90x70?text=Foto'">
                    <div class="flex-grow-1">
                        <span class="badge bg-success mb-1">🏆 Skor Tertinggi (<?= $qBest['skor_lokal'] ?>/100)</span>
                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($qBest['nama_lokasi']) ?></h6>
                        <div class="small text-muted"><?= htmlspecialchars($qBest['wilayah_kota']) ?> • Lebar efektif <strong><?= $qBest['lebar_efektif_m'] ?> m</strong></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($qWorst): ?>
            <div class="col-md-6">
                <div class="p-3 bg-white rounded-4 border-start border-4 border-danger shadow-sm d-flex align-items-center gap-3">
                    <img src="<?= htmlspecialchars($qWorst['foto_url']) ?>" class="rounded-3" style="width:90px; height:70px; object-fit:cover;" onerror="this.src='https://placehold.co/90x70?text=Foto'">
                    <div class="flex-grow-1">
                        <span class="badge bg-danger mb-1">⚠️ Skor Terendah (<?= $qWorst['skor_lokal'] ?>/100)</span>
                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($qWorst['nama_lokasi']) ?></h6>
                        <div class="small text-muted"><?= htmlspecialchars($qWorst['wilayah_kota']) ?> • Lebar efektif <strong><?= $qWorst['lebar_efektif_m'] ?> m</strong></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- 3 data terbaru -->
        <div class="row g-3">
            <?php while ($g = mysqli_fetch_assoc($qGaleri)): ?>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                    <img src="<?= htmlspecialchars($g['foto_url']) ?>" class="card-img-top" style="height:175px; object-fit:cover;" onerror="this.src='https://placehold.co/400x200?text=Foto+Lapangan'">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="badge bg-dark"><?= htmlspecialchars($g['wilayah_kota']) ?></span>
                            <span class="small fw-bold <?= $g['skor_lokal'] >= 70 ? 'text-success' : 'text-danger' ?>"><?= $g['skor_lokal'] ?>/100</span>
                        </div>
                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($g['nama_lokasi']) ?></h6>
                        <p class="small text-muted mb-0"><?= htmlspecialchars($g['keterangan']) ?></p>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </section>

    <!-- penjelasan pergeseran ruang -->
    <section class="container mt-5">
        <div class="mb-4">
            <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill mb-2">SINTESIS SPASIAL</span>
            <h3 class="fw-bold mb-1">Kenapa Trotoar Makin Sempit di Luar 5 Km?</h3>
            <p class="text-muted small mb-0">Tiga faktor utama pergeseran ruang & tekanan bangunan di DKI Jakarta</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="factor-card factor-tod h-100">
                    <span class="factor-num">01</span>
                    <div class="fs-2 mb-2">🏙️</div>
                    <h5 class="fw-bold mb-2">Konsentrasi TOD Pusat</h5>
                    <p class="small mb-0 opacity-75">Integrasi MRT/LRT memusatkan revitalisasi trotoar lebar (4–4,8 m) dan gedung vertikal terpadu di koridor Sudirman–Thamrin.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="factor-card factor-ruko h-100">
                    <span class="factor-num">02</span>
                    <div class="fs-2 mb-2">☕</div>
                    <h5 class="fw-bold mb-2">Okupasi Ruko & Kafe</h5>
                    <p class="small mb-0 opacity-75">Rumah tinggal di Jakarta Selatan & Barat bergeser jadi ruko/kafe yang mengokupasi bahu jalan menjadi lahan parkir.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="factor-card factor-industri h-100">
                    <span class="factor-num">03</span>
                    <div class="fs-2 mb-2">🚛</div>
                    <h5 class="fw-bold mb-2">Dominasi Industri</h5>
                    <p class="small mb-0 opacity-75">Kepadatan gudang & logistik (>90% terbangun) di Utara & Timur memutus trotoar demi akses truk kontainer.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- daftar layer -->
    <section class="container my-5">
        <div class="text-center mb-4">
            <h4 class="fw-bold mb-1">Dapur Teknologi & Dataset Spasial</h4>
            <p class="text-muted small">Semua layer bisa langsung kamu tumpangsusunkan di halaman Peta Interaktif</p>
        </div>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="card card-stat p-3 h-100">
                    <span class="badge bg-info-subtle text-info-emphasis w-auto align-self-start mb-2">WMS GeoServer</span>
                    <h6 class="fw-bold">Buffer 2.5 & 5 Km</h6>
                    <p class="small text-muted mb-0">Delimitasi radius jangkauan klaim pusat kota dari titik nol Monas.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat p-3 h-100">
                    <span class="badge bg-info-subtle text-info-emphasis w-auto align-self-start mb-2">WMS GeoServer</span>
                    <h6 class="fw-bold">Jalan Ter-Clip Presisi</h6>
                    <p class="small text-muted mb-0">Konektivitas jaringan jalan hasil <em>clip</em> per wilayah kota.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat p-3 h-100">
                    <span class="badge bg-warning-subtle text-warning-emphasis w-auto align-self-start mb-2">Leaflet Heat</span>
                    <h6 class="fw-bold">Heatmap Kerawanan</h6>
                    <p class="small text-muted mb-0">Pendaran panas otomatis untuk memetakan trotoar paling terokupasi.</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stat p-3 h-100">
                    <span class="badge bg-success-subtle text-success w-auto align-self-start mb-2">GeoJSON MySQL</span>
                    <h6 class="fw-bold">CRUD & Export QGIS</h6>
                    <p class="small text-muted mb-0">Input foto lapangan baru sekaligus ekspor ke GeoJSON/CSV.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="text-white text-center py-3 mt-auto small" style="background: #0b2545;">
    Jakarta Walkability Geoportal &copy; 2026 — Responsi Pemrograman Geospasial Web
</footer>

<script>
    const ctx = document.getElementById('chartWalkability');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Zona Inti (≤ 5 Km)', 'Zona Penyangga (> 5 Km)'],
            datasets: [{
                label: 'Skor Walkability',
                data: [<?= $skorCore ?>, <?= $skorPeri ?>],
                backgroundColor: ['#10b981', '#f43f5e'],
                borderRadius: 12,
                barThickness: 48
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });
</script>
</body>
</html>