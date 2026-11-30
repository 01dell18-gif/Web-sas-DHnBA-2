<?php
/**
 * Backend Generator Terpadu: Daftar Hadir & Berita Acara (DHBA)
 * Menghasilkan PDF Daftar Hadir, PDF Berita Acara, Paket ZIP, serta menyimpan ke Database.
 * Generator Absensi dan Berita Acara Ujian - SMK Negeri 1 Klungkung
 */

require_once __DIR__ . '/config/functions.php';
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/vendor/dompdf/autoload.inc.php';
}

use Dompdf\Dompdf;
use Dompdf\Options;

// -------------------------------------------------------------
// A. Tangani Permintaan GET (Download Arsip / Single PDF)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    // 1. Unduh / Tampilkan Single PDF Daftar Hadir
    if ($action === 'get_dh' || $action === 'view_dh') {
        $id = (int)($_GET['id'] ?? 0);
        $dh = dbFetch("SELECT * FROM absensi WHERE id = :id", ['id' => $id]);
        if (!$dh || empty($dh['pdf_path'])) {
            die('Dokumen Daftar Hadir tidak ditemukan.');
        }
        $fullPath = __DIR__ . '/' . $dh['pdf_path'];
        if (!file_exists($fullPath)) {
            die('Berkas PDF Daftar Hadir tidak ditemukan di server.');
        }
        $filename = basename($fullPath);
        $disposition = ($action === 'view_dh') ? 'inline' : 'attachment';
        while (ob_get_level()) { ob_end_clean(); }
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    // 2. Unduh / Tampilkan Single PDF Berita Acara
    if ($action === 'get_ba' || $action === 'view_ba') {
        $id = (int)($_GET['id'] ?? 0);
        $ba = dbFetch("SELECT * FROM berita_acara WHERE id = :id", ['id' => $id]);
        if (!$ba || empty($ba['pdf_path'])) {
            die('Dokumen Berita Acara tidak ditemukan.');
        }
        $fullPath = __DIR__ . '/' . $ba['pdf_path'];
        if (!file_exists($fullPath)) {
            die('Berkas PDF Berita Acara tidak ditemukan di server.');
        }
        $filename = basename($fullPath);
        $disposition = ($action === 'view_ba') ? 'inline' : 'attachment';
        while (ob_get_level()) { ob_end_clean(); }
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    // 3. Unduh Paket ZIP DHBA Berdasarkan Kunci Dokumen (dhba_key)
    if ($action === 'get_zip') {
        $key = trim($_GET['key'] ?? '');
        if (empty($key)) {
            die('Kunci dokumen (DHBA Key) tidak valid.');
        }
        $dh = dbFetch("SELECT * FROM absensi WHERE dhba_key = :k ORDER BY id DESC LIMIT 1", ['k' => $key]);
        $ba = dbFetch("SELECT * FROM berita_acara WHERE dhba_key = :k ORDER BY id DESC LIMIT 1", ['k' => $key]);

        $filesToPack = [];
        if ($dh && !empty($dh['pdf_path']) && file_exists(__DIR__ . '/' . $dh['pdf_path'])) {
            $filesToPack[basename($dh['pdf_path'])] = __DIR__ . '/' . $dh['pdf_path'];
        }
        if ($ba && !empty($ba['pdf_path']) && file_exists(__DIR__ . '/' . $ba['pdf_path'])) {
            $filesToPack[basename($ba['pdf_path'])] = __DIR__ . '/' . $ba['pdf_path'];
        }

        // Sertakan foto dokumentasi asli jika ada
        if ($ba && !empty($ba['foto_dokumentasi'])) {
            $photos = json_decode($ba['foto_dokumentasi'], true);
            if (is_array($photos)) {
                foreach ($photos as $idx => $pRel) {
                    $pFull = __DIR__ . '/' . $pRel;
                    if (file_exists($pFull)) {
                        $filesToPack["Foto_Dokumentasi_" . ($idx + 1) . "." . pathinfo($pFull, PATHINFO_EXTENSION)] = $pFull;
                    }
                }
            }
        }

        if (empty($filesToPack)) {
            die('Tidak ada berkas PDF tersimpan untuk paket DHBA ini.');
        }

        $cleanKelas = preg_replace('/[^a-zA-Z0-9_\-]/', ' ', $dh['nama_kelas'] ?? ($ba['nama_kelas'] ?? 'Kelas'));
        $cleanMapel = preg_replace('/[^a-zA-Z0-9_\-]/', ' ', $dh['mata_pelajaran'] ?? ($ba['mata_pelajaran'] ?? 'Mapel'));
        $zipFilename = "Paket_DHBA-" . trim(preg_replace('/\s+/', ' ', $cleanKelas)) . "-" . trim(preg_replace('/\s+/', ' ', $cleanMapel)) . "-" . ($dh['tanggal_ujian'] ?? date('Y-m-d')) . ".zip";

        $tmpZip = tempnam(sys_get_temp_dir(), 'dhba_zip');
        if (create_zip_archive($tmpZip, $filesToPack)) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
            header('Content-Length: ' . filesize($tmpZip));
            readfile($tmpZip);
            @unlink($tmpZip);
            exit;
        } else {
            die('Gagal mengemas berkas ke dalam ZIP.');
        }
    }

    http_response_code(400);
    die('Aksi GET tidak dikenali.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed');
}

verify_csrf();

// 1. Ambil Parameter Metadata Ujian
$templateId = (int)($_POST['template_id'] ?? 1);
$namaUjian = trim($_POST['nama_ujian'] ?? 'Sumatif Akhir Semester (SAS) Ganjil');
$tahunAjaran = trim($_POST['tahun_ajaran'] ?? '2026/2027');
$semester = trim($_POST['semester'] ?? 'Ganjil');
$tanggalUjian = trim($_POST['tanggal_ujian'] ?? date('Y-m-d'));
$mataPelajaran = trim($_POST['mata_pelajaran'] ?? '');
$sesi = trim($_POST['sesi'] ?? '1');
$ruang = trim($_POST['ruang'] ?? 'Lab 1');
$jamMulai = trim($_POST['jam_mulai'] ?? '07:30');
$jamSelesai = trim($_POST['jam_selesai'] ?? '09:30');
$classId = (int)($_POST['class_id'] ?? 0);

$classInfo = dbFetch("SELECT * FROM kelas WHERE id = :id", ['id' => $classId]);
$namaKelas = trim($_POST['nama_kelas'] ?? ($classInfo['nama_kelas'] ?? "Kelas {$classId}"));
$tingkat = $classInfo['tingkat'] ?? 'XII';

// 2. Ambil Parameter Pengawas & Tanda Tangan
$namaPengawas1 = trim($_POST['nama_pengawas_1'] ?? '');
$nipPengawas1 = trim($_POST['nip_pengawas_1'] ?? '');
$namaPengawas2 = trim($_POST['nama_pengawas_2'] ?? '');
$nipPengawas2 = trim($_POST['nip_pengawas_2'] ?? '');
$signatureMode = trim($_POST['signature_mode'] ?? 'digital');
$ttd1 = trim($_POST['ttd_pengawas_1_data'] ?? '');
$ttd2 = trim($_POST['ttd_pengawas_2_data'] ?? '');
$action = trim($_POST['action'] ?? 'zip');

// 3. Olah Data Siswa & Rekap Kehadiran
$studentsInput = $_POST['students'] ?? [];
$studentsList = [];
$hadir = 0;
$dispensasi = 0;
$izin = 0;
$sakit = 0;
$tidakHadir = 0;

if (!empty($studentsInput)) {
    foreach ($studentsInput as $s) {
        $stStatus = trim($s['status'] ?? 'Hadir');
        $studentsList[] = [
            'id' => $s['id'] ?? 0,
            'nama' => $s['nama'] ?? '',
            'nis' => $s['nis'] ?? '',
            'status' => $stStatus
        ];
        if ($stStatus === 'Hadir') $hadir++;
        elseif ($stStatus === 'Dispensasi') $dispensasi++;
        elseif ($stStatus === 'Izin') $izin++;
        elseif ($stStatus === 'Sakit') $sakit++;
        else $tidakHadir++;
    }
} else if ($classId > 0) {
    // Fallback ambil siswa dari database jika tidak ada input form siswa
    $dbStudents = dbFetchAll("SELECT * FROM siswa WHERE class_id = :cid AND aktif = 1 ORDER BY nama ASC", ['cid' => $classId]);
    foreach ($dbStudents as $st) {
        $studentsList[] = [
            'id' => $st['id'],
            'nama' => $st['nama'],
            'nis' => $st['nis'],
            'status' => 'Hadir'
        ];
        $hadir++;
    }
}
$totalPeserta = count($studentsList);

// Hitungan untuk Berita Acara
$seharusnya = (int)($_POST['peserta_seharusnya'] ?? $totalPeserta);
if ($seharusnya === 0 && $totalPeserta > 0) $seharusnya = $totalPeserta;
$pesertaHadirBA = (int)($_POST['peserta_hadir'] ?? ($hadir + $dispensasi));
$pesertaTidakHadirBA = (int)($_POST['peserta_tidak_hadir'] ?? ($tidakHadir + $izin + $sakit));
$blangkoBA = (int)($_POST['blangko_berita_acara'] ?? 1);
$blangkoDH = (int)($_POST['blangko_daftar_hadir'] ?? 1);
$catatan = trim($_POST['catatan_pelaksanaan'] ?? 'Pelaksanaan ujian berjalan tertib, aman, dan lancar tanpa kendala teknis.');

// 4. Olah Foto Dokumentasi Berita Acara
$savedPhotos = [];
$docDir = __DIR__ . '/storage/uploads/dokumentasi';
if (!is_dir($docDir)) {
    mkdir($docDir, 0777, true);
}

// 4a. Cek apakah ada foto terunggah via FormData $_FILES
if (!empty($_FILES['foto_kegiatan']['name'][0])) {
    $count = count($_FILES['foto_kegiatan']['name']);
    for ($i = 0; $i < min($count, 4); $i++) {
        if ($_FILES['foto_kegiatan']['error'][$i] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['foto_kegiatan']['tmp_name'][$i];
            $ext = strtolower(pathinfo($_FILES['foto_kegiatan']['name'][$i], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $ext = 'jpg';
            }
            $targetName = 'dok_ba_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . ($i + 1) . '.' . $ext;
            $dest = $docDir . '/' . $targetName;
            if (move_uploaded_file($tmp, $dest)) {
                $savedPhotos[] = 'storage/uploads/dokumentasi/' . $targetName;
            }
        }
    }
}

// 4b. Cek apakah ada foto terkompresi Base64 dari browser JS
if (empty($savedPhotos) && !empty($_POST['foto_base64_json'])) {
    $base64List = json_decode($_POST['foto_base64_json'], true);
    if (is_array($base64List)) {
        foreach (array_slice($base64List, 0, 4) as $idx => $b64) {
            if (preg_match('/^data:image\/(\w+);base64,/', $b64, $m)) {
                $raw = base64_decode(substr($b64, strpos($b64, ',') + 1));
                if ($raw !== false) {
                    $ext = in_array(strtolower($m[1]), ['jpg', 'jpeg', 'png', 'webp']) ? strtolower($m[1]) : 'jpg';
                    $targetName = 'dok_ba_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . ($idx + 1) . '.' . $ext;
                    $dest = $docDir . '/' . $targetName;
                    if (file_put_contents($dest, $raw)) {
                        $savedPhotos[] = 'storage/uploads/dokumentasi/' . $targetName;
                    }
                }
            }
        }
    }
}

// 5. Template & Format Sekolah
$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');
$kopPath = __DIR__ . '/' . get_setting('kop_image_path', 'assets/img/kop-header.png');
$kopBase64 = '';
if (file_exists($kopPath)) {
    $type = pathinfo($kopPath, PATHINFO_EXTENSION);
    $data = file_get_contents($kopPath);
    $kopBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
}

$hariTanggalIndo = format_date_indo($tanggalUjian);
$hariArr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulanArr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$timestamp = strtotime($tanggalUjian);
$hariName = $hariArr[date('w', $timestamp)] ?? '';
$tglNum = (int)date('j', $timestamp);
$blnName = $bulanArr[(int)date('n', $timestamp)] ?? '';
$thnNum = date('Y', $timestamp);
$tglTeks = terbilang($tglNum);
$thnTeks = terbilang($thnNum);

$cleanMapel = preg_replace('/[^a-zA-Z0-9_\-]/', ' ', $mataPelajaran);
$cleanMapel = trim(preg_replace('/\s+/', ' ', $cleanMapel));
$cleanKelas = preg_replace('/[^a-zA-Z0-9_\-]/', ' ', $namaKelas);
$cleanKelas = trim(preg_replace('/\s+/', ' ', $cleanKelas));
$dhbaKey = 'DHBA_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4));

// =========================================================
// 6. GENERATE PDF DAFTAR HADIR
// =========================================================
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Daftar Hadir - <?= htmlspecialchars($namaKelas) ?> - <?= htmlspecialchars($mataPelajaran) ?></title>
<style>
    @page {
        size: A4 portrait;
        margin: 12mm 15mm 12mm 15mm;
    }
    body, table, th, td, p, div, span, li, ol, ul {
        font-family: 'Times New Roman', Times, serif;
    }
    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 9pt;
        color: #000;
        margin: 0;
        padding: 0;
        line-height: 1.3;
    }
    .kop-img {
        width: 100%;
        max-height: 90px;
        display: block;
        margin-bottom: 8px;
    }
    .doc-title {
        text-align: center;
        font-size: 11pt;
        font-weight: bold;
        text-transform: uppercase;
        margin-bottom: 12px;
        line-height: 1.35;
    }
    .meta-table {
        width: 100%;
        margin-bottom: 10px;
        font-size: 9pt;
        border-collapse: collapse;
    }
    .meta-table td {
        padding: 2px 0;
        vertical-align: top;
    }
    .main-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 12px;
        font-size: 8.5pt;
    }
    .main-table th {
        background-color: #f2f2f2;
        border: 1px solid #000;
        padding: 4px;
        text-align: center;
        font-weight: bold;
    }
    .main-table td {
        border: 1px solid #000;
        padding: 4px 6px;
        vertical-align: middle;
    }
    .rekap-table {
        border-collapse: collapse;
        font-size: 8.5pt;
        margin-top: 5px;
    }
    .rekap-table td, .rekap-table th {
        border: 1px solid #000;
        padding: 3px 8px;
        text-align: center;
    }
    .sig-table {
        width: 100%;
        margin-top: 15px;
        page-break-inside: avoid;
        font-size: 9pt;
    }
    .sig-table td {
        vertical-align: top;
        text-align: center;
        width: 50%;
    }
    .sig-space {
        height: 55px;
        margin: 3px 0;
    }
    .sig-img {
        max-height: 50px;
        max-width: 140px;
    }
</style>
</head>
<body>

<div style="margin-bottom: 8px;">
    <?= render_kop_surat_html(true) ?>
</div>

<div class="doc-title">
    DAFTAR HADIR PESERTA UJIAN<br>
    <?= htmlspecialchars($namaUjian) ?><br>
    TAHUN AJARAN <?= htmlspecialchars($tahunAjaran) ?>
</div>

<table class="meta-table">
    <tr>
        <td style="width: 16%;">Hari / Tanggal</td>
        <td style="width: 2%;">:</td>
        <td style="width: 38%;"><strong><?= $hariName ?>, <?= $hariTanggalIndo ?></strong></td>
        <td style="width: 14%;">Kelas</td>
        <td style="width: 2%;">:</td>
        <td style="width: 28%;"><strong><?= htmlspecialchars($namaKelas) ?></strong></td>
    </tr>
    <tr>
        <td>Mata Pelajaran</td>
        <td>:</td>
        <td><strong><?= htmlspecialchars($mataPelajaran) ?></strong></td>
        <td>Sesi / Ruang</td>
        <td>:</td>
        <td>Sesi <?= htmlspecialchars($sesi) ?> / <?= htmlspecialchars($ruang) ?></td>
    </tr>
    <tr>
        <td>Waktu Ujian</td>
        <td>:</td>
        <td><?= htmlspecialchars($jamMulai) ?> - <?= htmlspecialchars($jamSelesai) ?> WITA</td>
        <td>Semester</td>
        <td>:</td>
        <td><?= htmlspecialchars($semester) ?></td>
    </tr>
</table>

<table class="main-table">
    <thead>
        <tr>
            <th style="width: 30px;">No</th>
            <th style="width: 85px;">NIS</th>
            <th>Nama Peserta Didik</th>
            <th style="width: 95px;">Kehadiran</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($studentsList)): ?>
            <tr>
                <td colspan="4" style="text-align: center; padding: 15px; color: #666;">
                    (Tidak ada data siswa untuk kelas ini)
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($studentsList as $idx => $st): ?>
                <tr>
                    <td style="text-align: center;"><?= $idx + 1 ?></td>
                    <td style="text-align: center;"><?= htmlspecialchars($st['nis'] ?: '-') ?></td>
                    <td><?= htmlspecialchars($st['nama']) ?></td>
                    <td style="text-align: center;">
                        <strong><?= htmlspecialchars($st['status']) ?></strong>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div>
    <div style="font-weight: bold; font-size: 8.5pt;">Rekapitulasi Kehadiran:</div>
    <table class="rekap-table">
        <tr>
            <td>Hadir</td>
            <td>Dispensasi</td>
            <td>Izin</td>
            <td>Sakit</td>
            <td>Tidak Hadir</td>
            <td style="background-color: #f2f2f2;"><strong>Total Siswa</strong></td>
        </tr>
        <tr>
            <td><strong><?= $hadir ?></strong></td>
            <td><strong><?= $dispensasi ?></strong></td>
            <td><strong><?= $izin ?></strong></td>
            <td><strong><?= $sakit ?></strong></td>
            <td><strong style="<?= $tidakHadir > 0 ? 'color: red;' : '' ?>"><?= $tidakHadir ?></strong></td>
            <td style="background-color: #f2f2f2;"><strong><?= $totalPeserta ?></strong></td>
        </tr>
    </table>
</div>

<table class="sig-table">
    <tr>
        <td>
            <?php if (!empty($namaPengawas2)): ?>
                <div>Pengawas II,</div>
                <div class="sig-space">
                    <?php if ($signatureMode === 'digital' && !empty($ttd2)): ?>
                        <img class="sig-img" src="<?= $ttd2 ?>">
                    <?php endif; ?>
                </div>
                <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($namaPengawas2) ?></div>
                <div style="font-size: 8pt; color: #555;">NIP. <?= htmlspecialchars($nipPengawas2 ?: '-') ?></div>
            <?php endif; ?>
        </td>
        <td>
            <div>Pengawas I,</div>
            <div class="sig-space">
                <?php if ($signatureMode === 'digital' && !empty($ttd1)): ?>
                    <img class="sig-img" src="<?= $ttd1 ?>">
                <?php endif; ?>
            </div>
            <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($namaPengawas1) ?></div>
            <div style="font-size: 8pt; color: #555;">NIP. <?= htmlspecialchars($nipPengawas1 ?: '-') ?></div>
        </td>
    </tr>
</table>

</body>
</html>
<?php
$htmlDH = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Times-Roman');
$dompdfDH = new Dompdf($options);
$dompdfDH->loadHtml($htmlDH);
$dompdfDH->setPaper('A4', 'portrait');
$dompdfDH->render();
$pdfOutputDH = $dompdfDH->output();

// Simpan File PDF Daftar Hadir
$filenameDH = "DH-SAS GANJIL 26-27-{$cleanKelas}-{$cleanMapel}-{$tanggalUjian}.pdf";
$relativeDirDH = 'storage/absensi';
$fullDirDH = __DIR__ . '/' . $relativeDirDH;
if (!is_dir($fullDirDH)) mkdir($fullDirDH, 0777, true);
$fullPathDH = $fullDirDH . '/' . $filenameDH;
file_put_contents($fullPathDH, $pdfOutputDH);

// Simpan ke Tabel absensi
$relPdfPathDH = "{$relativeDirDH}/{$filenameDH}";
$newIdDH = dbInsert('absensi', [
    'nama_ujian' => $namaUjian,
    'tahun_ajaran' => $tahunAjaran,
    'semester' => $semester,
    'class_id' => $classId,
    'nama_kelas' => $namaKelas,
    'tingkat' => $tingkat,
    'mata_pelajaran' => $mataPelajaran,
    'sesi' => $sesi,
    'ruang' => $ruang,
    'tanggal_ujian' => $tanggalUjian,
    'jam_mulai' => $jamMulai,
    'jam_selesai' => $jamSelesai,
    'peserta_hadir' => $hadir,
    'peserta_dispensasi' => $dispensasi,
    'peserta_izin' => $izin,
    'peserta_sakit' => $sakit,
    'peserta_tidak_hadir' => $tidakHadir,
    'total_peserta' => $totalPeserta,
    'nama_pengawas_1' => $namaPengawas1,
    'nip_pengawas_1' => $nipPengawas1,
    'nama_pengawas_2' => $namaPengawas2,
    'nip_pengawas_2' => $nipPengawas2,
    'signature_mode' => $signatureMode,
    'ttd_pengawas_1' => $ttd1,
    'ttd_pengawas_2' => $ttd2,
    'pdf_path' => $relPdfPathDH,
    'file_size' => strlen($pdfOutputDH),
    'data_siswa' => json_encode($studentsList, JSON_UNESCAPED_UNICODE),
    'dhba_key' => $dhbaKey,
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s')
]);

// =========================================================
// 7. GENERATE PDF BERITA ACARA
// =========================================================
// Ambil template Berita Acara
$tpl = dbFetch("SELECT * FROM template_ujian WHERE id = :id", ['id' => $templateId]);
if (!$tpl) {
    $tpl = dbFetch("SELECT * FROM template_ujian WHERE aktif = 1 LIMIT 1");
}

$rawJudul = $tpl['judul_berita_acara'] ?? "BERITA ACARA\nPENYELENGGARAAN SUMATIF AKHIR SEMESTER (SAS) GANJIL\nTAHUN AJARAN [tahun_ajaran]";
$rawRedaksi = $tpl['redaksi_isi'] ?? '';

// Dictionary Substitusi Placeholder
$substitutions = [
    '[nama_ujian]' => $namaUjian,
    '[tahun_ajaran]' => $tahunAjaran,
    '[semester]' => $semester,
    '[hari]' => $hariName,
    '[tanggal]' => $tglNum,
    '[tanggal_teks]' => $tglTeks,
    '[bulan]' => $blnName,
    '[tahun]' => $thnNum,
    '[tahun_teks]' => $thnTeks,
    '[jam_mulai]' => $jamMulai,
    '[jam_selesai]' => $jamSelesai,
    '[mata_pelajaran]' => $mataPelajaran,
    '[kelas]' => $namaKelas,
    '[ruang]' => $ruang,
    '[sekolah]' => $namaSekolah,
    '[peserta_seharusnya]' => $seharusnya,
    '[peserta_hadir]' => $pesertaHadirBA,
    '[peserta_tidak_hadir]' => $pesertaTidakHadirBA,
    '[blangko_berita_acara]' => $blangkoBA,
    '[blangko_daftar_hadir]' => $blangkoDH,
    '[catatan_pelaksanaan]' => nl2br(htmlspecialchars($catatan))
];

$parsedJudul = nl2br(htmlspecialchars(str_replace(array_keys($substitutions), array_values($substitutions), $rawJudul)));

if (!empty($rawRedaksi)) {
    $parsedRedaksi = str_replace(array_keys($substitutions), array_values($substitutions), $rawRedaksi);
} else {
    // Default Fallback Redaksi
    $parsedRedaksi = '
    <p>Pada hari ini <strong>' . $hariName . '</strong>, tanggal <strong>' . $tglNum . '</strong> (<strong>' . $tglTeks . '</strong>) bulan <strong>' . $blnName . '</strong> tahun <strong>' . $thnNum . '</strong> (<strong>' . $thnTeks . '</strong>):</p>
    <ol style="margin: 6px 0 12px 24px; padding: 0;">
        <li style="margin-bottom: 6px;">Telah diselenggarakan <strong>' . htmlspecialchars($namaUjian) . '</strong> Tahun Ajaran <strong>' . htmlspecialchars($tahunAjaran) . '</strong> dari pukul <strong>' . htmlspecialchars($jamMulai) . '</strong> sampai dengan pukul <strong>' . htmlspecialchars($jamSelesai) . '</strong> WITA.
            <ul style="list-style-type: disc; margin: 4px 0 6px 20px; padding: 0;">
                <li>Pada Sekolah: <strong>' . htmlspecialchars($namaSekolah) . '</strong></li>
                <li>Kelas: <strong>' . htmlspecialchars($namaKelas) . '</strong></li>
                <li>Mata Pelajaran: <strong>' . htmlspecialchars($mataPelajaran) . '</strong></li>
                <li>Ruang: <strong>' . htmlspecialchars($ruang) . '</strong></li>
            </ul>
        </li>
        <li style="margin-bottom: 6px;">Keadaan Peserta Didik:
            <ul style="list-style-type: disc; margin: 4px 0 6px 20px; padding: 0;">
                <li>Jumlah peserta seharusnya: <strong>' . $seharusnya . '</strong> orang</li>
                <li>Jumlah peserta yang hadir: <strong>' . $pesertaHadirBA . '</strong> orang</li>
                <li>Jumlah peserta yang tidak hadir: <strong>' . $pesertaTidakHadirBA . '</strong> orang</li>
            </ul>
        </li>
        <li style="margin-bottom: 6px;">Blangko dokumen yang digunakan:
            <ul style="list-style-type: disc; margin: 4px 0 6px 20px; padding: 0;">
                <li>Lembar Berita Acara: <strong>' . $blangkoBA . '</strong> eksemplar</li>
                <li>Lembar Daftar Hadir: <strong>' . $blangkoDH . '</strong> eksemplar</li>
            </ul>
        </li>
        <li style="margin-bottom: 6px;">Catatan selama pelaksanaan:
            <div style="font-style: italic; margin-top: 3px;">"' . nl2br(htmlspecialchars($catatan)) . '"</div>
        </li>
    </ol>
    <p>Demikian Berita Acara ini dibuat dengan sesungguhnya untuk dapat dipergunakan sebagaimana mestinya.</p>
    ';
}

// Ubah Foto ke Base64 untuk disematkan di Halaman 2 Dompdf
$photoBase64List = [];
foreach ($savedPhotos as $relP) {
    $absP = __DIR__ . '/' . $relP;
    if (file_exists($absP)) {
        $ext = pathinfo($absP, PATHINFO_EXTENSION);
        $data = file_get_contents($absP);
        if ($data !== false) {
            $photoBase64List[] = 'data:image/' . $ext . ';base64,' . base64_encode($data);
        }
    }
}

ob_start();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Berita Acara - <?= htmlspecialchars($namaKelas) ?> - <?= htmlspecialchars($mataPelajaran) ?></title>
<style>
    @page {
        size: A4 portrait;
        margin: 12mm 15mm 12mm 15mm;
    }
    body, table, th, td, p, div, span, li, ol, ul {
        font-family: 'Times New Roman', Times, serif;
    }
    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 9.5pt;
        color: #000;
        margin: 0;
        padding: 0;
        line-height: 1.4;
    }
    .kop-img {
        width: 100%;
        max-height: 90px;
        display: block;
        margin-bottom: 8px;
    }
    .doc-title {
        text-align: center;
        font-size: 11pt;
        font-weight: bold;
        text-transform: uppercase;
        margin: 8px 0 14px 0;
        line-height: 1.35;
    }
    .sig-table {
        width: 100%;
        margin-top: 25px;
        page-break-inside: avoid;
        font-size: 9.5pt;
    }
    .sig-table td {
        vertical-align: top;
        text-align: center;
        width: 50%;
    }
    .sig-space {
        height: 60px;
        margin: 4px 0;
    }
    .sig-img {
        max-height: 55px;
        max-width: 150px;
    }
    .page-break {
        page-break-before: always;
    }
    .photo-grid {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    .photo-grid td {
        width: 50%;
        padding: 8px;
        text-align: center;
        vertical-align: middle;
    }
    .photo-frame {
        border: 1px solid #ccc;
        padding: 4px;
        background: #fff;
        display: inline-block;
    }
    .photo-frame img {
        max-width: 250px;
        max-height: 180px;
        object-fit: cover;
        display: block;
    }
</style>
</head>
<body>

<!-- HALAMAN 1: BERITA ACARA RESMI -->
<div style="margin-bottom: 8px;">
    <?= render_kop_surat_html(true) ?>
</div>

<div class="doc-title">
    <?= $parsedJudul ?>
</div>

<div style="text-align: justify; margin: 10px 0;">
    <?= $parsedRedaksi ?>
</div>

<table class="sig-table">
    <tr>
        <td>
            <?php if (!empty($namaPengawas2)): ?>
                <div>Pengawas II,</div>
                <div class="sig-space">
                    <?php if ($signatureMode === 'digital' && !empty($ttd2)): ?>
                        <img class="sig-img" src="<?= $ttd2 ?>">
                    <?php endif; ?>
                </div>
                <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($namaPengawas2) ?></div>
                <div style="font-size: 8.5pt; color: #555;">NIP. <?= htmlspecialchars($nipPengawas2 ?: '-') ?></div>
            <?php endif; ?>
        </td>
        <td>
            <div>Pengawas I,</div>
            <div class="sig-space">
                <?php if ($signatureMode === 'digital' && !empty($ttd1)): ?>
                    <img class="sig-img" src="<?= $ttd1 ?>">
                <?php endif; ?>
            </div>
            <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($namaPengawas1) ?></div>
            <div style="font-size: 8.5pt; color: #555;">NIP. <?= htmlspecialchars($nipPengawas1 ?: '-') ?></div>
        </td>
    </tr>
</table>

<!-- HALAMAN 2: LAMPIRAN FOTO DOKUMENTASI KEGIATAN -->
<div class="page-break"></div>

<div style="margin-bottom: 8px;">
    <?= render_kop_surat_html(true) ?>
</div>

<div class="doc-title" style="margin-bottom: 10px;">
    LAMPIRAN BUKTI PELAKSANAAN UJIAN<br>
    <span style="font-size: 10pt; font-weight: normal;"><?= htmlspecialchars($namaUjian) ?> T.A <?= htmlspecialchars($tahunAjaran) ?></span>
</div>

<table style="width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 9pt; border-bottom: 1.5px solid #000; padding-bottom: 6px;">
    <tr>
        <td style="width: 55%; vertical-align: top;">
            <strong>Mata Pelajaran:</strong> <?= htmlspecialchars($mataPelajaran) ?><br>
            <strong>Kelas / Ruang:</strong> <?= htmlspecialchars($namaKelas) ?> / <?= htmlspecialchars($ruang) ?>
        </td>
        <td style="width: 45%; vertical-align: top;">
            <strong>Hari / Tanggal:</strong> <?= $hariName ?>, <?= $hariTanggalIndo ?><br>
            <strong>Waktu Ujian:</strong> <?= htmlspecialchars($jamMulai) ?> - <?= htmlspecialchars($jamSelesai) ?> WITA
        </td>
    </tr>
</table>

<?php if (empty($photoBase64List)): ?>
    <div style="text-align: center; padding: 40px 10px; color: #64748b; border: 1px dashed #cbd5e1; border-radius: 6px; margin: 20px 0;">
        (Tidak ada foto dokumentasi yang diunggah untuk sesi ujian ini)
    </div>
<?php else: ?>
    <table class="photo-grid">
        <tr>
            <td style="text-align: center;">
                <div class="photo-frame">
                    <img src="<?= $photoBase64List[0] ?>" alt="Dokumentasi 1">
                </div>
                <div style="font-size: 8pt; color: #555; margin-top: 4px;">Foto Pelaksanaan 1</div>
            </td>
            <td style="text-align: center;">
                <?php if (isset($photoBase64List[1])): ?>
                    <div class="photo-frame">
                        <img src="<?= $photoBase64List[1] ?>" alt="Dokumentasi 2">
                    </div>
                    <div style="font-size: 8pt; color: #555; margin-top: 4px;">Foto Pelaksanaan 2</div>
                <?php endif; ?>
            </td>
        </tr>
        <?php if (isset($photoBase64List[2]) || isset($photoBase64List[3])): ?>
            <tr>
                <td style="text-align: center;">
                    <?php if (isset($photoBase64List[2])): ?>
                        <div class="photo-frame">
                            <img src="<?= $photoBase64List[2] ?>" alt="Dokumentasi 3">
                        </div>
                        <div style="font-size: 8pt; color: #555; margin-top: 4px;">Foto Pelaksanaan 3</div>
                    <?php endif; ?>
                </td>
                <td style="text-align: center;">
                    <?php if (isset($photoBase64List[3])): ?>
                        <div class="photo-frame">
                            <img src="<?= $photoBase64List[3] ?>" alt="Dokumentasi 4">
                        </div>
                        <div style="font-size: 8pt; color: #555; margin-top: 4px;">Foto Pelaksanaan 4</div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endif; ?>
    </table>
<?php endif; ?>

<table class="sig-table">
    <tr>
        <td>
            <?php if (!empty($namaPengawas2)): ?>
                <div>Pengawas II,</div>
                <div class="sig-space">
                    <?php if ($signatureMode === 'digital' && !empty($ttd2)): ?>
                        <img class="sig-img" src="<?= $ttd2 ?>">
                    <?php endif; ?>
                </div>
                <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($namaPengawas2) ?></div>
                <div style="font-size: 8.5pt; color: #555;">NIP. <?= htmlspecialchars($nipPengawas2 ?: '-') ?></div>
            <?php endif; ?>
        </td>
        <td>
            <div>Pengawas I,</div>
            <div class="sig-space">
                <?php if ($signatureMode === 'digital' && !empty($ttd1)): ?>
                    <img class="sig-img" src="<?= $ttd1 ?>">
                <?php endif; ?>
            </div>
            <div style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($namaPengawas1) ?></div>
            <div style="font-size: 8.5pt; color: #555;">NIP. <?= htmlspecialchars($nipPengawas1 ?: '-') ?></div>
        </td>
    </tr>
</table>

</body>
</html>
<?php
$htmlBA = ob_get_clean();

$dompdfBA = new Dompdf($options);
$dompdfBA->loadHtml($htmlBA);
$dompdfBA->setPaper('A4', 'portrait');
$dompdfBA->render();
$pdfOutputBA = $dompdfBA->output();

// Simpan File PDF Berita Acara
$filenameBA = "BA-SAS GANJIL 26-27-{$cleanKelas}-{$cleanMapel}-{$tanggalUjian}.pdf";
$relativeDirBA = 'storage/berita-acara';
$fullDirBA = __DIR__ . '/' . $relativeDirBA;
if (!is_dir($fullDirBA)) mkdir($fullDirBA, 0777, true);
$fullPathBA = $fullDirBA . '/' . $filenameBA;
file_put_contents($fullPathBA, $pdfOutputBA);

// Simpan ke Tabel berita_acara
$relPdfPathBA = "{$relativeDirBA}/{$filenameBA}";
$newIdBA = dbInsert('berita_acara', [
    'template_id' => $templateId,
    'nama_ujian' => $namaUjian,
    'tahun_ajaran' => $tahunAjaran,
    'semester' => $semester,
    'class_id' => $classId,
    'nama_kelas' => $namaKelas,
    'tingkat' => $tingkat,
    'mata_pelajaran' => $mataPelajaran,
    'tanggal_ujian' => $tanggalUjian,
    'jam_mulai' => $jamMulai,
    'jam_selesai' => $jamSelesai,
    'ruang' => $ruang,
    'peserta_seharusnya' => $seharusnya,
    'peserta_hadir' => $pesertaHadirBA,
    'peserta_tidak_hadir' => $pesertaTidakHadirBA,
    'blangko_berita_acara' => $blangkoBA,
    'blangko_daftar_hadir' => $blangkoDH,
    'catatan_pelaksanaan' => $catatan,
    'nama_pengawas_1' => $namaPengawas1,
    'nip_pengawas_1' => $nipPengawas1,
    'nama_pengawas_2' => $namaPengawas2,
    'nip_pengawas_2' => $nipPengawas2,
    'signature_mode' => $signatureMode,
    'ttd_pengawas_1' => $ttd1,
    'ttd_pengawas_2' => $ttd2,
    'foto_dokumentasi' => json_encode($savedPhotos, JSON_UNESCAPED_UNICODE),
    'pdf_path' => $relPdfPathBA,
    'file_size' => strlen($pdfOutputBA),
    'dhba_key' => $dhbaKey,
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s')
]);

log_activity('CREATE_DHBA', "Membuat Formulir Terpadu DHBA {$namaKelas} ({$mataPelajaran}) - DH #{$newIdDH} & BA #{$newIdBA}");

// =========================================================
// 8. OUTPUT KE PENGGUNA SESUAI ACTION
// =========================================================
while (ob_get_level()) { ob_end_clean(); }

// 8-AJAX. Simpan DHBA via AJAX dan kembalikan JSON untuk Popup Modal Unduh
if ($action === 'save_ajax' || $action === 'ajax' || $action === 'simpan') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'message' => 'Dokumen Daftar Hadir dan Berita Acara berhasil disimpan!',
        'dhba_key' => $dhbaKey,
        'id_dh' => $newIdDH,
        'id_ba' => $newIdBA,
        'nama_kelas' => $namaKelas,
        'mata_pelajaran' => $mataPelajaran,
        'tanggal_ujian' => $tanggalUjian,
        'url_zip' => '/generate-dhba.php?action=get_zip&key=' . urlencode($dhbaKey),
        'url_ba' => '/generate-dhba.php?action=get_ba&id=' . $newIdBA,
        'url_dh' => '/generate-dhba.php?action=get_dh&id=' . $newIdDH
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 8a. Unduh Single PDF Daftar Hadir
if ($action === 'download_dh') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filenameDH . '"');
    header('Content-Length: ' . strlen($pdfOutputDH));
    echo $pdfOutputDH;
    exit;
}

// 8b. Lihat Single PDF Daftar Hadir di Tab Baru
if ($action === 'view_dh') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $filenameDH . '"');
    header('Content-Length: ' . strlen($pdfOutputDH));
    echo $pdfOutputDH;
    exit;
}

// 8c. Unduh Single PDF Berita Acara
if ($action === 'download_ba') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filenameBA . '"');
    header('Content-Length: ' . strlen($pdfOutputBA));
    echo $pdfOutputBA;
    exit;
}

// 8d. Lihat Single PDF Berita Acara di Tab Baru
if ($action === 'view_ba') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $filenameBA . '"');
    header('Content-Length: ' . strlen($pdfOutputBA));
    echo $pdfOutputBA;
    exit;
}

// 8e. Unduh Sekaligus File ZIP (Default Action: Paket Dokumen DHBA)
$zipFilename = "Paket_DHBA-{$cleanKelas}-{$cleanMapel}-{$tanggalUjian}.zip";
$tmpZip = tempnam(sys_get_temp_dir(), 'dhba_zip');

$filesToPack = [
    $filenameDH => $fullPathDH,
    $filenameBA => $fullPathBA
];

// Opsional: sertakan juga foto asli jika ada
foreach ($savedPhotos as $idx => $pRel) {
    $pFull = __DIR__ . '/' . $pRel;
    if (file_exists($pFull)) {
        $filesToPack["Foto_Dokumentasi_" . ($idx + 1) . "." . pathinfo($pFull, PATHINFO_EXTENSION)] = $pFull;
    }
}

if (create_zip_archive($tmpZip, $filesToPack)) {
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
    header('Content-Length: ' . filesize($tmpZip));
    readfile($tmpZip);
    @unlink($tmpZip);
    exit;
}

// Fallback jika pembuatan ZIP gagal: kirim PDF Berita Acara
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filenameBA . '"');
header('Content-Length: ' . strlen($pdfOutputBA));
echo $pdfOutputBA;
exit;
