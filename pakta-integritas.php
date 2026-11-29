<?php
require_once __DIR__ . '/config/functions.php';

$pageTitle = 'Formulir Pakta Integritas Ujian';
$kopPath = get_setting('kop_image_path', 'assets/img/kop-header.png');
$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$logoPath = get_setting('logo_path', 'storage/uploads/logo/logo_default.png');
$kotaDokumen = get_setting('kota_dokumen', 'Klungkung');
$tahunAjaran = get_setting('tahun_ajaran', '2026/2027');
$semester = get_setting('semester', 'Ganjil');
$defaultPeran = isset($_GET['peran']) && in_array($_GET['peran'], ['pengawas', 'panitia']) ? $_GET['peran'] : 'pengawas';

// Load active teachers for autocomplete
$daftarGuru = dbFetchAll("SELECT id, nama, nip, jabatan FROM guru WHERE aktif = 1 ORDER BY nama ASC");

// Load archived pakta for public popup
$arsipPakta = dbFetchAll("SELECT id, peran, nama, nip, jabatan, tempat_dokumen, tanggal_surat, file_pdf, tanda_tangan, created_at FROM pakta_integritas ORDER BY id DESC");

// Load templates for Pengawas and Panitia
$tplPengawas = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = 'pengawas'");
$tplPanitia = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = 'panitia'");

// Standard fallbacks if DB empty
if (!$tplPengawas) {
    $tplPengawas = [
        'judul_dokumen' => 'PAKTA INTEGRITAS PENGAWAS RUANG',
        'subjudul_dokumen' => "KEGIATAN SUMATIF AKHIR SEMESTER (SAS) {$semester} TAHUN AJARAN {$tahunAjaran}",
        'kalimat_pembuka' => "Dalam rangka pelaksanaan kegiatan Sumatif Akhir Semester (SAS) {$semester} Tahun Ajaran {$tahunAjaran}, dengan ini menyatakan secara sadar dan sungguh-sungguh bahwa saya berkomitmen untuk:",
        'butir_ikrar' => "1. Melaksanakan tugas pengawasan dengan penuh tanggung jawab, disiplin, jujur, dan adil sesuai dengan Prosedur Operasi Standar (POS) Penyelenggaraan SAS yang berlaku.\n2. Menjaga kerahasiaan dokumen SAS, termasuk naskah soal, lembar jawaban, dan kunci jawaban, serta tidak membocorkan atau menyebarluaskannya dalam bentuk apapun.\n3. Tidak membantu atau memfasilitasi peserta didik dalam melakukan kecurangan (seperti memberikan petunjuk jawaban, memberi kesempatan menyontek, atau mengizinkan kerja sama).\n4. Menegakkan tata tertib ujian secara konsisten dan tidak diskriminatif kepada seluruh peserta ujian di ruang yang saya awasi.\n5. Memastikan seluruh peserta didik yang berada di ruang pengawasan saya telah menandatangani daftar hadir dan mengikuti ujian dengan tertib.\n6. Melaporkan setiap dugaan atau temuan pelanggaran dan kecurangan yang terjadi selama pelaksanaan ujian kepada Ketua Panitia/Kepala Sekolah.\n7. Menjaga integritas dan kredibilitas hasil Sumatif Akhir Tahun demi peningkatan mutu pendidikan.",
        'kalimat_penutup' => "Apabila saya melanggar hal-hal yang telah saya nyatakan dalam Pakta Integritas ini, saya bersedia dikenakan sanksi moral, sanksi administratif, hingga sanksi hukum sesuai dengan peraturan dan ketentuan perundang-undangan yang berlaku.",
        'tempat_dokumen' => $kotaDokumen,
        'tanggal_dokumen' => '{tanggal}',
        'label_pembuat' => 'Yang membuat pernyataan,'
    ];
}

if (!$tplPanitia) {
    $tplPanitia = [
        'judul_dokumen' => 'PAKTA INTEGRITAS PANITIA PELAKSANA',
        'subjudul_dokumen' => "KEGIATAN SUMATIF AKHIR SEMESTER (SAS) {$semester} TAHUN AJARAN {$tahunAjaran}",
        'kalimat_pembuka' => "Dengan ini menyatakan telah menyadari, memahami, dan berjanji untuk memegang teguh serta melaksanakan Pakta Integritas Panitia Sumatif Akhir Semester (SAS) {$semester} sebagai berikut:",
        'butir_ikrar' => "1. Akan melaksanakan seluruh tugas dan tanggung jawab kepanitiaan dengan jujur, profesional, dan berintegritas tinggi.\n2. Akan menjaga kerahasiaan dan keamanan semua dokumen yang terkait dengan pelaksanaan SAS, terutama naskah soal, kunci jawaban, dan data nilai peserta didik.\n3. Tidak akan membocorkan, menyebarluaskan, atau memfasilitasi kebocoran naskah soal/jawaban kepada siapapun, baik sebelum, selama, maupun sesudah pelaksanaan SAS.\n4. Akan melaksanakan tugas sesuai dengan pedoman dan prosedur pelaksanaan SAS yang telah ditetapkan oleh sekolah/madrasah.\n5. Akan bekerja sama dan berkoordinasi dengan seluruh anggota panitia dan pihak terkait demi kelancaran dan kesuksesan pelaksanaan SAS.",
        'kalimat_penutup' => "Pernyataan ini dibuat dengan kesadaran penuh dan tanpa paksaan dari pihak manapun, serta akan saya laksanakan dengan sebaik-baiknya.",
        'tempat_dokumen' => $kotaDokumen,
        'tanggal_dokumen' => '{tanggal}',
        'label_pembuat' => 'Yang membuat pernyataan,'
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars($namaSekolah) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="stylesheet" href="/assets/css/preview-a4.css">
    <link rel="icon" type="image/png" href="/<?= htmlspecialchars($logoPath) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg-body: #f8fafc;
        }
        body {
            background-color: var(--bg-body);
            color: #1e293b;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 0;
        }
        .public-navbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .brand-container {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: inherit;
        }
        .brand-text-title {
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: -0.2px;
            color: #0f172a;
            line-height: 1.2;
        }
        .brand-text-sub {
            font-size: 0.75rem;
            color: #64748b;
        }
        .nav-menu-list {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .nav-menu-item a {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.85rem;
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 600;
            color: #475569;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .nav-menu-item a:hover {
            color: var(--primary);
            background: #f1f5f9;
        }
        .nav-menu-item.active a {
            color: #ffffff;
            background: var(--primary);
        }
        .layout-split {
            display: flex;
            max-width: 1440px;
            margin: 1.5rem auto;
            padding: 0 1.25rem 3rem 1.25rem;
            gap: 1.5rem;
            align-items: flex-start;
        }
        .col-form {
            flex: 1;
            min-width: 360px;
        }
        .col-preview {
            flex: 1.15;
            position: sticky;
            top: 75px;
            max-height: calc(100vh - 90px);
            overflow-y: auto;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
        }
        @media (max-width: 1024px) {
            .layout-split {
                flex-direction: column;
            }
            .col-preview {
                position: static;
                max-height: none;
                width: 100%;
            }
        }
        .role-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .role-card-label {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: #ffffff;
        }
        .role-card-label:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }
        .role-card-input {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }
        .role-card-label.selected {
            border-color: var(--primary);
            background: #eff6ff;
            box-shadow: 0 2px 8px rgba(79, 70, 229, 0.1);
        }
        .role-card-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: #0f172a;
            display: block;
        }
        .role-card-sub {
            font-size: 0.76rem;
            color: #64748b;
            display: block;
        }
        .sig-canvas-box {
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            cursor: crosshair;
            position: relative;
            touch-action: none;
        }
        .sig-canvas-box canvas {
            display: block;
            width: 100%;
            height: 140px;
            border-radius: 8px;
        }
        .sig-action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.4rem;
        }
        .preview-header-bar {
            background: #253047;
            color: #ffffff;
            padding: 0.65rem 1rem;
            border-radius: 10px 10px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .preview-body-paper-wrap {
            background: #eaedf2;
            padding: 1.5rem 0.5rem;
            overflow-x: auto;
            display: flex;
            justify-content: center;
            border-radius: 0 0 10px 10px;
        }
        .a4-simulation {
            background: #ffffff;
            width: 210mm !important;
            min-height: 297mm;
            padding: 15mm 20mm;
            box-sizing: border-box;
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.35;
            color: #000000;
            margin: 0 auto;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }
        .a4-simulation h2 {
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            margin: 10px 0 3px 0;
            text-transform: uppercase;
        }
        .a4-simulation h4 {
            font-size: 10.5pt;
            font-weight: bold;
            text-align: center;
            margin: 0 0 14px 0;
            text-transform: uppercase;
        }
        .identitas-grid-table {
            width: 100%;
            margin-bottom: 8px;
            border-collapse: collapse;
        }
        .identitas-grid-table td {
            padding: 2px 2px;
            vertical-align: top;
            font-size: 11pt;
            border: none;
        }
        .list-butir {
            margin: 6px 0 12px 0;
            padding-left: 22px;
        }
        .list-butir li {
            line-height: 1.38;
            margin-bottom: 5px;
            text-align: justify;
        }
    </style>
</head>
<body>

<!-- Public Top Navigation -->
<nav class="public-navbar">
    <a href="/" class="brand-container" style="text-decoration: none;">
        <img src="/<?= htmlspecialchars($logoPath) ?>" alt="Logo Sekolah" class="navbar-logo" style="width: 38px; height: 38px; object-fit: contain; border-radius: 6px;">
        <div>
            <div class="brand-text-title"><?= htmlspecialchars($namaSekolah) ?></div>
            <div class="brand-text-sub">Pakta Integritas Ujian Resmi</div>
        </div>
    </a>
    <ul class="nav-menu-list">
        <li class="nav-menu-item"><a href="/"><i class="bi bi-house"></i> Beranda</a></li>
        <li class="nav-menu-item"><a href="/absensi.php"><i class="bi bi-clipboard-check"></i> Daftar Hadir</a></li>
        <li class="nav-menu-item"><a href="/berita-acara.php"><i class="bi bi-file-earmark-text"></i> Berita Acara</a></li>
        <li class="nav-menu-item active"><a href="/pakta-integritas.php"><i class="bi bi-shield-check"></i> Pakta Integritas</a></li>
        <li class="nav-menu-item"><a href="/arsip.php"><i class="bi bi-archive"></i> Arsip Dokumen</a></li>
        <li class="nav-menu-item"><a href="/admin/login.php" style="background: #f1f5f9; color: #334155;"><i class="bi bi-person-lock"></i> Admin</a></li>
    </ul>
</nav>

<?= render_web_version_bar() ?>

<div class="container" style="max-width: 1440px; margin: 0 auto;">
    <!-- Mobile Tabs Switcher (Khusus Mobile agar tidak terlalu penuh) -->
    <div class="mobile-tabs" id="paktaMobileTabs" style="margin: 0.75rem 1rem 0.25rem 1rem;">
        <button type="button" class="mobile-tab-btn active" id="tabBtnForm" onclick="switchPaktaMobileTab('form')">
            <i class="bi bi-pencil-square"></i> Formulir Input
        </button>
        <button type="button" class="mobile-tab-btn" id="tabBtnPreview" onclick="switchPaktaMobileTab('preview')">
            <i class="bi bi-file-earmark-pdf"></i> Pratinjau Kertas A4
        </button>
    </div>
</div>

<div class="layout-split">
    <!-- Kolom Kiri: Formulir Pengisian -->
    <div class="col-form">
        <div style="margin-bottom: 1.25rem;">
            <h1 style="font-size: 1.45rem; font-weight: 800; color: #0f172a; margin: 0 0 4px 0;">Formulir Pakta Integritas Ujian</h1>
            <p style="font-size: 0.85rem; color: #64748b; margin: 0;">
                Surat pernyataan dan ikrar integritas resmi untuk Pengawas Ruang dan Panitia Pelaksana SAS.
            </p>
        </div>

        <form method="POST" action="/generate-pakta-integritas.php" id="formPakta">
            <?= csrf_field() ?>
            <input type="hidden" name="tanda_tangan" id="tanda_tangan_input" value="">

            <!-- 1. PILIH PERAN PENUGASAN -->
            <div class="card" style="margin-bottom: 1rem; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem; background: #ffffff;">
                <span style="font-size: 0.875rem; font-weight: 700; color: #0f172a; display: block; margin-bottom: 0.75rem;">
                    <i class="bi bi-person-badge text-primary"></i> 1. Pilih Peran Penugasan
                </span>

                <div class="role-cards-grid">
                    <label class="role-card-label <?= $defaultPeran === 'pengawas' ? 'selected' : '' ?>" id="cardRolePengawas" onclick="selectRole('pengawas')">
                        <input type="radio" name="peran" value="pengawas" class="role-card-input" id="radioPengawas" <?= $defaultPeran === 'pengawas' ? 'checked' : '' ?>>
                        <div>
                            <span class="role-card-title">Pengawas Ruang</span>
                            <span class="role-card-sub">Guru Pengawas Ujian</span>
                        </div>
                    </label>

                    <label class="role-card-label <?= $defaultPeran === 'panitia' ? 'selected' : '' ?>" id="cardRolePanitia" onclick="selectRole('panitia')">
                        <input type="radio" name="peran" value="panitia" class="role-card-input" id="radioPanitia" <?= $defaultPeran === 'panitia' ? 'checked' : '' ?>>
                        <div>
                            <span class="role-card-title">Panitia Pelaksana</span>
                            <span class="role-card-sub">Panitia Ujian SAS</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 2. IDENTITAS DIRI -->
            <div class="card" style="margin-bottom: 1rem; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem; background: #ffffff;">
                <span style="font-size: 0.875rem; font-weight: 700; color: #0f172a; display: block; margin-bottom: 0.75rem;">
                    <i class="bi bi-person-vcard text-primary"></i> 2. Identitas Diri
                </span>

                <div class="form-group" style="margin-bottom: 0.85rem;">
                    <label class="form-label" for="nama_input" style="font-size: 0.84rem; font-weight: 600;">Nama Lengkap & Gelar <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="nama" id="nama_input" class="form-control" list="daftarGuruList"
                           placeholder="Contoh: I Putu Agus Mahendra, S.Pd." required autocomplete="off">
                    <small class="text-muted" style="font-size: 0.74rem; display: block; margin-top: 3px;">
                        Ketik atau pilih dari daftar guru di database sistem.
                    </small>

                    <datalist id="daftarGuruList">
                        <?php foreach ($daftarGuru as $g): ?>
                            <option value="<?= htmlspecialchars($g['nama']) ?>" data-nip="<?= htmlspecialchars($g['nip'] ?: '-') ?>" data-jabatan="<?= htmlspecialchars($g['jabatan'] ?? '') ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-group" style="margin-bottom: 0.85rem;">
                    <label class="form-label" for="nip_input" style="font-size: 0.84rem; font-weight: 600;">NIP (Opsional)</label>
                    <input type="text" name="nip" id="nip_input" class="form-control" 
                           placeholder="Contoh: 198501012010011001">
                    <small class="text-muted" style="font-size: 0.74rem; display: block; margin-top: 3px;">
                        Otomatis terisi jika nama guru terdaftar di database.
                    </small>
                </div>

                <div class="form-group" id="groupJabatanPanitia" style="margin-bottom: 0.85rem; <?= $defaultPeran === 'panitia' ? '' : 'display: none;' ?>">
                    <label class="form-label" for="jabatan_input" style="font-size: 0.84rem; font-weight: 600;">Jabatan dalam Panitia <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="jabatan" id="jabatan_input" class="form-control" 
                           placeholder="Contoh: Ketua Panitia / Sekretaris / Anggota"
                           value="<?= $defaultPeran === 'panitia' ? '' : 'Guru Pengawas' ?>" <?= $defaultPeran === 'panitia' ? 'required' : '' ?>>
                    <small class="text-muted" style="font-size: 0.74rem; display: block; margin-top: 3px;">
                        Tuliskan posisi/jabatan Anda dalam susunan panitia SAS.
                    </small>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <div>
                        <label class="form-label" for="tempat_input" style="font-size: 0.84rem; font-weight: 600;">
                            <i class="bi bi-geo-alt"></i> Tempat / Kota Dokumen <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="text" name="tempat_dokumen" id="tempat_input" class="form-control form-control-sm" 
                               value="<?= htmlspecialchars($kotaDokumen) ?>" required>
                        <small class="text-muted" style="font-size: 0.72rem; display: block; margin-top: 2px;">
                            Nama kota yang tercetak pada titi mangsa.
                        </small>
                    </div>

                    <div>
                        <label class="form-label" for="tanggal_input" style="font-size: 0.84rem; font-weight: 600;">
                            <i class="bi bi-calendar3"></i> Tanggal Surat <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="text" name="tanggal_surat" id="tanggal_input" class="form-control form-control-sm" 
                               value="<?= date('d F Y') ?>" required>
                        <small class="text-muted" style="font-size: 0.72rem; display: block; margin-top: 2px;">
                            Tanggal penandatanganan pakta integritas.
                        </small>
                    </div>
                </div>
            </div>

            <!-- 3. TANDA TANGAN DIGITAL -->
            <div class="card" style="margin-bottom: 1.25rem; border: 1px solid #e2e8f0; border-radius: 10px; padding: 1.15rem; background: #ffffff;">
                <span style="font-size: 0.875rem; font-weight: 700; color: #0f172a; display: block; margin-bottom: 0.6rem;">
                    <i class="bi bi-pen text-primary"></i> 3. Tanda Tangan Digital
                </span>
                <label style="font-size: 0.8rem; color: #475569; display: block; margin-bottom: 0.4rem;">
                    Goreskan Tanda Tangan pada Kotak di Bawah: <span style="color: #ef4444;">*</span>
                </label>

                <div class="sig-canvas-box">
                    <canvas id="sigCanvas"></canvas>
                </div>

                <div class="sig-action-bar">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearSignature()" style="font-size: 0.78rem; padding: 3px 10px;">
                        <i class="bi bi-arrow-counterclockwise"></i> Bersihkan / Ulangi
                    </button>
                    <span style="font-size: 0.75rem; color: #64748b;">
                        <i class="bi bi-fingerprint"></i> Sentuhan Jari / Mouse
                    </span>
                </div>
            </div>

            <!-- TOMBOL AKSI UTAMA -->
            <button type="submit" class="btn btn-primary" id="btnSubmitPakta" style="width: 100%; padding: 0.85rem; font-size: 0.95rem; font-weight: 700; border-radius: 8px; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);">
                <i class="bi bi-download"></i> Simpan & Download Pakta Integritas (PDF)
            </button>

            <div style="text-align: center; margin-top: 0.85rem;">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="openArsipModal()" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.4rem 0.95rem; border-radius: 6px; font-weight: 600; font-size: 0.84rem; cursor: pointer;">
                    <i class="bi bi-folder2-open"></i> Buka Arsip Pakta Integritas
                </button>
            </div>
        </form>
    </div>

    <!-- Kolom Kanan: Pratinjau Kertas A4 Siap Cetak -->
    <div class="col-preview">
        <div class="preview-header-bar">
            <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.86rem; font-weight: 700;">
                <i class="bi bi-printer"></i>
                <span>Pratinjau Kertas A4 Siap Cetak</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.4rem;">
                <button type="button" class="btn btn-sm" onclick="toggleFullscreen()" style="font-size: 0.75rem; padding: 2px 8px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.25);">
                    <i class="bi bi-fullscreen"></i> Full Layar
                </button>
                <button type="button" class="btn btn-sm" onclick="window.print()" style="font-size: 0.75rem; padding: 2px 8px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.25);">
                    <i class="bi bi-printer"></i> Cetak
                </button>
            </div>
        </div>

        <div class="preview-body-paper-wrap" id="paperWrap">
            <!-- Lembar A4 Nyata -->
            <div class="a4-simulation" id="paperSimulasi">
                <!-- KOP SURAT SEKOLAH -->
                <div style="margin-bottom: 8px;">
                    <?= render_kop_surat_html(false) ?>
                </div>

                <!-- JUDUL & SUBJUDUL -->
                <h2 id="pvJudul">PAKTA INTEGRITAS PENGAWAS RUANG</h2>
                <h4 id="pvSubjudul">KEGIATAN SUMATIF AKHIR SEMESTER (SAS) GANJIL TAHUN AJARAN <?= htmlspecialchars($tahunAjaran) ?></h4>

                <!-- IDENTITAS -->
                <p style="margin: 0 0 4px 0;">Saya yang bertanda tangan di bawah ini:</p>
                <table class="identitas-grid-table">
                    <tr>
                        <td style="width: 175px;">Nama</td>
                        <td style="width: 15px;">:</td>
                        <td><strong id="pvNama">-</strong></td>
                    </tr>
                    <tr>
                        <td>NIP</td>
                        <td>:</td>
                        <td id="pvNip">-</td>
                    </tr>
                    <tr>
                        <td id="pvLabelJabatan"><?= $defaultPeran === 'panitia' ? 'Jabatan dalam panitia' : 'Jabatan' ?></td>
                        <td>:</td>
                        <td id="pvJabatan"><?= $defaultPeran === 'panitia' ? '-' : 'Guru Pengawas' ?></td>
                    </tr>
                </table>

                <!-- KALIMAT PEMBUKA -->
                <p id="pvPembuka" style="text-align: justify; margin: 6px 0 8px 0;">-</p>

                <!-- BUTIR IKRAR -->
                <ol class="list-butir" id="pvListButir">
                    <!-- Populated via JavaScript -->
                </ol>

                <!-- KALIMAT PENUTUP -->
                <p id="pvPenutup" style="text-align: justify; margin: 10px 0 16px 0;">-</p>

                <!-- TITIMANGSA & TANDA TANGAN -->
                <div style="float: right; width: 250px; text-align: center; margin-top: 10px;">
                    <div><span id="pvTempat">Klungkung</span>, <span id="pvTanggal"><?= date('d F Y') ?></span></div>
                    <div id="pvLabelPembuat" style="margin-top: 2px;">Yang membuat pernyataan,</div>
                    <div style="height: 55px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                        <img id="pvSigImg" src="" style="max-height: 50px; max-width: 140px; display: none;">
                        <span id="pvSigPlaceholder" style="font-size: 9pt; color: #94a3b8; font-style: italic;">(Tanda Tangan Digital)</span>
                    </div>
                    <div>
                        <strong style="text-decoration: underline;" id="pvNamaTtd">Nama</strong><br>
                        NIP. <span id="pvNipTtd">-</span>
                    </div>
                </div>
                <div style="clear: both;"></div>
            </div>
        </div>
    </div>
</div>

<script>
// Templates data from backend
const templates = {
    pengawas: <?= json_encode($tplPengawas) ?>,
    panitia: <?= json_encode($tplPanitia) ?>
};

const teachersList = <?= json_encode($daftarGuru) ?>;
const semester = <?= json_encode($semester) ?>;
const tahunAjaran = <?= json_encode($tahunAjaran) ?>;
const namaSekolah = <?= json_encode($namaSekolah) ?>;

let currentRole = '<?= $defaultPeran ?>';

function selectRole(role) {
    currentRole = role;
    const groupJabatan = document.getElementById('groupJabatanPanitia');
    const jabatanInput = document.getElementById('jabatan_input');

    if (role === 'pengawas') {
        document.getElementById('radioPengawas').checked = true;
        document.getElementById('cardRolePengawas').classList.add('selected');
        document.getElementById('cardRolePanitia').classList.remove('selected');
        if (groupJabatan) groupJabatan.style.display = 'none';
        if (jabatanInput) {
            jabatanInput.value = 'Guru Pengawas';
            jabatanInput.removeAttribute('required');
        }
    } else {
        document.getElementById('radioPanitia').checked = true;
        document.getElementById('cardRolePanitia').classList.add('selected');
        document.getElementById('cardRolePengawas').classList.remove('selected');
        if (groupJabatan) groupJabatan.style.display = 'block';
        if (jabatanInput) {
            if (jabatanInput.value === 'Guru Pengawas') {
                jabatanInput.value = '';
            }
            jabatanInput.setAttribute('required', 'required');
        }
    }
    updatePreview();
}

function updatePreview() {
    const tpl = templates[currentRole];
    const namaVal = document.getElementById('nama_input').value.trim() || '-';
    const nipVal = document.getElementById('nip_input').value.trim() || '-';
    const tempatVal = document.getElementById('tempat_input').value.trim() || 'Klungkung';
    const tanggalVal = document.getElementById('tanggal_input').value.trim() || '<?= date('d F Y') ?>';
    const jabatanEl = document.getElementById('jabatan_input');
    const jabatanVal = currentRole === 'panitia' 
        ? ((jabatanEl ? jabatanEl.value.trim() : '') || '-') 
        : 'Guru Pengawas';

    // Replace function
    function parseVars(str) {
        if (!str) return '';
        return str
            .replace(/\{semester\}/gi, semester)
            .replace(/\[semester\]/gi, semester)
            .replace(/\{tahun_ajaran\}/gi, tahunAjaran)
            .replace(/\[tahun_ajaran\]/gi, tahunAjaran)
            .replace(/\[nama_sekolah\]/gi, namaSekolah)
            .replace(/\[nama\]/gi, namaVal)
            .replace(/\[nip\]/gi, nipVal)
            .replace(/\[jabatan\]/gi, jabatanVal)
            .replace(/\[tempat_cetak\]/gi, tempatVal)
            .replace(/\{tanggal\}/gi, tanggalVal)
            .replace(/\[tanggal\]/gi, tanggalVal);
    }

    document.getElementById('pvJudul').textContent = parseVars(tpl.judul_dokumen);
    document.getElementById('pvSubjudul').textContent = parseVars(tpl.subjudul_dokumen);
    document.getElementById('pvNama').textContent = namaVal;
    document.getElementById('pvNip').textContent = nipVal;
    document.getElementById('pvLabelJabatan').textContent = currentRole === 'panitia' ? 'Jabatan dalam panitia' : 'Jabatan';
    document.getElementById('pvJabatan').textContent = jabatanVal;

    document.getElementById('pvPembuka').textContent = parseVars(tpl.kalimat_pembuka);
    document.getElementById('pvPenutup').textContent = parseVars(tpl.kalimat_penutup);

    document.getElementById('pvTempat').textContent = tempatVal;
    document.getElementById('pvTanggal').textContent = tanggalVal;
    document.getElementById('pvLabelPembuat').textContent = tpl.label_pembuat || 'Yang membuat pernyataan,';

    document.getElementById('pvNamaTtd').textContent = namaVal;
    document.getElementById('pvNipTtd').textContent = nipVal;

    // Butir list
    const listEl = document.getElementById('pvListButir');
    listEl.innerHTML = '';
    const lines = tpl.butir_ikrar.split('\n');
    lines.forEach(l => {
        const trimmed = l.trim();
        if (trimmed) {
            const clean = trimmed.replace(/^(\d+[\.\)]|\-|\*)\s*/, '');
            const li = document.createElement('li');
            li.textContent = parseVars(clean);
            listEl.appendChild(li);
        }
    });
}

// Teacher Autocomplete logic
const namaInput = document.getElementById('nama_input');
const nipInput = document.getElementById('nip_input');
const jabatanInput = document.getElementById('jabatan_input');

namaInput.addEventListener('input', function() {
    const val = this.value.trim().toLowerCase();
    const matched = teachersList.find(t => t.nama.trim().toLowerCase() === val);
    if (matched && matched.nip && matched.nip !== '-' && matched.nip !== '0') {
        nipInput.value = matched.nip;
    }
    updatePreview();
});

nipInput.addEventListener('input', updatePreview);
if (jabatanInput) {
    jabatanInput.addEventListener('input', updatePreview);
}
document.getElementById('tempat_input').addEventListener('input', updatePreview);
document.getElementById('tanggal_input').addEventListener('input', updatePreview);

// SIGNATURE CANVAS
const canvas = document.getElementById('sigCanvas');
const ctx = canvas.getContext('2d');
let isDrawing = false;
let hasSigned = false;

function resizeCanvas() {
    const rect = canvas.getBoundingClientRect();
    canvas.width = rect.width * 2;
    canvas.height = rect.height * 2;
    ctx.scale(2, 2);
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 2.5;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
}

function getPos(e) {
    const rect = canvas.getBoundingClientRect();
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const clientY = e.touches ? e.touches[0].clientY : e.clientY;
    return {
        x: clientX - rect.left,
        y: clientY - rect.top
    };
}

function startDraw(e) {
    isDrawing = true;
    hasSigned = true;
    const pos = getPos(e);
    ctx.beginPath();
    ctx.moveTo(pos.x, pos.y);
    e.preventDefault();
}

function draw(e) {
    if (!isDrawing) return;
    const pos = getPos(e);
    ctx.lineTo(pos.x, pos.y);
    ctx.stroke();
    e.preventDefault();
}

function stopDraw() {
    if (!isDrawing) return;
    isDrawing = false;
    syncSignature();
}

function syncSignature() {
    if (!hasSigned) return;
    const dataUrl = canvas.toDataURL('image/png');
    document.getElementById('tanda_tangan_input').value = dataUrl;
    const pvSigImg = document.getElementById('pvSigImg');
    const pvSigPlaceholder = document.getElementById('pvSigPlaceholder');
    pvSigImg.src = dataUrl;
    pvSigImg.style.display = 'inline-block';
    pvSigPlaceholder.style.display = 'none';
}

function clearSignature() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    hasSigned = false;
    document.getElementById('tanda_tangan_input').value = '';
    const pvSigImg = document.getElementById('pvSigImg');
    const pvSigPlaceholder = document.getElementById('pvSigPlaceholder');
    pvSigImg.src = '';
    pvSigImg.style.display = 'none';
    pvSigPlaceholder.style.display = 'inline-block';
}

canvas.addEventListener('mousedown', startDraw);
canvas.addEventListener('mousemove', draw);
window.addEventListener('mouseup', stopDraw);

canvas.addEventListener('touchstart', startDraw, { passive: false });
canvas.addEventListener('touchmove', draw, { passive: false });
window.addEventListener('touchend', stopDraw);

function toggleFullscreen() {
    const sim = document.getElementById('paperSimulasi');
    if (!document.fullscreenElement) {
        if (sim.requestFullscreen) sim.requestFullscreen();
        else if (sim.webkitRequestFullscreen) sim.webkitRequestFullscreen();
    } else {
        if (document.exitFullscreen) document.exitFullscreen();
    }
}

// Form validation
document.getElementById('formPakta').addEventListener('submit', function(e) {
    if (!hasSigned) {
        alert('Silakan bubuhkan tanda tangan digital Anda terlebih dahulu pada kotak tanda tangan.');
        e.preventDefault();
        return false;
    }
});

window.addEventListener('load', () => {
    resizeCanvas();
    updatePreview();
});
window.addEventListener('resize', () => {
    // Keep canvas scale intact
});

// MODAL ARSIP POPUP HANDLERS
let currentArsipFilterRole = 'all';

function openArsipModal() {
    const modal = document.getElementById('arsipPaktaModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeArsipModal() {
    const modal = document.getElementById('arsipPaktaModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function setArsipFilterRole(role, btn) {
    currentArsipFilterRole = role;
    document.querySelectorAll('.btn-filter-role').forEach(b => {
        b.style.background = '#ffffff';
        b.style.color = '#334155';
    });
    if (btn) {
        btn.style.background = '#4f46e5';
        btn.style.color = '#ffffff';
    }
    filterArsipTable();
}

function filterArsipTable() {
    const query = (document.getElementById('arsipSearchInput')?.value || '').trim().toLowerCase();
    const rows = document.querySelectorAll('.arsip-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const peran = row.getAttribute('data-peran');
        const searchData = row.getAttribute('data-search') || '';
        const matchRole = (currentArsipFilterRole === 'all') || (peran === currentArsipFilterRole);
        const matchSearch = query === '' || searchData.indexOf(query) !== -1;

        if (matchRole && matchSearch) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const noResultRow = document.getElementById('rowNoSearchResult');
    if (noResultRow) {
        noResultRow.style.display = (visibleCount === 0 && rows.length > 0) ? '' : 'none';
    }
    const countEl = document.getElementById('arsipVisibleCount');
    if (countEl) countEl.textContent = visibleCount;
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeArsipModal();
    }
});

// Mobile Tabs Switcher for Pakta Integritas (Form vs A4 Preview)
function switchPaktaMobileTab(tab) {
    const colForm = document.querySelector('.col-form');
    const colPreview = document.querySelector('.col-preview');
    const btnForm = document.getElementById('tabBtnForm');
    const btnPreview = document.getElementById('tabBtnPreview');

    if (tab === 'form') {
        if (colForm) colForm.style.display = 'block';
        if (colPreview) colPreview.style.display = 'none';
        if (btnForm) btnForm.classList.add('active');
        if (btnPreview) btnPreview.classList.remove('active');
    } else {
        if (colForm) colForm.style.display = 'none';
        if (colPreview) colPreview.style.display = 'block';
        if (btnForm) btnForm.classList.remove('active');
        if (btnPreview) btnPreview.classList.add('active');
    }
}

function handlePaktaMobileLayout() {
    if (window.innerWidth <= 900) {
        switchPaktaMobileTab('form');
    } else {
        const colForm = document.querySelector('.col-form');
        const colPreview = document.querySelector('.col-preview');
        if (colForm) colForm.style.display = '';
        if (colPreview) colPreview.style.display = '';
    }
}
window.addEventListener('resize', handlePaktaMobileLayout);
window.addEventListener('load', handlePaktaMobileLayout);
</script>

<!-- MODAL ARSIP PAKTA INTEGRITAS POPUP (WEB PUBLIK) -->
<div class="arsip-modal-backdrop" id="arsipPaktaModal" style="display: none;" onclick="if(event.target === this) closeArsipModal()">
    <div class="arsip-modal-box" role="dialog" aria-modal="true" aria-labelledby="modalArsipTitle">
        <div class="arsip-modal-header">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #eef2ff; color: #4f46e5; display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
                    <i class="bi bi-folder2-open"></i>
                </div>
                <div>
                    <h3 id="modalArsipTitle" class="arsip-modal-title">Arsip Pakta Integritas Ujian</h3>
                    <div class="arsip-modal-sub">Daftar dokumen pakta integritas resmi yang tersimpan di sistem</div>
                </div>
            </div>
            <button type="button" class="version-modal-close" onclick="closeArsipModal()" aria-label="Tutup Dialog">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="arsip-modal-body">
            <!-- Filter Bar: Search Input & Role Switcher -->
            <div class="arsip-modal-controls">
                <div class="arsip-modal-search">
                    <div style="position: relative;">
                        <i class="bi bi-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.85rem;"></i>
                        <input type="text" id="arsipSearchInput" class="form-control form-control-sm" style="padding-left: 32px;"
                               placeholder="Cari nama guru, NIP, atau jabatan..." oninput="filterArsipTable()">
                    </div>
                </div>
                <div style="display: inline-flex; gap: 4px;">
                    <button type="button" class="btn btn-sm btn-filter-role active" id="btnFilterAll" onclick="setArsipFilterRole('all', this)" style="font-size: 0.78rem; padding: 4px 10px; border-radius: 6px; border: 1px solid #cbd5e1; background: #4f46e5; color: #ffffff;">
                        Semua (<?= count($arsipPakta) ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-filter-role" id="btnFilterPengawas" onclick="setArsipFilterRole('pengawas', this)" style="font-size: 0.78rem; padding: 4px 10px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155;">
                        Pengawas Ruang
                    </button>
                    <button type="button" class="btn btn-sm btn-filter-role" id="btnFilterPanitia" onclick="setArsipFilterRole('panitia', this)" style="font-size: 0.78rem; padding: 4px 10px; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155;">
                        Panitia Pelaksana
                    </button>
                </div>
            </div>

            <!-- Table of Archived Documents -->
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #ffffff;">
                <div style="max-height: 50vh; overflow-y: auto;">
                    <table class="table" id="tableArsipPakta" style="width: 100%; border-collapse: collapse; margin-bottom: 0; font-size: 0.84rem;">
                        <thead style="background: #f8fafc; position: sticky; top: 0; z-index: 2; border-bottom: 2px solid #e2e8f0;">
                            <tr>
                                <th style="width: 40px; text-align: center; padding: 8px 6px;">No</th>
                                <th style="width: 120px; padding: 8px 6px;">Tanggal</th>
                                <th style="width: 135px; padding: 8px 6px;">Peran</th>
                                <th style="padding: 8px 6px;">Nama Lengkap</th>
                                <th style="width: 155px; padding: 8px 6px;">NIP</th>
                                <th style="padding: 8px 6px;">Jabatan</th>
                                <th style="width: 75px; text-align: center; padding: 8px 6px;">TTD</th>
                                <th style="width: 140px; text-align: center; padding: 8px 6px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="arsipTableBody">
                            <?php if (empty($arsipPakta)): ?>
                                <tr id="rowEmptyArsip">
                                    <td colspan="8" style="text-align: center; color: #64748b; padding: 2.5rem 1rem;">
                                        <i class="bi bi-inbox" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.4;"></i>
                                        Belum ada dokumen Pakta Integritas yang tersimpan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($arsipPakta as $idx => $r): ?>
                                    <tr class="arsip-row" data-peran="<?= htmlspecialchars($r['peran']) ?>" data-search="<?= htmlspecialchars(strtolower($r['nama'] . ' ' . $r['nip'] . ' ' . $r['jabatan'] . ' ' . $r['tanggal_surat'])) ?>" style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="text-align: center; color: #64748b; padding: 7px 6px;"><?= $idx + 1 ?></td>
                                        <td style="padding: 7px 6px;"><?= htmlspecialchars($r['tanggal_surat']) ?></td>
                                        <td style="padding: 7px 6px;">
                                            <?php if ($r['peran'] === 'panitia'): ?>
                                                <span class="badge" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-size: 0.72rem; font-weight: 600; padding: 2px 6px; border-radius: 4px;">
                                                    Panitia Pelaksana
                                                </span>
                                            <?php else: ?>
                                                <span class="badge" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 0.72rem; font-weight: 600; padding: 2px 6px; border-radius: 4px;">
                                                    Pengawas Ruang
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 7px 6px;"><strong><?= htmlspecialchars($r['nama']) ?></strong></td>
                                        <td style="padding: 7px 6px; font-family: monospace; color: #475569;"><?= htmlspecialchars($r['nip'] ?: '-') ?></td>
                                        <td style="padding: 7px 6px;"><?= htmlspecialchars($r['jabatan']) ?></td>
                                        <td style="text-align: center; padding: 7px 6px;">
                                            <?php if (!empty($r['tanda_tangan'])): ?>
                                                <span class="badge" style="background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 0.72rem; padding: 2px 5px; border-radius: 4px;" title="Ditandatangani secara digital">
                                                    <i class="bi bi-check-lg"></i> Ada
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #94a3b8;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; padding: 7px 6px;">
                                            <div style="display: inline-flex; gap: 4px;">
                                                <a href="/generate-pakta-integritas.php?id=<?= $r['id'] ?>&action=view" target="_blank" class="btn btn-outline-primary btn-sm" style="font-size: 0.74rem; padding: 2px 8px; border-radius: 4px; text-decoration: none;" title="Lihat Pratinjau PDF">
                                                    <i class="bi bi-eye"></i> Lihat
                                                </a>
                                                <a href="/generate-pakta-integritas.php?id=<?= $r['id'] ?>&action=download" class="btn btn-primary btn-sm" style="font-size: 0.74rem; padding: 2px 8px; border-radius: 4px; text-decoration: none;" title="Unduh Dokumen PDF">
                                                    <i class="bi bi-download"></i> Unduh
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="rowNoSearchResult" style="display: none;">
                                    <td colspan="8" style="text-align: center; color: #64748b; padding: 2rem 1rem;">
                                        <i class="bi bi-search" style="font-size: 1.5rem; display: block; margin-bottom: 0.4rem; opacity: 0.4;"></i>
                                        Tidak ditemukan dokumen yang cocok dengan kata kunci pencarian.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="arsip-modal-footer">
            <span style="font-size: 0.78rem; color: #64748b;">
                Menampilkan <strong id="arsipVisibleCount"><?= count($arsipPakta) ?></strong> dari <?= count($arsipPakta) ?> dokumen tersimpan.
            </span>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeArsipModal()" style="padding: 0.35rem 1rem; font-weight: 600; font-size: 0.82rem;">
                Tutup
            </button>
        </div>
    </div>
</div>

<?= render_public_mobile_nav('pakta') ?>
<?= render_web_version_modal() ?>

</body>
</html>
