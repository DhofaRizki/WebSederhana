<?php
/**
 * index.php
 * Entry Point Utama / Router Sistem Informasi PMB
 * Mengelola API, Penanganan Halaman SPA, Profiling Kinerja, dan Panduan Instalasi
 */

// Mulai session PHP untuk keamanan Panel Admin
session_start();

// Mulai profiling kinerja (Waktu Eksekusi)
$start_time = microtime(true);

// Load Konfigurasi Koneksi Database
require_once 'db_config.php';

// Format Output API Helper
function send_json($data, $status_code = 200) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status_code);
    echo json_encode($data);
    exit;
}

// Cek parameter aksi (API Request)
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Validasi Keamanan API Admin: Cek apakah session admin aktif
$admin_actions = ['admin-data', 'admin-verify', 'admin-reset'];
if (in_array($action, $admin_actions)) {
    if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
        send_json([
            'status' => 'error',
            'message' => 'Sesi Anda telah berakhir atau Anda tidak memiliki akses. Silakan login kembali.'
        ], 401);
    }
}

// Jika database gagal terkoneksi dan ada request API, kirim response JSON error
if ($db_error && in_array($action, ['register', 'cek-status', 'admin-login', 'admin-data', 'admin-verify', 'admin-reset', 'get-stats'])) {
    send_json([
        'status' => 'error',
        'message' => 'Koneksi database gagal. Silakan selesaikan konfigurasi database terlebih dahulu.',
        'error' => $db_error
    ], 500);
}

// ==========================================
// 1. BACKEND API ROUTER (JIKA DATABASE BERHASIL)
// ==========================================
if (!$db_error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Aksi: Register Mahasiswa Baru
    if ($action === 'register') {
        $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
        $nik = isset($_POST['nik']) ? trim($_POST['nik']) : '';
        $tempat_lahir = isset($_POST['tempat_lahir']) ? trim($_POST['tempat_lahir']) : '';
        $tanggal_lahir = isset($_POST['tanggal_lahir']) ? trim($_POST['tanggal_lahir']) : '';
        $jenis_kelamin = isset($_POST['jenis_kelamin']) ? trim($_POST['jenis_kelamin']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $no_hp = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
        $asal_sekolah = isset($_POST['asal_sekolah']) ? trim($_POST['asal_sekolah']) : '';
        $jurusan_sekolah = isset($_POST['jurusan_sekolah']) ? trim($_POST['jurusan_sekolah']) : '';
        $tahun_lulus = isset($_POST['tahun_lulus']) ? (int)$_POST['tahun_lulus'] : 0;
        $nilai_rata_rapor = isset($_POST['nilai_rata_rapor']) ? (float)$_POST['nilai_rata_rapor'] : 0.0;
        $pilihan_prodi_1 = isset($_POST['pilihan_prodi_1']) ? trim($_POST['pilihan_prodi_1']) : '';
        $pilihan_prodi_2 = isset($_POST['pilihan_prodi_2']) ? trim($_POST['pilihan_prodi_2']) : '';

        // Validasi Sederhana Backend
        if (empty($nama) || empty($nik) || strlen($nik) !== 16 || empty($email) || empty($pilihan_prodi_1)) {
            send_json(['status' => 'error', 'message' => 'Input formulir tidak valid atau kurang lengkap.'], 400);
        }

        try {
            // ALGORITMA GENERATOR NOMOR PENDAFTARAN (PMB-YYYY-XXXX)
            $tahun_ini = date('Y');
            
            // Hitung pendaftar di tahun ini untuk mendapatkan urutan berikutnya
            $stmt_count = $db_conn->prepare("SELECT COUNT(*) FROM pendaftar WHERE nomor_pendaftaran LIKE ?");
            $stmt_count->execute(["PMB-{$tahun_ini}-%"]);
            $jumlah_pendaftar = $stmt_count->fetchColumn();
            
            $nomor_urut = $jumlah_pendaftar + 1;
            $nomor_pendaftaran = "PMB-" . $tahun_ini . "-" . str_pad($nomor_urut, 4, '0', STR_PAD_LEFT);

            // ALGORITMA SELEKSI/REKOMENDASI AWAL (Rule-Based)
            // Jika nilai rapor >= 80.00, beri rekomendasi kelulusan awal (diulas admin)
            // Namun status bawaan tetap PENDING menunggu keputusan verifikasi admin.
            
            // Query Insert SQL Relasional aman dari SQL Injection (Prepared Statements)
            $sql = "INSERT INTO pendaftar 
                    (nomor_pendaftaran, nama, nik, tempat_lahir, tanggal_lahir, jenis_kelamin, email, no_hp, asal_sekolah, jurusan_sekolah, tahun_lulus, nilai_rata_rapor, pilihan_prodi_1, pilihan_prodi_2, status_seleksi) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')";
            
            $stmt = $db_conn->prepare($sql);
            $stmt->execute([
                $nomor_pendaftaran, $nama, $nik, $tempat_lahir, $tanggal_lahir, 
                $jenis_kelamin, $email, $no_hp, $asal_sekolah, $jurusan_sekolah, 
                $tahun_lulus, $nilai_rata_rapor, $pilihan_prodi_1, $pilihan_prodi_2
            ]);

            send_json([
                'status' => 'success',
                'message' => 'Pendaftaran berhasil dikirim.',
                'nomor_pendaftaran' => $nomor_pendaftaran
            ]);

        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Kesalahan database: ' . $e->getMessage()], 500);
        }
    }

    // Aksi: Login Administrator
    if ($action === 'admin-login') {
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? trim($_POST['password']) : '';

        if (empty($username) || empty($password)) {
            send_json(['status' => 'error', 'message' => 'Kolom username & password harus diisi.'], 400);
        }

        try {
            $stmt = $db_conn->prepare("SELECT * FROM admin_users WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged'] = true;
                send_json(['status' => 'success', 'message' => 'Login berhasil.']);
            } else {
                send_json(['status' => 'error', 'message' => 'Username atau Password salah.'], 401);
            }
        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Kesalahan server database.'], 500);
        }
    }

    // Aksi: Verifikasi Calon Mahasiswa (Oleh Admin)
    if ($action === 'admin-verify') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $status = isset($_POST['status_seleksi']) ? trim($_POST['status_seleksi']) : '';
        $catatan = isset($_POST['catatan_admin']) ? trim($_POST['catatan_admin']) : '';

        if (!$id || !in_array($status, ['PENDING', 'DITERIMA', 'DITOLAK'])) {
            send_json(['status' => 'error', 'message' => 'Parameter verifikasi salah.'], 400);
        }

        try {
            $stmt = $db_conn->prepare("UPDATE pendaftar SET status_seleksi = ?, catatan_admin = ? WHERE id = ?");
            $stmt->execute([$status, $catatan, $id]);

            send_json(['status' => 'success', 'message' => 'Status pendaftaran berhasil diubah.']);
        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Gagal mengubah status di database.'], 500);
        }
    }

    // Aksi: Reset Database ke Data Awal Demo
    if ($action === 'admin-reset') {
        try {
            // Kosongkan tabel pendaftar secara aman
            $db_conn->exec("DELETE FROM pendaftar");
            $db_conn->exec("ALTER TABLE pendaftar AUTO_INCREMENT = 1");

            // Masukkan kembali data simulasi bawaan
            $sql_mock = "INSERT INTO `pendaftar` 
                (`nomor_pendaftaran`, `nama`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `email`, `no_hp`, `asal_sekolah`, `jurusan_sekolah`, `tahun_lulus`, `nilai_rata_rapor`, `pilihan_prodi_1`, `pilihan_prodi_2`, `status_seleksi`, `catatan_admin`) 
                VALUES
                ('PMB-2026-0001', 'Budi Santoso', '3201011212990001', 'Jakarta', '2008-05-12', 'Laki-laki', 'budi.santoso@gmail.com', '081234567890', 'SMAN 1 Jakarta', 'IPA', 2026, 85.50, 'Teknik Informatika', 'Sistem Informasi', 'DITERIMA', 'Nilai akademik memenuhi syarat program studi pilihan 1.'),
                ('PMB-2026-0002', 'Siti Rahmawati', '3201015208000002', 'Bandung', '2008-08-24', 'Perempuan', 'siti.rahma@yahoo.com', '082134567891', 'SMKN 2 Bandung', 'RPL (Rekayasa Perangkat Lunak)', 2026, 89.20, 'Teknik Informatika', 'Teknik Komputer', 'DITERIMA', 'Portofolio coding sangat baik dan nilai rapor tinggi.'),
                ('PMB-2026-0003', 'Andi Wijaya', '3201011504990003', 'Surabaya', '2007-04-15', 'Laki-laki', 'andi.wijaya@outlook.com', '085734567892', 'SMA Kristen Surabaya', 'IPS', 2025, 74.30, 'Manajemen Sistem Informasi', 'Akuntansi', 'DITOLAK', 'Nilai rata-rata rapor di bawah batas minimum prodi Manajemen Sistem Informasi (minimum 75.00).'),
                ('PMB-2026-0004', 'Rina Mariana', '3201014101000004', 'Yogyakarta', '2008-01-01', 'Perempuan', 'rina.mariana@gmail.com', '089834567893', 'MAN 1 Yogyakarta', 'IPA', 2026, 81.10, 'Sistem Informasi', 'Teknik Informatika', 'PENDING', NULL),
                ('PMB-2026-0005', 'Fajar Pratama', '3201011910990005', 'Medan', '2007-10-19', 'Laki-laki', 'fajar.pratama@gmail.com', '081334567894', 'SMAN 3 Medan', 'IPA', 2026, 78.90, 'Teknik Komputer', 'Teknik Informatika', 'PENDING', NULL),
                ('PMB-2026-0006', 'Dewi Lestari', '3201016511990006', 'Semarang', '2007-11-25', 'Perempuan', 'dewi.lestari@gmail.com', '081934567895', 'SMAN 1 Semarang', 'IPS', 2026, 83.40, 'Sistem Informasi', 'Manajemen Sistem Informasi', 'PENDING', NULL),
                ('PMB-2026-0007', 'Rian Hidayat', '3201010707990007', 'Makassar', '2008-07-07', 'Laki-laki', 'rian.hidayat@yahoo.com', '085234567896', 'SMKN 1 Makassar', 'TKJ (Teknik Komputer Jaringan)', 2026, 76.50, 'Teknik Komputer', 'Sistem Informasi', 'PENDING', NULL)";
            
            $db_conn->exec($sql_mock);
            send_json(['status' => 'success', 'message' => 'Database berhasil disetel ulang.']);
        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Gagal me-reset database: ' . $e->getMessage()], 500);
        }
    }
}

if (!$db_error && $_SERVER['REQUEST_METHOD'] === 'GET') {
    
    // Aksi: Logout Administrator
    if ($action === 'admin-logout') {
        unset($_SESSION['admin_logged']);
        session_destroy();
        send_json(['status' => 'success', 'message' => 'Logout berhasil.']);
    }

    // Aksi: Mengambil Statistik Umum (Landing Page)
    if ($action === 'get-stats') {
        try {
            $total = $db_conn->query("SELECT COUNT(*) FROM pendaftar")->fetchColumn();
            $diterima = $db_conn->query("SELECT COUNT(*) FROM pendaftar WHERE status_seleksi = 'DITERIMA'")->fetchColumn();
            $pending = $db_conn->query("SELECT COUNT(*) FROM pendaftar WHERE status_seleksi = 'PENDING'")->fetchColumn();

            send_json([
                'status' => 'success',
                'data' => [
                    'total' => (int)$total,
                    'diterima' => (int)$diterima,
                    'pending' => (int)$pending
                ]
            ]);
        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Gagal memuat statistik database.'], 500);
        }
    }

    // Aksi: Cek Status Pendaftaran
    if ($action === 'cek-status') {
        $nomor = isset($_GET['nomor']) ? trim($_GET['nomor']) : '';
        $tgl_lahir = isset($_GET['tanggal_lahir']) ? trim($_GET['tanggal_lahir']) : '';

        if (empty($nomor) || empty($tgl_lahir)) {
            send_json(['status' => 'error', 'message' => 'Kolom nomor pendaftaran & tanggal lahir wajib diisi.'], 400);
        }

        try {
            $stmt = $db_conn->prepare("SELECT * FROM pendaftar WHERE nomor_pendaftaran = ? AND tanggal_lahir = ?");
            $stmt->execute([$nomor, $tgl_lahir]);
            $student = $stmt->fetch();

            if ($student) {
                send_json(['status' => 'success', 'data' => $student]);
            } else {
                send_json(['status' => 'error', 'message' => 'Data pendaftaran tidak ditemukan.'], 404);
            }
        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Kesalahan pencarian status database.'], 500);
        }
    }

    // Aksi: Mengambil Seluruh Data Pendaftar + Analisis Statistik (Panel Admin)
    if ($action === 'admin-data') {
        try {
            // Ambil semua pendaftar
            $stmt = $db_conn->query("SELECT * FROM pendaftar ORDER BY dibuat_pada DESC");
            $pendaftar = $stmt->fetchAll();

            // Total summary
            $total = count($pendaftar);
            $pending = 0; $diterima = 0; $ditolak = 0;
            
            // Statistik Program Studi & Status Seleksi (Menggunakan agregasi komputasi array PHP)
            $stats_prodi = [
                'Teknik Informatika' => 0,
                'Sistem Informasi' => 0,
                'Teknik Komputer' => 0,
                'Manajemen Sistem Informasi' => 0,
                'Akuntansi' => 0
            ];
            
            $stats_status = [
                'PENDING' => 0,
                'DITERIMA' => 0,
                'DITOLAK' => 0
            ];

            foreach ($pendaftar as $p) {
                // Hitung status
                $status = $p['status_seleksi'];
                if ($status === 'PENDING') $pending++;
                elseif ($status === 'DITERIMA') $diterima++;
                elseif ($status === 'DITOLAK') $ditolak++;

                if (isset($stats_status[$status])) {
                    $stats_status[$status]++;
                }

                // Hitung prodi (pilihan prodi 1)
                $prodi1 = $p['pilihan_prodi_1'];
                if (isset($stats_prodi[$prodi1])) {
                    $stats_prodi[$prodi1]++;
                }
            }

            send_json([
                'status' => 'success',
                'data' => [
                    'pendaftar' => $pendaftar,
                    'stats_summary' => [
                        'total' => $total,
                        'pending' => $pending,
                        'diterima' => $diterima,
                        'ditolak' => $ditolak
                    ],
                    'stats_prodi' => $stats_prodi,
                    'stats_status' => $stats_status
                ]
            ]);
        } catch (PDOException $e) {
            send_json(['status' => 'error', 'message' => 'Gagal mengambil data admin.'], 500);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Penerimaan Mahasiswa Baru (PMB)</title>
    <!-- Hubungkan ke CSS Premium -->
    <link rel="stylesheet" href="public/style.css?v=<?php echo time(); ?>">
</head>
<body>

    <!-- ========================================================
      A. JIKA KONEKSI DATABASE ERROR (PANDUAN PEMULA TERINTEGRASI)
      ======================================================== -->
    <?php if ($db_error): ?>
    <main>
        <div class="installer-container">
            <div class="card card-glass installer-card">
                <div class="installer-header">
                    <div class="installer-warning-icon">🛑</div>
                    <div>
                        <h2 style="color: var(--color-danger);">Koneksi Database MySQL Gagal</h2>
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 2px;">
                            Sistem mendeteksi masalah pada koneksi basis data Anda.
                        </p>
                    </div>
                </div>

                <div class="announcement-ditolak" style="padding: 15px; border-radius: var(--border-radius-sm); font-size: 0.85rem; font-family: monospace; margin-bottom: 20px;">
                    <strong>Pesan Error Sistem:</strong><br>
                    <?php echo htmlspecialchars($db_error); ?>
                </div>

                <h3>Petunjuk Konfigurasi untuk Pemula (XAMPP & phpMyAdmin)</h3>
                <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 5px;">
                    Ikuti langkah mudah di bawah ini untuk mengaktifkan database sistem Anda:
                </p>

                <ul class="installer-steps">
                    <?php if ($error_type === 'server_off'): ?>
                    <li class="installer-step">
                        <h4>Aktifkan Server MySQL di XAMPP</h4>
                        <p>
                            Buka aplikasi <strong>XAMPP Control Panel</strong> di komputer Anda. 
                            Temukan modul <strong>MySQL</strong> dan klik tombol <strong>Start</strong> di sebelahnya hingga indikator berubah menjadi warna hijau.
                        </p>
                    </li>
                    <li class="installer-step">
                        <h4>Segarkan Halaman Ini</h4>
                        <p>
                            Setelah MySQL aktif, muat ulang (refresh) halaman ini di browser Anda.
                        </p>
                    </li>
                    <?php elseif ($error_type === 'db_missing'): ?>
                    <li class="installer-step">
                        <h4>Buka phpMyAdmin</h4>
                        <p>
                            Buka browser dan akses alamat berikut: 
                            <a href="http://localhost/phpmyadmin" target="_blank" style="color: var(--color-primary); font-weight: 700; text-decoration: underline;">http://localhost/phpmyadmin</a>
                        </p>
                    </li>
                    <li class="installer-step">
                        <h4>Buat Database Baru</h4>
                        <p>
                            Pada kolom sebelah kiri di phpMyAdmin, klik tombol <strong>New</strong> (Baru). 
                            Isi kolom nama database dengan nama <code class="code-box">db_pmb</code>, lalu klik tombol <strong>Create</strong> (Buat).
                        </p>
                    </li>
                    <li class="installer-step">
                        <h4>Import File SQL database</h4>
                        <p>
                            Klik database <code class="code-box">db_pmb</code> yang baru dibuat, lalu pilih tab <strong>Import</strong> di bagian menu atas. 
                            Klik tombol <strong>Choose File</strong> dan pilih file <code class="code-box">pmb.sql</code> yang terletak di folder project ini:
                            <code class="code-box">d:\Aplikasi Sederhana Hana\pmb.sql</code>.
                            Gulir ke bawah dan klik tombol <strong>Import</strong> (atau <strong>Go</strong>).
                        </p>
                    </li>
                    <li class="installer-step">
                        <h4>Muat Ulang Halaman</h4>
                        <p>
                            Setelah import selesai, silakan segarkan (refresh) halaman web ini untuk mulai menggunakan aplikasi PMB!
                        </p>
                    </li>
                    <?php else: ?>
                    <li class="installer-step">
                        <h4>Periksa Kredensial Database</h4>
                        <p>
                            Periksa file konfigurasi <code class="code-box">db_config.php</code>. 
                            Pastikan username database, password, dan host sudah sesuai dengan instalasi XAMPP MySQL Anda.
                        </p>
                    </li>
                    <?php endif; ?>
                </ul>

                <div style="margin-top: 25px; text-align: center;">
                    <button onclick="window.location.reload();" class="btn btn-primary" style="width: 100%;">
                        Refresh Halaman Aplikasi 🔄
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- ========================================================
      B. JIKA KONEKSI DATABASE SUKSES (TAMPILKAN APLIKASI PMB UTAMA)
      ======================================================== -->
    <?php else: ?>
    
    <!-- NAVBAR UTAMA -->
    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">U</div>
            <span>PORTAL PMB</span>
        </div>
        <ul class="nav-links">
            <li><a class="nav-link active" data-target="home">Beranda</a></li>
            <li><a class="nav-link" data-target="register">Pendaftaran</a></li>
            <li><a class="nav-link" data-target="status">Cek Kelulusan</a></li>
            <li><a class="nav-link" data-target="admin">Panel Admin</a></li>
        </ul>
        <div class="nav-actions">
            <!-- Tombol Dark Mode Toggle -->
            <button class="theme-toggle" id="theme-toggle-btn" title="Toggle Tema Gelap/Terang">
                <svg class="theme-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px;"></svg>
            </button>
        </div>
    </nav>

    <!-- CONTAINER UTAMA SPA -->
    <main>
        
        <!-- ==========================================
          1. SECTION: BERANDA / LANDING PAGE
          ========================================== -->
        <section id="section-home" class="page-section active">
            <!-- Hero Banner -->
            <div class="hero">
                <div class="hero-text">
                    <h1>Penerimaan Mahasiswa Baru Periode Tahun Akademik 2026/2027</h1>
                    <p>
                        Bergabunglah bersama perguruan tinggi unggulan nasional yang berorientasi global dan berwawasan teknologi masa depan. Wujudkan impian masa depan cerah Anda melalui pendidikan berkualitas dunia.
                    </p>
                    <div class="hero-buttons">
                        <button class="btn btn-primary btn-cta-daftar">Daftar Sekarang 🚀</button>
                        <button class="btn btn-secondary btn-cta-status">Cek Status Seleksi</button>
                    </div>
                </div>
                <div class="hero-visual">
                    <div class="hero-shape"></div>
                    <div class="hero-badge">
                        <div class="hero-badge-title">Total Pendaftar Aktif</div>
                        <div class="hero-badge-number" id="stats-active-badge">...</div>
                        <div style="font-size: 0.75rem; color: var(--color-success); font-weight: 700;">Update Real-Time 📡</div>
                    </div>
                </div>
            </div>

            <!-- Stats grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value" id="stats-val-total">...</div>
                    <div class="stat-label">Total Pendaftar</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="stats-val-diterima" style="color: var(--color-success);">...</div>
                    <div class="stat-label">Mahasiswa Diterima</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="stats-val-pending" style="color: var(--color-warning);">...</div>
                    <div class="stat-label">Dalam Proses Seleksi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--color-secondary);">A</div>
                    <div class="stat-label">Akreditasi Institusi</div>
                </div>
            </div>

            <!-- Program Studi -->
            <div class="section-title">
                <h2>Program Studi Unggulan</h2>
                <p>Pilih masa depanmu dari berbagai program studi berkualitas tinggi terakreditasi nasional</p>
            </div>
            
            <div class="prodi-grid">
                <div class="card prodi-card">
                    <div class="prodi-header">
                        <span class="prodi-accreditation">Akreditasi Unggul</span>
                    </div>
                    <h3>Teknik Informatika</h3>
                    <p class="prodi-desc">Mempelajari rekayasa perangkat lunak, AI, pemrograman modern, dan arsitektur data skala industri.</p>
                    <div class="prodi-footer">
                        <span>Biaya Kuliah: Rp 6.5jt/Smt</span>
                        <span>Kuota: 120 Mhs</span>
                    </div>
                </div>
                <div class="card prodi-card">
                    <div class="prodi-header">
                        <span class="prodi-accreditation">Akreditasi A</span>
                    </div>
                    <h3>Sistem Informasi</h3>
                    <p class="prodi-desc">Menjembatani bisnis dan teknologi, analisis sistem enterprise, e-commerce, dan manajemen basis data.</p>
                    <div class="prodi-footer">
                        <span>Biaya Kuliah: Rp 6.0jt/Smt</span>
                        <span>Kuota: 100 Mhs</span>
                    </div>
                </div>
                <div class="card prodi-card">
                    <div class="prodi-header">
                        <span class="prodi-accreditation">Akreditasi A</span>
                    </div>
                    <h3>Teknik Komputer</h3>
                    <p class="prodi-desc">Fokus pada sistem mikrokontroler, hardware, internet of things (IoT), jaringan komputer, dan cybersecurity.</p>
                    <div class="prodi-footer">
                        <span>Biaya Kuliah: Rp 6.2jt/Smt</span>
                        <span>Kuota: 80 Mhs</span>
                    </div>
                </div>
            </div>

            <!-- Timeline -->
            <div class="section-title">
                <h2>Alur & Timeline Pendaftaran</h2>
                <p>Catat tanggal penting dan pahami alur seleksi agar tidak terlewat</p>
            </div>

            <div class="timeline">
                <div class="timeline-item active">
                    <div class="timeline-dot"></div>
                    <div class="timeline-date">1 Maret - 31 Juli 2026</div>
                    <div class="timeline-content">
                        <h3>Gelombang 1: Pendaftaran Online & Upload Berkas</h3>
                        <p>Mengisi formulir registrasi mahasiswa baru secara online dan melengkapi berkas administrasi.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-date">5 Agustus 2026</div>
                    <div class="timeline-content">
                        <h3>Ujian Seleksi Online & Pengumuman</h3>
                        <p>Mengikuti seleksi potensi akademik secara daring. Pengumuman kelulusan dapat dipantau di portal.</p>
                    </div>
                </div>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-date">10 - 25 Agustus 2026</div>
                    <div class="timeline-content">
                        <h3>Daftar Ulang & Orientasi Kampus</h3>
                        <p>Melakukan registrasi administratif daftar ulang dan mengikuti orientasi pengenalan kampus mahasiswa baru.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==========================================
          2. SECTION: FORM PENDAFTARAN (MULTI-STEP)
          ========================================== -->
        <section id="section-register" class="page-section">
            <div class="form-container">
                <div class="card card-glass" style="padding: 40px;">
                    <div style="text-align: center; margin-bottom: 30px;">
                        <h2>Formulir Pendaftaran Mahasiswa Baru</h2>
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 5px;">
                            Lengkapi seluruh data pendaftaran Anda dengan benar.
                        </p>
                    </div>

                    <!-- Indikator Langkah -->
                    <div class="steps-indicator">
                        <div class="step-indicator-item active">
                            <div class="step-indicator-number">1</div>
                            <div class="step-indicator-label">Biodata Diri</div>
                        </div>
                        <div class="step-indicator-item">
                            <div class="step-indicator-number">2</div>
                            <div class="step-indicator-label">Akademik</div>
                        </div>
                        <div class="step-indicator-item">
                            <div class="step-indicator-number">3</div>
                            <div class="step-indicator-label">Pilihan Prodi</div>
                        </div>
                        <div class="step-indicator-item">
                            <div class="step-indicator-number">4</div>
                            <div class="step-indicator-label">Unggah Berkas</div>
                        </div>
                        <div class="step-indicator-item">
                            <div class="step-indicator-number">5</div>
                            <div class="step-indicator-label">Konfirmasi</div>
                        </div>
                    </div>

                    <!-- Form Utama -->
                    <form id="pmb-registration-form" novalidate>
                        
                        <!-- STEP 1: BIODATA DIRI -->
                        <div class="form-step active" id="step-1">
                            <div class="form-group-grid">
                                <div class="form-group form-group-full">
                                    <label for="nama">Nama Lengkap Sesuai Ijazah *</label>
                                    <input type="text" id="nama" name="nama" required placeholder="Contoh: Budi Santoso">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="nik">NIK (16 Digit KTP/KK) *</label>
                                    <input type="text" id="nik" name="nik" maxlength="16" required placeholder="Contoh: 320101XXXXXXXXXX" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="jenis_kelamin">Jenis Kelamin *</label>
                                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="">-- Pilih --</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="tempat_lahir">Tempat Lahir *</label>
                                    <input type="text" id="tempat_lahir" name="tempat_lahir" required placeholder="Contoh: Jakarta">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="tanggal_lahir">Tanggal Lahir *</label>
                                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" required>
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="email">Alamat Email Aktif *</label>
                                    <input type="email" id="email" name="email" required placeholder="Contoh: budi@gmail.com">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="no_hp">Nomor HP (WhatsApp) *</label>
                                    <input type="text" id="no_hp" name="no_hp" required placeholder="Contoh: 081234567890" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                    <div class="form-error-msg"></div>
                                </div>
                            </div>
                            <div class="form-navigation">
                                <div></div>
                                <button type="button" class="btn btn-primary btn-next">Lanjutkan Langkah ➡️</button>
                            </div>
                        </div>

                        <!-- STEP 2: DATA AKADEMIK -->
                        <div class="form-step" id="step-2">
                            <div class="form-group-grid">
                                <div class="form-group">
                                    <label for="asal_sekolah">Nama Sekolah Asal *</label>
                                    <input type="text" id="asal_sekolah" name="asal_sekolah" required placeholder="Contoh: SMAN 1 Jakarta">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="jurusan_sekolah">Jurusan Sekolah Asal *</label>
                                    <input type="text" id="jurusan_sekolah" name="jurusan_sekolah" required placeholder="Contoh: IPA / IPS / Rekayasa Perangkat Lunak">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="tahun_lulus">Tahun Lulus *</label>
                                    <select id="tahun_lulus" name="tahun_lulus" required>
                                        <option value="">-- Pilih --</option>
                                        <option value="2026">2026</option>
                                        <option value="2025">2025</option>
                                        <option value="2024">2024</option>
                                        <option value="2023">2023</option>
                                    </select>
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group">
                                    <label for="nilai_rata_rapor">Nilai Rata-Rata Rapor Semester 1-5 *</label>
                                    <input type="number" step="0.01" min="0" max="100" id="nilai_rata_rapor" name="nilai_rata_rapor" required placeholder="Skala 0 - 100. Contoh: 84.50">
                                    <div class="form-error-msg"></div>
                                </div>
                            </div>
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary btn-prev">⬅️ Kembali</button>
                                <button type="button" class="btn btn-primary btn-next">Lanjutkan Langkah ➡️</button>
                            </div>
                        </div>

                        <!-- STEP 3: PILIHAN PROGRAM STUDI -->
                        <div class="form-step" id="step-3">
                            <div class="form-group-grid">
                                <div class="form-group form-group-full">
                                    <label for="pilihan_prodi_1">Pilihan Program Studi 1 (Prioritas) *</label>
                                    <select id="pilihan_prodi_1" name="pilihan_prodi_1" required>
                                        <option value="">-- Pilih Program Studi 1 --</option>
                                        <option value="Teknik Informatika">Teknik Informatika</option>
                                        <option value="Sistem Informasi">Sistem Informasi</option>
                                        <option value="Teknik Komputer">Teknik Komputer</option>
                                        <option value="Manajemen Sistem Informasi">Manajemen Sistem Informasi</option>
                                        <option value="Akuntansi">Akuntansi</option>
                                    </select>
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group form-group-full">
                                    <label for="pilihan_prodi_2">Pilihan Program Studi 2 (Cadangan) *</label>
                                    <select id="pilihan_prodi_2" name="pilihan_prodi_2" required>
                                        <option value="">-- Pilih Program Studi 2 --</option>
                                        <option value="Teknik Informatika">Teknik Informatika</option>
                                        <option value="Sistem Informasi">Sistem Informasi</option>
                                        <option value="Teknik Komputer">Teknik Komputer</option>
                                        <option value="Manajemen Sistem Informasi">Manajemen Sistem Informasi</option>
                                        <option value="Akuntansi">Akuntansi</option>
                                    </select>
                                    <div class="form-error-msg"></div>
                                </div>
                            </div>
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary btn-prev">⬅️ Kembali</button>
                                <button type="button" class="btn btn-primary btn-next">Lanjutkan Langkah ➡️</button>
                            </div>
                        </div>

                        <!-- STEP 4: MOCK UPLOAD DOKUMEN -->
                        <div class="form-step" id="step-4">
                            <div class="form-group-grid">
                                <div class="form-group form-group-full">
                                    <label for="foto">Unggah Pas Foto 3x4 (Maksimal 2MB, format JPG/PNG) *</label>
                                    <input type="file" id="foto" name="foto" required accept="image/*">
                                    <div class="form-error-msg"></div>
                                </div>
                                <div class="form-group form-group-full">
                                    <label for="rapor">Unggah Scan Ijazah / Rapor Semester 1-5 (Maksimal 5MB, format PDF) *</label>
                                    <input type="file" id="rapor" name="rapor" required accept=".pdf">
                                    <div class="form-error-msg"></div>
                                </div>
                            </div>
                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary btn-prev">⬅️ Kembali</button>
                                <button type="button" class="btn btn-primary btn-next">Lanjutkan Langkah ➡️</button>
                            </div>
                        </div>

                        <!-- STEP 5: PREVIEW & RINGKASAN DATA -->
                        <div class="form-step" id="step-5">
                            <div style="background-color: var(--bg-accent); padding: 20px; border-radius: var(--border-radius-md); border: 1px solid var(--border-color); margin-bottom: 25px;">
                                <h4 style="margin-bottom: 15px; color: var(--color-primary);">Tinjau Data Pendaftaran</h4>
                                <div id="preview-data-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px 30px;">
                                    <!-- Rendered dynamically by app.js -->
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 10px; align-items: flex-start; margin-bottom: 25px;">
                                <input type="checkbox" id="persetujuan" required style="width: auto; margin-top: 4px; cursor: pointer;">
                                <label for="persetujuan" style="font-size: 0.85rem; color: var(--text-secondary); cursor: pointer; line-height: 1.4;">
                                    Saya menyatakan bahwa seluruh data yang diisi adalah benar, asli, dan dapat dipertanggungjawabkan keabsahannya secara hukum.
                                </label>
                            </div>

                            <div class="form-navigation">
                                <button type="button" class="btn btn-secondary btn-prev">⬅️ Kembali</button>
                                <button type="submit" class="btn btn-primary btn-success">Kirim Pendaftaran 🚀</button>
                            </div>
                        </div>

                    </form>

                    <!-- TAMPILAN SUKSES PENDAFTARAN -->
                    <div class="success-box" id="success-pendaftaran" style="display: none;">
                        <div class="success-icon">✓</div>
                        <h2>Pendaftaran Berhasil Dikirim!</h2>
                        <p>Selamat, registrasi Anda telah disimpan dalam database sistem.</p>
                        <p style="font-size: 0.85rem; color: var(--text-muted);">Simpan nomor pendaftaran di bawah ini untuk mengecek status seleksi kelulusan Anda:</p>
                        <div class="reg-badge" id="registered-number">PMB-2026-XXXX</div>
                        <div>
                            <button class="btn btn-primary" onclick="window.location.reload();" style="margin-right: 10px;">
                                Kembali ke Beranda
                            </button>
                            <button class="btn btn-secondary btn-cta-status">
                                Cek Status Kelulusan 🔍
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ==========================================
          3. SECTION: CEK STATUS KELULUSAN
          ========================================== -->
        <section id="section-status" class="page-section">
            <div class="tracker-container">
                <div class="card card-glass">
                    <div style="text-align: center; margin-bottom: 25px;">
                        <h2>Cek Kelulusan Mahasiswa Baru</h2>
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 5px;">
                            Masukkan Nomor Pendaftaran dan Tanggal Lahir Anda.
                        </p>
                    </div>

                    <form id="check-status-form">
                        <div class="form-group">
                            <label for="check_nomor">Nomor Pendaftaran PMB</label>
                            <input type="text" id="check_nomor" required placeholder="Contoh: PMB-2026-0001">
                        </div>
                        <div class="form-group">
                            <label for="check_tanggal_lahir">Tanggal Lahir Calon Mahasiswa</label>
                            <input type="date" id="check_tanggal_lahir" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                            Cek Status Pendaftaran 🔍
                        </button>
                    </form>
                </div>

                <!-- KARTU HASIL STATUS KELULUSAN (Hidden by default) -->
                <div id="status-result-card" style="display: none;">
                    <div class="card" style="margin-top: 30px;">
                        <div class="result-header">
                            <div>
                                <h3 style="font-size: 1.25rem;">Hasil Seleksi Pendaftaran</h3>
                                <p style="font-size: 0.8rem; color: var(--text-muted);" id="res-nomor-pendaftaran"></p>
                            </div>
                            <span class="status-tag" id="status-tag-result">PENDING</span>
                        </div>

                        <!-- Pengumuman Visual -->
                        <div class="status-announcement" id="status-announcement-result">
                            <!-- Dikelola JS -->
                        </div>

                        <h4 style="margin-bottom: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">Detail Biodata Peserta</h4>
                        
                        <div class="result-detail-row">
                            <span class="result-label">Nama Lengkap</span>
                            <span class="result-val" id="res-nama">...</span>
                        </div>
                        <div class="result-detail-row">
                            <span class="result-label">Nomor Pendaftaran</span>
                            <span class="result-val" id="res-nomor" style="color: var(--color-primary);">...</span>
                        </div>
                        <div class="result-detail-row">
                            <span class="result-label">NIK (No. KTP)</span>
                            <span class="result-val" id="res-nik">...</span>
                        </div>
                        <div class="result-detail-row">
                            <span class="result-label">Asal Sekolah</span>
                            <span class="result-val" id="res-sekolah">...</span>
                        </div>
                        <div class="result-detail-row">
                            <span class="result-label">Nilai Rapor</span>
                            <span class="result-val" id="res-nilai">...</span>
                        </div>
                        <div class="result-detail-row">
                            <span class="result-label">Pilihan Prodi 1</span>
                            <span class="result-val" id="res-prodi1">...</span>
                        </div>
                        <div class="result-detail-row">
                            <span class="result-label">Pilihan Prodi 2</span>
                            <span class="result-val" id="res-prodi2">...</span>
                        </div>

                        <div style="margin-top: 30px; text-align: center;">
                            <button id="btn-cetak-kartu" class="btn btn-primary btn-success">
                                Cetak Kartu Bukti Pendaftaran 🖨️
                            </button>
                        </div>
                    </div>

                    <!-- TEMPLATE KARTU BUKTI PENDAFTARAN DINAMIS (SIAP CETAK / HIDDEN DENGAN CSS VISIBILITY) -->
                    <div style="display: none;">
                        <div class="print-card-wrapper" id="printable-registration-card">
                            <div class="print-card-header">
                                <div class="print-card-logo">U</div>
                                <div class="print-card-univ-info">
                                    <h3>UNIVERSITAS TEKNOLOGI NASIONAL</h3>
                                    <p>Jl. Kampus Raya No. 1, Jakarta Selatan | Telp: (021) 123456</p>
                                </div>
                            </div>
                            <h4 style="text-align: center; text-transform: uppercase; margin-bottom: 20px; font-weight: 800; font-size: 1.1rem; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px;">
                                KARTU BUKTI PENDAFTARAN MAHASISWA BARU
                            </h4>
                            <div class="print-card-body">
                                <div class="print-card-info">
                                    <div class="print-info-item">
                                        <span class="print-info-label">No. Pendaftaran</span>
                                        <span>:</span>
                                        <strong id="card-val-nomor" style="font-size: 1rem;">PMB-XXXX-XXXX</strong>
                                    </div>
                                    <div class="print-info-item">
                                        <span class="print-info-label">Nama Lengkap</span>
                                        <span>:</span>
                                        <span id="card-val-nama">...</span>
                                    </div>
                                    <div class="print-info-item">
                                        <span class="print-info-label">NIK</span>
                                        <span>:</span>
                                        <span id="card-val-nik">...</span>
                                    </div>
                                    <div class="print-info-item">
                                        <span class="print-info-label">Asal Sekolah</span>
                                        <span>:</span>
                                        <span id="card-val-sekolah">...</span>
                                    </div>
                                    <div class="print-info-item">
                                        <span class="print-info-label">Pilihan 1</span>
                                        <span>:</span>
                                        <span id="card-val-prodi1">...</span>
                                    </div>
                                    <div class="print-info-item">
                                        <span class="print-info-label">Pilihan 2</span>
                                        <span>:</span>
                                        <span id="card-val-prodi2">...</span>
                                    </div>
                                </div>
                                <div class="print-card-qr-box">
                                    <div class="print-qr-code">
                                        <!-- Custom QR Code SVG dynamically rendered by JS -->
                                        <svg id="qr-svg" viewBox="0 0 100 100"></svg>
                                    </div>
                                    <span style="font-size: 0.65rem; color: #475569; font-weight: bold; text-align: center;">MOCK QR CODE</span>
                                </div>
                            </div>
                            <div class="print-card-footer">
                                <div>
                                    <p>* Bawa kartu ini saat ujian potensi akademik.</p>
                                    <p>* Simpan bukti cetak ini dengan baik.</p>
                                </div>
                                <div style="text-align: right;">
                                    <p>Panitia PMB 2026/2027</p>
                                    <br><br>
                                    <strong>Universitas Teknologi Nasional</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- ==========================================
          4. SECTION: LOGIN ADMINISTRATOR
          ========================================== -->
        <section id="section-admin-login" class="page-section">
            <div class="login-container">
                <div class="card card-glass">
                    <div style="text-align: center; margin-bottom: 25px;">
                        <h2>Login Administrator</h2>
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-top: 5px;">
                            Gunakan kredensial admin untuk memverifikasi data.
                        </p>
                    </div>

                    <form id="admin-login-form">
                        <div class="form-group">
                            <label for="admin_user">Username</label>
                            <input type="text" id="admin_user" required placeholder="Default: admin">
                        </div>
                        <div class="form-group">
                            <label for="admin_pass">Password</label>
                            <input type="password" id="admin_pass" required placeholder="Default: admin123">
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                            Login Administrator
                        </button>
                    </form>
                    
                    <div style="background-color: var(--color-primary-light); padding: 10px; border-radius: var(--border-radius-sm); border: 1px solid var(--color-primary); margin-top: 20px; font-size: 0.78rem; text-align: center; color: var(--text-secondary);">
                        🔑 Akun Demo: <strong>admin</strong> | Password: <strong>admin123</strong>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==========================================
          5. SECTION: DASHBOARD ADMIN (MANAGEMENT)
          ========================================== -->
        <section id="section-admin-dashboard" class="page-section">
            <div class="admin-layout">
                
                <!-- Sidebar Menu Dashboard -->
                <aside class="admin-sidebar">
                    <div class="admin-menu-item active" data-sub="admin-sub-stats">
                        📊 Statistik & Grafik
                    </div>
                    <div class="admin-menu-item" data-sub="admin-sub-table">
                        👥 Data Pendaftar
                    </div>
                    <div class="admin-menu-item" data-sub="admin-sub-setting">
                        ⚙️ Pengaturan Demo
                    </div>
                    <button class="btn btn-danger" id="btn-admin-logout" style="width: 100%; margin-top: 20px; font-size: 0.85rem; padding: 10px;">
                        Keluar Panel Admin 🚪
                    </button>
                </aside>

                <!-- Konten Utama Dashboard -->
                <div class="admin-content">
                    
                    <!-- A. SUBSECTION: STATISTIK & GRAFIK -->
                    <div id="admin-sub-stats" class="admin-subsection active">
                        <!-- Summary Cards -->
                        <div class="admin-stats-summary">
                            <div class="admin-stat-box">
                                <div class="admin-stat-num primary" id="admin-stat-total">0</div>
                                <div class="admin-stat-title">Total Pendaftar</div>
                            </div>
                            <div class="admin-stat-box">
                                <div class="admin-stat-num warning" id="admin-stat-pending">0</div>
                                <div class="admin-stat-title">Baru / Pending</div>
                            </div>
                            <div class="admin-stat-box">
                                <div class="admin-stat-num success" id="admin-stat-diterima">0</div>
                                <div class="admin-stat-title">Lulus Seleksi</div>
                            </div>
                            <div class="admin-stat-box">
                                <div class="admin-stat-num danger" id="admin-stat-ditolak">0</div>
                                <div class="admin-stat-title">Tidak Lulus</div>
                            </div>
                        </div>

                        <!-- Charts Grid -->
                        <div class="admin-charts-grid" style="margin-top: 30px;">
                            <!-- Bar Chart Prodi -->
                            <div class="card chart-card">
                                <div class="chart-title">Jumlah Pendaftar Per Program Studi</div>
                                <div class="svg-chart-container">
                                    <div class="bar-chart-wrapper" id="svg-bar-chart">
                                        <!-- Rendered by JS -->
                                    </div>
                                </div>
                            </div>
                            <!-- Donut Chart Status -->
                            <div class="card chart-card">
                                <div class="chart-title">Rasio Hasil Keputusan Seleksi</div>
                                <div class="svg-chart-container" id="svg-donut-chart">
                                    <!-- Rendered by JS -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- B. SUBSECTION: TABEL DATA PENDAFTAR -->
                    <div id="admin-sub-table" class="admin-subsection">
                        <div class="card" style="padding: 25px;">
                            <h3 style="margin-bottom: 20px;">Daftar Calon Mahasiswa Baru</h3>
                            
                            <!-- Toolbar Pencarian & Filter -->
                            <div class="admin-toolbar">
                                <div class="search-box">
                                    <svg class="search-icon-svg" viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                                    <input type="text" id="admin-search" placeholder="Cari nama, nomor, atau sekolah...">
                                </div>
                                <div class="filter-group">
                                    <select class="filter-select" id="admin-filter-status">
                                        <option value="">Semua Status</option>
                                        <option value="PENDING">PENDING</option>
                                        <option value="DITERIMA">DITERIMA</option>
                                        <option value="DITOLAK">DITOLAK</option>
                                    </select>
                                    <select class="filter-select" id="admin-filter-prodi">
                                        <option value="">Semua Program Studi</option>
                                        <option value="Teknik Informatika">Teknik Informatika</option>
                                        <option value="Sistem Informasi">Sistem Informasi</option>
                                        <option value="Teknik Komputer">Teknik Komputer</option>
                                        <option value="Manajemen Sistem Informasi">Manajemen Sistem Informasi</option>
                                        <option value="Akuntansi">Akuntansi</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Table -->
                            <div class="table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>No. Daftar</th>
                                            <th>Nama</th>
                                            <th>Asal Sekolah</th>
                                            <th>Nilai Rapor</th>
                                            <th>Prodi Pilihan 1</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pendaftar-table-body">
                                        <!-- Rendered by JS -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- C. SUBSECTION: PENGATURAN DEMO -->
                    <div id="admin-sub-setting" class="admin-subsection">
                        <div class="card" style="padding: 25px;">
                            <h3 style="margin-bottom: 15px;">Manajemen Data Demonstrasi</h3>
                            <p style="color: var(--text-secondary); font-size: 0.9rem; line-height: 1.5; margin-bottom: 25px;">
                                Untuk kebutuhan presentasi analisis program, Anda dapat mengatur ulang database ke kondisi default. Ini akan menghapus data pendaftaran baru dan memuat 7 data simulasi calon mahasiswa berstatus Diterima, Ditolak, dan Pending dengan berbagai nilai rapor secara otomatis.
                            </p>
                            <button id="btn-reset-demo" class="btn btn-primary">
                                Reset Database & Muat Data Simulasi Awal 🔄
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </section>

    </main>

    <!-- MODAL DETAIL VERIFIKASI ADMIN (Hidden by default) -->
    <div class="modal-overlay" id="verif-modal">
        <div class="modal-card">
            <div class="modal-header">
                <h3>Verifikasi Berkas & Kelulusan</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">Nama Calon Mahasiswa</span>
                        <span class="detail-val" id="modal-nama">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Nomor Pendaftaran</span>
                        <span class="detail-val" id="modal-nomor" style="color: var(--color-primary);">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">NIK KTP</span>
                        <span class="detail-val" id="modal-nik">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Asal Sekolah</span>
                        <span class="detail-val" id="modal-sekolah">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Tahun Lulus</span>
                        <span class="detail-val" id="modal-tahun">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Nilai Rata-rata Rapor</span>
                        <span class="detail-val" id="modal-nilai" style="color: var(--color-secondary);">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Pilihan Prodi 1</span>
                        <span class="detail-val" id="modal-prodi1">...</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Pilihan Prodi 2</span>
                        <span class="detail-val" id="modal-prodi2">...</span>
                    </div>
                </div>

                <form id="verify-form">
                    <input type="hidden" id="modal-id-pendaftar">
                    <div class="form-group">
                        <label for="modal-status-select">Keputusan Hasil Seleksi *</label>
                        <select id="modal-status-select" required>
                            <option value="PENDING">PENDING (Ulas Berkas)</option>
                            <option value="DITERIMA">DITERIMA (Lulus Seleksi)</option>
                            <option value="DITOLAK">DITOLAK (Tidak Lulus)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="modal-catatan">Catatan / Alasan Ulasan (Ditampilkan kepada Calon Mahasiswa) *</label>
                        <textarea id="modal-catatan" rows="3" placeholder="Tulis catatan kelulusan atau alasan penolakan berkas..." required></textarea>
                    </div>
                    
                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                        <button type="button" class="btn btn-secondary" id="btn-close-modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-success">Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php endif; ?>

    <!-- ========================================================
      C. PROFILING KINERJA & SYSTEM METRICS (DI FOOTER)
      ======================================================== -->
    <footer>
        <div class="footer-content">
            <div>
                <strong>Sistem Informasi PMB</strong> &copy; 2026. Dikembangkan untuk Tugas Analis Program S1.
            </div>
            
            <!-- Panel Analisis Profiling Program -->
            <div class="profiler-badge">
                <span class="profiler-item">
                    Waktu Render: 
                    <?php 
                        $end_time = microtime(true);
                        $execution_time = ($end_time - $start_time) * 1000; // Ubah ke milidetik
                        echo number_format($execution_time, 2) . " ms";
                    ?>
                </span>
                <span class="profiler-item">
                    Beban RAM: 
                    <?php 
                        $mem_usage = memory_get_usage();
                        echo number_format($mem_usage / 1024, 2) . " KB";
                    ?>
                </span>
                <span class="profiler-item">
                    Database: MySQL
                </span>
            </div>
        </div>
    </footer>

    <!-- Hubungkan ke JS Frontend Utama -->
    <script src="public/app.js?v=<?php echo time(); ?>"></script>
</body>
</html>
