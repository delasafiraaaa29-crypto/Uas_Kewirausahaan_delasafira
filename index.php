<?php
// index.php - Aplikasi Absensi Mahasiswa dengan CRUD Lengkap (PHP Murni)

require_once 'config.php';

// Buat tabel jika belum ada
$conn->query("CREATE TABLE IF NOT EXISTS mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) UNIQUE NOT NULL,
    nama VARCHAR(100) NOT NULL,
    prodi VARCHAR(50) NOT NULL,
    semester INT NOT NULL,
    email VARCHAR(100),
    no_hp VARCHAR(15),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS absensi_mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_masuk TIME NOT NULL,
    status ENUM('Hadir', 'Izin', 'Sakit', 'Alpha', 'Telat') DEFAULT 'Hadir',
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE
)");

// ---- CRUD HANDLER ----
$page = $_GET['page'] ?? 'home';
$success = '';
$error = '';

// ========== CRUD MAHASISWA ==========

// Tambah Mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_mahasiswa'])) {
    $id = $_POST['id'] ?? null;
    $nim = $conn->real_escape_string($_POST['nim']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $prodi = $conn->real_escape_string($_POST['prodi']);
    $semester = (int)$_POST['semester'];
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $no_hp = $conn->real_escape_string($_POST['no_hp'] ?? '');
    $alamat = $conn->real_escape_string($_POST['alamat'] ?? '');

    // Cek NIM duplicate
    $cek = $conn->query("SELECT id FROM mahasiswa WHERE nim='$nim' AND id != " . ($id ?? 0));
    if ($cek->num_rows > 0) {
        $error = "NIM sudah terdaftar!";
    } else {
        if ($id) {
            $sql = "UPDATE mahasiswa SET 
                    nim='$nim', nama='$nama', prodi='$prodi', 
                    semester=$semester, email='$email', no_hp='$no_hp', alamat='$alamat' 
                    WHERE id=$id";
            $success = "Data mahasiswa berhasil diupdate!";
        } else {
            $sql = "INSERT INTO mahasiswa (nim, nama, prodi, semester, email, no_hp, alamat) 
                    VALUES ('$nim', '$nama', '$prodi', $semester, '$email', '$no_hp', '$alamat')";
            $success = "Data mahasiswa berhasil ditambahkan!";
        }
        
        if ($conn->query($sql)) {
            header('Location: ?page=mahasiswa&success=' . urlencode($success));
            exit;
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

// Hapus Mahasiswa
if (isset($_GET['delete_mahasiswa'])) {
    $id = (int)$_GET['delete_mahasiswa'];
    if ($conn->query("DELETE FROM mahasiswa WHERE id=$id")) {
        header('Location: ?page=mahasiswa&success=Data mahasiswa berhasil dihapus!');
        exit;
    }
}

// ========== CRUD ABSENSI ==========

// Tambah Absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_absensi'])) {
    $id = $_POST['id'] ?? null;
    $mahasiswa_id = (int)$_POST['mahasiswa_id'];
    $tanggal = $conn->real_escape_string($_POST['tanggal']);
    $jam_masuk = $conn->real_escape_string($_POST['jam_masuk']);
    $status = $conn->real_escape_string($_POST['status']);
    $keterangan = $conn->real_escape_string($_POST['keterangan'] ?? '');

    if ($id) {
        $sql = "UPDATE absensi_mahasiswa SET 
                mahasiswa_id=$mahasiswa_id, tanggal='$tanggal', jam_masuk='$jam_masuk', 
                status='$status', keterangan='$keterangan' 
                WHERE id=$id";
        $success = "Data absensi berhasil diupdate!";
    } else {
        $sql = "INSERT INTO absensi_mahasiswa (mahasiswa_id, tanggal, jam_masuk, status, keterangan) 
                VALUES ($mahasiswa_id, '$tanggal', '$jam_masuk', '$status', '$keterangan')";
        $success = "Data absensi berhasil ditambahkan!";
    }
    
    if ($conn->query($sql)) {
        header('Location: ?page=absensi&success=' . urlencode($success));
        exit;
    } else {
        $error = "Error: " . $conn->error;
    }
}

// Hapus Absensi
if (isset($_GET['delete_absensi'])) {
    $id = (int)$_GET['delete_absensi'];
    if ($conn->query("DELETE FROM absensi_mahasiswa WHERE id=$id")) {
        header('Location: ?page=absensi&success=Data absensi berhasil dihapus!');
        exit;
    }
}

// ========== AMBIL DATA ==========
$mahasiswa = $conn->query("SELECT * FROM mahasiswa ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$absensi = $conn->query("SELECT a.*, m.nama, m.nim, m.prodi 
                         FROM absensi_mahasiswa a 
                         JOIN mahasiswa m ON a.mahasiswa_id = m.id 
                         ORDER BY a.tanggal DESC, a.jam_masuk ASC")->fetch_all(MYSQLI_ASSOC);

// Mode edit
$editMahasiswa = null;
if (isset($_GET['edit_mahasiswa'])) {
    $id = (int)$_GET['edit_mahasiswa'];
    $editMahasiswa = $conn->query("SELECT * FROM mahasiswa WHERE id=$id")->fetch_assoc();
}

$editAbsensi = null;
if (isset($_GET['edit_absensi'])) {
    $id = (int)$_GET['edit_absensi'];
    $editAbsensi = $conn->query("SELECT * FROM absensi_mahasiswa WHERE id=$id")->fetch_assoc();
}

// Ambil pesan
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Mahasiswa · UAS MI1624</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ===== NAVIGASI ===== -->
<nav>
    <div class="nav-brand">
        <i class="fas fa-user-graduate"></i>
        <span>Smart Campus Polgri</span>
    </div>
    <div class="nav-links">
        <a href="?page=home" class="<?= $page == 'home' ? 'active' : '' ?>">
            <i class="fas fa-home"></i> Home
        </a>
        <a href="?page=profile" class="<?= $page == 'profile' ? 'active' : '' ?>">
            <i class="fas fa-id-card"></i> Profile
        </a>
        <a href="?page=mahasiswa" class="<?= $page == 'mahasiswa' ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Mahasiswa
        </a>
        <a href="?page=absensi" class="<?= $page == 'absensi' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-list"></i> Absensi
        </a>
    </div>
</nav>

<!-- ===== KONTEN ===== -->
<div class="container">

    <!-- ===== HOME ===== -->
    <?php if ($page === 'home'): ?>
    <div class="card animate-in">
        <div class="welcome-section">
            <h1>
                <i class="fas fa-school" style="color:#ffb347;"></i> 
                Sistem Absensi Mahasiswa
            </h1>
            <p class="subhead">MI1624 · Polgri · 2026</p>
        </div>
        
        <div class="feature-grid">
            <div class="feature-item">
                <i class="fas fa-users"></i>
                <h3>Data Mahasiswa</h3>
                <p>Kelola data mahasiswa (Create, Read, Update, Delete)</p>
                <a href="?page=mahasiswa" class="btn btn-primary" style="margin-top:10px;">
                    <i class="fas fa-arrow-right"></i> Kelola
                </a>
            </div>
            <div class="feature-item">
                <i class="fas fa-clipboard-list"></i>
                <h3>Data Absensi</h3>
                <p>Kelola absensi mahasiswa (Create, Read, Update, Delete)</p>
                <a href="?page=absensi" class="btn btn-primary" style="margin-top:10px;">
                    <i class="fas fa-arrow-right"></i> Kelola
                </a>
            </div>
            <div class="feature-item">
                <i class="fas fa-id-card"></i>
                <h3>Profile</h3>
                <p>Curriculum Vitae mahasiswa</p>
                <a href="?page=profile" class="btn btn-primary" style="margin-top:10px;">
                    <i class="fas fa-arrow-right"></i> Lihat
                </a>
            </div>
        </div>
        
        <?php
        // Statistik
        $total_mhs = count($mahasiswa);
        $total_absensi = count($absensi);
        $hadir = 0; $izin = 0; $sakit = 0; $alpha = 0; $telat = 0;
        foreach ($absensi as $a) {
            switch ($a['status']) {
                case 'Hadir': $hadir++; break;
                case 'Izin': $izin++; break;
                case 'Sakit': $sakit++; break;
                case 'Alpha': $alpha++; break;
                case 'Telat': $telat++; break;
            }
        }
        ?>
        
        <div class="stats-grid">
            <div class="stat-item" style="background:#e8f0fe;">
                <span class="stat-number"><?= $total_mhs ?></span>
                <span class="stat-label">Total Mahasiswa</span>
            </div>
            <div class="stat-item" style="background:#d4edda;">
                <span class="stat-number"><?= $hadir ?></span>
                <span class="stat-label">Hadir</span>
            </div>
            <div class="stat-item" style="background:#fff3cd;">
                <span class="stat-number"><?= $izin ?></span>
                <span class="stat-label">Izin</span>
            </div>
            <div class="stat-item" style="background:#d1ecf1;">
                <span class="stat-number"><?= $sakit ?></span>
                <span class="stat-label">Sakit</span>
            </div>
            <div class="stat-item" style="background:#f8d7da;">
                <span class="stat-number"><?= $alpha ?></span>
                <span class="stat-label">Alpha</span>
            </div>
            <div class="stat-item" style="background:#ffe5d0;">
                <span class="stat-number"><?= $telat ?></span>
                <span class="stat-label">Telat</span>
            </div>
        </div>
        
        <div class="info-box">
            <i class="fas fa-info-circle"></i> 
            Total data absensi: <strong><?= $total_absensi ?></strong> record
            <span style="margin:0 10px;">|</span>
            <i class="fas fa-calendar-alt"></i> 
            Hari ini: <?= date('d F Y') ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== PROFILE ===== -->
    <?php if ($page === 'profile'): ?>
    <div class="card animate-in">
        <h2><i class="fas fa-address-card" style="color:#ffb347;"></i> Curriculum Vitae</h2>
        <p class="subhead">Data diri mahasiswa</p>
        
        <div class="profile-grid">
            <div class="avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="cv-details">
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-user"></i> Nama Lengkap</span>
                    <span class="cv-value">Dela Safira</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-id-badge"></i> NIM</span>
                    <span class="cv-value">MI-1624</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-graduation-cap"></i> Program Studi</span>
                    <span class="cv-value">Manajemen Informatika (D3)</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-envelope"></i> Email</span>
                    <span class="cv-value">Polgri_@univ.ac.id</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-phone"></i> Telepon</span>
                    <span class="cv-value">+62 812 3425 26627
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-map-marker-alt"></i> Alamat</span>
                    <span class="cv-value">Jl. Serdang No. 29</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-code"></i> Keahlian</span>
                    <span class="cv-value">PHP, MySQL, HTML/CSS, JavaScript, Laravel, UI/UX</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-briefcase"></i> Pengalaman</span>
                    <span class="cv-value">Web Developer Freelance (2023–sekarang) · 12+ project</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-university"></i> Pendidikan</span>
                    <span class="cv-value">S1 Manajemen Informatika, Politeknik PGRI Banten (2024–2027)</span>
                </div>
                <div class="cv-item">
                    <span class="cv-label"><i class="fas fa-award"></i> Sertifikasi</span>
                    <span class="cv-value">BNSP Junior Web Developer, Google IT Support</span>
                </div>
            </div>
        </div>
        
        <div class="quote-box">
            <i class="fas fa-quote-left" style="color:#ffb347;"></i> 
            "Berkomitmen menciptakan solusi digital yang inovatif dan berdampak positif."
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== MAHASISWA ===== -->
    <?php if ($page === 'mahasiswa'): ?>
    <div class="card animate-in">
        <div class="crud-header">
            <div>
                <h2><i class="fas fa-users" style="color:#ffb347;"></i> Data Mahasiswa</h2>
                <p class="subhead" style="margin-bottom:0;">Kelola data mahasiswa (Create, Read, Update, Delete)</p>
            </div>
            <a href="?page=mahasiswa&form=add" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Tambah Mahasiswa
            </a>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- Form Tambah/Edit Mahasiswa -->
        <?php if (isset($_GET['form']) && $_GET['form'] == 'add' || isset($_GET['edit_mahasiswa'])): 
            $edit = isset($_GET['edit_mahasiswa']) ? $editMahasiswa : null;
        ?>
        <div class="form-container">
            <h3 style="margin-bottom:1rem;">
                <i class="fas fa-<?= $edit ? 'edit' : 'user-plus' ?>" style="color:#ffb347;"></i>
                <?= $edit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa Baru' ?>
            </h3>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label>NIM <span class="required">*</span></label>
                        <input type="text" name="nim" required value="<?= $edit['nim'] ?? '' ?>" placeholder="MI1624X001">
                    </div>
                    <div class="form-group">
                        <label>Nama <span class="required">*</span></label>
                        <input type="text" name="nama" required value="<?= $edit['nama'] ?? '' ?>" placeholder="Nama lengkap">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Program Studi <span class="required">*</span></label>
                        <select name="prodi" required>
                            <option value="Manajemen Informatika" <?= ($edit['prodi'] ?? '') == 'Manajemen Informatika' ? 'selected' : '' ?>>Manajemen Informatika</option>
                            <option value="Teknik Informatika" <?= ($edit['prodi'] ?? '') == 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
                            <option value="Sistem Informasi" <?= ($edit['prodi'] ?? '') == 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                            <option value="Ilmu Komputer" <?= ($edit['prodi'] ?? '') == 'Ilmu Komputer' ? 'selected' : '' ?>>Ilmu Komputer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Semester <span class="required">*</span></label>
                        <select name="semester" required>
                            <?php for($i=1; $i<=8; $i++): ?>
                            <option value="<?= $i ?>" <?= ($edit['semester'] ?? '') == $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= $edit['email'] ?? '' ?>" placeholder="email@domain.com">
                    </div>
                    <div class="form-group">
                        <label>No HP</label>
                        <input type="text" name="no_hp" value="<?= $edit['no_hp'] ?? '' ?>" placeholder="08123456789">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" rows="2" placeholder="Alamat lengkap"><?= $edit['alamat'] ?? '' ?></textarea>
                </div>
                <div class="form-actions">
                    <a href="?page=mahasiswa" class="btn btn-secondary"><i class="fas fa-times"></i> Batal</a>
                    <button type="submit" name="save_mahasiswa" class="btn btn-success">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Prodi</th>
                        <th>Semester</th>
                        <th>Email</th>
                        <th>No HP</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($mahasiswa) === 0): ?>
                    <tr class="empty-row">
                        <td colspan="8">
                            <i class="fas fa-inbox" style="font-size:2.5rem; display:block; margin-bottom:10px;"></i>
                            Belum ada data mahasiswa. Klik <strong>"Tambah Mahasiswa"</strong> untuk memulai!
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($mahasiswa as $index => $m): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= htmlspecialchars($m['nim']) ?></strong></td>
                            <td><?= htmlspecialchars($m['nama']) ?></td>
                            <td><?= htmlspecialchars($m['prodi']) ?></td>
                            <td>Semester <?= $m['semester'] ?></td>
                            <td><?= htmlspecialchars($m['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($m['no_hp'] ?? '-') ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="?page=mahasiswa&edit_mahasiswa=<?= $m['id'] ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?page=mahasiswa&delete_mahasiswa=<?= $m['id'] ?>" class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Yakin ingin menghapus data ini?')">
                                        <i class="fas fa-trash-alt"></i> Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="total-data">
            <i class="fas fa-database"></i> Total mahasiswa: <strong><?= count($mahasiswa) ?></strong>
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== ABSENSI ===== -->
    <?php if ($page === 'absensi'): ?>
    <div class="card animate-in">
        <div class="crud-header">
            <div>
                <h2><i class="fas fa-clipboard-list" style="color:#ffb347;"></i> Data Absensi Mahasiswa</h2>
                <p class="subhead" style="margin-bottom:0;">Kelola absensi mahasiswa (Create, Read, Update, Delete)</p>
            </div>
            <a href="?page=absensi&form=add" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Tambah Absensi
            </a>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        </div>
        <?php endif; ?>

        <!-- Form Tambah/Edit Absensi -->
        <?php if (isset($_GET['form']) && $_GET['form'] == 'add' || isset($_GET['edit_absensi'])): 
            $edit = isset($_GET['edit_absensi']) ? $editAbsensi : null;
        ?>
        <div class="form-container">
            <h3 style="margin-bottom:1rem;">
                <i class="fas fa-<?= $edit ? 'edit' : 'calendar-plus' ?>" style="color:#ffb347;"></i>
                <?= $edit ? 'Edit Absensi' : 'Tambah Absensi Baru' ?>
            </h3>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
                <div class="form-group">
                    <label>Mahasiswa <span class="required">*</span></label>
                    <select name="mahasiswa_id" required>
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php foreach ($mahasiswa as $m): ?>
                        <option value="<?= $m['id'] ?>" <?= ($edit['mahasiswa_id'] ?? '') == $m['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nama'] . ' (' . $m['nim'] . ')') ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tanggal <span class="required">*</span></label>
                        <input type="date" name="tanggal" required value="<?= $edit['tanggal'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Jam Masuk <span class="required">*</span></label>
                        <input type="time" name="jam_masuk" required value="<?= $edit['jam_masuk'] ?? date('H:i') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Status <span class="required">*</span></label>
                        <select name="status" required>
                            <option value="Hadir" <?= ($edit['status'] ?? '') == 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                            <option value="Telat" <?= ($edit['status'] ?? '') == 'Telat' ? 'selected' : '' ?>>Telat</option>
                            <option value="Izin" <?= ($edit['status'] ?? '') == 'Izin' ? 'selected' : '' ?>>Izin</option>
                            <option value="Sakit" <?= ($edit['status'] ?? '') == 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                            <option value="Alpha" <?= ($edit['status'] ?? '') == 'Alpha' ? 'selected' : '' ?>>Alpha</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" value="<?= $edit['keterangan'] ?? '' ?>" placeholder="Catatan tambahan...">
                    </div>
                </div>
                <div class="form-actions">
                    <a href="?page=absensi" class="btn btn-secondary"><i class="fas fa-times"></i> Batal</a>
                    <button type="submit" name="save_absensi" class="btn btn-success">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>NIM</th>
                        <th>Prodi</th>
                        <th>Tanggal</th>
                        <th>Jam Masuk</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($absensi) === 0): ?>
                    <tr class="empty-row">
                        <td colspan="9">
                            <i class="fas fa-inbox" style="font-size:2.5rem; display:block; margin-bottom:10px;"></i>
                            Belum ada data absensi. Klik <strong>"Tambah Absensi"</strong> untuk memulai!
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($absensi as $index => $a): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><strong><?= htmlspecialchars($a['nama']) ?></strong></td>
                            <td><?= htmlspecialchars($a['nim']) ?></td>
                            <td><?= htmlspecialchars($a['prodi']) ?></td>
                            <td><?= formatTanggal($a['tanggal']) ?></td>
                            <td><?= date('H:i', strtotime($a['jam_masuk'])) ?></td>
                            <td><?= getStatusBadge($a['status']) ?></td>
                            <td><?= htmlspecialchars($a['keterangan'] ?? '-') ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="?page=absensi&edit_absensi=<?= $a['id'] ?>" class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?page=absensi&delete_absensi=<?= $a['id'] ?>" class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Yakin ingin menghapus data ini?')">
                                        <i class="fas fa-trash-alt"></i> Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="total-data">
            <i class="fas fa-database"></i> Total absensi: <strong><?= count($absensi) ?></strong>
        </div>
    </div>
    <?php endif; ?>

    <!-- ===== FOOTER ===== -->
    <div class="footer-note">
        <i class="fas fa-code"></i> 
        UAS Praktik Coding · MI1624 · Himura Ken · <?= date('Y') ?>
        <span style="margin:0 10px;">|</span>
        <i class="fas fa-user-graduate"></i> Absensi Mahasiswa
        <span style="margin:0 10px;">|</span>
        <i class="fas fa-database"></i> MySQL
    </div>
</div>

</body>
</html>
<?php
// Tutup koneksi database
$conn->close();
?>