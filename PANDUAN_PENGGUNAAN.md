# PANDUAN PENGEPAKAN DAN PENGGUNAAN APLIKASI PMB
## SISTEM INFORMASI PENERIMAAN MAHASISWA BARU (PMB)

Panduan ini disusun secara sistematis agar rekan Anda yang awam dengan pemrograman dapat menjalankan dan mendemonstrasikan aplikasi ini dengan mudah dan tanpa kendala.

---

## 1. Persiapan Awal (Kebutuhan Sistem)
Pastikan komputer rekan Anda sudah terpasang software gratis berikut:
- **XAMPP Control Panel** (sudah termasuk Apache server, MySQL server, dan PHP 8.x).

---

## 2. Langkah-Langkah Menjalankan Aplikasi (Setup)

Silakan kirimkan seluruh isi folder **`Aplikasi Sederhana Hana`** ini dalam bentuk `.zip` atau `.rar` ke rekan Anda. Rekan Anda cukup mengikuti langkah-langkah berikut:

### Langkah 1: Ekstrak Folder
Ekstrak file ZIP proyek ke direktori komputer, misalnya di Drive `C:\Aplikasi_PMB` atau `D:\Aplikasi_PMB`.

### Langkah 2: Aktifkan XAMPP
1. Buka aplikasi **XAMPP Control Panel**.
2. Klik tombol **Start** pada modul **Apache** dan **MySQL** (pastikan keduanya berwarna hijau).

### Langkah 3: Membuat & Import Database di phpMyAdmin
1. Buka web browser (Google Chrome / Edge) dan buka alamat: [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2. Di bilah menu sebelah kiri, klik **New** (Baru).
3. Ketik nama database: **`db_pmb`** lalu klik tombol **Create** (Buat).
4. Klik database `db_pmb` yang baru saja dibuat tersebut.
5. Klik tab **Import** di bagian menu atas phpMyAdmin.
6. Klik tombol **Choose File** (Pilih File) dan pilih file bernama **`pmb.sql`** yang ada di dalam folder proyek ini.
7. Gulir ke bawah halaman dan klik tombol **Import** (atau **Go**). Database selesai di-import.

### Langkah 4: Menjalankan Web Aplikasi
1. Buka **Command Prompt (CMD)** atau **PowerShell** di komputer Anda.
2. Arahkan direktori aktif ke folder proyek Anda (atau tahan tombol `Shift` + klik kanan di dalam folder proyek, lalu pilih *Open PowerShell/CMD here*).
3. Jalankan server lokal PHP dengan mengetik perintah berikut:
   ```bash
   php -S localhost:8000
   ```
4. Buka browser Anda dan kunjungi alamat: **[http://localhost:8000](http://localhost:8000)**.
5. Aplikasi siap dimainkan! 🎉

---

## 3. Skenario Demo Fitur Aplikasi (Alur Pengujian)

Untuk kebutuhan presentasi analisis program, ikuti skenario demo interaktif berikut:

### Skenario A: Registrasi Calon Mahasiswa Baru (Frontend)
1. Di halaman utama web, klik tombol **Daftar Sekarang**.
2. Anda akan diarahkan ke **Formulir Multi-Step** (5 Langkah):
   - **Langkah 1: Biodata Diri** (Isi nama, NIK 16 digit, jenis kelamin, alamat email, no hp).
   - **Langkah 2: Akademik** (Isi asal sekolah, jurusan sekolah asal, tahun lulus, dan rata-rata rapor).
   - **Langkah 3: Pilihan Prodi** (Pilih Program Studi 1 dan Program Studi 2 yang berbeda).
   - **Langkah 4: Unggah Berkas** (Pilih file foto dan PDF rapor - ini adalah simulasi upload).
   - **Langkah 5: Konfirmasi** (Periksa ringkasan seluruh data yang telah diisi, centang persetujuan, dan klik **Kirim Pendaftaran**).
3. Setelah sukses, simpan **Nomor Pendaftaran** yang muncul (misalnya: `PMB-2026-0008`) untuk melacak status kelulusan.

### Skenario B: Verifikasi Kelulusan & Dashboard Statistik (Admin Panel)
1. Klik menu **Panel Admin** di bagian navigasi atas.
2. Masukkan akun administrator default:
   - **Username**: `admin`
   - **Password**: `admin123`
3. Setelah masuk, admin akan melihat halaman **Dashboard Utama**:
   - **Statistik Ringkasan**: Jumlah total pendaftar, status kelulusan, dan grafik dynamic **SVG** (grafik batang program studi dan donut chart status kelulusan) yang terupdate secara real-time.
4. Klik tab menu **Data Pendaftar** di sidebar kiri:
   - Cari data mahasiswa yang Anda daftarkan di Skenario A menggunakan kolom pencarian, atau filter berdasarkan status / program studi.
   - Klik tombol **Periksa & Verif** pada baris data mahasiswa tersebut.
5. Di jendela modal yang terbuka:
   - Ubah status pendaftaran dari `PENDING` menjadi `DITERIMA` (Lulus) atau `DITOLAK` (Tidak Lulus).
   - Tulis catatan tambahan, lalu klik **Simpan Keputusan**.

### Skenario C: Cek Status Kelulusan & Cetak Kartu (Kembali ke Mahasiswa)
1. Klik menu **Cek Kelulusan** di navigasi atas.
2. Masukkan **Nomor Pendaftaran** yang didapat di Skenario A dan **Tanggal Lahir** Anda. Klik **Cek Status Pendaftaran**.
3. Status terbaru yang telah diverifikasi oleh admin di Skenario B akan muncul lengkap dengan warna penanda.
4. Klik tombol **Cetak Kartu Bukti Pendaftaran** di bawah detail pengumuman untuk menampilkan layout cetak kartu yang premium (dilengkapi QR Code dinamis). Tekan `Ctrl + P` untuk mencetak atau menyimpan sebagai PDF.

### Skenario D: Reset Data Simulasi (Opsional)
1. Jika ingin mereset database kembali ke awal, masuk ke **Panel Admin** -> Pilih menu **Pengaturan Demo** -> Klik **Reset Database**. Seluruh data pendaftaran baru akan terhapus dan 7 data simulasi bawaan akan terisi kembali.

---

## 4. Panduan Pengujian Kode Program (Unit Testing & QA) untuk Ujian BNSP

Salah satu unit kompetensi utama dalam sertifikasi **BNSP Analis Program** adalah **"Melakukan Pengujian Unit Program"**. Asesor akan meminta bukti skenario uji, metode pengujian, dan eksekusi tes.

Rekan Anda dapat mempresentasikan pengujian aplikasi ini dengan panduan berikut:

### 4.1 Metode & Lingkungan Pengujian
- **Jenis Pengujian**: *Automated Unit Testing* (White-box / pemeriksaan logika kode) dan *Manual Black-box Testing* (pencobaan UI secara langsung).
- **Pendekatan Pengujian Aman**: Menggunakan metode **Database Transaction Isolation (Rollback)**. Data tes ditulis ke database MySQL asli untuk menguji integritas constraint SQL, lalu dibatalkan (*rollback*) secara otomatis sehingga database tetap bersih dari data sampah tes setelah pengujian selesai.

### 4.2 Daftar Kasus Uji (Test Cases) & Kriteria Kelulusan
Uji otomatis pada file **`tests/TestRunner.php`** menguji 5 kasus kritis berikut:

| ID Uji | Nama Uji (Test Case) | Metode | Kriteria Kelulusan (Expected Result) |
| :--- | :--- | :--- | :--- |
| **TC-01** | Koneksi Database MySQL (PDO) | Query API | Objek PDO berhasil terhubung ke host MySQL XAMPP tanpa error. |
| **TC-02** | Query `INSERT` SQL (Pendaftaran) | Exec Query | Data calon mahasiswa baru berhasil tersimpan ke dalam baris tabel `pendaftar`. |
| **TC-03** | Query `SELECT` dengan parameter `WHERE` | Fetch Row | Data pendaftar dapat ditarik kembali secara akurat menggunakan Nomor Pendaftaran & Tanggal Lahir. |
| **TC-04** | Query `UPDATE` SQL (Verifikasi Admin) | Exec Query | Kolom `status_seleksi` dan `catatan_admin` berhasil diperbarui dan tersimpan. |
| **TC-05** | Integritas Constraint `UNIQUE` | Exception Check | Sistem menolak (mengeluarkan SQL Exception) jika ada baris baru dengan Nomor Pendaftaran yang sudah terdaftar. |

### 4.3 Cara Mendemonstrasikan Pengujian di Depan Asesor BNSP
1. Buka Command Prompt / Terminal di folder proyek.
2. Ketik dan jalankan perintah:
   ```bash
   php tests/TestRunner.php
   ```
3. Tunjukkan output terminal yang berwarna hijau ke Asesor sebagai bukti kelulusan pengujian:
   - Asesor akan melihat kelima Test Case di atas berstatus **`[BERHASIL]`** atau **`✔ [PASS]`**.
4. **Poin Penjelasan Penting (Gunakan kalimat ini saat diwawancarai Asesor):**
   > *"Saya merancang pengujian unit ini secara terisolasi menggunakan transaksi PDO. Kami memulai dengan `beginTransaction()`, melakukan operasi INSERT, SELECT, dan UPDATE untuk memvalidasi logika query database, lalu diakhiri dengan `rollBack()`. Hal ini menjamin integritas kode teruji tanpa mencemari basis data produksi."*

---

## 5. Fitur Profiling Kinerja (Untuk Nilai Plus Presentasi)
Perhatikan bagian paling bawah (footer) dari halaman web. Terdapat informasi:
- **Waktu Render (Execution Time)**: Mengukur seberapa cepat kode PHP memproses logika server (dalam satuan milidetik / ms).
- **Beban RAM (Memory Usage)**: Mengukur besaran pemakaian memori server saat menjalankan script.
*Tunjukkan ini saat presentasi sebagai bukti analisis optimasi performa program!*
