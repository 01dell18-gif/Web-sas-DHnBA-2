<?php
require_once __DIR__ . '/config/functions.php';
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/vendor/dompdf/autoload.inc.php';
}

use Dompdf\Dompdf;
use Dompdf\Options;

// If GET view existing by id
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $pakta = dbFetch("SELECT * FROM pakta_integritas WHERE id = :id", ['id' => $id]);
    if (!$pakta) {
        die('Dokumen Pakta Integritas tidak ditemukan.');
    }

    $filePath = __DIR__ . '/' . $pakta['file_pdf'];
    if (!empty($pakta['file_pdf']) && file_exists($filePath)) {
        $action = $_GET['action'] ?? 'view';
        $filename = basename($filePath);
        header('Content-Type: application/pdf');
        if ($action === 'download') {
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        } else {
            header('Content-Disposition: inline; filename="' . $filename . '"');
        }
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }
}

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /pakta-integritas.php');
    exit;
}

verify_csrf();

$peran = in_array($_POST['peran'] ?? '', ['pengawas', 'panitia']) ? $_POST['peran'] : 'pengawas';
$nama = trim($_POST['nama'] ?? '');
$nip = trim($_POST['nip'] ?? '');
if ($nip === '' || $nip === '0') $nip = '-';

$jabatanDefault = $peran === 'panitia' ? 'Panitia Ujian SAS' : 'Guru Pengawas';
$jabatan = trim($_POST['jabatan'] ?? $jabatanDefault);
if ($jabatan === '' || ($peran === 'pengawas' && empty($_POST['jabatan']))) {
    $jabatan = $jabatanDefault;
}
$labelJabatan = $peran === 'panitia' ? 'Jabatan dalam panitia' : 'Jabatan';

$tempatDokumen = trim($_POST['tempat_dokumen'] ?? 'Klungkung');
if ($tempatDokumen === '') $tempatDokumen = 'Klungkung';

$tanggalSurat = trim($_POST['tanggal_surat'] ?? date('d F Y'));
if ($tanggalSurat === '') $tanggalSurat = date('d F Y');

$tandaTangan = trim($_POST['tanda_tangan'] ?? '');

if ($nama === '') {
    set_flash('danger', 'Nama lengkap wajib diisi.');
    header('Location: /pakta-integritas.php');
    exit;
}

// Fetch template from database
$tpl = dbFetch("SELECT * FROM template_pakta WHERE jenis_pakta = :j", ['j' => $peran]);
if (!$tpl) {
    // Fallback standard
    if ($peran === 'panitia') {
        $tpl = [
            'judul_dokumen' => 'PAKTA INTEGRITAS PANITIA PELAKSANA',
            'subjudul_dokumen' => 'KEGIATAN SUMATIF AKHIR SEMESTER (SAS) {semester} TAHUN AJARAN {tahun_ajaran}',
            'kalimat_pembuka' => 'Dengan ini menyatakan telah menyadari, memahami, dan berjanji untuk memegang teguh serta melaksanakan Pakta Integritas Panitia Sumatif Akhir Semester (SAS) {semester} sebagai berikut:',
            'butir_ikrar' => "1. Akan melaksanakan seluruh tugas dan tanggung jawab kepanitiaan dengan jujur, profesional, dan berintegritas tinggi.\n2. Akan menjaga kerahasiaan dan keamanan semua dokumen yang terkait dengan pelaksanaan SAS, terutama naskah soal, kunci jawaban, dan data nilai peserta didik.\n3. Tidak akan membocorkan, menyebarluaskan, atau memfasilitasi kebocoran naskah soal/jawaban kepada siapapun, baik sebelum, selama, maupun sesudah pelaksanaan SAS.\n4. Akan melaksanakan tugas sesuai dengan pedoman dan prosedur pelaksanaan SAS yang telah ditetapkan oleh sekolah/madrasah.\n5. Akan bekerja sama dan berkoordinasi dengan seluruh anggota panitia dan pihak terkait demi kelancaran dan kesuksesan pelaksanaan SAS.",
            'kalimat_penutup' => 'Pernyataan ini dibuat dengan kesadaran penuh dan tanpa paksaan dari pihak manapun, serta akan saya laksanakan dengan sebaik-baiknya.',
            'tempat_dokumen' => $tempatDokumen,
            'tanggal_dokumen' => '{tanggal}',
            'label_pembuat' => 'Yang membuat pernyataan,'
        ];
    } else {
        $tpl = [
            'judul_dokumen' => 'PAKTA INTEGRITAS PENGAWAS RUANG',
            'subjudul_dokumen' => 'KEGIATAN SUMATIF AKHIR SEMESTER (SAS) {semester} TAHUN AJARAN {tahun_ajaran}',
            'kalimat_pembuka' => 'Dalam rangka pelaksanaan kegiatan Sumatif Akhir Semester (SAS) {semester} Tahun Ajaran {tahun_ajaran}, dengan ini menyatakan secara sadar dan sungguh-sungguh bahwa saya berkomitmen untuk:',
            'butir_ikrar' => "1. Melaksanakan tugas pengawasan dengan penuh tanggung jawab, disiplin, jujur, dan adil sesuai dengan Prosedur Operasi Standar (POS) Penyelenggaraan SAS yang berlaku.\n2. Menjaga kerahasiaan dokumen SAS, termasuk naskah soal, lembar jawaban, dan kunci jawaban, serta tidak membocorkan atau menyebarluaskannya dalam bentuk apapun.\n3. Tidak membantu atau memfasilitasi peserta didik dalam melakukan kecurangan (seperti memberikan petunjuk jawaban, memberi kesempatan menyontek, atau mengizinkan kerja sama).\n4. Menegakkan tata tertib ujian secara konsisten dan tidak diskriminatif kepada seluruh peserta ujian di ruang yang saya awasi.\n5. Memastikan seluruh peserta didik yang berada di ruang pengawasan saya telah menandatangani daftar hadir dan mengikuti ujian dengan tertib.\n6. Melaporkan setiap dugaan atau temuan pelanggaran dan kecurangan yang terjadi selama pelaksanaan ujian kepada Ketua Panitia/Kepala Sekolah.\n7. Menjaga integritas dan kredibilitas hasil Sumatif Akhir Tahun demi peningkatan mutu pendidikan.",
            'kalimat_penutup' => 'Apabila saya melanggar hal-hal yang telah saya nyatakan dalam Pakta Integritas ini, saya bersedia dikenakan sanksi moral, sanksi administratif, hingga sanksi hukum sesuai dengan peraturan dan ketentuan perundang-undangan yang berlaku.',
            'tempat_dokumen' => $tempatDokumen,
            'tanggal_dokumen' => '{tanggal}',
            'label_pembuat' => 'Yang membuat pernyataan,'
        ];
    }
}

$tahunAjaran = get_setting('tahun_ajaran', '2026/2027');
$semester = get_setting('semester', 'Ganjil');
$namaSekolah = get_setting('nama_sekolah', 'SMK NEGERI FYJ Channel');

// Variable replacement helper
$search = [
    '{semester}', '[semester]',
    '{tahun_ajaran}', '[tahun_ajaran]',
    '[nama_sekolah]',
    '[nama]', '[nip]', '[jabatan]',
    '[tempat_cetak]', '{tanggal}', '[tanggal]'
];
$replace = [
    $semester, $semester,
    $tahunAjaran, $tahunAjaran,
    $namaSekolah,
    $nama, $nip, $jabatan,
    $tempatDokumen, $tanggalSurat, $tanggalSurat
];

$judul = str_replace($search, $replace, $tpl['judul_dokumen']);
$subjudul = str_replace($search, $replace, $tpl['subjudul_dokumen']);
$pembuka = str_replace($search, $replace, $tpl['kalimat_pembuka']);
$butirRaw = str_replace($search, $replace, $tpl['butir_ikrar']);
$penutup = str_replace($search, $replace, $tpl['kalimat_penutup']);
$labelPembuat = $tpl['label_pembuat'] ?: 'Yang membuat pernyataan,';

// Insert initial DB record
$paktaId = dbInsert('pakta_integritas', [
    'peran' => $peran,
    'nama' => $nama,
    'nip' => $nip,
    'jabatan' => $jabatan,
    'tempat_dokumen' => $tempatDokumen,
    'tanggal_surat' => $tanggalSurat,
    'tanda_tangan' => $tandaTangan,
    'file_pdf' => '',
    'judul_dokumen' => $judul,
    'subjudul_dokumen' => $subjudul,
    'kalimat_pembuka' => $pembuka,
    'butir_ikrar' => $butirRaw,
    'kalimat_penutup' => $penutup,
    'created_at' => date('Y-m-d H:i:s'),
    'updated_at' => date('Y-m-d H:i:s')
]);

log_activity('CREATE_PAKTA_INTEGRITAS', "Membuat Pakta Integritas ({$peran}) untuk {$nama} (ID #{$paktaId})");

// Generate PDF
$sanitizedNama = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nama);
$pdfFilename = "Pakta_Integritas_{$peran}_{$sanitizedNama}_" . date('Ymd_His') . ".pdf";
$pdfRelativePath = "storage/pakta-integritas/" . $pdfFilename;
$pdfFullPath = __DIR__ . '/' . $pdfRelativePath;

// Parse butir-butir
$butirLines = explode("\n", $butirRaw);
$butirListHtml = '';
foreach ($butirLines as $bl) {
    $bl = trim($bl);
    if ($bl !== '') {
        $cleanBl = preg_replace('/^(\d+[\.\)]|\-|\*)\s*/', '', $bl);
        $butirListHtml .= "<li style=\"margin-bottom: 5px; text-align: justify;\">" . htmlspecialchars($cleanBl) . "</li>";
    }
}

// Signature HTML
$signatureHtml = '<div style="height: 55px;"></div>';
if (!empty($tandaTangan) && strpos($tandaTangan, 'data:image') === 0) {
    $signatureHtml = '<div style="height: 55px; margin: 4px 0;"><img src="' . htmlspecialchars($tandaTangan) . '" style="max-height: 50px; max-width: 140px; display: inline-block;"></div>';
}

$kopHtml = render_kop_surat_html(true);

$pdfHtml = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{$judul}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 18mm 12mm 18mm;
        }
        body, table, th, td, p, div, span, h2, h4, ol, li {
            font-family: 'Times New Roman', Times, serif;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.35;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .kop-wrapper {
            margin-bottom: 10px;
        }
        h2 {
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            margin: 10px 0 3px 0;
            text-transform: uppercase;
        }
        h4 {
            font-size: 10.5pt;
            font-weight: bold;
            text-align: center;
            margin: 0 0 14px 0;
            text-transform: uppercase;
        }
        .identitas-table {
            width: 100%;
            margin-bottom: 8px;
            border-collapse: collapse;
        }
        .identitas-table td {
            padding: 2px 2px;
            vertical-align: top;
            font-size: 11pt;
        }
        ol.butir-list {
            margin: 6px 0 12px 0;
            padding-left: 22px;
        }
        ol.butir-list li {
            line-height: 1.38;
            margin-bottom: 5px;
        }
        .ttd-box {
            float: right;
            width: 250px;
            text-align: center;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="kop-wrapper">
        {$kopHtml}
    </div>

    <h2>{$judul}</h2>
    <h4>{$subjudul}</h4>

    <p style="margin: 0 0 4px 0;">Saya yang bertanda tangan di bawah ini:</p>
    <table class="identitas-table">
        <tr>
            <td style="width: 175px;">Nama</td>
            <td style="width: 15px;">:</td>
            <td><strong>{$nama}</strong></td>
        </tr>
        <tr>
            <td>NIP</td>
            <td>:</td>
            <td>{$nip}</td>
        </tr>
        <tr>
            <td>{$labelJabatan}</td>
            <td>:</td>
            <td>{$jabatan}</td>
        </tr>
    </table>

    <p style="text-align: justify; margin: 6px 0 8px 0;">
        {$pembuka}
    </p>

    <ol class="butir-list">
        {$butirListHtml}
    </ol>

    <p style="text-align: justify; margin: 10px 0 15px 0;">
        {$penutup}
    </p>

    <div class="ttd-box">
        <div>{$tempatDokumen}, {$tanggalSurat}</div>
        <div style="margin-top: 2px;">{$labelPembuat}</div>
        {$signatureHtml}
        <div>
            <strong style="text-decoration: underline;">{$nama}</strong><br>
            NIP. {$nip}
        </div>
    </div>
    <div style="clear: both;"></div>
</body>
</html>
HTML;

// Generate PDF via Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Times-Roman');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($pdfHtml);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$pdfOutput = $dompdf->output();
file_put_contents($pdfFullPath, $pdfOutput);

// Update database with file path
dbUpdate('pakta_integritas', ['file_pdf' => $pdfRelativePath], 'id = :id', ['id' => $paktaId]);

// Stream download or inline view
$postAction = $_POST['action'] ?? 'download';
$disposition = ($postAction === 'view') ? 'inline' : 'attachment';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $pdfFilename . '"');
header('Content-Length: ' . strlen($pdfOutput));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
echo $pdfOutput;
exit;
