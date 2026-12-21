<?php
header('Content-Type: application/json');
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = mysqli_real_escape_string($conn, $_POST['nama_lokasi']);
    $wilayah   = mysqli_real_escape_string($conn, $_POST['wilayah_kota']);
    $zona      = mysqli_real_escape_string($conn, $_POST['zona_radius']);
    $kategori  = mysqli_real_escape_string($conn, $_POST['kategori_ruang']);
    $lebar     = (float) $_POST['lebar_efektif_m'];
    $skor      = (int) $_POST['skor_lokal'];
    $lat       = (float) $_POST['latitude'];
    $lng       = (float) $_POST['longitude'];
    $ket       = mysqli_real_escape_string($conn, $_POST['keterangan']);

    // Default foto jika tidak upload file
    $foto_path = "https://images.unsplash.com/photo-1513635269975-59663e0ac1ad?auto=format&fit=crop&w=600&q=80";

    // Jika user mengupload file foto lokal
    if (isset($_FILES['foto_file']) && $_FILES['foto_file']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir('img')) mkdir('img', 0777, true);
        $ext = pathinfo($_FILES['foto_file']['name'], PATHINFO_EXTENSION);
        $nama_file = 'img/audit_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['foto_file']['tmp_name'], $nama_file)) {
            $foto_path = $nama_file;
        }
    } elseif (!empty($_POST['foto_url'])) {
        $foto_path = mysqli_real_escape_string($conn, $_POST['foto_url']);
    }

    $sql = "INSERT INTO audit_pedestrian (nama_lokasi, wilayah_kota, zona_radius, kategori_ruang, lebar_efektif_m, skor_lokal, latitude, longitude, keterangan, foto_url) 
            VALUES ('$nama', '$wilayah', '$zona', '$kategori', $lebar, $skor, $lat, $lng, '$ket', '$foto_path')";
    
    if (mysqli_query($conn, $sql)) {
        echo json_encode(["status" => "success", "message" => "Data & foto berhasil ditambahkan!"]);
    } else {
        echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
    }
    exit;
}

$query = mysqli_query($conn, "SELECT * FROM audit_pedestrian ORDER BY id DESC");
$features = [];

while ($row = mysqli_fetch_assoc($query)) {
    $features[] = [
        "type" => "Feature",
        "geometry" => [
            "type" => "Point",
            "coordinates" => [(float)$row['longitude'], (float)$row['latitude']]
        ],
        "properties" => $row
    ];
}

echo json_encode([
    "type" => "FeatureCollection",
    "features" => $features
]);
?>