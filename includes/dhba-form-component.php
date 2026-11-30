<?php
// Reusable Component: Formulir & Pratinjau Terpadu Daftar Hadir & Berita Acara (DHBA)
// Digunakan di Web Publik (/dhba.php) dan Panel Admin (/admin/dhba.php)

if (!isset($templates)) {
    $templates = dbFetchAll("SELECT * FROM template_ujian WHERE aktif = 1 ORDER BY id DESC");
}
if (!isset($classes)) {
    $classes = dbFetchAll("SELECT * FROM kelas WHERE aktif = 1 ORDER BY CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END, nama_kelas ASC");
}
if (!isset($gurus)) {
    $gurus = dbFetchAll("SELECT * FROM guru WHERE aktif = 1 ORDER BY nama ASC");
}
if (!isset($mapels)) {
    $mapels = dbFetchAll("SELECT * FROM mapel WHERE aktif = 1 ORDER BY nama_mapel ASC");
}

$defaultTpl = $templates[0] ?? [
    'id' => 1,
    'nama_ujian' => 'Sumatif Akhir Semester (SAS) Ganjil',
    'tahun_ajaran' => '2026/2027'
];
$namaSekolah = $namaSekolah ?? get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$kopPath = $kopPath ?? get_setting('kop_image_path', 'assets/img/kop-header.png');
?>

<link rel="stylesheet" href="/assets/css/preview-a4.css?v=<?= file_exists(__DIR__ . '/../assets/css/preview-a4.css') ? filemtime(__DIR__ . '/../assets/css/preview-a4.css') : time() ?>">

<style>
    .preview-switch-bar {
        display: flex;
        align-items: center;
        background: #1e293b;
        padding: 3px;
        border-radius: 8px;
        gap: 3px;
    }

    .btn-preview-switch {
        background: transparent;
        border: none;
        color: #94a3b8;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .btn-preview-switch.active {
        background: #4f46e5;
        color: #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
    }

    .btn-preview-switch:hover:not(.active) {
        color: #f8fafc;
        background: rgba(255, 255, 255, 0.08);
    }

    .student-status-btn {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        padding: 3px 6px;
        font-size: 0.72rem;
        font-weight: 600;
        border-radius: 5px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .student-status-btn.active-Hadir {
        background: #ecfdf5;
        border-color: #10b981;
        color: #047857;
    }

    .student-status-btn.active-Dispensasi {
        background: #eff6ff;
        border-color: #3b82f6;
        color: #1d4ed8;
    }

    .student-status-btn.active-Izin {
        background: #fefce8;
        border-color: #facc15;
        color: #a16207;
    }

    .student-status-btn.active-Sakit {
        background: #fff7ed;
        border-color: #fb923c;
        color: #c2410c;
    }

    .student-status-btn.active-Tidak {
        background: #fef2f2;
        border-color: #ef4444;
        color: #b91c1c;
    }
</style>

<!-- Mobile Tabs Switcher (Formulir vs Pratinjau Kertas A4) -->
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
        <form id="formDHBA" method="POST" action="/generate-dhba.php" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="ttd_pengawas_1_data" id="ttd_pengawas_1_data">
            <input type="hidden" name="ttd_pengawas_2_data" id="ttd_pengawas_2_data">
            <input type="hidden" name="template_id" id="template_id" value="<?= $defaultTpl['id'] ?>">
            <input type="hidden" name="foto_base64_json" id="foto_base64_json">

            <!-- 1. IDENTITAS & JADWAL UJIAN -->
            <div class="card" style="position: relative; z-index: 30; overflow: visible !important;">
                <div class="card-header">
                    <span class="card-title"><i class="bi bi-calendar-event"></i> 1. Identitas & Jadwal Ujian</span>
                </div>
                <div class="card-body" style="overflow: visible !important;">
                    <?php if (!empty($templates)): ?>
                        <div class="form-group">
                            <label class="form-label" for="selectTemplate">Pilih Template Ujian</label>
                            <select id="selectTemplate" class="form-select" onchange="applyExamTemplate(this.value)">
                                <?php foreach ($templates as $t): ?>
                                    <option value="<?= $t['id'] ?>"
                                        data-nama="<?= htmlspecialchars($t['nama_ujian']) ?>"
                                        data-tahun="<?= htmlspecialchars($t['tahun_ajaran']) ?>"
                                        data-semester="Ganjil"
                                        <?= $t['id'] == $defaultTpl['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t['nama_ujian']) ?> (<?= htmlspecialchars($t['tahun_ajaran']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label" for="nama_ujian">Nama Ujian <span class="required">*</span></label>
                        <input type="text" name="nama_ujian" id="nama_ujian" class="form-control"
                            value="<?= htmlspecialchars($defaultTpl['nama_ujian']) ?>" required>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="tahun_ajaran">Tahun Ajaran <span class="required">*</span></label>
                            <input type="text" name="tahun_ajaran" id="tahun_ajaran" class="form-control"
                                value="<?= htmlspecialchars($defaultTpl['tahun_ajaran']) ?>" placeholder="Misal: 2026/2027" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="semester">Semester <span class="required">*</span></label>
                            <select name="semester" id="semester" class="form-select" required>
                                <option value="Ganjil" selected>Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="tanggal_ujian">Tanggal Pelaksanaan <span class="required">*</span></label>
                            <input type="date" name="tanggal_ujian" id="tanggal_ujian" class="form-control"
                                value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="mata_pelajaran">Mata Pelajaran <span class="required">*</span></label>
                            <input type="text" name="mata_pelajaran" id="mata_pelajaran" class="form-control input-mapel-search"
                                list="datalist_mapel" placeholder="Ketik atau pilih mata pelajaran..." autocomplete="off" required>
                            <datalist id="datalist_mapel">
                                <?php foreach ($mapels as $m): ?>
                                    <option value="<?= htmlspecialchars($m['nama_mapel']) ?>">
                                        <?= !empty($m['kode_mapel']) ? '[' . htmlspecialchars($m['kode_mapel']) . '] ' : '' ?><?= htmlspecialchars($m['nama_mapel']) ?><?= !empty($m['kelompok']) ? ' (' . htmlspecialchars($m['kelompok']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                    </div>

                    <?php
                    $timeSlots24 = [
                        '07:00', '07:15', '07:30', '07:45',
                        '08:00', '08:15', '08:30', '08:45',
                        '09:00', '09:15', '09:30', '09:45',
                        '10:00', '10:15', '10:30', '10:45',
                        '11:00', '11:15', '11:30', '11:45',
                        '12:00', '12:30', '13:00', '13:15',
                        '13:30', '13:45', '14:00', '14:15',
                        '14:30', '14:45', '15:00', '15:30', '16:00'
                    ];
                    ?>
                    <div class="jadwal-grid-row">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="sesi">Sesi Ujian</label>
                            <input type="text" name="sesi" id="sesi" class="form-control" placeholder="1" value="1" style="text-align: center;">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label" for="ruang">Ruang Ujian <span class="required">*</span></label>
                            <input type="text" name="ruang" id="ruang" class="form-control" placeholder="Contoh: Lab 1" value="Lab 1" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Waktu Mulai - Selesai (24 Jam) <span class="required">*</span></label>
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <div class="time-picker-wrapper" style="position: relative; flex: 1;">
                                    <input type="text" name="jam_mulai" id="jam_mulai" class="form-control time-input-24h" 
                                           value="07:30" maxlength="5" placeholder="07:30" autocomplete="off" required
                                           style="padding-right: 1.8rem; font-weight: 600; text-align: center; letter-spacing: 0.5px; cursor: pointer;"
                                           title="Klik untuk memilih jam atau ketik manual (format 24 jam)">
                                    <button type="button" class="btn-toggle-time" data-target="jam_mulai" tabindex="-1" aria-label="Pilih Jam Mulai"
                                            style="position: absolute; right: 4px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: #64748b; cursor: pointer; padding: 4px; display: flex; align-items: center;">
                                        <i class="bi bi-clock" style="font-size: 0.85rem;"></i>
                                    </button>
                                    <div id="popup_jam_mulai" class="time-24h-dropdown" style="display: none;">
                                        <div class="time-popup-content">
                                            <div class="time-popup-header"><i class="bi bi-clock-history"></i> PILIH JAM (24 JAM)</div>
                                            <div class="time-popup-grid">
                                                <?php foreach ($timeSlots24 as $slot): ?>
                                                    <button type="button" class="btn-time-slot <?= $slot === '07:30' ? 'is-active' : '' ?>" data-val="<?= $slot ?>"><?= $slot ?></button>
                                                <?php endforeach; ?>
                                            </div>
                                            <div style="font-size: 0.68rem; color: #64748b; text-align: center; margin-top: 5px; border-top: 1px solid #f1f5f9; padding-top: 4px;">
                                                Bisa diketik langsung format 24 jam
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <span style="font-weight: bold; color: var(--slate-600); flex-shrink: 0;">-</span>
                                <div class="time-picker-wrapper" style="position: relative; flex: 1;">
                                    <input type="text" name="jam_selesai" id="jam_selesai" class="form-control time-input-24h" 
                                           value="09:30" maxlength="5" placeholder="09:30" autocomplete="off" required
                                           style="padding-right: 1.8rem; font-weight: 600; text-align: center; letter-spacing: 0.5px; cursor: pointer;"
                                           title="Klik untuk memilih jam atau ketik manual (format 24 jam)">
                                    <button type="button" class="btn-toggle-time" data-target="jam_selesai" tabindex="-1" aria-label="Pilih Jam Selesai"
                                            style="position: absolute; right: 4px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: #64748b; cursor: pointer; padding: 4px; display: flex; align-items: center;">
                                        <i class="bi bi-clock" style="font-size: 0.85rem;"></i>
                                    </button>
                                    <div id="popup_jam_selesai" class="time-24h-dropdown" style="display: none;">
                                        <div class="time-popup-content">
                                            <div class="time-popup-header"><i class="bi bi-clock-history"></i> PILIH JAM (24 JAM)</div>
                                            <div class="time-popup-grid">
                                                <?php foreach ($timeSlots24 as $slot): ?>
                                                    <button type="button" class="btn-time-slot <?= $slot === '09:30' ? 'is-active' : '' ?>" data-val="<?= $slot ?>"><?= $slot ?></button>
                                                <?php endforeach; ?>
                                            </div>
                                            <div style="font-size: 0.68rem; color: #64748b; text-align: center; margin-top: 5px; border-top: 1px solid #f1f5f9; padding-top: 4px;">
                                                Bisa diketik langsung format 24 jam
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. PEMILIHAN KELAS & PRESENSI SISWA -->
            <div class="card" style="position: relative; z-index: 10;">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                    <span class="card-title"><i class="bi bi-people"></i> 2. Kelas & Kehadiran Peserta</span>
                    <button type="button" id="btnSetAllHadir" class="btn btn-secondary btn-sm" style="font-size: 0.76rem; padding: 3px 8px;">
                        <i class="bi bi-check2-all"></i> Set Semua Hadir
                    </button>
                </div>
                <div class="card-body">
                    <div class="form-group" style="position: relative;">
                        <label class="form-label" for="input_cari_kelas">
                            Pilih Kelas Ujian <span class="required">*</span>
                            <span style="font-weight: normal; font-size: 0.72rem; color: var(--text-muted);">(Ketik nama kelas atau pilih dari dropdown)</span>
                        </label>
                        <input type="hidden" name="nama_kelas" id="nama_kelas">
                        <select name="class_id" id="class_id" style="position: absolute; opacity: 0; pointer-events: none; height: 0; width: 0; margin: 0; padding: 0;" required>
                            <option value="">-- Pilih Kelas Aktif --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>" data-nama="<?= htmlspecialchars($c['nama_kelas']) ?>">
                                    <?= htmlspecialchars($c['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <!-- Custom Searchable Combobox -->
                        <div class="kelas-combobox" id="kelasCombobox" style="position: relative;">
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="text" id="input_cari_kelas" class="form-control"
                                    placeholder="-- Ketik untuk cari (misal: XII TKJ, DKV) atau pilih kelas --"
                                    autocomplete="off"
                                    style="padding-right: 2.5rem; background: #ffffff; cursor: pointer;">
                                <button type="button" id="btnToggleKelasDropdown" aria-label="Buka pilihan kelas" tabindex="-1"
                                    style="position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: transparent; border: none; color: #64748b; cursor: pointer; padding: 6px; display: flex; align-items: center; justify-content: center;">
                                    <i class="bi bi-chevron-down" id="iconChevronKelas" style="font-size: 0.85rem; transition: transform 0.2s ease;"></i>
                                </button>
                            </div>

                            <!-- Dropdown Popup Menu -->
                            <div id="kelasDropdownMenu" class="combobox-menu"
                                style="display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0; max-height: 250px; overflow-y: auto; background: #ffffff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15); z-index: 1050; padding: 4px;">
                                <?php
                                $groupedClasses = [];
                                foreach ($classes as $c) {
                                    $groupedClasses[$c['tingkat']][] = $c;
                                }
                                foreach ($groupedClasses as $tingkat => $items):
                                ?>
                                    <div class="combobox-group-title" style="padding: 6px 10px; font-size: 0.72rem; font-weight: 700; color: #4f46e5; background: #f8fafc; border-radius: 4px; margin-top: 4px;">
                                        TINGKAT <?= htmlspecialchars($tingkat) ?>
                                    </div>
                                    <?php foreach ($items as $c): ?>
                                        <div class="combobox-item-class"
                                            data-id="<?= $c['id'] ?>"
                                            data-nama="<?= htmlspecialchars($c['nama_kelas']) ?>"
                                            data-tingkat="<?= htmlspecialchars($c['tingkat']) ?>"
                                            style="padding: 7px 10px; font-size: 0.84rem; color: #1e293b; cursor: pointer; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; transition: background 0.15s ease;">
                                            <span>
                                                <i class="bi bi-mortarboard-fill" style="color: #6366f1; margin-right: 6px; font-size: 0.85rem;"></i>
                                                <strong><?= htmlspecialchars($c['nama_kelas']) ?></strong>
                                            </span>
                                            <span style="font-size: 0.72rem; color: #64748b; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">
                                                <?= htmlspecialchars($c['program_keahlian'] ?? 'Kejuruan') ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                                <div id="kelasNotFound" style="display: none; padding: 12px; text-align: center; color: var(--text-muted); font-size: 0.82rem;">
                                    Tidak ada kelas yang cocok dengan kata kunci.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Indikator Loading -->
                    <div id="studentLoading" style="display: none; text-align: center; padding: 1.25rem; color: var(--primary);">
                        <i class="bi bi-arrow-repeat spin"></i> Memuat daftar peserta ujian...
                    </div>

                    <!-- Container Input Siswa -->
                    <div id="studentsContainer" style="max-height: 280px; overflow-y: auto; border: 1px solid var(--border); border-radius: 8px; padding: 0.5rem; background: #fafafa;">
                        <div style="text-align: center; color: var(--text-muted); padding: 1.5rem; font-size: 0.85rem;">
                            <i class="bi bi-person-lines-fill" style="font-size: 1.5rem; display: block; margin-bottom: 0.35rem; opacity: 0.5;"></i>
                            Silakan pilih kelas di atas untuk memuat daftar siswa.
                        </div>
                    </div>

                    <!-- Rekapitulasi Presensi Live -->
                    <div style="background: var(--slate-50); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0.65rem 0.85rem; margin-top: 0.65rem;">
                        <div style="font-weight: 700; font-size: 0.8rem; color: var(--text-heading); margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                            <i class="bi bi-pie-chart" style="color: var(--primary);"></i> Sinkronisasi Rekap Kehadiran:
                        </div>
                        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; font-size: 0.8rem;">
                            <span>Hadir: <strong id="rekapHadirForm">0</strong></span>
                            <span>Dispensasi: <strong id="rekapDispensasiForm">0</strong></span>
                            <span>Izin: <strong id="rekapIzinForm">0</strong></span>
                            <span>Sakit: <strong id="rekapSakitForm">0</strong></span>
                            <span>Tidak Hadir: <strong id="rekapTidakHadirForm" style="color: var(--danger);">0</strong></span>
                            <span>Total Siswa: <strong id="rekapTotalForm">0</strong></span>
                        </div>
                    </div>

                    <!-- Hidden Inputs Sinkron Berita Acara -->
                    <input type="hidden" name="peserta_seharusnya" id="peserta_seharusnya" value="0">
                    <input type="hidden" name="peserta_hadir" id="peserta_hadir" value="0">
                    <input type="hidden" name="peserta_tidak_hadir" id="peserta_tidak_hadir" value="0">
                </div>
            </div>

            <!-- 3. KELENGKAPAN BERITA ACARA -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="bi bi-file-earmark-richtext"></i> 3. Kelengkapan Berita Acara & Foto</span>
                </div>
                <div class="card-body">
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="blangko_berita_acara">Blangko Berita Acara (Eks)</label>
                            <input type="number" name="blangko_berita_acara" id="blangko_berita_acara" class="form-control" value="1" min="1">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="blangko_daftar_hadir">Blangko Daftar Hadir (Eks)</label>
                            <input type="number" name="blangko_daftar_hadir" id="blangko_daftar_hadir" class="form-control" value="1" min="1">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="catatan_pelaksanaan">Catatan / Kejadian Khusus Selama Ujian</label>
                        <textarea name="catatan_pelaksanaan" id="catatan_pelaksanaan" class="form-control" rows="2" placeholder="Pelaksanaan ujian berjalan tertib, aman, dan lancar tanpa kendala teknis.">Pelaksanaan ujian berjalan tertib, aman, dan lancar tanpa kendala teknis.</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="foto_kegiatan">Unggah Foto Dokumentasi Pelaksanaan (Maksimal 4 Foto)</label>
                        <input type="file" name="foto_kegiatan[]" id="foto_kegiatan" class="form-control" accept="image/*" multiple>
                        <div class="form-hint">Dapat memilih langsung dari kamera HP atau galeri. Foto otomatis dikompresi agar proses unduh cepat.</div>
                    </div>

                    <div id="fotoPreviewBox" style="display: none; margin-top: 0.65rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem;">
                            <span style="font-size: 0.8rem; font-weight: 600; color: var(--slate-700);">
                                Foto Terpilih (<span id="fotoCount">0</span>/4):
                            </span>
                            <button type="button" id="btnClearPhotos" class="btn btn-secondary btn-sm" style="padding: 2px 7px; font-size: 0.74rem;">
                                <i class="bi bi-trash"></i> Hapus Foto
                            </button>
                        </div>
                        <div id="fotoThumbnailsList" style="display: flex; gap: 0.5rem; flex-wrap: wrap;"></div>
                    </div>
                </div>
            </div>

            <!-- 4. IDENTITAS & TANDA TANGAN PENGAWAS -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title"><i class="bi bi-pen"></i> 4. Identitas & Tanda Tangan Pengawas</span>
                </div>
                <div class="card-body">
                    <div class="grid-2">
                        <div>
                            <h4 style="font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--primary);">
                                <i class="bi bi-person-check-fill"></i> Pengawas I
                            </h4>
                            <div class="form-group">
                                <label class="form-label" for="nama_pengawas_1">
                                    Nama Lengkap <span class="required">*</span>
                                    <span style="font-weight: normal; font-size: 0.72rem; color: var(--text-muted);">(Ketik/pilih guru)</span>
                                </label>
                                <input type="text" name="nama_pengawas_1" id="nama_pengawas_1" list="list_guru_pengawas"
                                    class="form-control input-guru-search"
                                    placeholder="Ketik untuk mencari atau pilih guru..."
                                    autocomplete="off" required
                                    oninput="handleGuruSearch(1, this)"
                                    onchange="handleGuruSearch(1, this)">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="nip_pengawas_1">NIP (Opsional)</label>
                                <input type="text" name="nip_pengawas_1" id="nip_pengawas_1" class="form-control" placeholder="19800101... atau -">
                            </div>
                        </div>

                        <div>
                            <h4 style="font-size: 0.85rem; margin-bottom: 0.35rem; color: var(--primary);">
                                <i class="bi bi-person-check"></i> Pengawas II
                            </h4>
                            <div class="form-group">
                                <label class="form-label" for="nama_pengawas_2">
                                    Nama Lengkap (Opsional)
                                    <span style="font-weight: normal; font-size: 0.72rem; color: var(--text-muted);">(Ketik/pilih guru)</span>
                                </label>
                                <input type="text" name="nama_pengawas_2" id="nama_pengawas_2" list="list_guru_pengawas"
                                    class="form-control input-guru-search"
                                    placeholder="Ketik untuk mencari atau pilih guru..."
                                    autocomplete="off"
                                    oninput="handleGuruSearch(2, this)"
                                    onchange="handleGuruSearch(2, this)">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="nip_pengawas_2">NIP (Opsional)</label>
                                <input type="text" name="nip_pengawas_2" id="nip_pengawas_2" class="form-control" placeholder="19850202... atau -">
                            </div>
                        </div>
                    </div>

                    <datalist id="list_guru_pengawas">
                        <?php foreach ($gurus as $g): ?>
                            <option value="<?= htmlspecialchars($g['nama']) ?>">NIP: <?= htmlspecialchars($g['nip'] ?: '-') ?></option>
                        <?php endforeach; ?>
                    </datalist>

                    <!-- Pilihan Mode Tanda Tangan -->
                    <div style="background: var(--slate-50); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0.65rem 0.85rem; margin: 0.65rem 0;">
                        <label class="form-label" style="font-weight: 700; margin-bottom: 0.35rem;">Metode Tanda Tangan Pengawas:</label>
                        <div style="display: flex; gap: 1.25rem;">
                            <label style="display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; font-size: 0.82rem;">
                                <input type="radio" name="signature_mode" value="digital" checked>
                                <span>Gores Tanda Tangan Digital (Di Layar HP/Mouse)</span>
                            </label>
                            <label style="display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; font-size: 0.82rem;">
                                <input type="radio" name="signature_mode" value="manual">
                                <span>Tanda Tangan Pena Basah Manual (Setelah Dicetak)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Kotak Canvas Tanda Tangan Digital -->
                    <div id="canvasContainer">
                        <div class="grid-2">
                            <div>
                                <label class="form-label">Tanda Tangan Pengawas I:</label>
                                <div class="signature-box" style="border: 1.5px dashed #cbd5e1; border-radius: 6px; background: #fff;">
                                    <canvas id="canvas_ttd_pengawas_1" style="width: 100%; height: 115px; display: block;"></canvas>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 3px;">
                                    <button type="button" id="btnClearTtd1" class="btn btn-secondary btn-sm" style="font-size: 0.72rem; padding: 2px 7px;"><i class="bi bi-eraser"></i> Bersihkan</button>
                                    <span style="font-size: 0.7rem; color: var(--text-muted);">Sentuhan / mouse</span>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Tanda Tangan Pengawas II:</label>
                                <div class="signature-box" style="border: 1.5px dashed #cbd5e1; border-radius: 6px; background: #fff;">
                                    <canvas id="canvas_ttd_pengawas_2" style="width: 100%; height: 115px; display: block;"></canvas>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 3px;">
                                    <button type="button" id="btnClearTtd2" class="btn btn-secondary btn-sm" style="font-size: 0.72rem; padding: 2px 7px;"><i class="bi bi-eraser"></i> Bersihkan</button>
                                    <span style="font-size: 0.7rem; color: var(--text-muted);">Sentuhan / mouse</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="manualSignNotice" style="display: none; background: #eff6ff; border: 1px solid #bfdbfe; padding: 0.65rem 0.85rem; border-radius: 6px; font-size: 0.8rem; color: #1e40af; margin-top: 0.5rem;">
                        <i class="bi bi-info-circle-fill" style="margin-right: 0.35rem;"></i> <strong>Mode Manual Dipilih:</strong> Dokumen PDF akan menyediakan kolom tanda tangan kosong untuk dibubuhi tanda tangan pena basah setelah dicetak.
                    </div>
                </div>
            </div>

            <!-- TOMBOL AKSI UTAMA DHBA -->
            <div class="form-actions" style="display: flex; gap: 0.75rem; align-items: center; margin-top: 1.15rem;">
                <button type="submit" id="btnSimpanDHBA" class="btn btn-primary" style="flex: 2; padding: 0.85rem 1.25rem; font-size: 1rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);">
                    <i class="bi bi-floppy-fill"></i> Simpan DHBA
                </button>
                <button type="button" class="btn btn-secondary" onclick="confirmResetDHBAForm()" style="padding: 0.85rem 1.25rem; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 0.4rem;" title="Reset Formulir">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
            </div>
        </form>
    </div>

    <!-- PANEL PRATINJAU KERTAS A4 (KANAN) -->
    <div class="panel-preview" id="panelPreview">
        <div class="panel-preview-header" style="position: sticky; top: 0; z-index: 20; background: #253047; color: #ffffff; width: 100%; padding: 0.55rem 0.85rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.45rem; box-shadow: 0 2px 6px rgba(37, 48, 71, 0.15);">
            <!-- Switcher Tombol: Daftar Hadir vs Berita Acara -->
            <div class="preview-switch-bar">
                <button type="button" class="btn-preview-switch active" id="btnSwitchDH" onclick="switchA4Preview('dh')">
                    <i class="bi bi-clipboard-check"></i> Daftar Hadir
                </button>
                <button type="button" class="btn-preview-switch" id="btnSwitchBA" onclick="switchA4Preview('ba')">
                    <i class="bi bi-file-earmark-text"></i> Berita Acara
                </button>
            </div>

            <!-- Tombol Pas Lebar / 100% Scaler A4 -->
            <div style="display: flex; align-items: center; gap: 0.35rem;">
                <button type="button" id="btnZoomToggle" class="btn btn-sm" style="font-size: 0.75rem; padding: 2px 8px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.3); cursor: pointer;" onclick="togglePreviewFit()" title="Sesuaikan lebar halaman dengan layar">
                    <i class="bi bi-aspect-ratio"></i> Pas Lebar
                </button>
                <button type="button" class="btn btn-sm" style="font-size: 0.75rem; padding: 2px 8px; background: rgba(255,255,255,0.15); color: #ffffff; border: 1px solid rgba(255,255,255,0.3); cursor: pointer;" onclick="toggleFullscreen()" title="Layar Penuh">
                    <i class="bi bi-fullscreen"></i>
                </button>
            </div>
        </div>

        <div class="a4-wrapper" id="a4Wrapper">
            <!-- ============================================ -->
            <!-- DOKUMEN 1: PRATINJAU A4 DAFTAR HADIR        -->
            <!-- ============================================ -->
            <div id="previewDHContainer" style="width: 100%;">
                <div class="a4-page" id="a4PageDH">
                    <!-- KOP SURAT SEKOLAH -->
                    <div id="pvDHKopSurat">
                        <?= render_kop_surat_html(false) ?>
                    </div>

                    <!-- JUDUL DOKUMEN -->
                    <div class="doc-title" style="text-align: center; font-size: 11.5pt; font-weight: bold; text-transform: uppercase; margin: 10px 0 12px 0; line-height: 1.3;">
                        DAFTAR HADIR PESERTA UJIAN<br>
                        <span id="pvDHNamaUjian">SUMATIF AKHIR SEMESTER (SAS) GANJIL</span><br>
                        TAHUN AJARAN <span id="pvDHTahunAjaran">2026/2027</span>
                    </div>

                    <!-- METADATA UJIAN -->
                    <table class="meta-table" style="width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10pt;">
                        <tr>
                            <td style="width: 16%;">Hari / Tanggal</td>
                            <td style="width: 2%;">:</td>
                            <td style="width: 38%;"><strong id="pvDHHariTanggal">-</strong></td>
                            <td style="width: 14%;">Kelas</td>
                            <td style="width: 2%;">:</td>
                            <td style="width: 28%;"><strong id="pvDHKelas">-</strong></td>
                        </tr>
                        <tr>
                            <td>Mata Pelajaran</td>
                            <td>:</td>
                            <td><strong id="pvDHMataPelajaran">-</strong></td>
                            <td>Sesi / Ruang</td>
                            <td>:</td>
                            <td><span id="pvDHSesi">1</span> / <span id="pvDHRuang">Lab 1</span></td>
                        </tr>
                        <tr>
                            <td>Waktu Ujian</td>
                            <td>:</td>
                            <td><span id="pvDHWaktu">07:30 - 09:30 WITA</span></td>
                            <td>Semester</td>
                            <td>:</td>
                            <td><span id="pvDHSemester">Ganjil</span></td>
                        </tr>
                    </table>

                    <!-- TABEL SISWA -->
                    <table class="attendance-table" style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 15px;">
                        <thead>
                            <tr>
                                <th style="width: 35px; border: 1px solid #000; padding: 4px; background: #f1f5f9; text-align: center;">No</th>
                                <th style="width: 85px; border: 1px solid #000; padding: 4px; background: #f1f5f9; text-align: center;">NIS</th>
                                <th style="border: 1px solid #000; padding: 4px; background: #f1f5f9;">Nama Peserta Didik</th>
                                <th style="width: 100px; border: 1px solid #000; padding: 4px; background: #f1f5f9; text-align: center;">Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody id="pvDHStudentTbody">
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 2rem; color: #666; border: 1px solid #000;">
                                    (Silakan pilih kelas pada formulir di sebelah kiri)
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- REKAPITULASI KEHADIRAN -->
                    <div class="rekap-box" style="margin-top: 10px; font-size: 10pt;">
                        <div style="font-weight: bold; font-size: 9.5pt;">Rekapitulasi Kehadiran:</div>
                        <table class="rekap-table" style="border-collapse: collapse; margin-top: 4px; font-size: 9pt;">
                            <tr>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;">Hadir</td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;">Dispensasi</td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;">Izin</td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;">Sakit</td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;">Tidak Hadir</td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center; background: #f1f5f9;"><strong>Total Siswa</strong></td>
                            </tr>
                            <tr>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;"><strong id="pvDHRekapHadir">0</strong></td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;"><strong id="pvDHRekapDispensasi">0</strong></td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;"><strong id="pvDHRekapIzin">0</strong></td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;"><strong id="pvDHRekapSakit">0</strong></td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center;"><strong id="pvDHRekapTidakHadir" style="color: red;">0</strong></td>
                                <td style="border: 1px solid #000; padding: 3px 8px; text-align: center; background: #f1f5f9;"><strong id="pvDHRekapTotal">0</strong></td>
                            </tr>
                        </table>
                    </div>

                    <!-- AREA TANDA TANGAN PENGAWAS (DH) -->
                    <div class="signature-section" style="width: 100%; margin-top: 25px; font-size: 10pt;">
                        <div class="signature-row" style="display: flex; justify-content: space-between;">
                            <div class="signature-col" id="pvDHColPengawas2" style="width: 45%; text-align: center; display: none;">
                                <div>Pengawas II,</div>
                                <div class="signature-space" style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                    <img id="pvDHSignImg2" style="display: none; max-height: 55px; max-width: 150px;" alt="TTD Pengawas 2">
                                </div>
                                <div class="signature-name" id="pvDHNamaPengawas2" style="font-weight: bold; text-decoration: underline;">Pengawas II</div>
                                <div class="signature-nip" id="pvDHNipPengawas2" style="font-size: 9pt;">NIP. -</div>
                            </div>
                            <div class="signature-col" id="pvDHColPengawas1" style="width: 45%; text-align: center; margin-left: auto;">
                                <div>Pengawas I,</div>
                                <div class="signature-space" style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                    <img id="pvDHSignImg1" style="display: none; max-height: 55px; max-width: 150px;" alt="TTD Pengawas 1">
                                </div>
                                <div class="signature-name" id="pvDHNamaPengawas1" style="font-weight: bold; text-decoration: underline;">Pengawas I</div>
                                <div class="signature-nip" id="pvDHNipPengawas1" style="font-size: 9pt;">NIP. -</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================ -->
            <!-- DOKUMEN 2: PRATINJAU A4 BERITA ACARA        -->
            <!-- ============================================ -->
            <div id="previewBAContainer" style="width: 100%; display: none;">
                <!-- HALAMAN 1 BERITA ACARA -->
                <div class="a4-page" id="a4PageBA1" style="margin-bottom: 25px;">
                    <!-- KOP SURAT SEKOLAH -->
                    <div id="pvBAKopSurat">
                        <?= render_kop_surat_html(false) ?>
                    </div>

                    <!-- JUDUL DOKUMEN -->
                    <div class="doc-title" id="pvBAJudulDoc" style="text-align: center; font-size: 11.5pt; font-weight: bold; text-transform: uppercase; margin: 10px 0 14px 0; line-height: 1.3;">
                        BERITA ACARA<br>
                        PENYELENGGARAAN SUMATIF AKHIR SEMESTER (SAS) GANJIL<br>
                        TAHUN AJARAN <span id="pvBATahunAjaran">2026/2027</span>
                    </div>

                    <!-- REDAKSI BERITA ACARA -->
                    <div id="pvBABeritaAcaraContent" style="font-size: 10.5pt; line-height: 1.6; text-align: justify; margin: 15px 0;">
                    </div>

                    <!-- AREA TANDA TANGAN PENGAWAS (BA HAL 1) -->
                    <div class="signature-section" style="margin-top: 30px;">
                        <div class="signature-row" style="display: flex; justify-content: space-between;">
                            <div class="signature-col" id="pvBAColPengawas2" style="width: 45%; text-align: center; display: none;">
                                <div>Pengawas II,</div>
                                <div class="signature-space" style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                    <img id="pvBASignImg2" style="display: none; max-height: 55px; max-width: 150px;" alt="TTD Pengawas 2">
                                </div>
                                <div class="signature-name" id="pvBANamaPengawas2" style="font-weight: bold; text-decoration: underline;">Pengawas II</div>
                                <div class="signature-nip" id="pvBANipPengawas2" style="font-size: 9pt;">NIP. -</div>
                            </div>
                            <div class="signature-col" id="pvBAColPengawas1" style="width: 45%; text-align: center; margin-left: auto;">
                                <div>Pengawas I,</div>
                                <div class="signature-space" style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                    <img id="pvBASignImg1" style="display: none; max-height: 55px; max-width: 150px;" alt="TTD Pengawas 1">
                                </div>
                                <div class="signature-name" id="pvBANamaPengawas1" style="font-weight: bold; text-decoration: underline;">Pengawas I</div>
                                <div class="signature-nip" id="pvBANipPengawas1" style="font-size: 9pt;">NIP. -</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- HALAMAN 2 BERITA ACARA: LAMPIRAN FOTO DOKUMENTASI -->
                <div class="a4-page" id="a4PageBA2">
                    <div id="pvBAKopSurat_Page2" style="margin-bottom: 8px;">
                        <?= render_kop_surat_html(false) ?>
                    </div>

                    <div class="doc-title" style="text-align: center; font-size: 11pt; font-weight: bold; margin: 6px 0 10px 0;">
                        LAMPIRAN BUKTI PELAKSANAAN UJIAN
                    </div>

                    <div style="border-bottom: 1.5px solid #000; padding-bottom: 6px; margin-bottom: 14px; font-size: 9.5pt; line-height: 1.45;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 55%; vertical-align: top;">
                                    <strong>Nama Ujian:</strong> <span id="pvBALpNamaUjian">-</span><br>
                                    <strong>Mata Pelajaran:</strong> <span id="pvBALpMapel">-</span>
                                </td>
                                <td style="width: 45%; vertical-align: top;">
                                    <strong>Kelas / Ruang:</strong> <span id="pvBALpKelas">-</span> / <span id="pvBALpRuang">-</span><br>
                                    <strong>Hari / Tanggal:</strong> <span id="pvBALpTanggal">-</span>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- GRID FOTO LIVE PREVIEW -->
                    <div id="pvBAFotoGrid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-bottom: 25px;">
                        <div style="grid-column: 1 / -1; text-align: center; padding: 30px; color: #64748b; border: 1px dashed #cbd5e1; border-radius: 6px;">
                            (Belum ada foto dokumentasi yang diunggah)
                        </div>
                    </div>

                    <!-- AREA TANDA TANGAN PENGAWAS (BA HAL 2) -->
                    <div class="signature-section" style="margin-top: 25px;">
                        <div class="signature-row" style="display: flex; justify-content: space-between;">
                            <div class="signature-col" id="pvBAColPengawas2_Page2" style="width: 45%; text-align: center; display: none;">
                                <div>Pengawas II,</div>
                                <div class="signature-space" style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                    <img id="pvBASignImg2_Page2" style="display: none; max-height: 55px; max-width: 150px;" alt="TTD Pengawas 2">
                                </div>
                                <div class="signature-name" id="pvBANamaPengawas2_Page2" style="font-weight: bold; text-decoration: underline;">Pengawas II</div>
                                <div class="signature-nip" id="pvBANipPengawas2_Page2" style="font-size: 9pt;">NIP. -</div>
                            </div>
                            <div class="signature-col" id="pvBAColPengawas1_Page2" style="width: 45%; text-align: center; margin-left: auto;">
                                <div>Pengawas I,</div>
                                <div class="signature-space" style="height: 60px; display: flex; align-items: center; justify-content: center; margin: 4px 0;">
                                    <img id="pvBASignImg1_Page2" style="display: none; max-height: 55px; max-width: 150px;" alt="TTD Pengawas 1">
                                </div>
                                <div class="signature-name" id="pvBANamaPengawas1_Page2" style="font-weight: bold; text-decoration: underline;">Pengawas I</div>
                                <div class="signature-nip" id="pvBANipPengawas1_Page2" style="font-size: 9pt;">NIP. -</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL POPUP SUKSES SIMPAN & UNDUH HASIL DHBA -->
<div class="arsip-modal-backdrop" id="modalSuccessDHBA" style="display: none;" onclick="if(event.target === this) closeDHBAModal()">
    <div class="arsip-modal-box" style="max-width: 540px;" role="dialog" aria-modal="true" aria-labelledby="modalDHSuccessTitle">
        <div class="arsip-modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 1.1rem 1.25rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 42px; height: 42px; border-radius: 50%; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.45rem; flex-shrink: 0; border: 1.5px solid #a7f3d0;">
                    <i class="bi bi-check-lg"></i>
                </div>
                <div>
                    <h3 id="modalDHSuccessTitle" class="arsip-modal-title" style="font-size: 1.12rem; color: #0f172a; margin: 0 0 2px 0;">
                        Dokumen DHBA Berhasil Disimpan!
                    </h3>
                    <div class="arsip-modal-sub" id="modalDHSubTitle" style="color: #64748b; font-size: 0.8rem;">
                        Data presensi & berita acara telah tercatat resmi di sistem database.
                    </div>
                </div>
            </div>
            <button type="button" class="version-modal-close" onclick="closeDHBAModal()" aria-label="Tutup Dialog">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="arsip-modal-body" style="padding: 1.25rem;">
            <!-- Ringkasan Sesi -->
            <div style="background: #f1f5f9; border-left: 4px solid #4f46e5; border-radius: 6px; padding: 0.65rem 0.85rem; margin-bottom: 1.15rem; font-size: 0.82rem; color: #334155;">
                <div style="display: grid; grid-template-columns: auto 1fr; gap: 2px 8px;">
                    <span style="color: #64748b;">Kelas:</span>
                    <strong id="modalDHKelas">-</strong>
                    <span style="color: #64748b;">Mata Pelajaran:</span>
                    <strong id="modalDHMapel">-</strong>
                    <span style="color: #64748b;">Tanggal Ujian:</span>
                    <span id="modalDHTanggal">-</span>
                </div>
            </div>

            <div style="font-size: 0.82rem; font-weight: 700; color: #1e293b; margin-bottom: 0.65rem; display: flex; align-items: center; gap: 0.35rem;">
                <i class="bi bi-cloud-arrow-down" style="color: #4f46e5; font-size: 1rem;"></i> Silakan Pilih Dokumen yang Ingin Diunduh:
            </div>

            <!-- 3 Tombol Download Sesuai Permintaan User -->
            <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                <!-- 1. Download Paket DHBA (.ZIP) -->
                <a href="#" id="modalBtnDownloadZip" class="btn btn-primary" target="_blank" style="padding: 0.85rem 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; text-decoration: none; box-shadow: 0 2px 6px rgba(79, 70, 229, 0.2);">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 36px; height: 36px; border-radius: 6px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                            <i class="bi bi-file-earmark-zip-fill"></i>
                        </div>
                        <div style="text-align: left;">
                            <div style="font-weight: 800; font-size: 0.95rem; line-height: 1.2;">Download Paket DHBA (.ZIP)</div>
                            <div style="font-size: 0.74rem; opacity: 0.9; font-weight: normal;">Daftar Hadir PDF + Berita Acara PDF + Foto Lampiran</div>
                        </div>
                    </div>
                    <i class="bi bi-download" style="font-size: 1.15rem;"></i>
                </a>

                <!-- 2. Download Berita Acara (PDF) -->
                <a href="#" id="modalBtnDownloadBA" class="btn" target="_blank" style="background: #0284c7; color: #ffffff; padding: 0.75rem 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; text-decoration: none; border: none;">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 36px; height: 36px; border-radius: 6px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                        <div style="text-align: left;">
                            <div style="font-weight: 700; font-size: 0.92rem; line-height: 1.2;">Download Berita Acara (PDF)</div>
                            <div style="font-size: 0.74rem; opacity: 0.9; font-weight: normal;">Format 2 Halaman A4 Resmi & Lampiran Dokumentasi</div>
                        </div>
                    </div>
                    <i class="bi bi-download" style="font-size: 1.15rem;"></i>
                </a>

                <!-- 3. Download Daftar Hadir (PDF) -->
                <a href="#" id="modalBtnDownloadDH" class="btn" target="_blank" style="background: #059669; color: #ffffff; padding: 0.75rem 1rem; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; text-decoration: none; border: none;">
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 36px; height: 36px; border-radius: 6px; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                            <i class="bi bi-clipboard-check-fill"></i>
                        </div>
                        <div style="text-align: left;">
                            <div style="font-weight: 700; font-size: 0.92rem; line-height: 1.2;">Download Daftar Hadir (PDF)</div>
                            <div style="font-size: 0.74rem; opacity: 0.9; font-weight: normal;">Lembar Presensi Peserta Ujian Resmi Format A4</div>
                        </div>
                    </div>
                    <i class="bi bi-download" style="font-size: 1.15rem;"></i>
                </a>
            </div>
        </div>

        <div class="arsip-modal-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; background: #f8fafc; padding: 0.75rem 1.25rem;">
            <a href="<?= isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] ? '/admin/arsip-dhba.php' : '/arsip.php' ?>" class="btn btn-secondary btn-sm" style="font-size: 0.8rem; padding: 0.4rem 0.85rem;">
                <i class="bi bi-archive"></i> Buka Arsip DHBA
            </a>
            <div style="display: flex; gap: 0.45rem;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="resetAndCloseDHBAModal()" style="font-size: 0.8rem; padding: 0.4rem 0.85rem;">
                    <i class="bi bi-plus-circle"></i> Buat Baru
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeDHBAModal()" style="font-size: 0.8rem; padding: 0.4rem 0.85rem;">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.EXAM_TEMPLATES = <?= json_encode($templates, JSON_UNESCAPED_UNICODE) ?>;
    window.SCHOOL_NAME = <?= json_encode($namaSekolah, JSON_UNESCAPED_UNICODE) ?>;
    window.GURU_DATA = <?= json_encode(array_column($gurus, 'nip', 'nama'), JSON_UNESCAPED_UNICODE) ?>;

    function openDHBAModal() {
        const modal = document.getElementById('modalSuccessDHBA');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    function closeDHBAModal() {
        const modal = document.getElementById('modalSuccessDHBA');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    }

    function resetAndCloseDHBAModal() {
        closeDHBAModal();
        const form = document.getElementById('formDHBA');
        if (form) form.reset();
        window.location.reload();
    }

    function showModalDownloadDHBA(data) {
        document.getElementById('modalDHKelas').textContent = data.nama_kelas || '-';
        document.getElementById('modalDHMapel').textContent = data.mata_pelajaran || '-';
        document.getElementById('modalDHTanggal').textContent = data.tanggal_ujian || '-';

        const btnZip = document.getElementById('modalBtnDownloadZip');
        const btnBA = document.getElementById('modalBtnDownloadBA');
        const btnDH = document.getElementById('modalBtnDownloadDH');

        if (btnZip && data.url_zip) btnZip.href = data.url_zip;
        if (btnBA && data.url_ba) btnBA.href = data.url_ba;
        if (btnDH && data.url_dh) btnDH.href = data.url_dh;

        openDHBAModal();
    }

    function handleGuruSearch(num, el) {
        const val = el.value.trim();
        if (window.GURU_DATA && window.GURU_DATA.hasOwnProperty(val)) {
            const nipInput = document.getElementById('nip_pengawas_' + num);
            if (nipInput) {
                const nipVal = window.GURU_DATA[val];
                nipInput.value = (nipVal && nipVal !== '-') ? nipVal : '';
                nipInput.dispatchEvent(new Event('input', {
                    bubbles: true
                }));
            }
        }
    }

    function toggleFullscreen() {
        const sim = document.getElementById('a4Wrapper');
        if (!sim) return;
        if (!document.fullscreenElement) {
            if (sim.requestFullscreen) sim.requestFullscreen();
            else if (sim.webkitRequestFullscreen) sim.webkitRequestFullscreen();
        } else {
            if (document.exitFullscreen) document.exitFullscreen();
        }
    }

    function confirmResetDHBAForm() {
        window.showConfirmDialog('Apakah Anda yakin ingin mengosongkan kembali seluruh isian formulir Daftar Hadir & Berita Acara?', function() {
            document.getElementById('formDHBA').reset();
            window.location.reload();
        }, 'Kosongkan Formulir', true);
    }

    // =========================================================
    // Inisialisasi Kontrol DHBA: Combobox Kelas & Waktu 24 Jam
    // =========================================================
    (function() {
        function initDHBAControls() {
            // --- 1. COMBOBOX KELAS UJIAN ---
            const inputCari = document.getElementById('input_cari_kelas');
            const btnToggleKelas = document.getElementById('btnToggleKelasDropdown');
            const menuKelas = document.getElementById('kelasDropdownMenu');
            const chevronKelas = document.getElementById('iconChevronKelas');
            const selectKelas = document.getElementById('class_id');
            const inputNamaKelas = document.getElementById('nama_kelas');
            const notFoundKelas = document.getElementById('kelasNotFound');

            if (inputCari && menuKelas && selectKelas) {
                const items = menuKelas.querySelectorAll('.combobox-item-class');
                const groups = menuKelas.querySelectorAll('.combobox-group-title');

                function openKelasMenu() {
                    menuKelas.style.display = 'block';
                    if (chevronKelas) chevronKelas.style.transform = 'rotate(180deg)';
                }

                function closeKelasMenu() {
                    menuKelas.style.display = 'none';
                    if (chevronKelas) chevronKelas.style.transform = 'rotate(0deg)';
                }

                function toggleKelasMenu() {
                    if (menuKelas.style.display === 'block') {
                        closeKelasMenu();
                    } else {
                        filterKelas('');
                        openKelasMenu();
                    }
                }

                function filterKelas(query) {
                    const q = query.toLowerCase().trim();
                    let visibleCount = 0;

                    items.forEach(item => {
                        const nama = (item.getAttribute('data-nama') || '').toLowerCase();
                        const tingkat = (item.getAttribute('data-tingkat') || '').toLowerCase();
                        if (!q || nama.includes(q) || tingkat.includes(q)) {
                            item.style.display = 'flex';
                            visibleCount++;
                        } else {
                            item.style.display = 'none';
                        }
                    });

                    groups.forEach(g => {
                        let next = g.nextElementSibling;
                        let groupHasVisible = false;
                        while (next && next.classList.contains('combobox-item-class')) {
                            if (next.style.display !== 'none') {
                                groupHasVisible = true;
                                break;
                            }
                            next = next.nextElementSibling;
                        }
                        g.style.display = groupHasVisible ? 'block' : 'none';
                    });

                    if (notFoundKelas) {
                        notFoundKelas.style.display = visibleCount === 0 ? 'block' : 'none';
                    }
                }

                function selectClass(id, nama) {
                    inputCari.value = nama;
                    selectKelas.value = id;
                    if (inputNamaKelas) inputNamaKelas.value = nama;
                    selectKelas.dispatchEvent(new Event('change', { bubbles: true }));
                    closeKelasMenu();
                }

                inputCari.addEventListener('click', function(e) {
                    e.stopPropagation();
                    openKelasMenu();
                });

                inputCari.addEventListener('focus', function(e) {
                    openKelasMenu();
                });

                if (btnToggleKelas) {
                    btnToggleKelas.addEventListener('click', function(e) {
                        e.stopPropagation();
                        toggleKelasMenu();
                    });
                }

                inputCari.addEventListener('input', function() {
                    openKelasMenu();
                    filterKelas(this.value);

                    const typed = this.value.trim().toLowerCase();
                    const exact = Array.from(items).find(i => 
                        (i.getAttribute('data-nama') || '').toLowerCase() === typed
                    );
                    if (exact) {
                        selectKelas.value = exact.getAttribute('data-id');
                        if (inputNamaKelas) inputNamaKelas.value = exact.getAttribute('data-nama');
                        selectKelas.dispatchEvent(new Event('change', { bubbles: true }));
                    } else if (!typed) {
                        selectKelas.value = '';
                        if (inputNamaKelas) inputNamaKelas.value = '';
                        selectKelas.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });

                items.forEach(item => {
                    item.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const id = this.getAttribute('data-id');
                        const nama = this.getAttribute('data-nama');
                        selectClass(id, nama);
                    });

                    item.addEventListener('mouseenter', function() {
                        this.style.background = '#eef2ff';
                    });
                    item.addEventListener('mouseleave', function() {
                        this.style.background = '';
                    });
                });
            }

            // --- 2. KONTROL WAKTU 24 JAM (KLIK INPUT LANGSUNG MUNCUL POPUP & MANUAL) ---
            ['jam_mulai', 'jam_selesai'].forEach(fieldId => {
                const input = document.getElementById(fieldId);
                const popup = document.getElementById('popup_' + fieldId);
                const wrapper = input ? input.closest('.time-picker-wrapper') : null;
                if (!input || !popup) return;

                function openTimePopup() {
                    document.querySelectorAll('.time-24h-dropdown').forEach(p => {
                        if (p !== popup) p.style.display = 'none';
                    });
                    popup.style.display = 'block';

                    const curVal = input.value.trim();
                    popup.querySelectorAll('.btn-time-slot').forEach(b => {
                        b.classList.toggle('is-active', b.getAttribute('data-val') === curVal);
                    });
                }

                function closeTimePopup() {
                    popup.style.display = 'none';
                }

                // KLIK INPUT ATAU FOCUS: LANGSUNG BUKA DROPDOWN WAKTU 24 JAM
                input.addEventListener('click', function(e) {
                    e.stopPropagation();
                    openTimePopup();
                });

                input.addEventListener('focus', function(e) {
                    openTimePopup();
                });

                // KLIK TOMBOL IKON JAM
                const btn = wrapper ? wrapper.querySelector('.btn-toggle-time') : null;
                if (btn) {
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        if (popup.style.display === 'block') {
                            closeTimePopup();
                        } else {
                            openTimePopup();
                        }
                    });
                }

                // KLIK SLOT WAKTU DARI DROPDOWN
                popup.addEventListener('click', function(e) {
                    const slotBtn = e.target.closest('.btn-time-slot');
                    if (slotBtn) {
                        e.stopPropagation();
                        input.value = slotBtn.getAttribute('data-val');
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                        closeTimePopup();
                    }
                });

                // INPUT MANUAL 24 JAM (FORMAT OTOMATIS)
                input.addEventListener('input', function(e) {
                    let val = this.value.replace(/[^0-9:]/g, '');
                    if (/^\d{2}$/.test(val) && e.inputType !== 'deleteContentBackward') {
                        val = val + ':';
                    } else if (/^\d{3}$/.test(val)) {
                        val = val.slice(0, 2) + ':' + val.slice(2);
                    }
                    this.value = val.slice(0, 5);
                });

                // NORMALISASI SAAT BLUR
                input.addEventListener('blur', function() {
                    let val = this.value.trim();
                    if (!val) return;
                    if (/^\d{1,2}$/.test(val)) {
                        let h = parseInt(val, 10);
                        if (h > 23) h = 23;
                        this.value = String(h).padStart(2, '0') + ':00';
                    } else if (/^(\d{1,2})[.:](\d{1,2})$/.test(val)) {
                        const parts = val.split(/[.:]/);
                        let h = Math.min(23, Math.max(0, parseInt(parts[0], 10)));
                        let m = Math.min(59, Math.max(0, parseInt(parts[1], 10)));
                        this.value = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
                    } else if (!/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/.test(val)) {
                        this.value = fieldId === 'jam_mulai' ? '07:30' : '09:30';
                    }
                    this.dispatchEvent(new Event('input', { bubbles: true }));
                    this.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });

            // GLOBAL CLICK: TUTUP DROPDOWN JIKA KLIK DI LUAR
            document.addEventListener('click', function(e) {
                if (!e.target.closest('#kelasCombobox')) {
                    const menuKelas = document.getElementById('kelasDropdownMenu');
                    const chevronKelas = document.getElementById('iconChevronKelas');
                    if (menuKelas) menuKelas.style.display = 'none';
                    if (chevronKelas) chevronKelas.style.transform = 'rotate(0deg)';
                }
                if (!e.target.closest('.time-picker-wrapper')) {
                    document.querySelectorAll('.time-24h-dropdown').forEach(p => p.style.display = 'none');
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initDHBAControls);
        } else {
            initDHBAControls();
        }
    })();
</script>
<script src="/assets/js/signature-pad.js"></script>
<script src="/assets/js/dhba.js?v=<?= time() ?>"></script>