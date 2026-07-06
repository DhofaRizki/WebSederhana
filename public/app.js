/**
 * app.js
 * Logika Frontend Sistem Informasi Penerimaan Mahasiswa Baru (PMB)
 * SPA router, Multi-step Form, AJAX Handler, SVG Chart, Cek Kelulusan & Dashboard Admin
 */

document.addEventListener('DOMContentLoaded', () => {
    // STATE APLIKASI
    const state = {
        currentStep: 1,
        adminToken: sessionStorage.getItem('admin_logged') === 'true',
        adminPendaftar: [],
        chartData: { prodi: {}, status: {} }
    };

    // DOM ELEMENTS - Navigasi & Halaman
    const sections = {
        home: document.getElementById('section-home'),
        register: document.getElementById('section-register'),
        status: document.getElementById('section-status'),
        login: document.getElementById('section-admin-login'),
        admin: document.getElementById('section-admin-dashboard')
    };
    const navLinks = document.querySelectorAll('.nav-link');
    const themeToggleBtn = document.getElementById('theme-toggle-btn');
    const themeIcon = themeToggleBtn.querySelector('.theme-icon');

    // DOM ELEMENTS - Multi-Step Form
    const formSteps = document.querySelectorAll('.form-step');
    const stepIndicators = document.querySelectorAll('.step-indicator-item');
    const nextBtns = document.querySelectorAll('.btn-next');
    const prevBtns = document.querySelectorAll('.btn-prev');
    const regForm = document.getElementById('pmb-registration-form');
    const successBox = document.getElementById('success-pendaftaran');
    const registeredNumberEl = document.getElementById('registered-number');

    // DOM ELEMENTS - Cek Status
    const checkForm = document.getElementById('check-status-form');
    const resultCard = document.getElementById('status-result-card');
    const printCardBtn = document.getElementById('btn-cetak-kartu');

    // DOM ELEMENTS - Admin Dashboard
    const adminLoginForm = document.getElementById('admin-login-form');
    const adminLogoutBtn = document.getElementById('btn-admin-logout');
    const adminMenuSubsections = document.querySelectorAll('.admin-subsection');
    const adminMenuItems = document.querySelectorAll('.admin-menu-item');
    const searchInput = document.getElementById('admin-search');
    const filterStatus = document.getElementById('admin-filter-status');
    const filterProdi = document.getElementById('admin-filter-prodi');
    const pendaftarTableBody = document.getElementById('pendaftar-table-body');
    const btnResetDemo = document.getElementById('btn-reset-demo');

    // DOM ELEMENTS - Detail Modal Admin
    const modal = document.getElementById('verif-modal');
    const modalClose = document.querySelector('.modal-close');
    const btnCloseModal = document.getElementById('btn-close-modal');
    const verifyForm = document.getElementById('verify-form');

    // ==========================================
    // 1. SISTEM THEME TOGGLE (DARK / LIGHT MODE)
    // ==========================================
    const initTheme = () => {
        const savedTheme = localStorage.getItem('theme') || 'light';
        document.documentElement.setAttribute('data-theme', savedTheme);
        updateThemeIcon(savedTheme);
    };

    const updateThemeIcon = (theme) => {
        if (theme === 'dark') {
            themeIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707m12.728 0l-.707-.707M6.343 6.364l-.707-.707M15 12a3 3 0 11-6 0 3 3 0 016 0z" />`;
        } else {
            themeIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />`;
        }
    };

    themeToggleBtn.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateThemeIcon(newTheme);
    });

    // ==========================================
    // 2. SPA ROUTING (PERPINDAHAN SEKSI/HALAMAN)
    // ==========================================
    const navigateTo = (targetSectionId) => {
        // Sembunyikan semua seksi
        Object.keys(sections).forEach(key => {
            if (sections[key]) sections[key].classList.remove('active');
        });

        // Set active kelas pada nav links
        navLinks.forEach(link => {
            if (link.getAttribute('data-target') === targetSectionId) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });

        // Tampilkan seksi target
        if (targetSectionId === 'admin' && !state.adminToken) {
            // Jika mau akses admin tapi belum login
            sections.login.classList.add('active');
        } else if (targetSectionId === 'admin' && state.adminToken) {
            sections.admin.classList.add('active');
            loadAdminDashboard();
        } else if (sections[targetSectionId]) {
            sections[targetSectionId].classList.add('active');
        }

        // Reset Formulir Pendaftaran jika kembali ke menu daftar
        if (targetSectionId === 'register' && successBox.style.display === 'block') {
            resetRegistrationForm();
        }

        window.scrollTo(0, 0);
    };

    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const target = link.getAttribute('data-target');
            navigateTo(target);
        });
    });

    // Handle tombol CTA di Halaman Beranda
    document.querySelectorAll('.btn-cta-daftar').forEach(btn => {
        btn.addEventListener('click', () => navigateTo('register'));
    });
    document.querySelectorAll('.btn-cta-status').forEach(btn => {
        btn.addEventListener('click', () => navigateTo('status'));
    });

    // ==========================================
    // 3. MULTI-STEP FORM REGISTRASI
    // ==========================================
    const showStep = (stepNumber) => {
        formSteps.forEach(step => step.classList.remove('active'));
        stepIndicators.forEach((indicator, idx) => {
            indicator.classList.remove('active', 'completed');
            if (idx + 1 === stepNumber) {
                indicator.classList.add('active');
            } else if (idx + 1 < stepNumber) {
                indicator.classList.add('completed');
            }
        });
        document.getElementById(`step-${stepNumber}`).classList.add('active');
        state.currentStep = stepNumber;
        window.scrollTo(0, 0);
    };

    const validateStep = (stepNumber) => {
        const currentStepEl = document.getElementById(`step-${stepNumber}`);
        const inputs = currentStepEl.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;

        inputs.forEach(input => {
            // Hapus error sebelumnya
            input.classList.remove('error');
            const errorMsg = input.parentNode.querySelector('.form-error-msg');
            if (errorMsg) errorMsg.style.display = 'none';

            if (!input.value.trim()) {
                input.classList.add('error');
                if (errorMsg) {
                    errorMsg.innerText = 'Kolom ini wajib diisi.';
                    errorMsg.style.display = 'block';
                }
                isValid = false;
            } else {
                // Validasi Spesifik
                if (input.id === 'nik' && input.value.length !== 16) {
                    input.classList.add('error');
                    if (errorMsg) {
                        errorMsg.innerText = 'NIK harus tepat 16 digit angka.';
                        errorMsg.style.display = 'block';
                    }
                    isValid = false;
                }
                if (input.id === 'email' && !validateEmail(input.value)) {
                    input.classList.add('error');
                    if (errorMsg) {
                        errorMsg.innerText = 'Format email tidak valid.';
                        errorMsg.style.display = 'block';
                    }
                    isValid = false;
                }
                if (input.id === 'no_hp' && (input.value.length < 10 || input.value.length > 15)) {
                    input.classList.add('error');
                    if (errorMsg) {
                        errorMsg.innerText = 'Nomor HP tidak valid (10-15 digit).';
                        errorMsg.style.display = 'block';
                    }
                    isValid = false;
                }
                if (input.id === 'nilai_rata_rapor') {
                    const val = parseFloat(input.value);
                    if (isNaN(val) || val < 0 || val > 100) {
                        input.classList.add('error');
                        if (errorMsg) {
                            errorMsg.innerText = 'Nilai rapor harus berada di antara 0 - 100.';
                            errorMsg.style.display = 'block';
                        }
                        isValid = false;
                    }
                }
            }
        });

        // Validasi Pilihan Prodi Unik di Step 3
        if (stepNumber === 3 && isValid) {
            const prodi1 = document.getElementById('pilihan_prodi_1').value;
            const prodi2 = document.getElementById('pilihan_prodi_2').value;
            if (prodi1 === prodi2) {
                const prodi2Input = document.getElementById('pilihan_prodi_2');
                prodi2Input.classList.add('error');
                const errorMsg = prodi2Input.parentNode.querySelector('.form-error-msg');
                if (errorMsg) {
                    errorMsg.innerText = 'Pilihan Program Studi 2 tidak boleh sama dengan Pilihan 1.';
                    errorMsg.style.display = 'block';
                }
                isValid = false;
            }
        }

        return isValid;
    };

    const validateEmail = (email) => {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    };

    // Tombol Lanjut (Next)
    nextBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (validateStep(state.currentStep)) {
                if (state.currentStep === 4) {
                    // Jika pindah ke Step 5 (Preview), render data dulu
                    renderFormPreview();
                }
                showStep(state.currentStep + 1);
            }
        });
    });

    // Tombol Kembali (Prev)
    prevBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (state.currentStep > 1) {
                showStep(state.currentStep - 1);
            }
        });
    });

    // Render Preview di Langkah Terakhir
    const renderFormPreview = () => {
        const previewGrid = document.getElementById('preview-data-grid');
        const fields = [
            { label: 'Nama Lengkap', val: document.getElementById('nama').value },
            { label: 'NIK (No. KTP)', val: document.getElementById('nik').value },
            { label: 'Tempat / Tgl Lahir', val: `${document.getElementById('tempat_lahir').value}, ${document.getElementById('tanggal_lahir').value}` },
            { label: 'Jenis Kelamin', val: document.getElementById('jenis_kelamin').value },
            { label: 'Email', val: document.getElementById('email').value },
            { label: 'Nomor HP', val: document.getElementById('no_hp').value },
            { label: 'Asal Sekolah', val: `${document.getElementById('asal_sekolah').value} (${document.getElementById('jurusan_sekolah').value})` },
            { label: 'Tahun Lulus', val: document.getElementById('tahun_lulus').value },
            { label: 'Nilai Rata-rata Rapor', val: document.getElementById('nilai_rata_rapor').value },
            { label: 'Pilihan Program Studi 1', val: document.getElementById('pilihan_prodi_1').value },
            { label: 'Pilihan Program Studi 2', val: document.getElementById('pilihan_prodi_2').value }
        ];

        let html = '';
        fields.forEach(f => {
            html += `
                <div style="border-bottom: 1px solid var(--border-color); padding: 8px 0;">
                    <div style="font-size: 0.78rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">${f.label}</div>
                    <div style="font-weight: 600; font-size: 0.95rem; margin-top: 2px;">${f.val}</div>
                </div>
            `;
        });
        previewGrid.innerHTML = html;
    };

    // Penanganan Submit Form
    regForm.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!validateStep(state.currentStep)) return;

        const submitBtn = regForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerText = 'Mengirim data...';

        const formData = new FormData(regForm);

        fetch('index.php?action=register', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerText = 'Kirim Pendaftaran';

            if (data.status === 'success') {
                // Tampilkan sukses
                regForm.style.display = 'none';
                successBox.style.display = 'block';
                registeredNumberEl.innerText = data.nomor_pendaftaran;
                // Animate confetti mock
                createConfettiEffect();
                // Update statistik beranda secara asinkron
                updateLandingPageStats();
            } else {
                alert('Pendaftaran gagal: ' + data.message);
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerText = 'Kirim Pendaftaran';
            console.error(err);
            alert('Terjadi kesalahan jaringan/server.');
        });
    });

    const resetRegistrationForm = () => {
        regForm.reset();
        regForm.style.display = 'block';
        successBox.style.display = 'none';
        showStep(1);
    };

    // Confetti effect mock
    const createConfettiEffect = () => {
        const successIcon = document.querySelector('.success-icon');
        successIcon.style.animation = 'pop 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) alternate infinite';
    };

    // ==========================================
    // 4. PORTAL CEK STATUS & CETAK KARTU
    // ==========================================
    checkForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const nomor = document.getElementById('check_nomor').value.trim();
        const tglLahir = document.getElementById('check_tanggal_lahir').value;

        const btnCari = checkForm.querySelector('button[type="submit"]');
        btnCari.disabled = true;
        btnCari.innerText = 'Mencari...';

        resultCard.style.display = 'none';

        fetch(`index.php?action=cek-status&nomor=${encodeURIComponent(nomor)}&tanggal_lahir=${encodeURIComponent(tglLahir)}`)
        .then(res => res.json())
        .then(data => {
            btnCari.disabled = false;
            btnCari.innerText = 'Cek Status Pendaftaran';

            if (data.status === 'success') {
                renderStatusResult(data.data);
            } else {
                alert(data.message || 'Nomor pendaftaran atau tanggal lahir salah/tidak ditemukan.');
            }
        })
        .catch(err => {
            btnCari.disabled = false;
            btnCari.innerText = 'Cek Status Pendaftaran';
            console.error(err);
            alert('Gagal mengambil data dari server.');
        });
    });

    const renderStatusResult = (student) => {
        // Update tags status
        const tag = document.getElementById('status-tag-result');
        const announcement = document.getElementById('status-announcement-result');
        
        tag.className = 'status-tag';
        announcement.className = 'status-announcement';

        if (student.status_seleksi === 'PENDING') {
            tag.classList.add('status-pending');
            tag.innerText = 'PENDING';
            announcement.classList.add('announcement-pending');
            announcement.innerHTML = `
                <strong>Pendaftaran Berhasil Diverifikasi Awal</strong><br>
                Berkas pendaftaran Anda saat ini sedang diperiksa dan dikaji oleh panitia seleksi PMB. 
                Pengumuman kelulusan akan dirilis secara bertahap. Silakan cek halaman ini secara berkala.
            `;
        } else if (student.status_seleksi === 'DITERIMA') {
            tag.classList.add('status-diterima');
            tag.innerText = 'LULUS SELEKSI';
            announcement.classList.add('announcement-diterima');
            announcement.innerHTML = `
                <strong>Selamat, Anda Dinyatakan LULUS! 🎉</strong><br>
                Anda diterima pada Program Studi <strong>${student.pilihan_prodi_1}</strong>.<br>
                Catatan: <em>"${student.catatan_admin || 'Silakan lakukan daftar ulang segera.'}"</em>
            `;
        } else {
            tag.classList.add('status-ditolak');
            tag.innerText = 'TIDAK LULUS';
            announcement.classList.add('announcement-ditolak');
            announcement.innerHTML = `
                <strong>Mohon Maaf, Anda Dinyatakan TIDAK LULUS</strong><br>
                Hasil evaluasi menyatakan Anda belum memenuhi kualifikasi seleksi pada periode ini.<br>
                Alasan: <em>"${student.catatan_admin || 'Persaingan kuota nilai prodi yang ketat.'}"</em>
            `;
        }

        // Rincian data pendaftar
        document.getElementById('res-nama').innerText = student.nama;
        document.getElementById('res-nomor').innerText = student.nomor_pendaftaran;
        document.getElementById('res-nik').innerText = student.nik;
        document.getElementById('res-prodi1').innerText = student.pilihan_prodi_1;
        document.getElementById('res-prodi2').innerText = student.pilihan_prodi_2;
        document.getElementById('res-sekolah').innerText = student.asal_sekolah;
        document.getElementById('res-nilai').innerText = student.nilai_rata_rapor;

        // Render printable card info
        document.getElementById('card-val-nomor').innerText = student.nomor_pendaftaran;
        document.getElementById('card-val-nama').innerText = student.nama;
        document.getElementById('card-val-nik').innerText = student.nik;
        document.getElementById('card-val-prodi1').innerText = student.pilihan_prodi_1;
        document.getElementById('card-val-prodi2').innerText = student.pilihan_prodi_2;
        document.getElementById('card-val-sekolah').innerText = student.asal_sekolah;

        // Generate Custom QR Code SVG dynamically based on registration number
        generateQRCodeSVG(student.nomor_pendaftaran);

        resultCard.style.display = 'block';
        resultCard.scrollIntoView({ behavior: 'smooth' });
    };

    // Fungsi generate QR code sederhana dengan menggambar struktur grid SVG acak yang unik per nomor pendaftaran
    const generateQRCodeSVG = (text) => {
        const qrSvg = document.getElementById('qr-svg');
        let hash = 0;
        for (let i = 0; i < text.length; i++) {
            hash = text.charCodeAt(i) + ((hash << 5) - hash);
        }
        
        let pathD = '';
        const size = 10; // 10x10 grid
        const blockSize = 10;
        
        // Buat pattern modular dinamis berdasarkan hash nomor pendaftaran
        for (let r = 0; r < size; r++) {
            for (let c = 0; c < size; c++) {
                // Tentukan block terisi atau kosong secara deterministik
                const bit = (hash >> (r * size + c)) & 1;
                // Sudut-sudut QR Code (finder patterns) harus selalu terisi agar mirip QR Code asli
                const isFinderPattern = (r < 3 && c < 3) || (r < 3 && c >= size - 3) || (r >= size - 3 && c < 3);
                
                if (bit === 1 || isFinderPattern) {
                    const x = c * blockSize;
                    const y = r * blockSize;
                    pathD += `M ${x} ${y} h ${blockSize} v ${blockSize} h -${blockSize} Z `;
                }
            }
        }
        
        qrSvg.innerHTML = `<path d="${pathD}" fill="#0f172a"/>`;
    };

    printCardBtn.addEventListener('click', () => {
        window.print();
    });

    // ==========================================
    // 5. AUTENTIKASI ADMIN
    // ==========================================
    adminLoginForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const username = document.getElementById('admin_user').value;
        const password = document.getElementById('admin_pass').value;
        const btnLogin = adminLoginForm.querySelector('button[type="submit"]');

        btnLogin.disabled = true;
        btnLogin.innerText = 'Mengautentikasi...';

        const formData = new FormData();
        formData.append('username', username);
        formData.append('password', password);

        fetch('index.php?action=admin-login', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnLogin.disabled = false;
            btnLogin.innerText = 'Login Administrator';

            if (data.status === 'success') {
                state.adminToken = true;
                sessionStorage.setItem('admin_logged', 'true');
                adminLoginForm.reset();
                navigateTo('admin');
            } else {
                alert(data.message || 'Username atau Password salah!');
            }
        })
        .catch(err => {
            btnLogin.disabled = false;
            btnLogin.innerText = 'Login Administrator';
            console.error(err);
            alert('Kesalahan sistem login database.');
        });
    });

    adminLogoutBtn.addEventListener('click', () => {
        fetch('index.php?action=admin-logout')
        .then(() => {
            sessionStorage.removeItem('admin_logged');
            state.adminToken = false;
            navigateTo('home');
        })
        .catch(err => {
            console.error('Logout error:', err);
            sessionStorage.removeItem('admin_logged');
            state.adminToken = false;
            navigateTo('home');
        });
    });

    // ==========================================
    // 6. DASHBOARD ADMIN & GRAFIK STATISTIK
    // ==========================================
    // Sub-navigasi di dalam dashboard admin
    adminMenuItems.forEach(item => {
        item.addEventListener('click', () => {
            adminMenuItems.forEach(mi => mi.classList.remove('active'));
            item.classList.add('active');

            const targetSubsectionId = item.getAttribute('data-sub');
            adminMenuSubsections.forEach(sec => {
                sec.classList.remove('active');
                if (sec.id === targetSubsectionId) {
                    sec.classList.add('active');
                }
            });
        });
    });

    const loadAdminDashboard = () => {
        fetch('index.php?action=admin-data')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                state.adminPendaftar = data.data.pendaftar;
                state.chartData = {
                    prodi: data.data.stats_prodi,
                    status: data.data.stats_status
                };
                
                renderAdminStatsSummary(data.data.stats_summary);
                renderSVGCharts();
                renderAdminTable();
            } else {
                // Token kedaluwarsa atau error
                sessionStorage.removeItem('admin_logged');
                state.adminToken = false;
                navigateTo('login');
            }
        })
        .catch(err => console.error('Gagal mengambil data dashboard:', err));
    };

    const renderAdminStatsSummary = (summary) => {
        document.getElementById('admin-stat-total').innerText = summary.total || 0;
        document.getElementById('admin-stat-pending').innerText = summary.pending || 0;
        document.getElementById('admin-stat-diterima').innerText = summary.diterima || 0;
        document.getElementById('admin-stat-ditolak').innerText = summary.ditolak || 0;
    };

    // Render grafik batang & lingkaran murni SVG dan CSS
    const renderSVGCharts = () => {
        // 1. Render Bar Chart Program Studi
        const barChartContainer = document.getElementById('svg-bar-chart');
        const prodiData = state.chartData.prodi;
        
        let barHtml = '';
        const maxVal = Math.max(...Object.values(prodiData), 1); // Hindari pembagian dengan nol

        const prodiShortNames = {
            'Teknik Informatika': 'Informatika',
            'Sistem Informasi': 'Sist. Informasi',
            'Teknik Komputer': 'Tek. Komputer',
            'Manajemen Sistem Informasi': 'Manaj. SI',
            'Akuntansi': 'Akuntansi'
        };

        Object.keys(prodiShortNames).forEach(prodiName => {
            const count = prodiData[prodiName] || 0;
            const percentage = (count / maxVal) * 80; // skala maks 80% tinggi container
            const label = prodiShortNames[prodiName];

            barHtml += `
                <div class="bar-item">
                    <div class="bar-tooltip">${prodiName}: ${count} Mhs</div>
                    <div class="bar-column" style="height: ${Math.max(percentage, 5)}%"></div>
                    <div class="bar-label" title="${prodiName}">${label}</div>
                </div>
            `;
        });
        barChartContainer.innerHTML = barHtml;

        // 2. Render Donut Chart Status Seleksi (Menggunakan SVG stroke-dasharray)
        const donutSvg = document.getElementById('svg-donut-chart');
        const statusData = state.chartData.status;
        const total = Object.values(statusData).reduce((a, b) => a + b, 0) || 1;

        const diterimaCount = statusData['DITERIMA'] || 0;
        const ditolakCount = statusData['DITOLAK'] || 0;
        const pendingCount = statusData['PENDING'] || 0;

        const r = 50;
        const circumference = 2 * Math.PI * r; // 314.159

        const dashDiterima = (diterimaCount / total) * circumference;
        const dashDitolak = (ditolakCount / total) * circumference;
        const dashPending = (pendingCount / total) * circumference;

        const offsetDiterima = 0;
        const offsetDitolak = dashDiterima;
        const offsetPending = dashDiterima + dashDitolak;

        donutSvg.innerHTML = `
            <svg width="220" height="220" viewBox="0 0 140 140">
                <circle cx="70" cy="70" r="${r}" fill="transparent" stroke="var(--bg-accent)" stroke-width="12" />
                
                <!-- Segmen DITERIMA (Hijau) -->
                ${diterimaCount > 0 ? `<circle cx="70" cy="70" r="${r}" fill="transparent" stroke="var(--color-success)" stroke-width="16" 
                    stroke-dasharray="${dashDiterima} ${circumference}" 
                    stroke-dashoffset="${-offsetDiterima}" 
                    transform="rotate(-90 70 70)" />` : ''}
                
                <!-- Segmen DITOLAK (Merah) -->
                ${ditolakCount > 0 ? `<circle cx="70" cy="70" r="${r}" fill="transparent" stroke="var(--color-danger)" stroke-width="16" 
                    stroke-dasharray="${dashDitolak} ${circumference}" 
                    stroke-dashoffset="${-offsetDitolak}" 
                    transform="rotate(-90 70 70)" />` : ''}
                
                <!-- Segmen PENDING (Kuning) -->
                ${pendingCount > 0 ? `<circle cx="70" cy="70" r="${r}" fill="transparent" stroke="var(--color-warning)" stroke-width="16" 
                    stroke-dasharray="${dashPending} ${circumference}" 
                    stroke-dashoffset="${-offsetPending}" 
                    transform="rotate(-90 70 70)" />` : ''}

                <!-- Inner Text -->
                <text x="70" y="68" text-anchor="middle" font-family="var(--font-title)" font-weight="800" font-size="16" fill="var(--text-primary)">${Object.values(statusData).reduce((a, b) => a + b, 0)}</text>
                <text x="70" y="85" text-anchor="middle" font-size="8" font-weight="600" fill="var(--text-muted)">Pendaftar</text>
            </svg>
            <div style="display: flex; flex-direction: column; gap: 6px; font-size: 0.8rem; margin-top: 10px; width: 100%; max-width: 180px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="display: flex; align-items: center; gap: 6px;"><span style="width: 10px; height: 10px; border-radius: 2px; background-color: var(--color-success);"></span>Diterima</span>
                    <strong>${diterimaCount}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="display: flex; align-items: center; gap: 6px;"><span style="width: 10px; height: 10px; border-radius: 2px; background-color: var(--color-danger);"></span>Ditolak</span>
                    <strong>${ditolakCount}</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="display: flex; align-items: center; gap: 6px;"><span style="width: 10px; height: 10px; border-radius: 2px; background-color: var(--color-warning);"></span>Pending</span>
                    <strong>${pendingCount}</strong>
                </div>
            </div>
        `;
    };

    // Render Tabel Data Pendaftar
    const renderAdminTable = () => {
        const query = searchInput.value.toLowerCase();
        const statFilter = filterStatus.value;
        const prodFilter = filterProdi.value;

        // Lakukan filtering secara lokal demi responsivitas maksimal
        const filtered = state.adminPendaftar.filter(s => {
            const matchesQuery = s.nama.toLowerCase().includes(query) || 
                                 s.nomor_pendaftaran.toLowerCase().includes(query) ||
                                 s.asal_sekolah.toLowerCase().includes(query);
            const matchesStatus = statFilter === '' || s.status_seleksi === statFilter;
            const matchesProdi = prodFilter === '' || s.pilihan_prodi_1 === prodFilter || s.pilihan_prodi_2 === prodFilter;
            return matchesQuery && matchesStatus && matchesProdi;
        });

        if (filtered.length === 0) {
            pendaftarTableBody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 30px;">
                        Data pendaftar tidak ditemukan.
                    </td>
                </tr>
            `;
            return;
        }

        let tableHtml = '';
        filtered.forEach(student => {
            let badgeClass = 'status-pending';
            let label = 'PENDING';
            if (student.status_seleksi === 'DITERIMA') {
                badgeClass = 'status-diterima';
                label = 'DITERIMA';
            } else if (student.status_seleksi === 'DITOLAK') {
                badgeClass = 'status-ditolak';
                label = 'DITOLAK';
            }

            tableHtml += `
                <tr>
                    <td style="font-weight: 700; color: var(--color-primary);">${student.nomor_pendaftaran}</td>
                    <td style="font-weight: 600;">${student.nama}</td>
                    <td>${student.asal_sekolah}</td>
                    <td>${student.nilai_rata_rapor}</td>
                    <td>${student.pilihan_prodi_1}</td>
                    <td><span class="status-tag ${badgeClass}">${label}</span></td>
                    <td>
                        <button class="btn btn-secondary btn-sm btn-verif-detail" data-id="${student.id}" style="padding: 6px 12px; font-size: 0.8rem; border-radius: var(--border-radius-sm);">
                            Periksa & Verif
                        </button>
                    </td>
                </tr>
            `;
        });
        pendaftarTableBody.innerHTML = tableHtml;

        // Tambah event listener ke tombol Periksa & Verif
        document.querySelectorAll('.btn-verif-detail').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                const student = state.adminPendaftar.find(s => s.id == id);
                if (student) openVerificationModal(student);
            });
        });
    };

    // Filter Listeners
    searchInput.addEventListener('input', renderAdminTable);
    filterStatus.addEventListener('change', renderAdminTable);
    filterProdi.addEventListener('change', renderAdminTable);

    // Reset Demo Database
    btnResetDemo.addEventListener('click', () => {
        if (confirm('Apakah Anda yakin ingin mengatur ulang database ke data simulasi awal? Semua data baru yang Anda tambahkan akan terhapus.')) {
            btnResetDemo.disabled = true;
            btnResetDemo.innerText = 'Mereset Database...';

            fetch('index.php?action=admin-reset', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                btnResetDemo.disabled = false;
                btnResetDemo.innerText = 'Reset Database Demo';

                if (data.status === 'success') {
                    alert('Database sukses di-reset ke data simulasi!');
                    loadAdminDashboard();
                    updateLandingPageStats();
                } else {
                    alert('Gagal me-reset database: ' + data.message);
                }
            })
            .catch(err => {
                btnResetDemo.disabled = false;
                btnResetDemo.innerText = 'Reset Database Demo';
                console.error(err);
                alert('Kesalahan koneksi saat me-reset database.');
            });
        }
    });

    // ==========================================
    // 7. VERIFICATION MODAL ADMIN HANDLER
    // ==========================================
    const openVerificationModal = (student) => {
        // Set info siswa di modal
        document.getElementById('modal-id-pendaftar').value = student.id;
        document.getElementById('modal-nama').innerText = student.nama;
        document.getElementById('modal-nomor').innerText = student.nomor_pendaftaran;
        document.getElementById('modal-nik').innerText = student.nik;
        document.getElementById('modal-sekolah').innerText = `${student.asal_sekolah} (${student.jurusan_sekolah})`;
        document.getElementById('modal-tahun').innerText = student.tahun_lulus;
        document.getElementById('modal-nilai').innerText = student.nilai_rata_rapor;
        document.getElementById('modal-prodi1').innerText = student.pilihan_prodi_1;
        document.getElementById('modal-prodi2').innerText = student.pilihan_prodi_2;

        // Set form value default
        document.getElementById('modal-status-select').value = student.status_seleksi;
        document.getElementById('modal-catatan').value = student.catatan_admin || '';

        // Tampilkan modal
        modal.classList.add('active');
        document.body.style.overflow = 'hidden'; // Kunci scroll halaman belakang
    };

    const closeModal = () => {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
        verifyForm.reset();
    };

    modalClose.addEventListener('click', closeModal);
    btnCloseModal.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    verifyForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const id = document.getElementById('modal-id-pendaftar').value;
        const status = document.getElementById('modal-status-select').value;
        const catatan = document.getElementById('modal-catatan').value.trim();
        const btnSave = verifyForm.querySelector('button[type="submit"]');

        btnSave.disabled = true;
        btnSave.innerText = 'Menyimpan...';

        const formData = new FormData();
        formData.append('id', id);
        formData.append('status_seleksi', status);
        formData.append('catatan_admin', catatan);

        fetch('index.php?action=admin-verify', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btnSave.disabled = false;
            btnSave.innerText = 'Simpan Keputusan';

            if (data.status === 'success') {
                closeModal();
                loadAdminDashboard(); // Refresh data tabel & chart
            } else {
                alert('Gagal memverifikasi pendaftar: ' + data.message);
            }
        })
        .catch(err => {
            btnSave.disabled = false;
            btnSave.innerText = 'Simpan Keputusan';
            console.error(err);
            alert('Kesalahan koneksi saat menyimpan keputusan.');
        });
    });

    // ==========================================
    // 8. UPDATE STATISTIK DI LANDING PAGE (BERANDA)
    // ==========================================
    const updateLandingPageStats = () => {
        fetch('index.php?action=get-stats')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Update badge pendaftar aktif di landing page hero
                const totalActiveBadge = document.getElementById('stats-active-badge');
                if (totalActiveBadge) {
                    totalActiveBadge.innerText = data.data.total;
                }
                
                // Update counter statistik
                const totalMhsEl = document.getElementById('stats-val-total');
                if (totalMhsEl) totalMhsEl.innerText = data.data.total;

                const acceptedMhsEl = document.getElementById('stats-val-diterima');
                if (acceptedMhsEl) acceptedMhsEl.innerText = data.data.diterima;

                const pendingMhsEl = document.getElementById('stats-val-pending');
                if (pendingMhsEl) pendingMhsEl.innerText = data.data.pending;
            }
        })
        .catch(err => console.error('Gagal memuat statistik landing page:', err));
    };

    // ==========================================
    // INISIALISASI AWAL
    // ==========================================
    initTheme();
    updateLandingPageStats();
    
    // Tampilkan halaman pertama (beranda) secara default
    navigateTo('home');
});
