<?php
$pageTitle = 'Template Pakta Integritas';
require_once __DIR__ . '/../config/functions.php';
require_admin();
require_admin_role();

// Default standard text
$standardPengawas = [
    'judul_dokumen' => 'PAKTA INTEGRITAS PENGAWAS RUANG',
    'subjudul_dokumen' => 'KEGIATAN SUMATIF AKHIR SEMESTER (SAS) {semester} TAHUN AJARAN {tahun_ajaran}',
    'kalimat_pembuka' => 'Dalam rangka pelaksanaan kegiatan Sumatif Akhir Semester (SAS) {semester} Tahun Ajaran {tahun_ajaran}, dengan ini menyatakan secara sadar dan sungguh-sungguh bahwa saya berkomitmen untuk:',
    'butir_ikrar' => "1. Melaksanakan tugas pengawasan dengan penuh tanggung jawab, disiplin, jujur, dan adil sesuai dengan Prosedur Operasi Standar (POS) Penyelenggaraan SAS yang berlaku.\n2. Menjaga kerahasiaan dokumen SAS, termasuk naskah soal, lembar jawaban, dan kunci jawaban, serta tidak membocorkan atau menyebarluaskannya dalam bentuk apapun.\n3. Tidak membantu atau memfasilitasi peserta didik dalam melakukan kecurangan (seperti memberikan petunjuk jawaban, memberi kesempatan menyontek, atau mengizinkan kerja sama).\n4. Menegakkan tata tertib ujian secara konsisten dan tidak diskriminatif kepada seluruh peserta ujian di ruang yang saya awasi.\n5. Memastikan seluruh peserta didik yang berada di ruang pengawasan saya telah menandatangani daftar hadir dan mengikuti ujian dengan tertib.\n6. Melaporkan setiap dugaan atau temuan pelanggaran dan kecurangan yang terjadi selama pelaksanaan ujian kepada Ketua Panitia/Kepala Sekolah.\n7. Menjaga integritas dan kredibilitas hasil Sumatif Akhir Tahun demi peningkatan mutu pendidikan.",
    'kalimat_penutup' => 'Apabila saya melanggar hal-hal yang telah saya nyatakan dalam Pakta Integritas ini, saya bersedia dikenakan sanksi moral, sanksi administratif, hingga sanksi hukum sesuai dengan peraturan dan ketentuan perundang-undangan yang berlaku.',
    'tempat_dokumen' => 'Klungkung',
    'tanggal_dokumen' => '{tanggal}',
    'label_pembuat' => 'Yang membuat pernyataan,'
];

$standardPanitia = [
    'judul_dokumen' => 'PAKTA INTEGRITAS PANITIA PELAKSANA',
    'subjudul_dokumen' => 'KEGIATAN SUMATIF AKHIR SEMESTER (SAS) {semester} TAHUN AJARAN {tahun_ajaran}',
    'kalimat_pembuka' => 'Dengan ini menyatakan telah menyadari, memahami, dan berjanji untuk memegang teguh serta melaksanakan Pakta Integritas Panitia Sumatif Akhir Semester (SAS) {semester} sebagai berikut:',
    'butir_ikrar' => "1. Akan melaksanakan seluruh tugas dan tanggung jawab kepanitiaan dengan jujur, profesional, dan berintegritas tinggi.\n2. Akan menjaga kerahasiaan dan keamanan semua dokumen yang terkait dengan pelaksanaan SAS, terutama naskah soal, kunci jawaban, dan data nilai peserta didik.\n3. Tidak akan membocorkan, menyebarluaskan, atau memfasilitasi kebocoran naskah soal/jawaban kepada siapapun, baik sebelum, selama, maupun sesudah pelaksanaan SAS.\n4. Akan melaksanakan tugas sesuai dengan pedoman dan prosedur pelaksanaan SAS yang telah ditetapkan oleh sekolah/madrasah.\n5. Akan bekerja sama dan berkoordinasi dengan seluruh anggota panitia dan pihak terkait demi kelancaran dan kesuksesan pelaksanaan SAS.",
    'kalimat_penutup' => 'Pernyataan ini dibuat dengan kesadaran penuh dan tanpa paksaan dari pihak manapun, serta akan saya laksanakan dengan sebaik-baiknya.',
    'tempat_dokumen' => 'Klungkung',
    'tanggal_dokumen' => '{tanggal}',
    'label_pembuat' => 'Yang membuat pernyataan,'
];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $tab = $_POST['tab'] ?? 'pengawas';

    if ($action === 'save') {
        $jenisPakta = in_array($_POST['jenis_pakta'] ?? '', ['pengawas', 'panitia']) ? $_POST['jenis_pakta'] : 'pengawas';
        $judul = trim($_POST['judul_dokumen'] ?? '');
        $subjudul = trim($_POST['subjudul_dokumen'] ?? '');
        $pembuka = trim($_POST['kalimat_pembuka'] ?? '');
        $butir = trim($_POST['butir_ikrar'] ?? '');
        $penutup = trim($_POST['kalimat_penutup'] ?? '');
        $tempat = trim($_POST['tempat_dokumen'] ?? 'Klungkung');
        $tanggal = trim($_POST['tanggal_dokumen'] ?? '{tanggal}');
        $label = trim($_POST['label_pembuat'] ?? 'Yang membuat pernyataan,');

        $exists = dbValue("SELECT id FROM template_pakta WHERE jenis_pakta = :j", ['j' => $jenisPakta]);
        if ($exists) {
            dbUpdate('template_pakta', [
                'judul_dokumen' => $judul,
                'subjudul_dokumen' => $subjudul,
                'kalimat_pembuka' => $pembuka,
                'butir_ikrar' => $butir,
                'kalimat_penutup' => $penutup,
                'tempat_dokumen' => $tempat,
                'tanggal_dokumen' => $tanggal,
                'label_pembuat' => $label,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'jenis_pakta = :j', ['j' => $jenisPakta]);
        } else {
            dbInsert('template_pakta', [
                'jenis_pakta' => $jenisPakta,
                'judul_dokumen' => $judul,
                'subjudul_dokumen' => $subjudul,
                'kalimat_pembuka' => $pembuka,
                'butir_ikrar' => $butir,
                'kalimat_penutup' => $penutup,
                'tempat_dokumen' => $tempat,
                'tanggal_dokumen' => $tanggal,
                'label_pembuat' => $label,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }

        $namaPeran = $jenisPakta === 'panitia' ? 'Panitia Pelaksana' : 'Pengawas Ruang';
        log_activity('UPDATE_TEMPLATE_PAKTA', "Memperbarui template pakta integritas ({$namaPeran})");
        set_flash('success', "Template Pakta Integritas {$namaPeran} berhasil disimpan.");
        header('Location: /admin/template-pakta.php?tab=' . $jenisPakta);
        exit;
    }

    if ($action === 'reset_default') {
        $jenisPakta = in_array($_POST['jenis_pakta'] ?? '', ['pengawas', 'panitia']) ? $_POST['jenis_pakta'] : 'pengawas';
        $std = $jenisPakta === 'panitia' ? $standardPanitia : $standardPengawas;

        $exists = dbValue("SELECT id FROM template_pakta WHERE jenis_pakta = :j", ['j' => $jenisPakta]);
        if ($exists) {
            dbUpdate('template_pakta', array_merge($std, ['updated_at' => date('Y-m-d H:i:s')]), 'jenis_pakta = :j', ['j' => $jenisPakta]);
        } else {
            dbInsert('template_pakta', array_merge($std, [
                'jenis_pakta' => $jenisPakta,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]));
        }

        $namaPeran = $jenisPakta === 'panitia' ? 'Panitia Pelaksana' : 'Pengawas Ruang';
        log_activity('RESET_TEMPLATE_PAKTA', "Mereset template pakta integritas {$namaPeran} ke standar resmi.");
        set_flash('success', "Template Pakta Integritas {$namaPeran} telah dikembalikan ke standar resmi.");
        header('Location: /admin/template-pakta.php?tab=' . $jenisPakta);
        exit;
    }
}

// Active Tab
$activeTab = ($_GET['tab'] ?? 'pengawas') === 'panitia' ? 'panitia' : 'pengawas';

// Load templates from DB
$templatePengawas = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = 'pengawas'");
if (!$templatePengawas) $templatePengawas = array_merge($standardPengawas, ['jenis_pakta' => 'pengawas']);

$templatePanitia = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = 'panitia'");
if (!$templatePanitia) $templatePanitia = array_merge($standardPanitia, ['jenis_pakta' => 'panitia']);

$currentTemplate = $activeTab === 'panitia' ? $templatePanitia : $templatePengawas;

// Setting ujian & sekolah
$tahunAjaranAktif = get_setting('tahun_ajaran', '2026/2027');
$semesterAktif = get_setting('semester', 'Ganjil');
$namaSekolahAktif = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$kotaDokumenAktif = get_setting('kota_dokumen', 'Klungkung');

require_once __DIR__ . '/layout_header.php';
?>

<link rel="stylesheet" href="/assets/css/preview-a4.css?v=<?= file_exists(__DIR__ . '/../assets/css/preview-a4.css') ? filemtime(__DIR__ . '/../assets/css/preview-a4.css') : time() ?>">

<style>
.tab-pills-bar {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 1.25rem;
    border-bottom: 2px solid var(--border);
    padding-bottom: 0.5rem;
}
.tab-pill-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.55rem 1.15rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.88rem;
    color: var(--slate-600);
    text-decoration: none;
    background: transparent;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}
.tab-pill-btn:hover {
    color: var(--primary);
    background: #f1f5f9;
}
.tab-pill-btn.active {
    background: #eff6ff;
    color: var(--primary);
    border-color: #bfdbfe;
    box-shadow: 0 1px 3px rgba(37, 99, 235, 0.08);
}
.var-pill {
    display: inline-block;
    padding: 2px 7px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    font-size: 0.76rem;
    font-family: monospace;
    color: #4338ca;
    cursor: pointer;
    transition: all 0.15s ease;
    user-select: none;
    margin: 2px 3px 2px 0;
}
.var-pill:hover {
    background: #e0e7ff;
    border-color: #6366f1;
    transform: translateY(-1px);
}
.editor-toolbar {
    display: flex;
    gap: 4px;
    padding: 6px 8px;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-bottom: none;
    border-radius: 6px 6px 0 0;
    flex-wrap: wrap;
    align-items: center;
}
.editor-btn {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 3px 7px;
    font-size: 0.78rem;
    cursor: pointer;
    color: #334155;
    line-height: 1;
}
.editor-btn:hover {
    background: #f1f5f9;
    color: var(--primary);
    border-color: var(--primary);
}
.split-template-container {
    display: flex;
    gap: 1.5rem;
    align-items: flex-start;
}
.split-template-left {
    flex: 1;
    min-width: 360px;
}
.split-template-right {
    flex: 1;
    position: sticky;
    top: 75px;
    max-height: calc(100vh - 90px);
    overflow-y: auto;
    border-radius: 12px;
}
@media (max-width: 1024px) {
    .split-template-container {
        flex-direction: column;
    }
    .split-template-left {
        min-width: 0;
        width: 100%;
    }
    .split-template-right {
        position: static;
        max-height: none;
        width: 100%;
    }
}
.pakta-preview-paper {
    background: #ffffff;
    width: 210mm;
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
    flex-shrink: 0;
    transition: transform 0.2s ease;
}
.pakta-preview-paper h2 {
    font-size: 13pt;
    font-weight: bold;
    text-align: center;
    margin: 12px 0 4px 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.pakta-preview-paper h4 {
    font-size: 11pt;
    font-weight: bold;
    text-align: center;
    margin: 0 0 16px 0;
    text-transform: uppercase;
}
.pakta-identitas-table {
    width: 100%;
    margin-bottom: 12px;
    border-collapse: collapse;
}
.pakta-identitas-table td {
    padding: 2px 4px;
    vertical-align: top;
    border: none;
}
.pakta-butir-list {
    margin: 8px 0 14px 0;
    padding-left: 24px;
    text-align: justify;
}
.pakta-butir-list li {
    margin-bottom: 6px;
    line-height: 1.4;
}
</style>

<!-- Page Header Card -->
<div class="page-header-card">
    <div class="page-header-content">
        <div class="page-header-icon-box">
            <i class="bi bi-shield-check"></i>
        </div>
        <div>
            <h1 class="page-header-title">Template Pakta Integritas</h1>
            <p class="page-header-subtitle">
                Konfigurasi teks judul, subjudul, kalimat pembuka, butir-butir ikrar, kalimat penutup, lokasi dan format tanda tangan secara visual (WYSIWYG).
            </p>
        </div>
    </div>
    <div class="page-header-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <form method="POST" action="/admin/template-pakta.php" style="display: inline; margin: 0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reset_default">
            <input type="hidden" name="jenis_pakta" value="<?= htmlspecialchars($activeTab) ?>">
            <button type="submit" class="btn btn-outline-secondary btn-sm" onclick="return confirm('Kembalikan template ini ke standar resmi awal? Seluruh perubahan kustom akan diganti dengan redaksi standar.')" title="Pulihkan ke redaksi standar">
                <i class="bi bi-arrow-counterclockwise"></i> <span>Reset ke Standar Resmi</span>
            </button>
        </form>
        <a href="/pakta-integritas.php" target="_blank" class="btn btn-outline-primary btn-sm" title="Buka Formulir Pengisian Pakta Integritas Publik">
            <i class="bi bi-box-arrow-up-right"></i> <span>Buka Formulir Publik</span>
        </a>
    </div>
</div>

<!-- Tab Switcher -->
<div class="tab-pills-bar">
    <a href="/admin/template-pakta.php?tab=pengawas" class="tab-pill-btn <?= $activeTab === 'pengawas' ? 'active' : '' ?>">
        <i class="bi bi-person-badge"></i> Pakta Pengawas Ruang
    </a>
    <a href="/admin/template-pakta.php?tab=panitia" class="tab-pill-btn <?= $activeTab === 'panitia' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i> Pakta Panitia Pelaksana
    </a>
</div>

<div class="split-template-container">
    <!-- Kolom Kiri: Form Editor -->
    <div class="split-template-left">
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <i class="bi bi-pencil-square text-primary"></i>
                    <span class="card-title" style="margin: 0;">Edit Redaksi: <?= $activeTab === 'panitia' ? 'Panitia Pelaksana' : 'Pengawas Ruang' ?></span>
                </div>
                <span class="badge badge-info" style="font-size: 0.78rem; text-transform: uppercase;">
                    <?= $activeTab === 'panitia' ? 'Panitia Pelaksana' : 'Pengawas Ruang' ?>
                </span>
            </div>
            <div class="card-body">
                <form method="POST" action="/admin/template-pakta.php" id="formTemplatePakta">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="jenis_pakta" value="<?= htmlspecialchars($activeTab) ?>">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">

                    <div class="form-group">
                        <label class="form-label" for="judul_dokumen">Judul Dokumen <span class="required">*</span></label>
                        <input type="text" name="judul_dokumen" id="judul_dokumen" class="form-control" 
                               value="<?= htmlspecialchars($currentTemplate['judul_dokumen']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="subjudul_dokumen">Subjudul Dokumen <span class="required">*</span></label>
                        <input type="text" name="subjudul_dokumen" id="subjudul_dokumen" class="form-control" 
                               value="<?= htmlspecialchars($currentTemplate['subjudul_dokumen']) ?>" required>
                        <small class="text-muted" style="font-size: 0.76rem; display: block; margin-top: 3px;">
                            Gunakan tag <code>{semester}</code> dan <code>{tahun_ajaran}</code> untuk penggantian otomatis.
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="kalimat_pembuka">Kalimat Pembuka / Pernyataan <span class="required">*</span></label>
                        <textarea name="kalimat_pembuka" id="kalimat_pembuka" class="form-control" rows="3" required><?= htmlspecialchars($currentTemplate['kalimat_pembuka']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                            <label class="form-label" for="butir_ikrar" style="margin-bottom: 0;">Butir-butir Ikrar Integritas (WYSIWYG) <span class="required">*</span></label>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">Pisahkan tiap butir dengan nomor/baris baru</span>
                        </div>

                        <div class="editor-toolbar">
                            <button type="button" class="editor-btn" onclick="insertFormatting('**', '**')" title="Tebal (Bold)"><i class="bi bi-type-bold"></i></button>
                            <button type="button" class="editor-btn" onclick="insertFormatting('*', '*')" title="Miring (Italic)"><i class="bi bi-type-italic"></i></button>
                            <button type="button" class="editor-btn" onclick="insertFormatting('~~', '~~')" title="Coret (Strikethrough)"><i class="bi bi-type-strikethrough"></i></button>
                            <button type="button" class="editor-btn" onclick="insertBulletList()" title="Daftar Bullet"><i class="bi bi-list-ul"></i></button>
                            <button type="button" class="editor-btn" onclick="insertNumberList()" title="Daftar Angka"><i class="bi bi-list-ol"></i></button>
                            <button type="button" class="editor-btn" onclick="cleanEditorFormatting()" title="Hapus Format / Bersihkan Spasi"><i class="bi bi-eraser"></i></button>
                        </div>
                        <textarea name="butir_ikrar" id="butir_ikrar" class="form-control" rows="10" 
                                  style="border-radius: 0 0 6px 6px; font-family: inherit; font-size: 0.88rem; line-height: 1.5;" required><?= htmlspecialchars($currentTemplate['butir_ikrar']) ?></textarea>

                        <!-- Sisipkan Variabel Dinamis -->
                        <div style="margin-top: 0.65rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 0.6rem 0.75rem;">
                            <span style="font-size: 0.77rem; font-weight: 600; color: #475569; display: block; margin-bottom: 0.35rem;">
                                <i class="bi bi-tags"></i> Sisipkan Variabel Dinamis (Klik untuk menempelkan ke kursor):
                            </span>
                            <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                <span class="var-pill" onclick="insertVariable('[tahun_ajaran]')">[tahun_ajaran]</span>
                                <span class="var-pill" onclick="insertVariable('[semester]')">[semester]</span>
                                <span class="var-pill" onclick="insertVariable('[nama_sekolah]')">[nama_sekolah]</span>
                                <span class="var-pill" onclick="insertVariable('[nama]')">[nama]</span>
                                <span class="var-pill" onclick="insertVariable('[nip]')">[nip]</span>
                                <span class="var-pill" onclick="insertVariable('[jabatan]')">[jabatan]</span>
                                <span class="var-pill" onclick="insertVariable('[tempat_cetak]')">[tempat_cetak]</span>
                                <span class="var-pill" onclick="insertVariable('[tanggal]')">[tanggal]</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="kalimat_penutup">Kalimat Penutup Pernyataan <span class="required">*</span></label>
                        <textarea name="kalimat_penutup" id="kalimat_penutup" class="form-control" rows="3" required><?= htmlspecialchars($currentTemplate['kalimat_penutup']) ?></textarea>
                    </div>

                    <!-- Pengaturan Lokasi & Tanda Tangan -->
                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.25rem;">
                        <span style="font-size: 0.825rem; font-weight: 700; color: var(--slate-700); display: block; margin-bottom: 0.65rem;">
                            <i class="bi bi-geo-alt"></i> Pengaturan Lokasi, Tanggal & Teks Tanda Tangan
                        </span>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem;">
                            <div>
                                <label class="form-label" for="tempat_dokumen" style="font-size: 0.8rem;">Tempat / Kota Dokumen *</label>
                                <input type="text" name="tempat_dokumen" id="tempat_dokumen" class="form-control form-control-sm" 
                                       value="<?= htmlspecialchars($currentTemplate['tempat_dokumen'] ?? 'Klungkung') ?>" required>
                                <small class="text-muted" style="font-size: 0.72rem;">Nama kota penandatanganan</small>
                            </div>
                            <div>
                                <label class="form-label" for="tanggal_dokumen" style="font-size: 0.8rem;">Tanggal Surat / Dokumen *</label>
                                <input type="text" name="tanggal_dokumen" id="tanggal_dokumen" class="form-control form-control-sm" 
                                       value="<?= htmlspecialchars($currentTemplate['tanggal_dokumen'] ?? '{tanggal}') ?>" required>
                                <small class="text-muted" style="font-size: 0.72rem;">Gunakan <code>{tanggal}</code> untuk dinamis</small>
                            </div>
                            <div>
                                <label class="form-label" for="label_pembuat" style="font-size: 0.8rem;">Teks Label Pembuat Pernyataan *</label>
                                <input type="text" name="label_pembuat" id="label_pembuat" class="form-control form-control-sm" 
                                       value="<?= htmlspecialchars($currentTemplate['label_pembuat'] ?? 'Yang membuat pernyataan,') ?>" required>
                                <small class="text-muted" style="font-size: 0.72rem;">Teks di atas tanda tangan digital</small>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 0.95rem; font-weight: 700;">
                        <i class="bi bi-save"></i> Simpan Perubahan Template
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Live Simulation A4 Preview -->
    <div class="split-template-right" id="previewContainer">
        <div class="card" style="box-shadow: 0 4px 14px rgba(0,0,0,0.06);">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; background: #253047; color: #ffffff; border-radius: 8px 8px 0 0; flex-wrap: wrap; gap: 0.4rem;">
                <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.875rem; font-weight: 700;">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>Pratinjau Kertas A4 (Live Simulation)</span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.35rem;">
                    <button type="button" id="btnZoomToggle" class="btn btn-sm" onclick="togglePreviewFit()" style="font-size: 0.75rem; padding: 2px 8px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.25);">
                        <i class="bi bi-aspect-ratio"></i> Pas Lebar
                    </button>
                    <button type="button" class="btn btn-sm" onclick="toggleFullscreenPreview()" style="font-size: 0.75rem; padding: 2px 8px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.25);">
                        <i class="bi bi-fullscreen"></i> Full Layar
                    </button>
                </div>
            </div>
            <div class="card-body" id="panelPreview" style="padding: 0; background: #eaedf2; overflow: hidden;">
                <div class="a4-wrapper" id="a4Wrapper">
                
                <!-- A4 Simulation Paper -->
                <div class="pakta-preview-paper" id="paperA4">
                    <!-- KOP SURAT -->
                    <div id="pvKopSurat">
                        <?= render_kop_surat_html(false) ?>
                    </div>

                    <!-- JUDUL & SUBJUDUL -->
                    <h2 id="pvJudul"><?= htmlspecialchars($currentTemplate['judul_dokumen']) ?></h2>
                    <h4 id="pvSubjudul"><?= htmlspecialchars(str_replace(['{semester}', '{tahun_ajaran}'], [$semesterAktif, $tahunAjaranAktif], $currentTemplate['subjudul_dokumen'])) ?></h4>

                    <!-- IDENTITAS DIRI DUMMY -->
                    <p style="margin: 0 0 6px 0;">Saya yang bertanda tangan di bawah ini:</p>
                    <table class="pakta-identitas-table">
                        <tr>
                            <td style="width: 130px;">Nama</td>
                            <td style="width: 15px;">:</td>
                            <td><strong id="pvNama">I Putu Agus Mahendra, S.Pd.</strong></td>
                        </tr>
                        <tr>
                            <td>NIP</td>
                            <td>:</td>
                            <td id="pvNip">198501012010011001</td>
                        </tr>
                        <tr>
                            <td><?= $activeTab === 'panitia' ? 'Jabatan dalam panitia' : 'Jabatan' ?></td>
                            <td>:</td>
                            <td id="pvJabatan"><?= $activeTab === 'panitia' ? 'Panitia Ujian SAS' : 'Guru Pengawas' ?></td>
                        </tr>
                    </table>

                    <!-- KALIMAT PEMBUKA -->
                    <p id="pvPembuka" style="text-align: justify; margin-bottom: 8px;">
                        <?= htmlspecialchars(str_replace(['{semester}', '{tahun_ajaran}'], [$semesterAktif, $tahunAjaranAktif], $currentTemplate['kalimat_pembuka'])) ?>
                    </p>

                    <!-- BUTIR-BUTIR IKRAR -->
                    <ol class="pakta-butir-list" id="pvButirList">
                        <!-- Populated via JavaScript -->
                    </ol>

                    <!-- KALIMAT PENUTUP -->
                    <p id="pvPenutup" style="text-align: justify; margin: 12px 0 25px 0;">
                        <?= htmlspecialchars($currentTemplate['kalimat_penutup']) ?>
                    </p>

                    <!-- TITIMANGSA & TANDA TANGAN -->
                    <div style="float: right; width: 260px; text-align: center; margin-top: 10px;">
                        <div id="pvTitimangsa">
                            <?= htmlspecialchars($currentTemplate['tempat_dokumen'] ?? 'Klungkung') ?>, <?= date('d F Y') ?>
                        </div>
                        <div id="pvLabelPembuat" style="margin-top: 4px;">
                            <?= htmlspecialchars($currentTemplate['label_pembuat'] ?? 'Yang membuat pernyataan,') ?>
                        </div>
                        <div style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 8px 0; color: #94a3b8; font-style: italic; font-size: 9pt;">
                            (Tanda Tangan Digital)
                        </div>
                        <div>
                            <strong style="text-decoration: underline;">I Putu Agus Mahendra, S.Pd.</strong><br>
                            NIP. 198501012010011001
                        </div>
                    </div>
                    <div style="clear: both;"></div>
                </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
const semesterDefault = <?= json_encode($semesterAktif) ?>;
const tahunAjaranDefault = <?= json_encode($tahunAjaranAktif) ?>;
const namaSekolahDefault = <?= json_encode($namaSekolahAktif) ?>;

function replaceVars(text) {
    if (!text) return '';
    return text
        .replace(/\{semester\}/gi, semesterDefault)
        .replace(/\[semester\]/gi, semesterDefault)
        .replace(/\{tahun_ajaran\}/gi, tahunAjaranDefault)
        .replace(/\[tahun_ajaran\]/gi, tahunAjaranDefault)
        .replace(/\[nama_sekolah\]/gi, namaSekolahDefault)
        .replace(/\[nama\]/gi, 'I Putu Agus Mahendra, S.Pd.')
        .replace(/\[nip\]/gi, '198501012010011001')
        .replace(/\[jabatan\]/gi, <?= json_encode($activeTab === 'panitia' ? 'Panitia Ujian SAS' : 'Guru Pengawas') ?>)
        .replace(/\[tempat_cetak\]/gi, document.getElementById('tempat_dokumen').value || 'Klungkung')
        .replace(/\{tanggal\}/gi, '<?= date('d F Y') ?>')
        .replace(/\[tanggal\]/gi, '<?= date('d F Y') ?>');
}

function updateLiveSimulation() {
    const judul = document.getElementById('judul_dokumen').value;
    const subjudul = document.getElementById('subjudul_dokumen').value;
    const pembuka = document.getElementById('kalimat_pembuka').value;
    const butir = document.getElementById('butir_ikrar').value;
    const penutup = document.getElementById('kalimat_penutup').value;
    const tempat = document.getElementById('tempat_dokumen').value || 'Klungkung';
    const tanggal = document.getElementById('tanggal_dokumen').value || '{tanggal}';
    const label = document.getElementById('label_pembuat').value || 'Yang membuat pernyataan,';

    document.getElementById('pvJudul').textContent = replaceVars(judul);
    document.getElementById('pvSubjudul').textContent = replaceVars(subjudul);
    document.getElementById('pvPembuka').textContent = replaceVars(pembuka);
    document.getElementById('pvPenutup').textContent = replaceVars(penutup);

    const tanggalParsed = tanggal === '{tanggal}' ? '<?= date('d F Y') ?>' : replaceVars(tanggal);
    document.getElementById('pvTitimangsa').textContent = tempat + ', ' + tanggalParsed;
    document.getElementById('pvLabelPembuat').textContent = label;

    // Render butir-butir
    const listEl = document.getElementById('pvButirList');
    listEl.innerHTML = '';
    
    // Split by lines or numbers
    const lines = butir.split('\n');
    lines.forEach(line => {
        const trimmed = line.trim();
        if (trimmed) {
            // Remove leading numbers like "1. ", "2. ", "- "
            const cleanText = trimmed.replace(/^(\d+[\.\)]|\-|\*)\s*/, '');
            const li = document.createElement('li');
            li.textContent = replaceVars(cleanText);
            listEl.appendChild(li);
        }
    });
}

// Bind input listeners
['judul_dokumen', 'subjudul_dokumen', 'kalimat_pembuka', 'butir_ikrar', 'kalimat_penutup', 'tempat_dokumen', 'tanggal_dokumen', 'label_pembuat'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
        el.addEventListener('input', updateLiveSimulation);
    }
});

// Helper for inserting dynamic variable at cursor position
function insertVariable(tag) {
    const textarea = document.getElementById('butir_ikrar');
    if (!textarea) return;
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    textarea.value = text.substring(0, start) + tag + text.substring(end);
    textarea.focus();
    textarea.selectionStart = textarea.selectionEnd = start + tag.length;
    updateLiveSimulation();
}

function insertFormatting(startTag, endTag) {
    const textarea = document.getElementById('butir_ikrar');
    if (!textarea) return;
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const selected = textarea.value.substring(start, end) || 'teks';
    textarea.value = textarea.value.substring(0, start) + startTag + selected + endTag + textarea.value.substring(end);
    textarea.focus();
    updateLiveSimulation();
}

function insertBulletList() {
    const textarea = document.getElementById('butir_ikrar');
    if (!textarea) return;
    const start = textarea.selectionStart;
    textarea.value = textarea.value.substring(0, start) + "\n- Butir komitmen baru" + textarea.value.substring(start);
    textarea.focus();
    updateLiveSimulation();
}

function insertNumberList() {
    const textarea = document.getElementById('butir_ikrar');
    if (!textarea) return;
    const lines = textarea.value.split('\n');
    let nextNum = lines.length + 1;
    const start = textarea.selectionStart;
    textarea.value = textarea.value.substring(0, start) + "\n" + nextNum + ". Butir komitmen baru" + textarea.value.substring(start);
    textarea.focus();
    updateLiveSimulation();
}

function cleanEditorFormatting() {
    const textarea = document.getElementById('butir_ikrar');
    if (!textarea) return;
    textarea.value = textarea.value.replace(/[ \t]+/g, ' ').trim();
    updateLiveSimulation();
}

function toggleFullscreenPreview() {
    const paper = document.getElementById('paperA4');
    if (!document.fullscreenElement) {
        if (paper.requestFullscreen) {
            paper.requestFullscreen();
        } else if (paper.webkitRequestFullscreen) {
            paper.webkitRequestFullscreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen();
        }
    }
}

// Initial render
document.addEventListener('DOMContentLoaded', function() {
    updateLiveSimulation();
    if (typeof window.refreshA4PreviewFit === 'function') {
        requestAnimationFrame(window.refreshA4PreviewFit);
    }
});
</script>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
