<?php
$pageTitle = 'Arsip Pakta Integritas';
require_once __DIR__ . '/../config/functions.php';
require_admin();

// Handle Delete Action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $record = dbFetch("SELECT * FROM pakta_integritas WHERE id = :id", ['id' => $id]);
        if ($record) {
            // Delete physical file if exists
            if (!empty($record['file_pdf'])) {
                $filePath = __DIR__ . '/../' . $record['file_pdf'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }
            dbDelete('pakta_integritas', 'id = :id', ['id' => $id]);
            log_activity('DELETE_PAKTA_INTEGRITAS', "Menghapus pakta integritas ID #{$id} ({$record['nama']} - {$record['peran']})");
            set_flash('success', "Dokumen Pakta Integritas {$record['nama']} berhasil dihapus.");
        }
        header('Location: /admin/arsip-pakta.php');
        exit;
    }
}

// Filters
$filterPeran = trim($_GET['peran'] ?? '');
$search = trim($_GET['q'] ?? '');

$whereSql = "1=1";
$params = [];

if ($filterPeran !== '' && in_array($filterPeran, ['pengawas', 'panitia'])) {
    $whereSql .= " AND peran = :peran";
    $params['peran'] = $filterPeran;
}

if ($search !== '') {
    $whereSql .= " AND (nama LIKE :q OR nip LIKE :q OR tempat_dokumen LIKE :q)";
    $params['q'] = '%' . $search . '%';
}

$records = dbFetchAll("SELECT * FROM pakta_integritas WHERE {$whereSql} ORDER BY id DESC", $params);

// Stat counts
$totalPakta = (int)dbValue("SELECT COUNT(*) FROM pakta_integritas");
$totalPengawas = (int)dbValue("SELECT COUNT(*) FROM pakta_integritas WHERE peran = 'pengawas'");
$totalPanitia = (int)dbValue("SELECT COUNT(*) FROM pakta_integritas WHERE peran = 'panitia'");
$totalBerttd = (int)dbValue("SELECT COUNT(*) FROM pakta_integritas WHERE tanda_tangan IS NOT NULL AND tanda_tangan != ''");

require_once __DIR__ . '/layout_header.php';
?>

<!-- Page Header Card -->
<div class="page-header-card">
    <div class="page-header-content">
        <div class="page-header-icon-box">
            <i class="bi bi-archive-fill"></i>
        </div>
        <div>
            <h1 class="page-header-title">Arsip Pakta Integritas</h1>
            <p class="page-header-subtitle">
                Rekapitulasi seluruh dokumen Pakta Integritas Pengawas Ruang dan Panitia Pelaksana SAS yang telah tersimpan di sistem.
            </p>
        </div>
    </div>
    <div class="page-header-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <a href="/pakta-integritas.php" target="_blank" class="btn btn-primary btn-sm" title="Buka Formulir Pengisian Pakta Integritas Baru">
            <i class="bi bi-plus-lg"></i> <span>Isi Pakta Baru</span>
        </a>
        <a href="/admin/template-pakta.php" class="btn btn-outline-secondary btn-sm" title="Edit Template Dokumen">
            <i class="bi bi-gear"></i> <span>Pengaturan Template</span>
        </a>
    </div>
</div>

<!-- Stat Cards -->
<div class="stats-grid">
    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #4f46e5, #6366f1);"></div>
        <div class="stat-icon stat-icon-indigo">
            <i class="bi bi-folder-check"></i>
        </div>
        <div>
            <div class="stat-value"><?= $totalPakta ?></div>
            <div class="stat-label">Total Arsip Dokumen</div>
            <span class="stat-meta-pill" style="background: #eef2ff; color: #4338ca;">
                <i class="bi bi-check-circle"></i> Tersimpan di DB
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #0284c7, #38bdf8);"></div>
        <div class="stat-icon stat-icon-sky">
            <i class="bi bi-person-badge-fill"></i>
        </div>
        <div>
            <div class="stat-value"><?= $totalPengawas ?></div>
            <div class="stat-label">Pengawas Ruang</div>
            <span class="stat-meta-pill" style="background: #f0f9ff; color: #0284c7;">
                Guru Pengawas
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #059669, #10b981);"></div>
        <div class="stat-icon" style="background: linear-gradient(135deg, #ecfdf5, #d1fae5); color: #059669;">
            <i class="bi bi-people-fill"></i>
        </div>
        <div>
            <div class="stat-value"><?= $totalPanitia ?></div>
            <div class="stat-label">Panitia Pelaksana</div>
            <span class="stat-meta-pill" style="background: #ecfdf5; color: #059669;">
                Kepanitiaan SAS
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #8b5cf6, #a78bfa);"></div>
        <div class="stat-icon" style="background: linear-gradient(135deg, #f5f3ff, #ede9fe); color: #7c3aed;">
            <i class="bi bi-pen-fill"></i>
        </div>
        <div>
            <div class="stat-value"><?= $totalBerttd ?></div>
            <div class="stat-label">Bertanda Tangan Digital</div>
            <span class="stat-meta-pill" style="background: #f5f3ff; color: #7c3aed;">
                Terverifikasi Valid
            </span>
        </div>
    </div>
</div>

<!-- Filter & Search Card -->
<div class="card" style="margin-bottom: 1.25rem;">
    <div class="card-body" style="padding: 1rem 1.25rem;">
        <form method="GET" action="/admin/arsip-pakta.php" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <div style="flex: 1; min-width: 200px;">
                <input type="text" name="q" class="form-control form-control-sm" 
                       placeholder="Cari nama guru, NIP, atau kota..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div style="min-width: 180px;">
                <select name="peran" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Semua Kategori Peran --</option>
                    <option value="pengawas" <?= $filterPeran === 'pengawas' ? 'selected' : '' ?>>Pengawas Ruang</option>
                    <option value="panitia" <?= $filterPeran === 'panitia' ? 'selected' : '' ?>>Panitia Pelaksana</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="bi bi-search"></i> Cari
            </button>
            <?php if ($search !== '' || $filterPeran !== ''): ?>
                <a href="/admin/arsip-pakta.php" class="btn btn-secondary btn-sm">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tabel Arsip Pakta Integritas -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <span class="card-title">Daftar Dokumen Pakta Integritas (<?= count($records) ?>)</span>
    </div>
    <div class="card-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="width: 130px;">Tanggal</th>
                        <th style="width: 150px;">Peran</th>
                        <th>Nama Lengkap</th>
                        <th style="width: 170px;">NIP</th>
                        <th>Jabatan</th>
                        <th style="width: 90px; text-align: center;">TTD Digital</th>
                        <th style="width: 135px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                <i class="bi bi-inbox" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                                Belum ada dokumen Pakta Integritas yang tersimpan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $idx => $r): ?>
                            <tr>
                                <td style="text-align: center; color: var(--text-muted);"><?= $idx + 1 ?></td>
                                <td>
                                    <span style="font-size: 0.85rem; font-weight: 600; color: #334155;">
                                        <?= htmlspecialchars($r['tanggal_surat']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($r['peran'] === 'panitia'): ?>
                                        <span class="badge" style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; font-weight: 600;">
                                            <i class="bi bi-people-fill"></i> Panitia Pelaksana
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-weight: 600;">
                                            <i class="bi bi-person-badge"></i> Pengawas Ruang
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($r['nama']) ?></strong>
                                </td>
                                <td>
                                    <span style="font-family: monospace; font-size: 0.86rem; color: #475569;">
                                        <?= htmlspecialchars($r['nip'] ?: '-') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($r['jabatan']) ?></td>
                                <td style="text-align: center;">
                                    <?php if (!empty($r['tanda_tangan'])): ?>
                                        <span class="badge" style="background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0;" title="Tanda tangan digital tersimpan">
                                            <i class="bi bi-check-circle-fill"></i> Ada
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #f1f5f9; color: #64748b;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <div class="action-btn-group">
                                        <a href="/generate-pakta-integritas.php?id=<?= $r['id'] ?>&action=view" target="_blank" 
                                           class="btn-icon-action btn-icon-edit" style="color: #2563eb; border-color: #bfdbfe;" title="Lihat / Pratinjau PDF">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="/generate-pakta-integritas.php?id=<?= $r['id'] ?>&action=download" 
                                           class="btn-icon-action" style="color: #059669; border-color: #a7f3d0;" title="Unduh Berkas PDF">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <form method="POST" action="/admin/arsip-pakta.php" style="display: inline; margin: 0;"
                                              onsubmit="return confirm('Hapus dokumen pakta integritas atas nama <?= htmlspecialchars($r['nama'], ENT_QUOTES) ?>?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                            <button type="submit" class="btn-icon-action btn-icon-delete" title="Hapus Dokumen">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/layout_footer.php'; ?>
