<?php
// config.php - Koneksi database absensi mahasiswa

// Konfigurasi database
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'uas_absensi_mahasiswa';

// Buat koneksi
$conn = new mysqli($host, $user, $pass, $db);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal! Error: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Fungsi untuk format tanggal Indonesia
function formatTanggal($tanggal) {
    $bulan = array(
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
        '04' => 'April', '05' => 'Mei', '06' => 'Juni',
        '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
        '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    );
    $t = explode('-', $tanggal);
    return $t[2] . ' ' . $bulan[$t[1]] . ' ' . $t[0];
}

// Fungsi untuk status badge
function getStatusBadge($status) {
    $colors = [
        'Hadir' => '#28a745',
        'Izin' => '#ffc107',
        'Sakit' => '#17a2b8',
        'Alpha' => '#dc3545',
        'Telat' => '#fd7e14'
    ];
    $color = $colors[$status] ?? '#6c757d';
    return '<span style="background:' . $color . ';color:white;padding:4px 14px;border-radius:20px;font-size:0.85rem;font-weight:500;">' . $status . '</span>';
}

// Fungsi untuk menampilkan pesan alert
function showAlert($message, $type = 'success') {
    $class = $type == 'success' ? 'alert-success' : 'alert-danger';
    return '<div class="alert ' . $class . '"><i class="fas fa-' . ($type == 'success' ? 'check-circle' : 'exclamation-circle') . '"></i> ' . htmlspecialchars($message) . '</div>';
}
?>