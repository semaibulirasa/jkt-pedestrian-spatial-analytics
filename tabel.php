<?php
include 'koneksi.php';

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM audit_pedestrian WHERE id = $id");
    header("Location: tabel.php");
    exit;
}

$result = mysqli_query($conn, "SELECT * FROM audit_pedestrian ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tabel Database - Jakarta Walkability Geoportal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Segoe UI', system-ui, sans-serif; background-color: #f4f7fb; }
        .navbar-geoportal { background: #0b2545; border-bottom: 3px solid #f77f00; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- navbar -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-geoportal sticky-top shadow-sm">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <span class="bg-warning text-dark px-2 py-1 rounded fw-bolder small">JKT-SATU</span>
            <span>Jakarta Walkability Portal</span>
        </a>
        <div class="navbar-nav ms-auto gap-3">
            <a class="nav-link text-white" href="index.php"><i class="bi bi-house-door"></i> Beranda</a>
            <a class="nav-link text-white" href="peta.php"><i class="bi bi-map"></i> Peta Interaktif</a>
            <a class="nav-link active fw-semibold text-warning" href="tabel.php"><i class="bi bi-table"></i> Tabel Database</a>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    <div class="container-fluid px-4 my-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-0">Data Audit Kualitas Jalur Pejalan Kaki</h3>
                <p class="text-muted small mb-0">Sumber data: Tabel <code>audit_pedestrian</code> (MySQL Database <code>db_walkability_jkt</code>)</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <input type="text" id="filterTabel" class="form-control form-control-sm" placeholder="🔍 Cari lokasi atau wilayah..." style="width: 220px;">
                <button onclick="exportGeoJSON()" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-filetype-json"></i> Export GeoJSON
                </button>
                <button onclick="exportCSV()" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
                </button>
                <a href="peta.php" class="btn btn-warning btn-sm fw-bold text-dark">
                    <i class="bi bi-plus-circle-fill"></i> Tambah Data via Peta
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body table-responsive">
                <table class="table table-hover table-bordered align-middle small mb-0" id="tabelAudit">
                    <thead class="text-white text-center" style="background: #0b2545;">
                        <tr>
                            <th>No</th>
                            <th>Foto</th>
                            <th>Nama Lokasi / Koridor</th>
                            <th>Wilayah</th>
                            <th>Zona Radius</th>
                            <th>Kategori Ruang</th>
                            <th>Lebar (m)</th>
                            <th>Skor</th>
                            <th>Koordinat (Lat, Lng)</th>
                            <th>Keterangan Lapangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td class="text-center"><?= $no++ ?></td>
                            <td class="text-center">
                                <img src="<?= htmlspecialchars($row['foto_url']) ?>" alt="Foto" style="width: 75px; height: 50px; object-fit: cover; border-radius: 6px;" onerror="this.src='https://placehold.co/75x50?text=Foto'">
                            </td>
                            <td class="fw-bold"><?= htmlspecialchars($row['nama_lokasi']) ?></td>
                            <td><?= htmlspecialchars($row['wilayah_kota']) ?></td>
                            <td>
                                <span class="badge <?= strpos($row['zona_radius'], 'Core') !== false ? 'bg-primary' : 'bg-secondary' ?>">
                                    <?= htmlspecialchars($row['zona_radius']) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['kategori_ruang']) ?></td>
                            <td class="text-center fw-bold"><?= $row['lebar_efektif_m'] ?> m</td>
                            <td class="text-center">
                                <span class="badge <?= $row['skor_lokal'] >= 75 ? 'bg-success' : ($row['skor_lokal'] >= 45 ? 'bg-warning text-dark' : 'bg-danger') ?>">
                                    <?= $row['skor_lokal'] ?>/100
                                </span>
                            </td>
                            <td class="text-nowrap"><?= $row['latitude'] ?>, <?= $row['longitude'] ?></td>
                            <td><?= htmlspecialchars($row['keterangan']) ?></td>
                            <td class="text-center">
                                <a href="tabel.php?hapus=<?= $row['id'] ?>" class="btn btn-outline-danger btn-sm py-0 px-2" onclick="return confirm('Yakin ingin menghapus titik ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<footer class="text-white text-center py-3 mt-auto small" style="background: #0b2545;">
    Jakarta Walkability Geoportal &copy; 2026 — Responsi Pemrograman Geospasial Web
</footer>

<script>
    // filter pencarian tabel
    document.getElementById('filterTabel').addEventListener('input', function() {
        let kata = this.value.toLowerCase();
        document.querySelectorAll('#tabelAudit tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(kata) ? '' : 'none';
        });
    });

    // export ke geojson
    function exportGeoJSON() {
        fetch('api_titik.php')
            .then(res => res.json())
            .then(data => {
                const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'audit_walkability_jakarta.geojson';
                a.click();
                URL.revokeObjectURL(url);
            });
    }

    // export ke csv
    function exportCSV() {
        fetch('api_titik.php')
            .then(res => res.json())
            .then(data => {
                const header = ['Nama Lokasi', 'Wilayah Kota', 'Zona Radius', 'Kategori Ruang', 'Lebar Efektif (m)', 'Skor Lokal', 'Latitude', 'Longitude', 'Keterangan'];
                const rows = data.features.map(f => {
                    const p = f.properties;
                    const lng = f.geometry.coordinates[0];
                    const lat = f.geometry.coordinates[1];
                    return [
                        `"${(p.nama_lokasi || '').replace(/"/g, '""')}"`,
                        `"${p.wilayah_kota || ''}"`,
                        `"${p.zona_radius || ''}"`,
                        `"${p.kategori_ruang || ''}"`,
                        p.lebar_efektif_m || 0,
                        p.skor_lokal || 0,
                        lat,
                        lng,
                        `"${(p.keterangan || '').replace(/"/g, '""')}"`
                    ].join(',');
                });
                const csvContent = [header.join(','), ...rows].join('\n');
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'audit_walkability_jakarta.csv';
                a.click();
                URL.revokeObjectURL(url);
            });
    }
</script>
</body>
</html>