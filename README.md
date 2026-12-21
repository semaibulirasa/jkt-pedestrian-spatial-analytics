# 🚶‍♂️ Jakarta Walkability Geoportal (`jkt-pedestrian-spatial-analytics`)

> **Krisis Ruang Pejalan Kaki: Anatomi Pergeseran Fungsional Trotoar DKI Jakarta**  
> *Pemodelan Spasial Ketimpangan Walkability & Okupasi Ruang Berbasis WebGIS Interaktif*

![Tech Stack](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Leaflet](https://img.shields.io/badge/Leaflet.js-199900?style=for-the-badge&logo=leaflet&logoColor=white)
![GeoServer](https://img.shields.io/badge/GeoServer-2D9966?style=for-the-badge&logo=osgeo&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap_5-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)

---

## 📌 Tentang Proyek
**Jakarta Walkability Geoportal** adalah aplikasi WebGIS interaktif yang dibangun untuk memvisualisasikan dan menganalisis ketimpangan kualitas ruang pejalan kaki (*walkability*) serta alih fungsi trotoar di seluruh wilayah administrasi DKI Jakarta.

Proyek ini menyoroti kontras spasial antara **Zona Inti TOD (radius 5 Km dari Monas)** seperti Sudirman–Thamrin yang telah direvitalisasi menjadi *Complete Street*, dengan **Zona Penyangga (> 5 Km)** yang rentan mengalami pergeseran fungsional akibat okupasi parkir liar, area komersial/ruko, lapak PKL, dan penempatan infrastruktur utilitas.

### 🌐 Akses Demo Langsung
* **WebGIS Live Demo:** [https://sappiness-thud-snowfall.ngrok-free.dev/Jakarta_Walkability/](https://sappiness-thud-snowfall.ngrok-free.dev/Jakarta_Walkability/) *(aktif saat sesi presentasi/server lokal menyala)*

---

## 📊 Ringkasan Temuan Spasial (47 Koridor Lapangan)
| Wilayah Kota | Rata-rata Skor Walkability (0–100) | Keterangan Utama |
| :--- | :---: | :--- |
| **Jakarta Pusat** | **78.4** | Terkendali / Kawasan TOD (Pedestrian-First) |
| **Jakarta Selatan** | **65.7** | Okupasi komersial & ruko di koridor sekunder |
| **Jakarta Barat** | **61.3** | Okupasi parkir & fragmentasi jalur |
| **Jakarta Timur** | **53.1** | Keterbatasan konektivitas trotoar |
| **Jakarta Utara** | **46.2** | Pergeseran fungsional & tekanan industri/utilitas |

* **Zona Inti (≤ 5 Km):** Skor rata-rata **78.4**
* **Zona Penyangga (> 5 Km):** Skor rata-rata **53.1**

---

## ✨ Fitur Utama
1. **Isolasi Wilayah & Clipping Jaringan Jalan (GeoServer WMS):**  
   Filter dropdown dinamis yang menampilkan shapefile batas administrasi serta jaringan jalan hasil *clip* per wilayah kota melalui layanan Web Map Service (WMS).
2. **Peta Interaktif & Layer Spasial (`peta.php`):**  
   Dilengkapi basemap citra satelit Esri, *choropleth* tingkat pergeseran ruang, *heatmap* kerawanan walkability, zona *buffer* 2.5 & 5 Km, minimap, dan *popup* dokumentasi foto lapangan.
3. **Database Audit Real-Time & CRUD (`api_titik.php` & `tabel.php`):**  
   Input titik sampel audit baru langsung dengan klik pada peta (koordinat otomatis), unggah foto lapangan, serta penyajian data terstruktur dari MySQL.
4. **Arsitektur Proxy Terintegrasi:**  
   Menggunakan Apache Reverse Proxy (`/geoserver`) sehingga halaman web dan layer GeoServer berjalan mulus dalam satu domain HTTPS publik via Ngrok tanpa kendala *mixed content*.

---

## 🛠️ Struktur Direktori Utama
```text
Jakarta_Walkability/
├── index.php               # Beranda, ringkasan statistik & dokumentasi
├── peta.php                # Peta WebGIS interaktif (Leaflet + GeoServer WMS)
├── tabel.php               # Tabel data audit lapangan (MySQL)
├── api_titik.php           # Endpoint GeoJSON & CRUD titik sampel
├── api_wilayah.php         # Endpoint statistik & peringkat wilayah kota
├── koneksi.php             # Konfigurasi koneksi database MySQL
├── DATA/                   # Data spasial & shapefile (file .dbf >100MB diabaikan)
└── PENGOLAHAN QGIS/        # File proyek pengolahan data (.qgz)
