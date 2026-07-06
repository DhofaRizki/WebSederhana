# DOKUMEN ANALISIS DAN PERANCANGAN SISTEM
## SISTEM INFORMASI PENERIMAAN MAHASISWA BARU (PMB) BERBASIS WEB

*Dokumen ini disusun untuk memenuhi kriteria kompetensi Analis Program (Tingkat Sarjana S1 - Ilmu Komputer / Sistem Informasi).*

---

## 1. Analisis Kebutuhan Sistem (Software Requirements Specification - SRS)

Analisis kebutuhan dibagi menjadi kebutuhan fungsional (apa saja yang dapat dilakukan oleh sistem) dan kebutuhan non-fungsional (kriteria operasional sistem).

### 1.1 Kebutuhan Fungsional (Functional Requirements)
- **FR-01: Portal Publik (Landing Page)**: Sistem harus menampilkan halaman informasi pendaftaran, program studi yang tersedia, jalur pendaftaran, biaya kuliah, serta jadwal pendaftaran.
- **FR-02: Pendaftaran Mahasiswa Baru (Multi-Step Form)**: Calon mahasiswa dapat mengisi biodata diri, data akademik sekolah asal, memilih program studi (pilihan 1 dan pilihan 2), mengunggah dokumen administrasi (mock-up), serta meninjau ulang (preview) data sebelum melakukan pengajuan.
- **FR-03: Generator Nomor Pendaftaran**: Sistem harus membuat kode pendaftaran unik secara otomatis setelah formulir berhasil dikirim.
- **FR-04: Cek Status Kelulusan (Portal Calon Mahasiswa)**: Calon mahasiswa dapat melakukan pengecekan status kelulusan mereka dengan memasukkan Nomor Pendaftaran dan Tanggal Lahir.
- **FR-05: Unduh Kartu Ujian/Pendaftaran**: Calon mahasiswa yang terdaftar dapat mengunduh kartu bukti pendaftaran dalam format siap cetak (dilengkapi dengan QR Code mock).
- **FR-06: Autentikasi Admin**: Pengguna admin harus masuk (login) ke panel administrasi menggunakan username dan password yang terenkripsi.
- **FR-07: Panel Admin (Dashboard & Statistik)**: Sistem harus menyediakan visualisasi data pendaftar berupa grafik distribusi program studi dan ringkasan status kelulusan (diagram lingkaran dan batang berbasis SVG).
- **FR-08: Manajemen Data Pendaftar (Admin)**: Admin dapat melakukan pencarian data pendaftar, melakukan filter berdasarkan status atau program studi, melihat detail pendaftar, dan mengubah status seleksi (DITERIMA / DITOLAK) disertai catatan admin.
- **FR-09: Demo Instan (Seeder Database)**: Sistem harus menyediakan mekanisme isi ulang data simulasi (mock data) untuk kebutuhan presentasi dan demo.

### 1.2 Kebutuhan Non-Fungsional (Non-Functional Requirements)
- **NFR-01: Keamanan (Security)**: Password admin di-hash dengan algoritma kriptografi satu arah (Bcrypt). Mencegah celah *SQL Injection* dengan menggunakan *Prepared Statements* (PDO).
- **NFR-02: Kegunaan (Usability)**: Antarmuka aplikasi harus responsif (bisa dibuka di perangkat Mobile, Tablet, dan Desktop) serta dilengkapi dengan fitur *Light/Dark Mode* demi kenyamanan pengguna.
- **NFR-03: Pemulihan Kegagalan (Fault Tolerance for Beginners)**: Jika server MySQL mati atau database belum ter-import di phpMyAdmin, aplikasi tidak boleh menampilkan error fatal PHP. Aplikasi wajib menampilkan halaman bantuan instalasi yang mudah dipahami oleh pengguna awam.
- **NFR-04: Profiling & Kinerja**: Aplikasi harus menampilkan metrik *Execution Time* dan *Memory Usage* pada footer halaman untuk menganalisis pemakaian sumber daya.

---

## 2. Perancangan Sistem (System Design)

### 2.1 Arsitektur Sistem (System Architecture)
Aplikasi ini dirancang menggunakan arsitektur **Model-View-Controller (MVC) Ringkas** berbasis PHP. Semua permintaan (request) diarahkan melalui satu pintu utama (`index.php` sebagai Front Controller), memisahkan file konfigurasi database (`db_config.php`), logika pengolah data (`app_logic.php`), dan tampilan antarmuka (`public/app.js` & `public/style.css`).

### 2.2 Data Flow Diagram (DFD)

```text
DFD LEVEL 0 (Context Diagram):

   +------------------+         Pendaftaran, Cari Status        +-----------------+
   |                  |---------------------------------------->|                 |
   |  Calon Mahasiswa |<----------------------------------------|                 |
   |                  |       Nomor Pendaftar, Kartu Bukti      |     SISTEM      |
   +------------------+                                         |  INFORMASI PMB  |
                                                                |                 |
   +------------------+         Login, Verifikasi Status        |                 |
   |                  |---------------------------------------->|                 |
   |   Administrator  |<----------------------------------------|                 |
   |                  |       Statistik, Data Pendaftar         +-----------------+
   +------------------+
```

```text
DFD LEVEL 1 (Proses Utama):

                       +-----------------------------+
 Calon Mahasiswa ----->| 1.0 Registrasi & Input Data |-----> (Simpan ke Database)
                       +-----------------------------+
                                      |
                                      v
                       +-----------------------------+
 Calon Mahasiswa ----->| 2.0 Pengecekan Status & QR  |<----- (Baca dari Database)
                       +-----------------------------+
                                      |
                                      v
                       +-----------------------------+
     Admin ------------>| 3.0 Login & Verifikasi PMB  |<----> (Update Database)
                       +-----------------------------+
```

### 2.3 Entity Relationship Diagram (ERD)

Berikut adalah diagram hubungan entitas relasional antara admin dan pendaftar:

```mermaid
erDiagram
    admin_users {
        int id PK
        string username UK
        string password
        string nama_lengkap
        timestamp dibuat_pada
    }

    pendaftar {
        int id PK
        string nomor_pendaftaran UK
        string nama
        string nik
        string tempat_lahir
        date tanggal_lahir
        string jenis_kelamin
        string email
        string no_hp
        string asal_sekolah
        string jurusan_sekolah
        int tahun_lulus
        decimal nilai_rata_rapor
        string pilihan_prodi_1
        string pilihan_prodi_2
        string status_seleksi
        string catatan_admin
        timestamp dibuat_pada
    }
```

---

## 3. Algoritma Pemrograman Utama

### 3.1 Algoritma Generator Nomor Pendaftaran
Sistem menggunakan algoritma deterministik untuk menjamin keunikan nomor pendaftaran tanpa melakukan query tabrakan yang berulang-ulang.
- **Format**: `PMB-YYYY-XXXX`
  - `PMB`: Prefiks tetap.
  - `YYYY`: Tahun pendaftaran saat ini (misal: 2026).
  - `XXXX`: Nomor urut sekuensial 4 digit (misal: 0001) yang diambil dari `COUNT(*)` data pendaftar pada tahun tersebut ditambah 1.
  
**Pseudocode**:
```text
Fungsi BuatNomorPendaftaran(tahun_ini)
    JumlahPendaftar = JalankanQuery("SELECT COUNT(*) FROM pendaftar WHERE YEAR(dibuat_pada) = tahun_ini")
    NomorUrut = JumlahPendaftar + 1
    NomorFormat = StringPad(NomorUrut, 4, "0", SEBELAH_KIRI)
    NomorPendaftaran = "PMB-" + tahun_ini + "-" + NomorFormat
    Kembalikan NomorPendaftaran
AkhirFungsi
```

### 3.2 Algoritma Keputusan Seleksi Otomatis (Rule-based Decision)
Sebagai analis program, kita menerapkan algoritma penyaringan awal otomatis berdasarkan nilai rapor akademis sekolah asal.
- **Kondisi**: Jika Nilai Rata-rata Rapor >= 80.00, maka rekomendasi awal adalah "Rekomendasi Diterima". Jika di bawah 80.00, maka status akan diulas manual ("Pending"). Namun, keputusan akhir tetap ditentukan secara penuh oleh admin penguji.

---

## 4. Pengujian Unit (Unit Testing)

Aplikasi dilengkapi dengan file pengujian unit mandiri (`tests/TestRunner.php`). Pengujian unit ditulis tanpa framework eksternal agar mudah dijalankan oleh pemula menggunakan perintah `php tests/TestRunner.php`.

Kasus Uji (Test Cases):
1. **Test Database Connection**: Memastikan objek PDO berhasil terhubung ke server MySQL dan database target.
2. **Test Insert Pendaftaran**: Menguji apakah logika penyimpanan data pendaftaran berfungsi dan validasi format database terpenuhi.
3. **Test Unique Constraint**: Memastikan sistem menolak pendaftaran jika nomor pendaftaran terjadi duplikasi.
4. **Test Update Seleksi**: Menguji fungsionalitas admin dalam mengubah status seleksi dari `PENDING` menjadi `DITERIMA` atau `DITOLAK` secara aman.

---

## 5. Debugging & Performance Profiling

### 5.1 Debugging
Sistem mengimplementasikan penanganan error tersentralisasi menggunakan blok `try-catch` pada setiap operasi database. Informasi error tidak mentah-mentah dibuang ke browser untuk menghindari eksploitasi struktur direktori (*Information Disclosure*), melainkan dicatat secara aman dalam logging PHP.

### 5.2 Performance Profiling
Untuk mengukur efisiensi kode (analisis waktu eksekusi dan memori), kode PHP disisipkan metrik komputasi:
- **Execution Time**: Dihitung dengan merekam `microtime(true)` di awal file `index.php` dan menguranginya dengan nilai akhir saat rendering selesai.
- **Memory Usage**: Menggunakan `memory_get_usage()` untuk melacak beban RAM yang dikonsumsi oleh script PHP saat merender antarmuka halaman.
Metrik ini ditampilkan di bagian footer halaman sebagai bukti analisis performa program yang nyata.

---

## 6. Analisis Skalabilitas Perangkat Lunak (Software Scalability Analysis)

Untuk mempresentasikan tingkat skalabilitas aplikasi PMB di masa depan (ketika diakses oleh puluhan ribu pendaftar sekaligus), berikut adalah strategi skalabilitas yang diusulkan:

### 6.1 Optimasi Database (Database Level Scaling)
1. **Indexing Kolom**:
   - Kolom yang sering dijadikan parameter pencarian atau filter seperti `nomor_pendaftaran` dan `status_seleksi` harus diberi indeks SQL (`INDEX`) agar pencarian data tidak memindai seluruh baris tabel (*Full Table Scan*).
   - SQL: `CREATE INDEX idx_status ON pendaftar(status_seleksi);`
2. **Replikasi Database (Master-Slave Replication)**:
   - Memisahkan server database menjadi satu server **Master** (untuk menulis data pendaftaran/insert baru) dan beberapa server **Slave** (untuk membaca status pendaftaran / cetak kartu). Ini mengurangi beban I/O secara dramatis.

### 6.2 Caching Strategy (Application Level Caching)
- **Redis / Memcached**: Untuk halaman-halaman yang datanya statis atau jarang berubah (seperti daftar kuota program studi, status kelulusan yang sudah final, dan jadwal timeline), data disimpan di memori RAM (Redis) dengan masa kedaluwarsa (*Time to Live / TTL*) tertentu. Query database SQL tidak perlu dijalankan ulang pada setiap kunjungan.

### 6.3 Penskalaan Infrastruktur (Infrastructure Scaling)
1. **Horizontal Scaling**: Menggunakan *Load Balancer* (misalnya Nginx atau AWS ELB) untuk mendistribusikan trafik pengguna secara merata ke beberapa server web PHP (Web App Instances) yang berjalan paralel.
2. **Vertical Scaling (Upgrading)**: Meningkatkan kapasitas server (CPU, RAM, SSD) secara fisik jika lonjakan pendaftar terjadi pada waktu-waktu tertentu (seperti hari terakhir pendaftaran).

---

## 7. Pedoman Tinjauan Kode (Code Review Guidelines)

Kode ini dirancang agar lulus tinjauan kualitas kode S1 Semester 8 dengan standar berikut:
1. **Prepared Statements**: Selalu gunakan query SQL berparameter:
   - *Salah (Rentan SQL Injection)*: `$conn->query("SELECT * FROM pendaftar WHERE nomor_pendaftaran = '$input'")`
   - *Benar*: `$stmt = $conn->prepare("SELECT * FROM pendaftar WHERE nomor_pendaftaran = ?"); $stmt->execute([$input]);`
2. **Pemisahan Logika & Tampilan**: Semua JavaScript diletakkan di `public/app.js` dan CSS di `public/style.css`. `index.php` murni bertugas menyajikan data JSON (API) dan memuat template HTML.
3. **Validasi Dua Sisi (Double-sided Validation)**: Data divalidasi di sisi frontend (HTML5 attributes & JavaScript regex) agar responsif di mata pengguna, dan divalidasi ulang di backend PHP untuk keamanan mutlak data database.
