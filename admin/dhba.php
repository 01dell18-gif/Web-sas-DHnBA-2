<?php
$pageTitle = 'Formulir Daftar Hadir & Berita Acara (DHBA)';
require_once __DIR__ . '/../config/functions.php';
require_admin();

$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$logoPath = get_setting('logo_path', 'storage/uploads/logo/logo_default.png');
$kopPath = get_setting('kop_image_path', 'assets/img/kop-header.png');

$templates = dbFetchAll("SELECT * FROM template_ujian WHERE aktif = 1 ORDER BY id DESC");
$classes = dbFetchAll("SELECT * FROM kelas WHERE aktif = 1 ORDER BY tingkat DESC, nama_kelas ASC");
$gurus = dbFetchAll("SELECT * FROM guru WHERE aktif = 1 ORDER BY nama ASC");
$mapels = dbFetchAll("SELECT * FROM mapel WHERE aktif = 1 ORDER BY nama_mapel ASC");

$defaultTpl = $templates[0] ?? [
    'id' => 1,
    'nama_ujian' => 'Sumatif Akhir Semester (SAS) Ganjil',
    'tahun_ajaran' => '2026/2027'
];

require_once __DIR__ . '/layout_header.php';
?>

<div style="margin-bottom: 1.25rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h2 style="font-size: 1.35rem; font-weight: 700; color: #0f172a; margin: 0 0 0.25rem 0;">
                <i class="bi bi-file-earmark-diff-fill" style="color: var(--primary);"></i> Daftar Hadir & Berita Acara Terpadu
            </h2>
            <p style="font-size: 0.85rem; color: #64748b; margin: 0;">
                Satu kali pengisian formulir untuk menghasilkan lembar Daftar Hadir Peserta dan Berita Acara Ujian sekaligus.
            </p>
        </div>
        <div>
            <a href="/admin/arsip-dhba.php" class="btn btn-secondary btn-sm">
                <i class="bi bi-archive"></i> Buka Arsip DHBA
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/dhba-form-component.php'; ?>

<?php
require_once __DIR__ . '/layout_footer.php';
?>
