<?php
/**
 * TestRunner.php
 * Unit Testing Suite untuk Sistem Informasi Penerimaan Mahasiswa Baru
 * 
 * Pengujian unit mandiri ditulis untuk memverifikasi fungsionalitas SQL
 * relasional database (Insert, Select, Update, Unique constraint) tanpa 
 * memerlukan library testing pihak ketiga. Pengujian ini menggunakan metode 
 * Database Transaction Rollback untuk menjaga data asli agar tidak tercemar.
 */

// Muat konfigurasi database
require_once __DIR__ . '/../db_config.php';

// Inisialisasi Database Otomatis jika MySQL aktif tetapi database belum di-import
if ($error_type === 'db_missing') {
    try {
        $dsn_init = "mysql:host=$host;port=$port;charset=$charset";
        $pdo_init = new PDO($dsn_init, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // Buat database db_pmb
        $pdo_init->exec("CREATE DATABASE IF NOT EXISTS `$db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        
        // Hubungkan kembali dengan database yang telah dibuat
        $db_conn = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=$charset", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        
        // Baca file pmb.sql dan jalankan isinya
        $sql_file = __DIR__ . '/../pmb.sql';
        if (file_exists($sql_file)) {
            $sql_content = file_get_contents($sql_file);
            $db_conn->exec($sql_content);
            
            // Setel ulang indikator error karena database telah terhubung dengan sukses!
            $db_error = null;
            $error_type = null;
        }
    } catch (Exception $e) {
        // Biarkan error connection asli muncul jika pembuatan otomatis gagal
    }
}

// Atur header output untuk CLI/Terminal
if (php_sapi_name() === 'cli') {
    define('CLI_MODE', true);
} else {
    define('CLI_MODE', false);
    header('Content-Type: text/plain; charset=utf-8');
}

// Cek apakah database terkoneksi
if ($db_error) {
    echo "========================================================\n";
    echo "🛑 ERROR: PENGUJIAN UNIT GAGAL DIJALANKAN\n";
    echo "========================================================\n";
    echo "Alasan: Database MySQL tidak terkoneksi.\n";
    echo "Pesan Error: " . $db_error . "\n\n";
    echo "Silakan aktifkan MySQL di XAMPP dan import pmb.sql terlebih dahulu!\n";
    exit(1);
}

// Engine Sederhana untuk Unit Testing (Assertion)
class UnitTestingEngine {
    private $passed = 0;
    private $failed = 0;
    private $results = [];

    public function run($test_name, $test_callback) {
        try {
            $test_callback();
            $this->passed++;
            $this->results[] = "[PASS] - " . $test_name;
            if (CLI_MODE) {
                // Beri warna hijau pada terminal
                echo "\033[32m✔ [BERHASIL]\033[0m - " . $test_name . "\n";
            } else {
                echo "✔ [BERHASIL] - " . $test_name . "\n";
            }
        } catch (Exception $e) {
            $this->failed++;
            $this->results[] = "[FAIL] - " . $test_name . " | Error: " . $e->getMessage();
            if (CLI_MODE) {
                // Beri warna merah pada terminal
                echo "\033[31m✘ [GAGAL]\033[0m - " . $test_name . " | " . $e->getMessage() . "\n";
            } else {
                echo "✘ [GAGAL] - " . $test_name . " | " . $e->getMessage() . "\n";
            }
        }
    }

    public function printSummary() {
        echo "\n========================================================\n";
        echo "             RINGKASAN PENGUJIAN UNIT PMB\n";
        echo "========================================================\n";
        echo "Total Test Case : " . ($this->passed + $this->failed) . "\n";
        echo "Sukses (Passed) : " . $this->passed . "\n";
        echo "Gagal (Failed)  : " . $this->failed . "\n";
        echo "Status Akhir    : " . ($this->failed === 0 ? "LULUS UJI COBA (SUCCESS)" : "GAGAL (FAILED)") . "\n";
        echo "========================================================\n";
        return $this->failed === 0;
    }
}

// Instansiasi engine test
$suite = new UnitTestingEngine();

// --- 1. TEST KONEKSI DATABASE ---
$suite->run("Uji Koneksi Basis Data (PDO MySQL Object)", function() use ($db_conn) {
    if ($db_conn === null) {
        throw new Exception("Koneksi database bernilai NULL.");
    }
});

// Mulai transaksi database untuk mengisolasi pengujian
try {
    $db_conn->beginTransaction();

    // Data sample uji coba
    $mock_id_daftar = 'TEST-2026-9999';
    $mock_nama = 'Joko Susilo';
    $mock_nik = '1234567890123456';
    $mock_tgl_lahir = '2008-10-10';

    // --- 2. TEST INSERT DATA PENDAFTAR (SQL INSERT) ---
    $suite->run("Uji Input Pendaftaran Baru (SQL INSERT Query)", function() use ($db_conn, $mock_id_daftar, $mock_nama, $mock_nik, $mock_tgl_lahir) {
        $sql = "INSERT INTO pendaftar 
                (nomor_pendaftaran, nama, nik, tempat_lahir, tanggal_lahir, jenis_kelamin, email, no_hp, asal_sekolah, jurusan_sekolah, tahun_lulus, nilai_rata_rapor, pilihan_prodi_1, pilihan_prodi_2, status_seleksi) 
                VALUES (?, ?, ?, 'Depok', ?, 'Laki-laki', 'joko@gmail.com', '081211112222', 'SMAN 1 Depok', 'IPA', 2026, 82.50, 'Teknik Informatika', 'Sistem Informasi', 'PENDING')";
        
        $stmt = $db_conn->prepare($sql);
        $stmt->execute([$mock_id_daftar, $mock_nama, $mock_nik, $mock_tgl_lahir]);

        // Verifikasi apakah data benar-benar tersimpan di database
        $check_stmt = $db_conn->prepare("SELECT COUNT(*) FROM pendaftar WHERE nomor_pendaftaran = ?");
        $check_stmt->execute([$mock_id_daftar]);
        $count = $check_stmt->fetchColumn();

        if ($count != 1) {
            throw new Exception("Data pendaftar gagal masuk ke database MySQL.");
        }
    });

    // --- 3. TEST SELECT STATUS PENDAFTARAN (SQL SELECT WITH WHERE) ---
    $suite->run("Uji Cek Kelulusan Berdasarkan Nomor & Tgl Lahir (SQL SELECT Query)", function() use ($db_conn, $mock_id_daftar, $mock_tgl_lahir, $mock_nama) {
        $stmt = $db_conn->prepare("SELECT * FROM pendaftar WHERE nomor_pendaftaran = ? AND tanggal_lahir = ?");
        $stmt->execute([$mock_id_daftar, $mock_tgl_lahir]);
        $student = $stmt->fetch();

        if (!$student) {
            throw new Exception("Siswa tidak ditemukan untuk nomor daftar dan tanggal lahir yang diberikan.");
        }
        if ($student['nama'] !== $mock_nama) {
            throw new Exception("Nama siswa tidak cocok. Didapat: " . $student['nama']);
        }
        if ($student['status_seleksi'] !== 'PENDING') {
            throw new Exception("Status seleksi awal harus default 'PENDING'.");
        }
    });

    // --- 4. TEST UPDATE STATUS SELEKSI (SQL UPDATE) ---
    $suite->run("Uji Update Status Kelulusan oleh Admin (SQL UPDATE Query)", function() use ($db_conn, $mock_id_daftar) {
        // Ambil ID dari database
        $stmt_id = $db_conn->prepare("SELECT id FROM pendaftar WHERE nomor_pendaftaran = ?");
        $stmt_id->execute([$mock_id_daftar]);
        $id = $stmt_id->fetchColumn();

        if (!$id) {
            throw new Exception("Gagal mencari ID pendaftar.");
        }

        // Jalankan Update
        $stmt_update = $db_conn->prepare("UPDATE pendaftar SET status_seleksi = 'DITERIMA', catatan_admin = 'Lolos Uji Kompetensi' WHERE id = ?");
        $stmt_update->execute([$id]);

        // Ambil ulang untuk pembuktian
        $stmt_verify = $db_conn->prepare("SELECT status_seleksi, catatan_admin FROM pendaftar WHERE id = ?");
        $stmt_verify->execute([$id]);
        $updated_data = $stmt_verify->fetch();

        if ($updated_data['status_seleksi'] !== 'DITERIMA') {
            throw new Exception("Status kelulusan gagal di-update menjadi DITERIMA.");
        }
        if ($updated_data['catatan_admin'] !== 'Lolos Uji Kompetensi') {
            throw new Exception("Catatan kelulusan admin gagal di-update.");
        }
    });

    // --- 5. TEST UNIQUE CONSTRAINT VALIDATION ---
    $suite->run("Uji Validasi Duplikasi Nomor Pendaftaran (SQL UNIQUE Constraint)", function() use ($db_conn, $mock_id_daftar) {
        try {
            // Mencoba melakukan insert nomor pendaftaran yang sama
            $sql = "INSERT INTO pendaftar 
                    (nomor_pendaftaran, nama, nik, tempat_lahir, tanggal_lahir, jenis_kelamin, email, no_hp, asal_sekolah, jurusan_sekolah, tahun_lulus, nilai_rata_rapor, pilihan_prodi_1, pilihan_prodi_2, status_seleksi) 
                    VALUES (?, 'Duplicated Joko', '9999999999999999', 'Banten', '2008-01-01', 'Laki-laki', 'joko_dup@gmail.com', '081211112222', 'SMAN 2 Banten', 'IPA', 2026, 85.00, 'Teknik Informatika', 'Sistem Informasi', 'PENDING')";
            
            $stmt = $db_conn->prepare($sql);
            $stmt->execute([$mock_id_daftar]);

            // Jika baris di atas berjalan sukses tanpa melempar PDOException, berarti constraint UNIQUE rusak!
            throw new Exception("Sistem menerima nomor pendaftaran ganda (Constraint UNIQUE gagal bekerja).");
        } catch (PDOException $e) {
            // Jika melempar PDOException (misal: Duplicate entry), ini yang diharapkan!
            // Constraint UNIQUE bekerja dengan sukses.
        }
    });

} finally {
    // Batalkan seluruh data uji coba (Rollback) agar database tetap bersih seperti semula
    if ($db_conn && $db_conn->inTransaction()) {
        $db_conn->rollBack();
        echo "\nℹ [INFO] Transaksi database dibatalkan (Rollback) sukses. Database kembali bersih.\n";
    }
}

// Cetak hasil evaluasi testing
$is_success = $suite->printSummary();
exit($is_success ? 0 : 1);
