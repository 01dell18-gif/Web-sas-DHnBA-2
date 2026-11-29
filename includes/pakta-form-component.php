<?php
// Reusable Pakta Integritas Form & Live A4 Preview Component
// Used by both Public Web (/pakta-integritas.php) and Admin Dashboard (/admin/pakta-integritas.php)

$kotaDokumen = $kotaDokumen ?? get_setting('kota_dokumen', 'Klungkung');
$tahunAjaran = $tahunAjaran ?? get_setting('tahun_ajaran', '2026/2027');
$semester = $semester ?? get_setting('semester', 'Ganjil');
$namaSekolah = $namaSekolah ?? get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$defaultPeran = $defaultPeran ?? (isset($_GET['peran']) && in_array($_GET['peran'], ['pengawas', 'panitia']) ? $_GET['peran'] : 'pengawas');

if (!isset($daftarGuru)) {
    $daftarGuru = dbFetchAll("SELECT id, nama, nip, jabatan FROM guru WHERE aktif = 1 ORDER BY nama ASC");
}
if (!isset($arsipPakta)) {
    $arsipPakta = dbFetchAll("SELECT id, peran, nama, nip, jabatan, tempat_dokumen, tanggal_surat, file_pdf, tanda_tangan, created_at FROM pakta_integritas ORDER BY id DESC");
}
if (!isset($tplPengawas)) {
    $tplPengawas = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = 'pengawas'");
}
if (!isset($tplPanitia)) {
    $tplPanitia = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = 'panitia'");
}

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

<style>
.role-cards-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
}
@media (max-width: 576px) {
    .role-cards-grid {
        grid-template-columns: 1fr;
        gap: 0.55rem;
    }
}
.role-card-label {
    border: 1.5px solid var(--border);
    border-radius: var(--radius-md);
    padding: 0.75rem 0.9rem;
    cursor: pointer;
    transition: all 0.18s ease;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    background: #FFFFFF;
}
.role-card-label:hover {
    border-color: #CBD5E1;
    background: #F8FAFC;
}
.role-card-label.selected {
    border-color: var(--primary);
    background: var(--primary-soft);
    box-shadow: 0 2px 8px rgba(79, 70, 229, 0.1);
}
.role-card-input {
    width: 17px;
    height: 17px;
    accent-color: var(--primary);
    cursor: pointer;
    flex-shrink: 0;
}
.role-card-title {
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--text-heading);
    display: block;
    line-height: 1.25;
}
.role-card-sub {
    font-size: 0.74rem;
    color: var(--text-muted);
    display: block;
    margin-top: 1px;
}

.pakta-sig-box {
    border: 1.5px dashed #CBD5E1;
    border-radius: var(--radius-sm);
    background: #FFFFFF;
    cursor: crosshair;
    position: relative;
    touch-action: none;
    overflow: hidden;
}
.pakta-sig-box canvas {
    display: block;
    width: 100%;
    height: 145px;
}

.pakta-identitas-table {
    width: 100%;
    margin-bottom: 8px;
    border-collapse: collapse;
}
.pakta-identitas-table td {
    padding: 2px 2px;
    vertical-align: top;
    font-size: 11pt;
    border: none;
}
.pakta-list-butir {
    margin: 6px 0 12px 0;
    padding-left: 22px;
}
.pakta-list-butir li {
    line-height: 1.38;
    margin-bottom: 5px;
    text-align: justify;
}
</style>

<!-- Mobile Tabs Switcher (Konsisten dengan Daftar Hadir & Berita Acara) -->
<div class="mobile-tabs">
    <button type="button" class="mobile-tab-btn active" data-tab="form">
        <i class="bi bi-pencil-square"></i> Formulir Input
    </button>
    <button type="button" class="mobile-tab-btn" data-tab="preview">
        <i class="bi bi-file-earmark-pdf"></i> Pratinjau Kertas A4
    </button>
</div>

<div class="split-layout">
    <!-- PANEL FORMULIR (KIRI) -->
    <div class="panel-form" id="panelForm">
        <form method="POST" action="/generate-pakta-integritas.php" id="formPakta">
            <?= csrf_field() ?>
            <input type="hidden" name="tanda_tangan" id="tanda_tangan_input" value="">

            <!-- 1. PILIH PERAN PENUGASAN -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="bi bi-person-badge"></i> 1. Pilih Peran Penugasan</span>
                </div>
                <div class="card-body">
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
            </div>

            <!-- 2. IDENTITAS DIRI & DOKUMEN -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="bi bi-person-vcard"></i> 2. Identitas & Dokumen</span>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label" for="nama_input">Nama Lengkap & Gelar <span class="required">*</span></label>
                        <input type="text" name="nama" id="nama_input" class="form-control input-guru-search" list="daftarGuruList"
                               placeholder="Ketik atau pilih nama guru..." required autocomplete="off">
                        <small class="form-text text-muted" style="font-size: 0.74rem; display: block; margin-top: 3px;">
                            Ketik atau pilih dari daftar guru yang terdaftar di database sistem.
                        </small>

                        <datalist id="daftarGuruList">
                            <?php foreach ($daftarGuru as $g): ?>
                                <option value="<?= htmlspecialchars($g['nama']) ?>" data-nip="<?= htmlspecialchars($g['nip'] ?: '-') ?>" data-jabatan="<?= htmlspecialchars($g['jabatan'] ?? '') ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="nip_input">NIP (Opsional)</label>
                        <input type="text" name="nip" id="nip_input" class="form-control"
                               placeholder="Otomatis terisi jika terdaftar di database...">
                    </div>

                    <div class="form-group" id="groupJabatanPanitia" style="<?= $defaultPeran === 'panitia' ? '' : 'display: none;' ?>">
                        <label class="form-label" for="jabatan_input">Jabatan dalam Panitia <span class="required">*</span></label>
                        <input type="text" name="jabatan" id="jabatan_input" class="form-control"
                               placeholder="Contoh: Ketua Panitia / Sekretaris / Anggota"
                               value="<?= $defaultPeran === 'panitia' ? '' : 'Guru Pengawas' ?>" <?= $defaultPeran === 'panitia' ? 'required' : '' ?>>
                    </div>

                    <div class="grid-2">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="tempat_input">Tempat / Kota Dokumen <span class="required">*</span></label>
                            <input type="text" name="tempat_dokumen" id="tempat_input" class="form-control"
                                   value="<?= htmlspecialchars($kotaDokumen) ?>" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="tanggal_input">Tanggal Surat <span class="required">*</span></label>
                            <input type="text" name="tanggal_surat" id="tanggal_input" class="form-control"
                                   value="<?= date('d F Y') ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. TANDA TANGAN DIGITAL -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="bi bi-pen"></i> 3. Tanda Tangan Digital</span>
                </div>
                <div class="card-body">
                    <label class="form-label">Goreskan Tanda Tangan pada Kotak di Bawah: <span class="required">*</span></label>
                    <div class="pakta-sig-box">
                        <canvas id="sigCanvas"></canvas>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.45rem;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="clearSignature()">
                            <i class="bi bi-arrow-counterclockwise"></i> Bersihkan / Ulangi
                        </button>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">
                            <i class="bi bi-fingerprint"></i> Sentuhan Jari / Mouse
                        </span>
                    </div>
                </div>
            </div>

            <!-- TOMBOL AKSI UTAMA (Konsisten dengan Daftar Hadir & Berita Acara) -->
            <div class="form-actions">
                <button type="submit" name="action" value="download" class="btn btn-primary" id="btnSubmitPakta" style="flex: 2; padding: 0.85rem; font-size: 0.95rem;">
                    <i class="bi bi-file-earmark-arrow-down"></i> Unduh PDF Pakta Integritas
                </button>
                <button type="submit" name="action" value="view" formtarget="_blank" class="btn btn-secondary" style="padding: 0.85rem;" title="Buka Pratinjau PDF di Tab Baru">
                    <i class="bi bi-box-arrow-up-right"></i> Tab Baru
                </button>
                <button type="button" class="btn btn-secondary" onclick="openArsipModal()" style="padding: 0.85rem;" title="Lihat Arsip Pakta Integritas">
                    <i class="bi bi-folder2-open"></i> Arsip
                </button>
                <button type="button" class="btn btn-secondary" onclick="confirmResetPaktaForm()" style="padding: 0.85rem;" title="Reset Formulir">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
            </div>
        </form>
    </div>

    <!-- PANEL PRATINJAU KERTAS A4 (KANAN) -->
    <div class="panel-preview" id="panelPreview">
        <div class="panel-preview-header" style="position: sticky; top: 0; z-index: 20; background: #253047; color: #ffffff; width: 100%; padding: 0.65rem 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; box-shadow: 0 2px 6px rgba(37, 48, 71, 0.15);">
            <div style="font-size: 0.85rem; font-weight: 700; display: flex; align-items: center; gap: 0.4rem;">
                <span><i class="bi bi-file-earmark-check"></i> Pratinjau Kertas A4 (Live Synchronized)</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.4rem;">
                <button type="button" id="btnZoomToggle" class="btn btn-sm" style="font-size: 0.75rem; padding: 3px 10px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.3); cursor: pointer;" onclick="togglePreviewFit()" title="Sesuaikan lebar halaman dengan layar">
                    <i class="bi bi-aspect-ratio"></i> Pas Lebar
                </button>
                <button type="button" class="btn btn-sm" style="font-size: 0.75rem; padding: 3px 10px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.3); cursor: pointer;" onclick="toggleFullscreen()" title="Layar Penuh">
                    <i class="bi bi-fullscreen"></i>
                </button>
            </div>
        </div>

        <div class="a4-wrapper" id="a4Wrapper" style="display: flex !important; flex-direction: column !important; align-items: center !important; justify-content: flex-start !important; width: 100% !important; gap: 30px !important; box-sizing: border-box !important;">
            <div class="a4-page" id="paperSimulasi" style="margin: 0 auto !important; width: 210mm !important; min-height: 297mm !important; box-sizing: border-box !important; flex-shrink: 0 !important;">
                <!-- KOP SURAT SEKOLAH -->
                <div style="margin-bottom: 8px;">
                    <?= render_kop_surat_html(false) ?>
                </div>

                <!-- JUDUL & SUBJUDUL -->
                <div class="doc-title" style="margin-bottom: 14px;">
                    <span id="pvJudul">PAKTA INTEGRITAS PENGAWAS RUANG</span><br>
                    <span id="pvSubjudul" style="font-size: 10.5pt;">KEGIATAN SUMATIF AKHIR SEMESTER (SAS) GANJIL TAHUN AJARAN <?= htmlspecialchars($tahunAjaran) ?></span>
                </div>

                <!-- IDENTITAS -->
                <p style="margin: 0 0 4px 0;">Saya yang bertanda tangan di bawah ini:</p>
                <table class="pakta-identitas-table">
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
                <ol class="pakta-list-butir" id="pvListButir"></ol>

                <!-- KALIMAT PENUTUP -->
                <p id="pvPenutup" style="text-align: justify; margin: 10px 0 16px 0;">-</p>

                <!-- TITIMANGSA & TANDA TANGAN -->
                <div style="float: right; width: 250px; text-align: center; margin-top: 10px;">
                    <div><span id="pvTempat"><?= htmlspecialchars($kotaDokumen) ?></span>, <span id="pvTanggal"><?= date('d F Y') ?></span></div>
                    <div id="pvLabelPembuat" style="margin-top: 2px;">Yang membuat pernyataan,</div>
                    <div style="height: 55px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                        <img id="pvSigImg" src="" style="max-height: 50px; max-width: 140px; display: none;" alt="Tanda Tangan Digital">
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

<!-- MODAL ARSIP PAKTA INTEGRITAS POPUP -->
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
            <div class="arsip-modal-controls">
                <div class="arsip-modal-search">
                    <div style="position: relative;">
                        <i class="bi bi-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.85rem;"></i>
                        <input type="text" id="arsipSearchInput" class="form-control form-control-sm" style="padding-left: 32px;"
                               placeholder="Cari nama guru, NIP, atau jabatan..." oninput="filterArsipTable()">
                    </div>
                </div>
                <div style="display: inline-flex; gap: 4px; flex-wrap: wrap;">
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

            <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #ffffff;">
                <div class="table-responsive" style="max-height: 50vh; overflow-y: auto; margin-bottom: 0;">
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

<script>
const templates = {
    pengawas: <?= json_encode($tplPengawas, JSON_UNESCAPED_UNICODE) ?>,
    panitia: <?= json_encode($tplPanitia, JSON_UNESCAPED_UNICODE) ?>
};
const teachersList = <?= json_encode($daftarGuru, JSON_UNESCAPED_UNICODE) ?>;
const paktaSemester = <?= json_encode($semester, JSON_UNESCAPED_UNICODE) ?>;
const paktaTahunAjaran = <?= json_encode($tahunAjaran, JSON_UNESCAPED_UNICODE) ?>;
const paktaNamaSekolah = <?= json_encode($namaSekolah, JSON_UNESCAPED_UNICODE) ?>;
let currentRole = <?= json_encode($defaultPeran) ?>;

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
    const tempatVal = document.getElementById('tempat_input').value.trim() || <?= json_encode($kotaDokumen) ?>;
    const tanggalVal = document.getElementById('tanggal_input').value.trim() || '<?= date('d F Y') ?>';
    const jabatanEl = document.getElementById('jabatan_input');
    const jabatanVal = currentRole === 'panitia'
        ? ((jabatanEl ? jabatanEl.value.trim() : '') || '-')
        : 'Guru Pengawas';

    function parseVars(str) {
        if (!str) return '';
        return str
            .replace(/\{semester\}/gi, paktaSemester)
            .replace(/\[semester\]/gi, paktaSemester)
            .replace(/\{tahun_ajaran\}/gi, paktaTahunAjaran)
            .replace(/\[tahun_ajaran\]/gi, paktaTahunAjaran)
            .replace(/\[nama_sekolah\]/gi, paktaNamaSekolah)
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

    const listEl = document.getElementById('pvListButir');
    listEl.innerHTML = '';
    const lines = (tpl.butir_ikrar || '').split('\n');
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

// Teacher Autocomplete
const namaInput = document.getElementById('nama_input');
const nipInput = document.getElementById('nip_input');
const jabatanInput = document.getElementById('jabatan_input');

if (namaInput) {
    namaInput.addEventListener('focus', function() {
        if (this.showPicker) { try { this.showPicker(); } catch (e) {} }
    });
    namaInput.addEventListener('input', function() {
        const val = this.value.trim().toLowerCase();
        const matched = teachersList.find(t => t.nama.trim().toLowerCase() === val);
        if (matched && matched.nip && matched.nip !== '-' && matched.nip !== '0') {
            nipInput.value = matched.nip;
        }
        updatePreview();
    });
}
if (nipInput) nipInput.addEventListener('input', updatePreview);
if (jabatanInput) jabatanInput.addEventListener('input', updatePreview);
if (document.getElementById('tempat_input')) document.getElementById('tempat_input').addEventListener('input', updatePreview);
if (document.getElementById('tanggal_input')) document.getElementById('tanggal_input').addEventListener('input', updatePreview);

// Digital Signature Canvas
const canvas = document.getElementById('sigCanvas');
const ctx = canvas.getContext('2d');
let isDrawing = false;
let hasSigned = false;

function resizeCanvas() {
    const rect = canvas.getBoundingClientRect();
    if (rect.width === 0 || rect.height === 0) return;
    canvas.width = rect.width * 2;
    canvas.height = rect.height * 2;
    ctx.setTransform(2, 0, 0, 2, 0, 0);
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 2.5;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
}

function getPos(e) {
    const rect = canvas.getBoundingClientRect();
    const clientX = e.touches ? e.touches[0].clientX : e.clientX;
    const clientY = e.touches ? e.touches[0].clientY : e.clientY;
    return { x: clientX - rect.left, y: clientY - rect.top };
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

function togglePreviewFit() {
    const wrapper = document.getElementById('a4Wrapper');
    if (wrapper) wrapper.classList.toggle('fit-width');
}

function toggleFullscreen() {
    const sim = document.getElementById('paperSimulasi');
    if (!document.fullscreenElement) {
        if (sim.requestFullscreen) sim.requestFullscreen();
        else if (sim.webkitRequestFullscreen) sim.webkitRequestFullscreen();
    } else {
        if (document.exitFullscreen) document.exitFullscreen();
    }
}

function confirmResetPaktaForm() {
    if (typeof window.showConfirmDialog === 'function') {
        window.showConfirmDialog('Apakah Anda yakin ingin mengosongkan kembali seluruh isian formulir Pakta Integritas?', function() {
            document.getElementById('formPakta').reset();
            clearSignature();
            selectRole('pengawas');
        }, 'Kosongkan Formulir', true);
    } else {
        document.getElementById('formPakta').reset();
        clearSignature();
        selectRole('pengawas');
    }
}

// Form validation
document.getElementById('formPakta').addEventListener('submit', function(e) {
    if (!hasSigned) {
        if (typeof window.showNotificationModal === 'function') {
            window.showNotificationModal('Silakan bubuhkan tanda tangan digital Anda terlebih dahulu pada kotak tanda tangan.', 'warning', 'Tanda Tangan Diperlukan');
        } else {
            alert('Silakan bubuhkan tanda tangan digital Anda terlebih dahulu pada kotak tanda tangan.');
        }
        e.preventDefault();
        return false;
    }
});

// Mobile Tabs Switcher (Identik dengan absensi.js & berita-acara.js)
document.addEventListener('DOMContentLoaded', function() {
    resizeCanvas();
    updatePreview();

    const tabBtns = document.querySelectorAll('.mobile-tab-btn');
    const panelForm = document.getElementById('panelForm');
    const panelPreview = document.getElementById('panelPreview');

    function syncMobileTabState() {
        if (window.innerWidth <= 1023) {
            const activeTab = document.querySelector('.mobile-tab-btn.active')?.getAttribute('data-tab') || 'form';
            if (activeTab === 'form') {
                if (panelForm) panelForm.style.display = 'block';
                if (panelPreview) panelPreview.style.display = 'none';
            } else {
                if (panelForm) panelForm.style.display = 'none';
                if (panelPreview) panelPreview.style.display = 'block';
            }
        } else {
            if (panelForm) panelForm.style.display = '';
            if (panelPreview) panelPreview.style.display = '';
        }
    }

    syncMobileTabState();
    window.addEventListener('resize', syncMobileTabState);

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const tab = this.getAttribute('data-tab');
            if (tab === 'form') {
                if (panelForm) panelForm.style.display = 'block';
                if (panelPreview) panelPreview.style.display = 'none';
            } else {
                if (panelForm) panelForm.style.display = 'none';
                if (panelPreview) panelPreview.style.display = 'block';
                updatePreview();
            }
        });
    });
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
</script>
