<?php
$pageTitle = 'Rekap Kehadiran Harian per Tingkat';
require_once __DIR__ . '/../config/functions.php';
require_admin();

$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$kopPath = get_setting('kop_image_path', 'assets/img/kop-header.png');

// 1. Parameter Filter
// Cari tanggal terbaru yang ada di database absensi jika tanggal tidak disetel
$latestDateInDb = dbValue("SELECT tanggal_ujian FROM absensi ORDER BY tanggal_ujian DESC LIMIT 1");
$filterTanggal = $_GET['tanggal'] ?? ($latestDateInDb ?: date('Y-m-d'));
$filterTingkat = $_GET['tingkat'] ?? 'all';
$filterKelas = $_GET['class_id'] ?? 'all';
$filterStatus = $_GET['status_tampil'] ?? 'tidak_hadir'; // Default: Hanya yang Tidak Hadir (S, I, D, A)
$filterMapel = $_GET['mapel'] ?? 'all';

// Ambil daftar kelas untuk filter dropdown
$classesList = dbFetchAll("SELECT * FROM kelas WHERE aktif = 1 ORDER BY tingkat ASC, nama_kelas ASC");

// Ambil daftar mapel untuk filter dropdown
$mapelsList = dbFetchAll("SELECT DISTINCT mata_pelajaran FROM absensi WHERE tanggal_ujian = :tgl ORDER BY mata_pelajaran ASC", ['tgl' => $filterTanggal]);
if (empty($mapelsList)) {
    $mapelsList = dbFetchAll("SELECT nama_mapel as mata_pelajaran FROM mapel WHERE aktif = 1 ORDER BY nama_mapel ASC");
}

// 2. Query Sesi Ujian pada Tanggal Terpilih
$sqlWhere = "WHERE tanggal_ujian = :tgl";
$params = ['tgl' => $filterTanggal];

if ($filterTingkat !== 'all' && !empty($filterTingkat)) {
    $sqlWhere .= " AND tingkat = :tingkat";
    $params['tingkat'] = $filterTingkat;
}

if ($filterKelas !== 'all' && !empty($filterKelas)) {
    $sqlWhere .= " AND class_id = :class_id";
    $params['class_id'] = (int)$filterKelas;
}

if ($filterMapel !== 'all' && !empty($filterMapel)) {
    $sqlWhere .= " AND mata_pelajaran = :mapel";
    $params['mapel'] = $filterMapel;
}

$sessions = dbFetchAll("SELECT * FROM absensi {$sqlWhere} ORDER BY tingkat ASC, nama_kelas ASC, sesi ASC, jam_mulai ASC", $params);

// 3. Kalkulasi Statistik 7 Kartu Metrik
$statTotalPeserta = 0;
$statHadir = 0;
$statSakit = 0;
$statIzin = 0;
$statDispensasi = 0;
$statAlpha = 0;
$distinctClasses = [];
$totalSesi = count($sessions);

foreach ($sessions as $sess) {
    $statTotalPeserta += (int)($sess['total_peserta'] ?? 0);
    $statHadir += (int)($sess['peserta_hadir'] ?? 0);
    $statSakit += (int)($sess['peserta_sakit'] ?? 0);
    $statIzin += (int)($sess['peserta_izin'] ?? 0);
    $statDispensasi += (int)($sess['peserta_dispensasi'] ?? 0);
    $statAlpha += (int)($sess['peserta_tidak_hadir'] ?? 0);
    $distinctClasses[$sess['class_id']] = true;
}

$statTotalTidakHadir = $statSakit + $statIzin + $statDispensasi + $statAlpha;
$countKelas = count($distinctClasses);

$persenHadir = $statTotalPeserta > 0 ? round(($statHadir / $statTotalPeserta) * 100, 1) : 0;
$persenTidakHadir = $statTotalPeserta > 0 ? round(($statTotalTidakHadir / $statTotalPeserta) * 100, 1) : 0;

// 4. Ekstrak Data Siswa Perorangan
$studentRows = [];

foreach ($sessions as $sess) {
    $studentsData = json_decode($sess['data_siswa'] ?? '[]', true) ?: [];
    
    // Jika data_siswa kosong namun sesi tercatat ada yang sakit/tidak hadir, ambil siswa dari tabel siswa
    if (empty($studentsData) && ($sess['peserta_sakit'] > 0 || $sess['peserta_tidak_hadir'] > 0 || $sess['peserta_izin'] > 0 || $sess['peserta_dispensasi'] > 0)) {
        $dbSiswa = dbFetchAll("SELECT id, nis, nama FROM siswa WHERE class_id = :cid ORDER BY nama ASC", ['cid' => $sess['class_id']]);
        $remainingSakit = (int)$sess['peserta_sakit'];
        $remainingIzin = (int)$sess['peserta_izin'];
        $remainingDisp = (int)$sess['peserta_dispensasi'];
        $remainingAlpha = (int)$sess['peserta_tidak_hadir'];
        
        foreach ($dbSiswa as $st) {
            $status = 'Hadir';
            if ($remainingAlpha > 0) { $status = 'Tidak Hadir'; $remainingAlpha--; }
            elseif ($remainingSakit > 0) { $status = 'Sakit'; $remainingSakit--; }
            elseif ($remainingIzin > 0) { $status = 'Izin'; $remainingIzin--; }
            elseif ($remainingDisp > 0) { $status = 'Dispensasi'; $remainingDisp--; }
            
            $studentsData[] = [
                'id' => $st['id'],
                'nis' => $st['nis'],
                'nama' => $st['nama'],
                'status' => $status
            ];
        }
    }

    foreach ($studentsData as $st) {
        $stStatus = trim($st['status'] ?? 'Hadir');
        
        // Filter Status Tampil
        $include = false;
        if ($filterStatus === 'tidak_hadir') {
            // Hanya yang Tidak Hadir (Sakit, Izin, Dispensasi, Alpha/Tidak Hadir)
            $include = ($stStatus !== 'Hadir');
        } elseif ($filterStatus === 'all') {
            $include = true;
        } elseif ($filterStatus === 'Sakit') {
            $include = ($stStatus === 'Sakit');
        } elseif ($filterStatus === 'Izin') {
            $include = ($stStatus === 'Izin');
        } elseif ($filterStatus === 'Dispensasi') {
            $include = ($stStatus === 'Dispensasi');
        } elseif ($filterStatus === 'Alpha' || $filterStatus === 'Tidak Hadir') {
            $include = ($stStatus === 'Tidak Hadir' || $stStatus === 'Alpha');
        } elseif ($filterStatus === 'Hadir') {
            $include = ($stStatus === 'Hadir');
        }

        if ($include) {
            $waktuSesi = trim($sess['jam_mulai'] . ' - ' . $sess['jam_selesai']);
            if (empty($waktuSesi) || $waktuSesi === ' - ') {
                $waktuSesi = "Sesi " . ($sess['sesi'] ?: '1');
            }

            $studentRows[] = [
                'nis' => $st['nis'] ?: '-',
                'nama' => $st['nama'],
                'nama_kelas' => $sess['nama_kelas'],
                'tingkat' => $sess['tingkat'],
                'mata_pelajaran' => $sess['mata_pelajaran'],
                'jam_sesi' => $waktuSesi,
                'ruang' => $sess['ruang'] ?: '-',
                'status' => $stStatus
            ];
        }
    }
}

// 5. Aksi: Ekspor Excel
if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    $filename = "Rekap_Kehadiran_Harian_" . str_replace('-', '', $filterTanggal) . ".xls";
    while (ob_get_level()) { ob_end_clean(); }
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"{$filename}\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    $labelTingkat = ($filterTingkat === 'all') ? 'SEMUA TINGKAT' : "TINGKAT {$filterTingkat}";
    $labelKelas = ($filterKelas === 'all') ? 'SEMUA KELAS' : "KELAS ID {$filterKelas}";
    $labelTgl = date('d F Y', strtotime($filterTanggal));

    echo "<!DOCTYPE html><html><head><meta charset=\"UTF-8\"><style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 10pt; }
        th, td { border: 1px solid #000; padding: 6px 8px; }
        th { background: #e2e8f0; font-weight: bold; }
        .center { text-align: center; }
        .header-title { font-size: 14pt; font-weight: bold; text-align: center; margin-bottom: 4px; }
        .header-sub { font-size: 11pt; text-align: center; margin-bottom: 12px; }
    </style></head><body>";

    echo "<div class='header-title'>" . htmlspecialchars($namaSekolah) . "</div>";
    echo "<div class='header-title'>REKAP KEHADIRAN HARIAN PER TINGKAT</div>";
    echo "<div class='header-sub'>Tanggal: {$labelTgl} | Tingkat: {$labelTingkat} | Kelas: {$labelKelas}</div>";

    echo "<table style='margin-bottom: 15px;'>";
    echo "<tr style='background: #f1f5f9; font-weight: bold;'>
            <td class='center'>Total Peserta</td>
            <td class='center'>Hadir</td>
            <td class='center'>Sakit (S)</td>
            <td class='center'>Izin (I)</td>
            <td class='center'>Dispensasi (D)</td>
            <td class='center'>Alpha (A)</td>
            <td class='center'>Total Tidak Hadir</td>
          </tr>";
    echo "<tr>
            <td class='center'>{$statTotalPeserta} ({$countKelas} Kelas • {$totalSesi} Sesi)</td>
            <td class='center'>{$statHadir} ({$persenHadir}%)</td>
            <td class='center'>{$statSakit}</td>
            <td class='center'>{$statIzin}</td>
            <td class='center'>{$statDispensasi}</td>
            <td class='center'>{$statAlpha}</td>
            <td class='center'>{$statTotalTidakHadir} ({$persenTidakHadir}%)</td>
          </tr>";
    echo "</table>";

    echo "<table>";
    echo "<thead><tr>
            <th style='width: 40px;'>NO</th>
            <th style='width: 90px;'>NIS</th>
            <th>NAMA SISWA</th>
            <th>KELAS</th>
            <th>MATA PELAJARAN</th>
            <th>JAM / SESI</th>
            <th>RUANG</th>
            <th>STATUS</th>
          </tr></thead><tbody>";

    if (empty($studentRows)) {
        echo "<tr><td colspan='8' class='center' style='padding: 20px; color: #666;'>Tidak ada siswa yang tercatat pada kriteria filter ini.</td></tr>";
    } else {
        $no = 1;
        foreach ($studentRows as $r) {
            echo "<tr>
                    <td class='center'>{$no}</td>
                    <td class='center'>'{$r['nis']}</td>
                    <td>" . htmlspecialchars($r['nama']) . "</td>
                    <td>" . htmlspecialchars($r['nama_kelas']) . "</td>
                    <td>" . htmlspecialchars($r['mata_pelajaran']) . "</td>
                    <td class='center'>" . htmlspecialchars($r['jam_sesi']) . "</td>
                    <td class='center'>" . htmlspecialchars($r['ruang']) . "</td>
                    <td class='center'><strong>" . htmlspecialchars($r['status']) . "</strong></td>
                  </tr>";
            $no++;
        }
    }
    echo "</tbody></table></body></html>";
    exit;
}

// 6. Label Heading Box
$headingTingkat = ($filterTingkat === 'all') ? 'SEMUA' : htmlspecialchars($filterTingkat);
$headingKelas = 'SEMUA KELAS';
if ($filterKelas !== 'all') {
    foreach ($classesList as $c) {
        if ((string)$c['id'] === (string)$filterKelas) {
            $headingKelas = htmlspecialchars($c['nama_kelas']);
            break;
        }
    }
}

require_once __DIR__ . '/layout_header.php';
?>

<style>
/* Styling Kartu Metrik Sesuai Screenshot */
.harian-stats-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 0.75rem;
    margin-bottom: 1.25rem;
}
.harian-stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.85rem 0.75rem;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    position: relative;
    overflow: hidden;
    text-align: center;
}
.harian-stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
}
.card-accent-blue::before { background: #3b82f6; }
.card-accent-green::before { background: #10b981; }
.card-accent-amber::before { background: #f59e0b; }
.card-accent-yellow::before { background: #eab308; }
.card-accent-sky::before { background: #0284c7; }
.card-accent-red::before { background: #ef4444; }
.card-accent-purple::before { background: #8b5cf6; }

.harian-stat-label {
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 0.25rem;
}
.harian-stat-val {
    font-size: 1.55rem;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 0.2rem;
    color: #0f172a;
}
.harian-stat-sub {
    font-size: 0.72rem;
    color: #64748b;
    font-weight: 500;
}

/* Status Badge */
.badge-status-tidakhadir {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    display: inline-block;
}
.badge-status-sakit {
    background: #fffbeb;
    color: #d97706;
    border: 1px solid #fde68a;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    display: inline-block;
}
.badge-status-izin {
    background: #fefce8;
    color: #a16207;
    border: 1px solid #fef08a;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    display: inline-block;
}
.badge-status-dispensasi {
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #bfdbfe;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    display: inline-block;
}
.badge-status-hadir {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 0.78rem;
    display: inline-block;
}

/* Filter Bar Responsive */
.filter-bar-harian {
    display: flex;
    gap: 0.65rem;
    align-items: flex-end;
    flex-wrap: wrap;
}

@media (max-width: 1024px) {
    .harian-stats-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}
@media (max-width: 640px) {
    .harian-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

/* Print Styling A4 */
@media print {
    body {
        background: #fff !important;
        font-family: Arial, sans-serif !important;
        font-size: 9pt !important;
    }
    .admin-navbar, .admin-sidebar, .btn-sidebar-toggle,
    .filter-card-harian, .header-action-buttons,
    .admin-bottom-nav, .mobile-drawer-backdrop {
        display: none !important;
    }
    .admin-main {
        margin: 0 !important;
        padding: 0 !important;
    }
    .print-only-header {
        display: block !important;
        text-align: center;
        margin-bottom: 12px;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
    .harian-stats-grid {
        gap: 4px !important;
        margin-bottom: 10px !important;
    }
    .harian-stat-card {
        border: 1px solid #999 !important;
        padding: 4px !important;
    }
    .harian-stat-val {
        font-size: 1.15rem !important;
    }
    table {
        font-size: 8.5pt !important;
        width: 100% !important;
        border-collapse: collapse !important;
    }
    th, td {
        border: 1px solid #333 !important;
        padding: 3px 6px !important;
    }
}
.print-only-header {
    display: none;
}
</style>

<!-- Header Print Khusus A4 -->
<div class="print-only-header">
    <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase;"><?= htmlspecialchars($namaSekolah) ?></div>
    <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">REKAP KEHADIRAN HARIAN PER TINGKAT</div>
    <div style="font-size: 9pt; color: #444; margin-top: 2px;">
        Tanggal: <?= date('d F Y', strtotime($filterTanggal)) ?> &bull; Tingkat: <?= $headingTingkat ?> &bull; Kelas: <?= $headingKelas ?>
    </div>
    <hr style="border: 0; border-top: 1.5px solid #000; margin: 8px 0 12px 0;">
</div>

<!-- Header Card Sesuai Gambar -->
<div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
    <div>
        <h2 style="font-size: 1.35rem; font-weight: 800; color: #0f172a; margin: 0 0 0.25rem 0; display: flex; align-items: center; gap: 0.5rem;">
            <i class="bi bi-calendar-check" style="color: #4f46e5;"></i> Rekap Kehadiran Harian per Tingkat
        </h2>
        <p style="font-size: 0.85rem; color: #64748b; margin: 0 0 0.65rem 0;">
            SUMATIF AKHIR SEMESTER (SAS) GANJIL TAHUN AJARAN 2026/2027 &bull; Pantau siswa yang tidak hadir pada seluruh kelas tingkat yang sama.
        </p>
        <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.83rem;">
            <span style="color: #475569; font-weight: 600;">Tanggal Ujian Terdata:</span>
            <span class="badge" style="background: #3b82f6; color: #ffffff; padding: 4px 10px; border-radius: 6px; font-weight: 600; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 4px;">
                <i class="bi bi-calendar3"></i> <?= date('d F Y', strtotime($filterTanggal)) ?>
            </span>
        </div>
    </div>
    <div class="header-action-buttons" style="display: flex; gap: 0.5rem; align-items: center;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()" style="font-size: 0.82rem; font-weight: 600; padding: 0.45rem 0.85rem;">
            <i class="bi bi-printer"></i> Cetak Dokumen (A4)
        </button>
        <?php
        $excelQuery = http_build_query([
            'action' => 'export_excel',
            'tanggal' => $filterTanggal,
            'tingkat' => $filterTingkat,
            'class_id' => $filterKelas,
            'status_tampil' => $filterStatus,
            'mapel' => $filterMapel
        ]);
        ?>
        <a href="/admin/rekap-harian.php?<?= $excelQuery ?>" class="btn btn-sm" style="background: #10b981; color: #ffffff; border: none; font-size: 0.82rem; font-weight: 600; padding: 0.45rem 0.85rem;">
            <i class="bi bi-file-earmark-excel-fill"></i> Ekspor Excel
        </a>
    </div>
</div>

<!-- Card Filter Toolbar Sesuai Gambar -->
<div class="card filter-card-harian" style="margin-bottom: 1.25rem;">
    <div class="card-body" style="padding: 0.85rem 1rem;">
        <form method="GET" action="/admin/rekap-harian.php" class="filter-bar-harian">
            <!-- 1. Tanggal Ujian -->
            <div style="flex: 1; min-width: 145px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">
                    <i class="bi bi-calendar-event"></i> Tanggal Ujian
                </label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($filterTanggal) ?>" required>
            </div>

            <!-- 2. Tingkat Kelas -->
            <div style="width: 155px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">
                    <i class="bi bi-layers"></i> Tingkat Kelas
                </label>
                <select name="tingkat" class="form-select form-select-sm">
                    <option value="all" <?= $filterTingkat === 'all' ? 'selected' : '' ?>>-- Semua Tingkat --</option>
                    <option value="X" <?= $filterTingkat === 'X' ? 'selected' : '' ?>>Tingkat X</option>
                    <option value="XI" <?= $filterTingkat === 'XI' ? 'selected' : '' ?>>Tingkat XI</option>
                    <option value="XII" <?= $filterTingkat === 'XII' ? 'selected' : '' ?>>Tingkat XII</option>
                </select>
            </div>

            <!-- 3. Kelas -->
            <div style="width: 175px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">
                    <i class="bi bi-door-open"></i> Kelas
                </label>
                <select name="class_id" class="form-select form-select-sm">
                    <option value="all">-- Semua Kelas --</option>
                    <?php foreach ($classesList as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string)$filterKelas === (string)$c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nama_kelas']) ?> (<?= htmlspecialchars($c['tingkat']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 4. Status Tampil -->
            <div style="flex: 1.3; min-width: 220px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">
                    <i class="bi bi-funnel"></i> Status Tampil
                </label>
                <select name="status_tampil" class="form-select form-select-sm">
                    <option value="tidak_hadir" <?= $filterStatus === 'tidak_hadir' ? 'selected' : '' ?>>
                        ❌ Hanya yang Tidak Hadir (S, I, D, A)
                    </option>
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>
                        Semua Status (Hadir & Tidak Hadir)
                    </option>
                    <option value="Sakit" <?= $filterStatus === 'Sakit' ? 'selected' : '' ?>>
                        Sakit (S)
                    </option>
                    <option value="Izin" <?= $filterStatus === 'Izin' ? 'selected' : '' ?>>
                        Izin (I)
                    </option>
                    <option value="Dispensasi" <?= $filterStatus === 'Dispensasi' ? 'selected' : '' ?>>
                        Dispensasi (D)
                    </option>
                    <option value="Alpha" <?= $filterStatus === 'Alpha' ? 'selected' : '' ?>>
                        Alpha / Tanpa Ket (A)
                    </option>
                    <option value="Hadir" <?= $filterStatus === 'Hadir' ? 'selected' : '' ?>>
                        Hadir Saja (H)
                    </option>
                </select>
            </div>

            <!-- 5. Mata Pelajaran -->
            <div style="flex: 1.2; min-width: 180px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">
                    <i class="bi bi-book"></i> Mata Pelajaran
                </label>
                <select name="mapel" class="form-select form-select-sm">
                    <option value="all">-- Semua Mapel --</option>
                    <?php foreach ($mapelsList as $m): ?>
                        <option value="<?= htmlspecialchars($m['mata_pelajaran']) ?>" <?= $filterMapel === $m['mata_pelajaran'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['mata_pelajaran']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 6. Tombol Terapkan & Reset -->
            <div style="display: flex; gap: 0.35rem;">
                <button type="submit" class="btn btn-primary btn-sm" style="font-size: 0.82rem; font-weight: 600; padding: 0.35rem 0.85rem;">
                    <i class="bi bi-search"></i> Terapkan
                </button>
                <a href="/admin/rekap-harian.php" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.65rem;" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- 7 Kartu Metrik Ringkasan Sesuai Gambar -->
<div class="harian-stats-grid">
    <!-- 1. Total Peserta -->
    <div class="harian-stat-card card-accent-blue">
        <div class="harian-stat-label">Total Peserta</div>
        <div class="harian-stat-val"><?= number_format($statTotalPeserta) ?></div>
        <div class="harian-stat-sub"><?= $countKelas ?> Kelas &bull; <?= $totalSesi ?> Sesi</div>
    </div>

    <!-- 2. Hadir -->
    <div class="harian-stat-card card-accent-green">
        <div class="harian-stat-label">Hadir</div>
        <div class="harian-stat-val" style="color: #059669;"><?= number_format($statHadir) ?></div>
        <div class="harian-stat-sub"><?= $persenHadir ?>% Kehadiran</div>
    </div>

    <!-- 3. Sakit (S) -->
    <div class="harian-stat-card card-accent-amber">
        <div class="harian-stat-label">Sakit (S)</div>
        <div class="harian-stat-val" style="color: #d97706;"><?= number_format($statSakit) ?></div>
        <div class="harian-stat-sub">Siswa Sakit</div>
    </div>

    <!-- 4. Izin (I) -->
    <div class="harian-stat-card card-accent-yellow">
        <div class="harian-stat-label">Izin (I)</div>
        <div class="harian-stat-val" style="color: #ca8a04;"><?= number_format($statIzin) ?></div>
        <div class="harian-stat-sub">Siswa Berizin</div>
    </div>

    <!-- 5. Dispensasi (D) -->
    <div class="harian-stat-card card-accent-sky">
        <div class="harian-stat-label">Dispensasi (D)</div>
        <div class="harian-stat-val" style="color: #0284c7;"><?= number_format($statDispensasi) ?></div>
        <div class="harian-stat-sub">Tugas Sekolah</div>
    </div>

    <!-- 6. Alpha / Tanpa Ket -->
    <div class="harian-stat-card card-accent-red">
        <div class="harian-stat-label">Alpha / Tanpa Ket</div>
        <div class="harian-stat-val" style="color: #dc2626;"><?= number_format($statAlpha) ?></div>
        <div class="harian-stat-sub">Tidak Hadir</div>
    </div>

    <!-- 7. Total Tidak Hadir -->
    <div class="harian-stat-card card-accent-purple">
        <div class="harian-stat-label">Total Tidak Hadir</div>
        <div class="harian-stat-val" style="color: #7c3aed;"><?= number_format($statTotalTidakHadir) ?></div>
        <div class="harian-stat-sub"><?= $persenTidakHadir ?>% Ketidakhadiran</div>
    </div>
</div>

<!-- Card Tabel Siswa Sesuai Gambar -->
<div class="card" style="border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.06);">
    <!-- Baris Judul Sub-Kategori Tingkat & Kelas -->
    <div style="background: #eef2ff; border-bottom: 1.5px solid #e0e7ff; padding: 0.75rem 1.25rem;">
        <span style="font-size: 0.82rem; font-weight: 800; color: #4338ca; letter-spacing: 0.5px;">
            TINGKAT : <span style="color: #1e40af;"><?= $headingTingkat ?></span> &nbsp;&bull;&nbsp; KELAS : <span style="color: #1e40af;"><?= $headingKelas ?></span>
        </span>
    </div>

    <div class="table-responsive">
        <table class="table" style="font-size: 0.86rem; margin-bottom: 0; vertical-align: middle;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; color: #475569; font-size: 0.78rem; text-transform: uppercase;">
                    <th style="width: 50px; text-align: center;">NO</th>
                    <th style="width: 100px; text-align: center;">NIS</th>
                    <th style="min-width: 220px;">NAMA SISWA</th>
                    <th style="min-width: 200px;">MATA PELAJARAN</th>
                    <th style="width: 140px; text-align: center;">JAM / SESI</th>
                    <th style="width: 80px; text-align: center;">RUANG</th>
                    <th style="width: 120px; text-align: center;">STATUS</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($studentRows)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                            <i class="bi bi-emoji-smile" style="font-size: 2rem; color: #10b981; display: block; margin-bottom: 0.4rem;"></i>
                            <strong>Tidak ada data siswa yang tercatat pada kriteria filter saat ini.</strong>
                            <div style="font-size: 0.78rem; margin-top: 4px;">
                                <?= ($filterStatus === 'tidak_hadir') ? 'Seluruh siswa hadir lengkap pada sesi ujian ini!' : 'Coba sesuaikan tanggal ujian atau kriteria filter di atas.' ?>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($studentRows as $row): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="text-align: center; color: #64748b; font-weight: 600;"><?= $no++ ?></td>
                            <td style="text-align: center; font-family: monospace; font-size: 0.88rem; color: #334155;"><?= htmlspecialchars($row['nis']) ?></td>
                            <td>
                                <strong style="color: #0f172a;"><?= htmlspecialchars($row['nama']) ?></strong>
                                <span style="color: #64748b; font-weight: normal; font-size: 0.82rem;">(<?= htmlspecialchars($row['nama_kelas']) ?>)</span>
                            </td>
                            <td>
                                <span style="font-weight: 500; color: #1e293b;"><?= htmlspecialchars($row['mata_pelajaran']) ?></span>
                            </td>
                            <td style="text-align: center; font-size: 0.82rem; color: #475569;">
                                <?= htmlspecialchars($row['jam_sesi']) ?>
                            </td>
                            <td style="text-align: center; font-weight: 600; color: #334155;">
                                <?= htmlspecialchars($row['ruang']) ?>
                            </td>
                            <td style="text-align: center;">
                                <?php
                                $st = $row['status'];
                                if ($st === 'Tidak Hadir' || $st === 'Alpha') {
                                    echo '<span class="badge-status-tidakhadir">Tidak Hadir</span>';
                                } elseif ($st === 'Sakit') {
                                    echo '<span class="badge-status-sakit">Sakit</span>';
                                } elseif ($st === 'Izin') {
                                    echo '<span class="badge-status-izin">Izin</span>';
                                } elseif ($st === 'Dispensasi') {
                                    echo '<span class="badge-status-dispensasi">Dispensasi</span>';
                                } else {
                                    echo '<span class="badge-status-hadir">Hadir</span>';
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/layout_footer.php';
?>
