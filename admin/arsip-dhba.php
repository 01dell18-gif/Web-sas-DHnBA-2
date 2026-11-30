<?php
$pageTitle = 'Arsip Daftar Hadir dan Berita Acara';
require_once __DIR__ . '/../config/functions.php';
require_admin();

// =========================================================
// 1. Actions: Single PDF Stream / Download
// =========================================================

// Stream DH PDF inline
if (isset($_GET['action']) && $_GET['action'] === 'view_dh') {
    $id = (int)($_GET['id'] ?? 0);
    $rec = dbFetch("SELECT * FROM absensi WHERE id = :id", ['id' => $id]);
    if ($rec) {
        $fullPath = !empty($rec['pdf_path']) ? BASE_PATH . '/' . $rec['pdf_path'] : '';
        if (empty($fullPath) || !file_exists($fullPath)) {
            $fullPath = generate_absensi_pdf_file($rec['id']);
        }
        if ($fullPath && file_exists($fullPath)) {
            while (ob_get_level()) { ob_end_clean(); }
            header_remove('Pragma');
            header_remove('Expires');
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }
    }
    set_flash('danger', 'Berkas PDF Daftar Hadir tidak ditemukan di server.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// Download DH PDF
if (isset($_GET['action']) && $_GET['action'] === 'download_dh') {
    $id = (int)($_GET['id'] ?? 0);
    $rec = dbFetch("SELECT * FROM absensi WHERE id = :id", ['id' => $id]);
    if ($rec) {
        $fullPath = !empty($rec['pdf_path']) ? BASE_PATH . '/' . $rec['pdf_path'] : '';
        if (empty($fullPath) || !file_exists($fullPath)) {
            $fullPath = generate_absensi_pdf_file($rec['id']);
        }
        if ($fullPath && file_exists($fullPath)) {
            while (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }
    }
    set_flash('danger', 'Berkas PDF Daftar Hadir tidak ditemukan di server.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// Stream BA PDF inline
if (isset($_GET['action']) && $_GET['action'] === 'view_ba') {
    $id = (int)($_GET['id'] ?? 0);
    $rec = dbFetch("SELECT * FROM berita_acara WHERE id = :id", ['id' => $id]);
    if ($rec) {
        $fullPath = !empty($rec['pdf_path']) ? BASE_PATH . '/' . $rec['pdf_path'] : '';
        if (empty($fullPath) || !file_exists($fullPath)) {
            $fullPath = generate_berita_acara_pdf_file($rec['id']);
        }
        if ($fullPath && file_exists($fullPath)) {
            while (ob_get_level()) { ob_end_clean(); }
            header_remove('Pragma');
            header_remove('Expires');
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Accept-Ranges: bytes');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }
    }
    set_flash('danger', 'Berkas PDF Berita Acara tidak ditemukan di server.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// Download BA PDF
if (isset($_GET['action']) && $_GET['action'] === 'download_ba') {
    $id = (int)($_GET['id'] ?? 0);
    $rec = dbFetch("SELECT * FROM berita_acara WHERE id = :id", ['id' => $id]);
    if ($rec) {
        $fullPath = !empty($rec['pdf_path']) ? BASE_PATH . '/' . $rec['pdf_path'] : '';
        if (empty($fullPath) || !file_exists($fullPath)) {
            $fullPath = generate_berita_acara_pdf_file($rec['id']);
        }
        if ($fullPath && file_exists($fullPath)) {
            while (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }
    }
    set_flash('danger', 'Berkas PDF Berita Acara tidak ditemukan di server.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// Download ZIP for a single session (DH + BA)
if (isset($_GET['action']) && $_GET['action'] === 'download_session_zip') {
    $dhId = (int)($_GET['dh_id'] ?? 0);
    $baId = (int)($_GET['ba_id'] ?? 0);

    $filesToZip = [];
    $sessionName = 'Sesi_Ujian';

    if ($dhId > 0) {
        $recDH = dbFetch("SELECT * FROM absensi WHERE id = :id", ['id' => $dhId]);
        if ($recDH) {
            $sessionName = ($recDH['nama_kelas'] ?? 'Kelas') . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $recDH['mata_pelajaran'] ?? 'Mapel');
            $p = !empty($recDH['pdf_path']) ? BASE_PATH . '/' . $recDH['pdf_path'] : '';
            if (empty($p) || !file_exists($p)) {
                $p = generate_absensi_pdf_file($recDH['id']);
            }
            if ($p && file_exists($p)) {
                $filesToZip['Daftar_Hadir_' . basename($p)] = $p;
            }
        }
    }

    if ($baId > 0) {
        $recBA = dbFetch("SELECT * FROM berita_acara WHERE id = :id", ['id' => $baId]);
        if ($recBA) {
            if ($sessionName === 'Sesi_Ujian') {
                $sessionName = ($recBA['nama_kelas'] ?? 'Kelas') . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $recBA['mata_pelajaran'] ?? 'Mapel');
            }
            $p = !empty($recBA['pdf_path']) ? BASE_PATH . '/' . $recBA['pdf_path'] : '';
            if (empty($p) || !file_exists($p)) {
                $p = generate_berita_acara_pdf_file($recBA['id']);
            }
            if ($p && file_exists($p)) {
                $filesToZip['Berita_Acara_' . basename($p)] = $p;
            }
        }
    }

    if (!empty($filesToZip)) {
        $zipFilename = 'DHBA_' . $sessionName . '_' . date('Ymd_His') . '.zip';
        $tmpZip = tempnam(sys_get_temp_dir(), 'zip');
        if (create_zip_archive($tmpZip, $filesToZip)) {
            while (ob_get_level()) { ob_end_clean(); }
            header_remove('Pragma');
            header_remove('Expires');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
            header('Content-Length: ' . filesize($tmpZip));
            readfile($tmpZip);
            @unlink($tmpZip);
            exit;
        }
    }

    set_flash('danger', 'Berkas PDF untuk sesi ini tidak ditemukan.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// =========================================================
// 2. Actions: Batch ZIP Downloads
// =========================================================
if ((isset($_GET['action']) && $_GET['action'] === 'download_zip') || (isset($_POST['action']) && $_POST['action'] === 'download_zip')) {
    $dhIds = [];
    $baIds = [];
    $zipFilename = 'Arsip_DHBA_' . date('Ymd_His') . '.zip';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!empty($_POST['selected_dh_ids']) || !empty($_POST['selected_ba_ids']))) {
        if (!empty($_POST['selected_dh_ids'])) {
            $dhIds = array_map('intval', (array)$_POST['selected_dh_ids']);
        }
        if (!empty($_POST['selected_ba_ids'])) {
            $baIds = array_map('intval', (array)$_POST['selected_ba_ids']);
        }
        $zipFilename = 'Arsip_DHBA_Terpilih_' . date('Ymd_His') . '.zip';
    } elseif (isset($_GET['mode'])) {
        $mode = $_GET['mode'];
        if ($mode === 'all') {
            $rowsDH = dbFetchAll("SELECT id FROM absensi");
            $rowsBA = dbFetchAll("SELECT id FROM berita_acara");
            $dhIds = array_column($rowsDH, 'id');
            $baIds = array_column($rowsBA, 'id');
            $zipFilename = "Arsip_DHBA_Semua_Dokumen_" . date('Ymd_His') . ".zip";
        } elseif ($mode === 'tingkat') {
            $t = $_GET['tingkat'] ?? 'XII';
            $rowsDH = dbFetchAll("SELECT id FROM absensi WHERE tingkat = :t", ['t' => $t]);
            $rowsBA = dbFetchAll("SELECT id FROM berita_acara WHERE tingkat = :t", ['t' => $t]);
            $dhIds = array_column($rowsDH, 'id');
            $baIds = array_column($rowsBA, 'id');
            $zipFilename = "Arsip_DHBA_Tingkat_{$t}_" . date('Ymd') . ".zip";
        } elseif ($mode === 'kelas') {
            $cid = (int)($_GET['class_id'] ?? 0);
            $rowsDH = dbFetchAll("SELECT id, nama_kelas FROM absensi WHERE class_id = :cid", ['cid' => $cid]);
            $rowsBA = dbFetchAll("SELECT id, nama_kelas FROM berita_acara WHERE class_id = :cid", ['cid' => $cid]);
            $dhIds = array_column($rowsDH, 'id');
            $baIds = array_column($rowsBA, 'id');
            $kName = $rowsDH[0]['nama_kelas'] ?? ($rowsBA[0]['nama_kelas'] ?? 'Kelas');
            $zipFilename = "Arsip_DHBA_{$kName}_" . date('Ymd') . ".zip";
        } elseif ($mode === 'tanggal') {
            $tgl = $_GET['tanggal'] ?? date('Y-m-d');
            $rowsDH = dbFetchAll("SELECT id FROM absensi WHERE tanggal_ujian = :tgl", ['tgl' => $tgl]);
            $rowsBA = dbFetchAll("SELECT id FROM berita_acara WHERE tanggal_ujian = :tgl", ['tgl' => $tgl]);
            $dhIds = array_column($rowsDH, 'id');
            $baIds = array_column($rowsBA, 'id');
            $zipFilename = "Arsip_DHBA_Tanggal_{$tgl}.zip";
        } elseif ($mode === 'dh_only') {
            $rowsDH = dbFetchAll("SELECT id FROM absensi");
            $dhIds = array_column($rowsDH, 'id');
            $zipFilename = "Arsip_Daftar_Hadir_Semua_" . date('Ymd') . ".zip";
        } elseif ($mode === 'ba_only') {
            $rowsBA = dbFetchAll("SELECT id FROM berita_acara");
            $baIds = array_column($rowsBA, 'id');
            $zipFilename = "Arsip_Berita_Acara_Semua_" . date('Ymd') . ".zip";
        }
    }

    $filesToZip = [];

    // Collect DH files
    if (!empty($dhIds)) {
        $phDH = implode(',', array_fill(0, count($dhIds), '?'));
        $docsDH = dbFetchAll("SELECT * FROM absensi WHERE id IN ({$phDH})", $dhIds);
        foreach ($docsDH as $d) {
            $p = !empty($d['pdf_path']) ? BASE_PATH . '/' . $d['pdf_path'] : '';
            if (empty($p) || !file_exists($p)) {
                $p = generate_absensi_pdf_file($d['id']);
            }
            if ($p && file_exists($p)) {
                $entryName = 'Daftar_Hadir/' . basename($p);
                $filesToZip[$entryName] = $p;
            }
        }
    }

    // Collect BA files
    if (!empty($baIds)) {
        $phBA = implode(',', array_fill(0, count($baIds), '?'));
        $docsBA = dbFetchAll("SELECT * FROM berita_acara WHERE id IN ({$phBA})", $baIds);
        foreach ($docsBA as $d) {
            $p = !empty($d['pdf_path']) ? BASE_PATH . '/' . $d['pdf_path'] : '';
            if (empty($p) || !file_exists($p)) {
                $p = generate_berita_acara_pdf_file($d['id']);
            }
            if ($p && file_exists($p)) {
                $entryName = 'Berita_Acara/' . basename($p);
                $filesToZip[$entryName] = $p;
            }
        }
    }

    if (!empty($filesToZip)) {
        $tmpZip = tempnam(sys_get_temp_dir(), 'zip');
        if (create_zip_archive($tmpZip, $filesToZip)) {
            while (ob_get_level()) { ob_end_clean(); }
            header_remove('Pragma');
            header_remove('Expires');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
            header('Content-Length: ' . filesize($tmpZip));
            readfile($tmpZip);
            @unlink($tmpZip);
            exit;
        }
    }

    set_flash('danger', 'Tidak ada berkas PDF yang ditemukan untuk diunduh sebagai ZIP.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// =========================================================
// 3. Actions: Delete Single Session / Wipe All Documents
// =========================================================

// Hapus Sesi Tunggal (DH + BA)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_session') {
    verify_csrf();
    $dhId = (int)($_POST['dh_id'] ?? 0);
    $baId = (int)($_POST['ba_id'] ?? 0);

    if ($dhId > 0) {
        $rec = dbFetch("SELECT * FROM absensi WHERE id = :id", ['id' => $dhId]);
        if ($rec) {
            if (!empty($rec['pdf_path'])) {
                $f = BASE_PATH . '/' . $rec['pdf_path'];
                if (file_exists($f)) @unlink($f);
            }
            dbDelete('absensi', 'id = :id', ['id' => $dhId]);
        }
    }

    if ($baId > 0) {
        $rec = dbFetch("SELECT * FROM berita_acara WHERE id = :id", ['id' => $baId]);
        if ($rec) {
            if (!empty($rec['pdf_path'])) {
                $f = BASE_PATH . '/' . $rec['pdf_path'];
                if (file_exists($f)) @unlink($f);
            }
            if (!empty($rec['foto_dokumentasi'])) {
                $photos = json_decode($rec['foto_dokumentasi'], true) ?: [];
                foreach ($photos as $ph) {
                    $pF = BASE_PATH . '/' . $ph;
                    if (file_exists($pF)) @unlink($pF);
                }
            }
            dbDelete('berita_acara', 'id = :id', ['id' => $baId]);
        }
    }

    log_activity('DELETE_SESSION', "Menghapus sesi ujian DH #{$dhId} / BA #{$baId}");
    set_flash('success', 'Sesi dokumen ujian berhasil dihapus dari arsip.');
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// Reset / Bersihkan Semua Dokumen Ujian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_all_docs') {
    verify_csrf();

    $allDH = dbFetchAll("SELECT id, pdf_path FROM absensi");
    foreach ($allDH as $doc) {
        if (!empty($doc['pdf_path'])) {
            $f = BASE_PATH . '/' . $doc['pdf_path'];
            if (file_exists($f)) @unlink($f);
        }
    }
    $dirDh = BASE_PATH . '/storage/absensi';
    if (is_dir($dirDh)) {
        foreach (glob($dirDh . '/*.pdf') as $f) @unlink($f);
    }
    getDb()->exec("DELETE FROM absensi");

    $allBA = dbFetchAll("SELECT id, pdf_path, foto_dokumentasi FROM berita_acara");
    foreach ($allBA as $doc) {
        if (!empty($doc['pdf_path'])) {
            $f = BASE_PATH . '/' . $doc['pdf_path'];
            if (file_exists($f)) @unlink($f);
        }
        if (!empty($doc['foto_dokumentasi'])) {
            $photos = json_decode($doc['foto_dokumentasi'], true) ?: [];
            foreach ($photos as $ph) {
                $pF = BASE_PATH . '/' . $ph;
                if (file_exists($pF)) @unlink($pF);
            }
        }
    }
    $dirBa = BASE_PATH . '/storage/berita-acara';
    if (is_dir($dirBa)) {
        foreach (glob($dirBa . '/*.pdf') as $f) @unlink($f);
    }
    $dirPhotos = BASE_PATH . '/storage/uploads/kegiatan';
    if (is_dir($dirPhotos)) {
        foreach (glob($dirPhotos . '/*') as $f) {
            if (is_file($f)) @unlink($f);
        }
    }
    getDb()->exec("DELETE FROM berita_acara");

    if (DB_TYPE === 'sqlite') {
        getDb()->exec("DELETE FROM sqlite_sequence WHERE name IN ('absensi', 'berita_acara')");
    }

    $cDH = count($allDH);
    $cBA = count($allBA);
    log_activity('CLEAR_ALL_DOCUMENTS', "Mereset seluruh berkas DHBA: {$cDH} Daftar Hadir dan {$cBA} Berita Acara.");
    set_flash('success', "Seluruh dokumen ujian ({$cDH} Daftar Hadir & {$cBA} Berita Acara) berhasil dibersihkan dari server.");
    header('Location: /admin/arsip-dhba.php');
    exit;
}

// =========================================================
// 4. Pengambilan Data & Pengelompokan Sesi Terpadu
// =========================================================
$allDH = dbFetchAll("SELECT * FROM absensi ORDER BY tanggal_ujian DESC, id DESC");
$allBA = dbFetchAll("SELECT * FROM berita_acara ORDER BY tanggal_ujian DESC, id DESC");

$sessions = [];

// Helper untuk key sesi
function buildSessionKey($item) {
    if (!empty($item['dhba_key'])) {
        return 'KEY_' . $item['dhba_key'];
    }
    $tgl = $item['tanggal_ujian'] ?? '';
    $cid = $item['class_id'] ?? 0;
    $mp = strtolower(trim($item['mata_pelajaran'] ?? ''));
    $sesi = trim($item['sesi'] ?? '1');
    return "SESS_{$tgl}_{$cid}_{$mp}_{$sesi}";
}

foreach ($allDH as $dh) {
    $sKey = buildSessionKey($dh);
    if (!isset($sessions[$sKey])) {
        $sessions[$sKey] = [
            'key' => $sKey,
            'dhba_key' => $dh['dhba_key'] ?? '',
            'tanggal_ujian' => $dh['tanggal_ujian'] ?? '',
            'class_id' => $dh['class_id'] ?? 0,
            'nama_kelas' => $dh['nama_kelas'] ?? '-',
            'tingkat' => $dh['tingkat'] ?? '',
            'mata_pelajaran' => $dh['mata_pelajaran'] ?? '-',
            'sesi' => $dh['sesi'] ?? '1',
            'ruang' => $dh['ruang'] ?? '-',
            'pengawas_1' => $dh['nama_pengawas_1'] ?? '',
            'pengawas_2' => $dh['nama_pengawas_2'] ?? '',
            'created_at' => $dh['created_at'] ?? '',
            'dh' => $dh,
            'ba' => null
        ];
    } else {
        $sessions[$sKey]['dh'] = $dh;
        if (empty($sessions[$sKey]['pengawas_1'])) {
            $sessions[$sKey]['pengawas_1'] = $dh['nama_pengawas_1'] ?? '';
        }
    }
}

foreach ($allBA as $ba) {
    $sKey = buildSessionKey($ba);
    if (!isset($sessions[$sKey])) {
        $sessions[$sKey] = [
            'key' => $sKey,
            'dhba_key' => $ba['dhba_key'] ?? '',
            'tanggal_ujian' => $ba['tanggal_ujian'] ?? '',
            'class_id' => $ba['class_id'] ?? 0,
            'nama_kelas' => $ba['nama_kelas'] ?? '-',
            'tingkat' => $ba['tingkat'] ?? '',
            'mata_pelajaran' => $ba['mata_pelajaran'] ?? '-',
            'sesi' => $ba['sesi'] ?? '1',
            'ruang' => $ba['ruang'] ?? '-',
            'pengawas_1' => $ba['nama_pengawas_1'] ?? '',
            'pengawas_2' => $ba['nama_pengawas_2'] ?? '',
            'created_at' => $ba['created_at'] ?? '',
            'dh' => null,
            'ba' => $ba
        ];
    } else {
        $sessions[$sKey]['ba'] = $ba;
        if (empty($sessions[$sKey]['pengawas_1'])) {
            $sessions[$sKey]['pengawas_1'] = $ba['nama_pengawas_1'] ?? '';
        }
    }
}

// Hitung Statistik
$totalSessions = count($sessions);
$countComplete = 0;
$countOnlyDH = 0;
$countOnlyBA = 0;

foreach ($sessions as &$sess) {
    if ($sess['dh'] && $sess['ba']) {
        $sess['status'] = 'complete';
        $countComplete++;
    } elseif ($sess['dh'] && !$sess['ba']) {
        $sess['status'] = 'dh_only';
        $countOnlyDH++;
    } elseif (!$sess['dh'] && $sess['ba']) {
        $sess['status'] = 'ba_only';
        $countOnlyBA++;
    }
}
unset($sess);

$totalPdfs = count($allDH) + count($allBA);

// =========================================================
// 5. Filtering Sesi
// =========================================================
$filterStatus = $_GET['status'] ?? 'all';
$filterTingkat = $_GET['tingkat'] ?? 'all';
$filterKelas = $_GET['class_id'] ?? 'all';
$filterTanggal = $_GET['tanggal'] ?? '';
$searchQuery = trim($_GET['q'] ?? '');

$filteredSessions = array_filter($sessions, function($s) use ($filterStatus, $filterTingkat, $filterKelas, $filterTanggal, $searchQuery) {
    if ($filterStatus === 'complete' && $s['status'] !== 'complete') return false;
    if ($filterStatus === 'dh_only' && $s['status'] !== 'dh_only') return false;
    if ($filterStatus === 'ba_only' && $s['status'] !== 'ba_only') return false;
    if ($filterStatus === 'mismatch' && $s['status'] === 'complete') return false;

    if ($filterTingkat !== 'all' && $s['tingkat'] !== $filterTingkat) return false;
    if ($filterKelas !== 'all' && (string)$s['class_id'] !== (string)$filterKelas) return false;
    if ($filterTanggal !== '' && $s['tanggal_ujian'] !== $filterTanggal) return false;

    if ($searchQuery !== '') {
        $q = strtolower($searchQuery);
        $matchMapel = strpos(strtolower($s['mata_pelajaran']), $q) !== false;
        $matchKelas = strpos(strtolower($s['nama_kelas']), $q) !== false;
        $matchP1 = strpos(strtolower($s['pengawas_1']), $q) !== false;
        if (!$matchMapel && !$matchKelas && !$matchP1) return false;
    }

    return true;
});

// Ambil daftar kelas untuk dropdown filter
$classes = dbFetchAll("SELECT * FROM kelas WHERE aktif = 1 ORDER BY CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END, nama_kelas ASC");

require_once __DIR__ . '/layout_header.php';
?>

<!-- Header Banner -->
<div class="page-header-card">
    <div class="page-header-content">
        <div class="page-header-icon-box">
            <i class="bi bi-file-earmark-diff-fill"></i>
        </div>
        <div>
            <h1 class="page-header-title">Arsip Daftar Hadir dan Berita Acara</h1>
            <p class="page-header-subtitle">
                Pusat data terpadu berkas presensi siswa dan berita acara pelaksanaan ujian format resmi cetak A4.
            </p>
        </div>
    </div>
    <div class="page-header-actions" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <a href="/admin/dhba.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle-fill"></i> <span>Buat DHBA Baru</span>
        </a>
        <a href="/admin/arsip-dhba.php?action=download_zip&mode=all" class="btn btn-secondary btn-sm" title="Unduh seluruh arsip DH & BA dalam satu paket ZIP">
            <i class="bi bi-file-earmark-zip-fill"></i> <span>Unduh Semua ZIP</span>
        </a>
        <?php if ($totalSessions > 0): ?>
            <button type="button" class="btn btn-danger-soft btn-sm" onclick="confirmResetAllDocuments()" title="Kosongkan seluruh dokumen ujian">
                <i class="bi bi-trash3-fill"></i> <span>Bersihkan Semua</span>
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Ringkasan Statistik Ultra-Modern -->
<div class="stats-grid" style="margin-bottom: 1.25rem;">
    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #4f46e5, #6366f1);"></div>
        <div class="stat-icon stat-icon-indigo">
            <i class="bi bi-collection-fill"></i>
        </div>
        <div>
            <div class="stat-value"><?= $totalSessions ?></div>
            <div class="stat-label">Total Sesi Ujian</div>
            <span class="stat-meta-pill" style="background: #eef2ff; color: #4338ca;">
                <i class="bi bi-check-all"></i> Terdata
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #10b981, #34d399);"></div>
        <div class="stat-icon stat-icon-emerald">
            <i class="bi bi-patch-check-fill"></i>
        </div>
        <div>
            <div class="stat-value"><?= $countComplete ?></div>
            <div class="stat-label">Lengkap (DH + BA)</div>
            <span class="stat-meta-pill" style="background: #ecfdf5; color: #065f46;">
                <i class="bi bi-check-circle"></i> Sempurna
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #f59e0b, #fbbf24);"></div>
        <div class="stat-icon stat-icon-amber">
            <i class="bi bi-file-earmark-check"></i>
        </div>
        <div>
            <div class="stat-value"><?= $countOnlyDH ?></div>
            <div class="stat-label">Kurang Berita Acara</div>
            <span class="stat-meta-pill" style="background: #fffbeb; color: #92400e;">
                <i class="bi bi-exclamation-triangle"></i> Hanya DH
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #ef4444, #f87171);"></div>
        <div class="stat-icon stat-icon-rose">
            <i class="bi bi-file-earmark-text"></i>
        </div>
        <div>
            <div class="stat-value"><?= $countOnlyBA ?></div>
            <div class="stat-label">Kurang Daftar Hadir</div>
            <span class="stat-meta-pill" style="background: #fef2f2; color: #991b1b;">
                <i class="bi bi-exclamation-circle"></i> Hanya BA
            </span>
        </div>
    </div>

    <div class="stat-card-modern">
        <div class="stat-accent-bar" style="background: linear-gradient(90deg, #0284c7, #38bdf8);"></div>
        <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-file-earmark-pdf-fill"></i>
        </div>
        <div>
            <div class="stat-value"><?= $totalPdfs ?></div>
            <div class="stat-label">Total Berkas PDF</div>
            <span class="stat-meta-pill" style="background: #f0f9ff; color: #0369a1;">
                <i class="bi bi-cloud-arrow-down"></i> Siap Unduh
            </span>
        </div>
    </div>
</div>

<!-- Bilah Unduh Cepat Berupa File ZIP -->
<div class="card" style="margin-bottom: 1.25rem; border-left: 4px solid var(--primary);">
    <div class="card-body" style="padding: 0.85rem 1.15rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #eef2ff; color: #4f46e5; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                    <i class="bi bi-file-earmark-zip-fill"></i>
                </div>
                <div>
                    <strong style="font-size: 0.95rem; color: #0f172a;">Unduh Sekaligus Berupa File ZIP:</strong>
                    <div style="font-size: 0.78rem; color: #64748b;">Paket arsip terkompresi resmi langsung dapat diunduh per jenjang, kelas, atau tanggal.</div>
                </div>
            </div>
            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; align-items: center;">
                <a href="/admin/arsip-dhba.php?action=download_zip&mode=tingkat&tingkat=X" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;">
                    <i class="bi bi-download"></i> Tingkat X
                </a>
                <a href="/admin/arsip-dhba.php?action=download_zip&mode=tingkat&tingkat=XI" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;">
                    <i class="bi bi-download"></i> Tingkat XI
                </a>
                <a href="/admin/arsip-dhba.php?action=download_zip&mode=tingkat&tingkat=XII" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;">
                    <i class="bi bi-download"></i> Tingkat XII
                </a>
                <button type="button" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;" onclick="openModalZipKelas()">
                    <i class="bi bi-buildings"></i> Per Kelas...
                </button>
                <button type="button" class="btn btn-secondary btn-sm" style="font-size: 0.78rem;" onclick="openModalZipTanggal()">
                    <i class="bi bi-calendar3"></i> Per Tanggal...
                </button>
                <button type="button" id="btnDownloadSelectedZip" class="btn btn-primary btn-sm" style="font-size: 0.78rem;" onclick="submitDownloadSelectedZip()" disabled>
                    <i class="bi bi-check2-square"></i> Unduh Terpilih (<span id="selectedCountText">0</span>)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toolbar Filter & Pencarian -->
<div class="card" style="margin-bottom: 1.25rem;">
    <div class="card-body" style="padding: 0.85rem 1rem;">
        <form method="GET" action="/admin/arsip-dhba.php" id="formFilterArsip" style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: flex-end;">
            <div style="flex: 1; min-width: 170px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Status Arsip:</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Semua Sesi Ujian (<?= $totalSessions ?>)</option>
                    <option value="complete" <?= $filterStatus === 'complete' ? 'selected' : '' ?>>Lengkap (DH & BA) (<?= $countComplete ?>)</option>
                    <option value="dh_only" <?= $filterStatus === 'dh_only' ? 'selected' : '' ?>>Hanya Daftar Hadir (<?= $countOnlyDH ?>)</option>
                    <option value="ba_only" <?= $filterStatus === 'ba_only' ? 'selected' : '' ?>>Hanya Berita Acara (<?= $countOnlyBA ?>)</option>
                    <option value="mismatch" <?= $filterStatus === 'mismatch' ? 'selected' : '' ?>>Belum Lengkap / Selisih (<?= $countOnlyDH + $countOnlyBA ?>)</option>
                </select>
            </div>

            <div style="width: 120px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Tingkat:</label>
                <select name="tingkat" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" <?= $filterTingkat === 'all' ? 'selected' : '' ?>>Semua</option>
                    <option value="X" <?= $filterTingkat === 'X' ? 'selected' : '' ?>>Kelas X</option>
                    <option value="XI" <?= $filterTingkat === 'XI' ? 'selected' : '' ?>>Kelas XI</option>
                    <option value="XII" <?= $filterTingkat === 'XII' ? 'selected' : '' ?>>Kelas XII</option>
                </select>
            </div>

            <div style="width: 160px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Kelas:</label>
                <select name="class_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all">Semua Kelas</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string)$filterKelas === (string)$c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nama_kelas']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="width: 145px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Tanggal Ujian:</label>
                <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= htmlspecialchars($filterTanggal) ?>" onchange="this.form.submit()">
            </div>

            <div style="flex: 1.3; min-width: 190px;">
                <label class="form-label" style="font-size: 0.78rem; font-weight: 600; margin-bottom: 0.25rem;">Cari Mata Pelajaran / Pengawas:</label>
                <div style="display: flex; gap: 0.35rem;">
                    <input type="text" name="q" class="form-control form-control-sm" placeholder="Ketik kata kunci..." value="<?= htmlspecialchars($searchQuery) ?>">
                    <button type="submit" class="btn btn-primary btn-sm" style="padding: 0 10px;">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($filterStatus !== 'all' || $filterTingkat !== 'all' || $filterKelas !== 'all' || $filterTanggal !== '' || $searchQuery !== ''): ?>
                        <a href="/admin/arsip-dhba.php" class="btn btn-secondary btn-sm" title="Reset Filter" style="padding: 0 10px;">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Form Batch Selection Download ZIP -->
<form id="formBatchZip" method="POST" action="/admin/arsip-dhba.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="download_zip">
    
    <!-- Tabel Data Sesi DHBA -->
    <div class="card">
        <div class="table-responsive">
            <table class="table" style="font-size: 0.86rem; margin-bottom: 0; vertical-align: middle;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="width: 38px; text-align: center;">
                            <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAllSessions(this)" title="Pilih Semua">
                        </th>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="min-width: 120px;">Waktu & Tanggal</th>
                        <th style="min-width: 110px;">Kelas</th>
                        <th style="min-width: 160px;">Mata Pelajaran</th>
                        <th style="min-width: 140px;">Pengawas</th>
                        <th style="text-align: center; min-width: 120px;">Status Berkas</th>
                        <th style="text-align: center; min-width: 130px;">Daftar Hadir (DH)</th>
                        <th style="text-align: center; min-width: 130px;">Berita Acara (BA)</th>
                        <th style="text-align: center; width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredSessions)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 2.5rem 1rem; color: #64748b;">
                                <i class="bi bi-folder-x" style="font-size: 2.25rem; display: block; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                                Tidak ditemukan data arsip dokumen yang sesuai dengan kriteria filter saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($filteredSessions as $s): ?>
                            <tr>
                                <td style="text-align: center;">
                                    <?php if ($s['dh']): ?>
                                        <input type="checkbox" name="selected_dh_ids[]" value="<?= $s['dh']['id'] ?>" class="item-select-checkbox" onchange="updateSelectedCounter()" style="display:none;" id="chk_dh_<?= $s['dh']['id'] ?>">
                                    <?php endif; ?>
                                    <?php if ($s['ba']): ?>
                                        <input type="checkbox" name="selected_ba_ids[]" value="<?= $s['ba']['id'] ?>" class="item-select-checkbox" onchange="updateSelectedCounter()" style="display:none;" id="chk_ba_<?= $s['ba']['id'] ?>">
                                    <?php endif; ?>
                                    <input type="checkbox" class="session-master-checkbox" data-dh="<?= $s['dh']['id'] ?? 0 ?>" data-ba="<?= $s['ba']['id'] ?? 0 ?>" onchange="toggleSessionRow(this)">
                                </td>
                                <td style="text-align: center; color: #64748b;"><?= $no++ ?></td>
                                <td>
                                    <strong><?= date('d/m/Y', strtotime($s['tanggal_ujian'])) ?></strong>
                                    <div style="font-size: 0.75rem; color: #64748b;">
                                        Sesi <?= htmlspecialchars($s['sesi']) ?> &bull; <?= htmlspecialchars($s['ruang']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge" style="background: #eff6ff; color: #1d4ed8; font-weight: 600;">
                                        <?= htmlspecialchars($s['nama_kelas']) ?>
                                    </span>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">Tingkat <?= htmlspecialchars($s['tingkat']) ?></div>
                                </td>
                                <td>
                                    <strong style="color: #0f172a;"><?= htmlspecialchars($s['mata_pelajaran']) ?></strong>
                                </td>
                                <td>
                                    <div style="font-weight: 500;"><?= htmlspecialchars($s['pengawas_1'] ?: '-') ?></div>
                                    <?php if (!empty($s['pengawas_2'])): ?>
                                        <div style="font-size: 0.75rem; color: #64748b;"><?= htmlspecialchars($s['pengawas_2']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($s['status'] === 'complete'): ?>
                                        <span class="badge" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 4px 8px;">
                                            <i class="bi bi-check-circle-fill"></i> Lengkap
                                        </span>
                                    <?php elseif ($s['status'] === 'dh_only'): ?>
                                        <span class="badge" style="background: #fffbeb; color: #92400e; border: 1px solid #fde68a; padding: 4px 8px;">
                                            <i class="bi bi-exclamation-triangle-fill"></i> Kurang BA
                                        </span>
                                    <?php else: ?>
                                        <span class="badge" style="background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 4px 8px;">
                                            <i class="bi bi-exclamation-circle-fill"></i> Kurang DH
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($s['dh']): ?>
                                        <div style="display: flex; gap: 0.25rem; justify-content: center;">
                                            <a href="/admin/arsip-dhba.php?action=view_dh&id=<?= $s['dh']['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding: 2px 6px; font-size: 0.75rem;" title="Buka PDF Daftar Hadir di tab baru">
                                                <i class="bi bi-eye"></i> Lihat
                                            </a>
                                            <a href="/admin/arsip-dhba.php?action=download_dh&id=<?= $s['dh']['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 2px 6px; font-size: 0.75rem;" title="Unduh Berkas PDF Daftar Hadir">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 0.78rem; color: #94a3b8; font-style: italic;">(Belum Dibuat)</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($s['ba']): ?>
                                        <div style="display: flex; gap: 0.25rem; justify-content: center;">
                                            <a href="/admin/arsip-dhba.php?action=view_ba&id=<?= $s['ba']['id'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="padding: 2px 6px; font-size: 0.75rem;" title="Buka PDF Berita Acara di tab baru">
                                                <i class="bi bi-eye"></i> Lihat
                                            </a>
                                            <a href="/admin/arsip-dhba.php?action=download_ba&id=<?= $s['ba']['id'] ?>" class="btn btn-secondary btn-sm" style="padding: 2px 6px; font-size: 0.75rem;" title="Unduh Berkas PDF Berita Acara">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 0.78rem; color: #94a3b8; font-style: italic;">(Belum Dibuat)</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: flex; gap: 0.25rem; justify-content: center;">
                                        <?php if ($s['dh'] || $s['ba']): ?>
                                            <a href="/admin/arsip-dhba.php?action=download_session_zip&dh_id=<?= $s['dh']['id'] ?? 0 ?>&ba_id=<?= $s['ba']['id'] ?? 0 ?>" class="btn btn-secondary btn-sm" style="padding: 2px 6px; font-size: 0.75rem;" title="Unduh Arsip Sesi Ini (.ZIP)">
                                                <i class="bi bi-file-earmark-zip"></i>
                                            </a>
                                            <button type="button" class="btn btn-danger-soft btn-sm" style="padding: 2px 6px; font-size: 0.75rem;" onclick="confirmDeleteSession(<?= $s['dh']['id'] ?? 0 ?>, <?= $s['ba']['id'] ?? 0 ?>, '<?= htmlspecialchars(addslashes($s['nama_kelas'] . ' - ' . $s['mata_pelajaran'])) ?>')" title="Hapus Dokumen Sesi Ini">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</form>

<!-- Form Hapus Sesi Tunggal Tersembunyi -->
<form id="formDeleteSession" method="POST" action="/admin/arsip-dhba.php" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_session">
    <input type="hidden" name="dh_id" id="deleteSessionDhId">
    <input type="hidden" name="ba_id" id="deleteSessionBaId">
</form>

<!-- Form Bersihkan Semua Dokumen Tersembunyi -->
<form id="formResetAllDocs" method="POST" action="/admin/arsip-dhba.php" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_all_docs">
</form>

<!-- MODAL: Unduh ZIP Per Kelas -->
<div class="custom-modal" id="modalZipKelas" style="display: none;">
    <div style="background: #fff; width: 90%; max-width: 440px; border-radius: 12px; padding: 1.5rem; box-shadow: 0 20px 45px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: #0f172a;">
                <i class="bi bi-buildings-fill" style="color: var(--primary);"></i> Unduh ZIP Berkas Per Kelas
            </h3>
            <button type="button" onclick="closeModalZipKelas()" style="background:none; border:none; font-size:1.4rem; color:#94a3b8; cursor:pointer;">&times;</button>
        </div>
        <form method="GET" action="/admin/arsip-dhba.php">
            <input type="hidden" name="action" value="download_zip">
            <input type="hidden" name="mode" value="kelas">
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label class="form-label" for="zipSelectKelas">Pilih Kelas:</label>
                <select name="class_id" id="zipSelectKelas" class="form-select" required>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama_kelas']) ?> (Tingkat <?= htmlspecialchars($c['tingkat']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModalZipKelas()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-download"></i> Unduh File ZIP</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Unduh ZIP Per Tanggal -->
<div class="custom-modal" id="modalZipTanggal" style="display: none;">
    <div style="background: #fff; width: 90%; max-width: 440px; border-radius: 12px; padding: 1.5rem; box-shadow: 0 20px 45px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: #0f172a;">
                <i class="bi bi-calendar3" style="color: var(--primary);"></i> Unduh ZIP Berkas Per Tanggal
            </h3>
            <button type="button" onclick="closeModalZipTanggal()" style="background:none; border:none; font-size:1.4rem; color:#94a3b8; cursor:pointer;">&times;</button>
        </div>
        <form method="GET" action="/admin/arsip-dhba.php">
            <input type="hidden" name="action" value="download_zip">
            <input type="hidden" name="mode" value="tanggal">
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label class="form-label" for="zipInputTanggal">Pilih Tanggal Pelaksanaan Ujian:</label>
                <input type="date" name="tanggal" id="zipInputTanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModalZipTanggal()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-download"></i> Unduh File ZIP</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSessionRow(masterChk) {
    const dhId = masterChk.getAttribute('data-dh');
    const baId = masterChk.getAttribute('data-ba');
    if (dhId && dhId !== '0') {
        const cDh = document.getElementById('chk_dh_' + dhId);
        if (cDh) cDh.checked = masterChk.checked;
    }
    if (baId && baId !== '0') {
        const cBa = document.getElementById('chk_ba_' + baId);
        if (cBa) cBa.checked = masterChk.checked;
    }
    updateSelectedCounter();
}

function toggleSelectAllSessions(main) {
    document.querySelectorAll('.session-master-checkbox').forEach(chk => {
        chk.checked = main.checked;
        toggleSessionRow(chk);
    });
}

function updateSelectedCounter() {
    let count = 0;
    document.querySelectorAll('.session-master-checkbox:checked').forEach(() => count++);
    const btn = document.getElementById('btnDownloadSelectedZip');
    const text = document.getElementById('selectedCountText');
    if (text) text.textContent = count;
    if (btn) btn.disabled = (count === 0);
}

function submitDownloadSelectedZip() {
    document.getElementById('formBatchZip').submit();
}

function confirmDeleteSession(dhId, baId, title) {
    window.showConfirmDialog(
        `Apakah Anda yakin ingin menghapus arsip sesi "${title}"?\nBerkas PDF Daftar Hadir dan Berita Acara untuk sesi ini akan dihapus secara permanen.`,
        function() {
            document.getElementById('deleteSessionDhId').value = dhId;
            document.getElementById('deleteSessionBaId').value = baId;
            document.getElementById('formDeleteSession').submit();
        },
        'Hapus Dokumen Sesi',
        true
    );
}

function confirmResetAllDocuments() {
    window.showConfirmDialog(
        'PERINGATAN KRUSIAL:\nApakah Anda yakin ingin MENGHAPUS SEMUA DOKUMEN UJIAN (Seluruh Daftar Hadir dan Berita Acara)?\nSemua berkas PDF fisik dan lampiran foto akan dihapus permanen dari server.',
        function() {
            document.getElementById('formResetAllDocs').submit();
        },
        'Kosongkan Seluruh Arsip Dokumen',
        true
    );
}

function openModalZipKelas() {
    document.getElementById('modalZipKelas').style.display = 'flex';
}
function closeModalZipKelas() {
    document.getElementById('modalZipKelas').style.display = 'none';
}

function openModalZipTanggal() {
    document.getElementById('modalZipTanggal').style.display = 'flex';
}
function closeModalZipTanggal() {
    document.getElementById('modalZipTanggal').style.display = 'none';
}
</script>

<?php
require_once __DIR__ . '/layout_footer.php';
?>
