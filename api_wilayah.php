<?php
header('Content-Type: application/json');
include 'koneksi.php';

$sql = "SELECT 
            wilayah_kota,
            COUNT(*) as jumlah_titik,
            ROUND(AVG(skor_lokal), 1) as rata_skor,
            ROUND(AVG(lebar_efektif_m), 2) as rata_lebar,
            ROUND(AVG(kepadatan_bangunan_persen), 1) as rata_kepadatan,
            ROUND(100 - AVG(skor_lokal) + (AVG(kepadatan_bangunan_persen) * 0.3), 1) as indeks_pergeseran
        FROM audit_pedestrian
        GROUP BY wilayah_kota
        ORDER BY indeks_pergeseran DESC";

$res = mysqli_query($conn, $sql);
$data = [];
while ($row = mysqli_fetch_assoc($res)) {
    $data[] = $row;
}

echo json_encode($data);
?>