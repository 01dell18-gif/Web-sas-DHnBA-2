# CATATAN TEKNIS DAN PANDUAN PENGEMBANGAN SISTEM (SAS)
## WEB SAS: DAFTAR HADIR & BERITA ACARA UJIAN (DHnBA-2)
**SMK NEGERI FYJ CHANNEL**

---

> [!IMPORTANT]
> **ATURAN MUTLAK BAGI DEVELOPER / AI AGENT:**
> **SELALU BACA DAN PAHAMI ISI FILE `Catatan.md` INI TERLEBIH DAHULU** sebelum memulai analisis, modifikasi, penambahan fitur, atau refactoring kode pada web ini. Dokumen ini merangkum arsitektur inti, batasan sistem, dan aturan konektivitas yang tidak boleh dirusak.

---

## 1. HAL-HAL PENTING YANG TIDAK BOLEH DIRUBAH (CRITICAL RULES)

### A. Format Kunci Sesi Terpadu (`dhba_key`)
* Setiap berkas absensi dan berita acara yang dibuat bersamaan diikat oleh pengenal unik: `dhba_key`.
* Format baku `dhba_key`: `YYYY-MM-DD_TINGKAT_KELAS_MAPEL_SESI_RUANG` (contoh: `2026-11-30_XII_XII-TKJ_Matematika_Sesi-1_Ruang-01`).
* **Jangan mengubah algoritma pembentukan `dhba_key`** baik di `/dhba.php`, `/admin/arsip-dhba.php`, maupun backend generator PDF. Format ini adalah dasar pencocokan silang (rekonsiliasi) dan penggabungan arsip otomatis.

### B. Logo Sekolah dan Kop Surat Terpusat (`settings`)
* Semua dokumen cetak (Daftar Hadir, Berita Acara, Pakta Integritas, Rekap Matriks, Rekap Harian) **WAJIB** mengambil logo dan teks kop surat secara dinamis dari tabel `settings` di database melalui fungsi helper `get_setting()` atau query PDO langsung.
* **DILARANG KERAS** melakukan hardcode logo atau teks kop surat pada menu/dokumen baru. Logo yang aktif tersimpan di `storage/uploads/logo/` dan diatur melalui menu **Pengaturan** (`/admin/pengaturan.php`).

### C. Server Binding & Konfigurasi Ekstensi PHP (`start-server.bat`)
* Web server built-in PHP **HARUS SELALU** di-bind ke alamat `0.0.0.0:8081` (BUKAN `127.0.0.1:8081`). Binding ke `0.0.0.0` adalah syarat mutlak agar web dapat diakses oleh HP, tablet, atau komputer lain dalam satu jaringan Wi-Fi/LAN lokal.
* Pada Windows, pemanggilan PHP via CLI **WAJIB** menyertakan opsi `-d extension_dir="...ext" -d browscap=""` dan mengaktifkan ekstensi (`pdo_sqlite`, `gd`, `zip`, `mbstring`). Hal ini untuk mencegah fatal error *PHP standard module* ketika project berada di drive berbeda dengan instalasi XAMPP/PHP (misal XAMPP di `C:` dan project di `D:`).
* Script `start-server.bat` **TIDAK BOLEH** langsung keluar (exit) sendiri jika ada error; perintah `pause` harus selalu disertakan di akhir dan pada blok penanganan error.

### D. Struktur Navigasi & Tata Letak Responsif Mobile
* **Mode Mobile Web Publik & Admin:** Menggunakan navigasi bawah mengambang (`.mobile-bottom-nav`) dan menu samping drawer offcanvas (`.mobile-side-drawer`). Jangan menghapus class CSS ini dari `assets/css/app.css`.
* Pratinjau Kertas A4 di perangkat mobile memiliki fitur **"Pas Lebar"** (`.scale-viewport`) agar lembar A4 tidak terpotong di layar HP.
* Informasi nomor versi web **hanya diletakkan di sidebar navigasi / footer**, bukan di top navbar/header agar header tetap bersih dan proporsional.

### E. Kompatibilitas Database Dual-Engine (SQLite & MySQL)
* Sistem menggunakan **SQLite (`database/sas.sqlite`)** sebagai penyimpanan default mandiri tanpa perlu menyalakan service MySQL.
* Seluruh kueri SQL di dalam sistem harus menggunakan abstraksi PDO berparameter (`prepare` & `execute`) yang kompatibel secara sintaks dengan SQLite dan MySQL (hindari sintaks non-standar yang merusak salah satu engine).

### F. Git Repository Remote
* Remote repository utama adalah:
  `https://github.com/01dell18-gif/Web-sas-DHnBA-2.git` (Branch: `main`).
* Setiap pembaruan yang selesai diverifikasi wajib di-commit dan di-push ke remote ini.

---

## 2. PETA MODUL & STRUKTUR FILE APLIKASI

```
App SAS/
├── admin/                        # Panel Pengelola (Admin & Operator)
│   ├── index.php                 # Dashboard statistik, metrik, & pintasan cepat
│   ├── layout_header.php         # Kerangka header & sidebar admin (Grup 1-4)
│   ├── layout_footer.php         # Script penutup & modal info versi aplikasi
│   ├── dhba.php                  # Input formulir terpadu DHBA di panel admin
│   ├── arsip-dhba.php            # Arsip terpadu DHBA, filter rekonsiliasi & ZIP
│   ├── rekap-harian.php          # [BARU] Rekap Kehadiran Harian per Tingkat (Statistik 7 Card)
│   ├── rekap-kehadiran.php       # Rekap Matriks Kehadiran Siswa per Kelas (Rotated Header)
│   ├── pakta-integritas.php      # Formulir Pakta Integritas Panitia Pelaksana
│   ├── arsip-pakta.php           # Arsip Pakta Integritas Panitia & Unduh ZIP/PDF
│   ├── kelas.php                 # Master Data Kelas
│   ├── siswa.php                 # Master Data Siswa & Ekspor Excel (.xls)
│   ├── guru.php                  # Master Data Guru & Pengawas Ujian
│   ├── mapel.php                 # Master Data Mata Pelajaran Ujian
│   ├── import-siswa.php          # Impor Terpadu Excel (.xls) Siswa, Guru, Mapel
│   ├── template-ujian.php        # Editor Template Ujian & Redaksi Berita Acara
│   ├── pengaturan.php            # Konfigurasi Identitas Sekolah, Logo, Kop & Drive
│   ├── users.php                 # Manajemen Akun Pengguna & Hak Akses (RBAC)
│   ├── profil.php                # Profil Akun, Ganti Password, & Upload Avatar
│   ├── preview.php               # Pratinjau Dokumen A4 Terpadu Tab Baru
│   ├── export-rekap-excel.php    # Ekspor Excel (.xls) Matriks Kehadiran
│   ├── export-rekap-pdf.php      # Cetak PDF Matriks Kehadiran Siswa
│   └── login.php / logout.php    # Otentikasi sesi admin/operator
│
├── api/                          # REST API & Endpoint Pendukung
│   ├── get-students.php          # Mengambil daftar siswa berdasarkan class_id (JSON)
│   ├── clear-cache.php           # Pembersih cache sesi dan temporary storage
│   └── get-pakta-detail.php      # Detail data pakta integritas untuk modal popup
│
├── assets/                       # Aset Statis UI
│   ├── css/app.css               # Desain utama, tema modern, mobile navigation & print rules
│   └── js/app.js                 # Logika interaktif frontend & signature pad
│
├── config/                       # Konfigurasi Inti
│   └── database.php              # Koneksi PDO SQLite / MySQL & helper sistem
│
├── database/                     # Tempat Berkas Database
│   ├── sas.sqlite                # Database aktif SQLite (pre-seeded lengkap)
│   └── database_mysql.sql        # Dump skema alternatif MySQL
│
├── storage/                      # Folder Penyimpanan File Dinamis
│   └── uploads/                  # Foto logo, tanda tangan, foto ruang ujian
│
├── index.php                     # Beranda Portal Web Publik (Mobile Responsive)
├── dhba.php                      # Formulir Terpadu Publik Daftar Hadir & Berita Acara
├── pakta-integritas.php          # Formulir Publik Pakta Integritas Ujian Resmi
├── arsip.php                     # Portal Publik Pelihat Arsip Pengawas (dengan tab DHBA & Pakta)
├── generate-dhba.php             # Mesin Dompdf Generator PDF DHBA A4
├── generate-pakta-integritas.php  # Mesin Dompdf Generator PDF Pakta Integritas A4
├── start-server.bat              # Script Runner Server Lokal & LAN Multi-Device
├── Dockerfile                    # Konfigurasi Image Docker PHP 8.2 Apache
├── docker-compose.yml            # Konfigurasi Kontainer Docker
├── Catatan.md                    # DOKUMEN INI (Wajib dibaca sebelum update)
└── README.md                     # Panduan Lengkap Pengguna & Operator
```

---

## 3. LOG PEMBARUAN TERAKHIR (LATEST UPDATES)

### Pembaruan v2.5.9 (2 Desember 2026)
1. **Perbaikan Menyeluruh Script CMD `start-server.bat` (Anti-Force-Close & Multi-Perangkat):**
   * **Akar Masalah Sebelumnya:**
     - Terdapat karakter tutup kurung `)` tidak ter-escape di dalam blok `if not defined PHP_BIN (...)` (`echo  - System PATH (perintah 'php')`) yang menutup blok secara prematur, sehingga saat PHP ditemukan skrip tetap mengeksekusi `exit /b 1` dan langsung keluar.
     - Format *line endings* sebelumnya berjenis Unix LF (`\n`, 0 CRLF), yang memicu error parser `cmd.exe` pada beberapa perangkat Windows.
     - Perintah `for /f` dan `set "VAR=..."` sebelumnya rentan rusak oleh karakter spasi, kurung `()`, atau `&` pada nama folder perangkat lain serta memunculkan error *cross-drive* `php.ini` saat memeriksa PHP.
     - Pemeriksaan port `netstat -ano | findstr ":8081 "` sebelumnya memicu *false positive* pada status `TIME_WAIT`.
   * **Solusi & Arsitektur Baru:**
     - Ditulis ulang sebagai **Pure ASCII + Strict Windows CRLF (`\r\n`)** dengan arsitektur *flat subroutine* (`call :LABEL` & `goto :LABEL`), bebas blok `if (...)` panjang dan bebas `::` di dalam blok.
     - Menambahkan dukungan `pushd "%~dp0"` / `popd` (aman lintas drive maupun UNC path) serta pemakaian path relatif untuk `storage\tmp` dan `storage\php_error.log` agar aman meskipun folder aplikasi mengandung spasi, `()`, atau `&`.
     - Memperluas deteksi otomatis PHP di berbagai perangkat Windows (`php\php.exe` portabel, System PATH, XAMPP/XAMPP8 pada drive `C` s.d. `G`, Laragon, WAMP/WAMP64, `Program Files`, `C:\tools\php*`, Scoop, Herd Lite) lengkap dengan validasi `-n -v` dan **Smart Extension Loader** (`pdo_sqlite`, `mbstring`, `gd`/`gd2`, `zip`, `fileinfo`) bebas warning duplikat.
     - Deteksi port 8081 kini hanya memeriksa status `LISTENING` beserta PID, dengan opsi interaktif `[1] Buka browser`, `[2] Restart proses`, `[3] Keluar`.
     - Deteksi IP LAN menyaring `127.*`, `169.254.*`, dan `192.168.56.*`, serta memprioritaskan IP Wi-Fi/LAN `192.168.*` / `10.*`.
     - Seluruh jalur error dan penghentian server diakhiri `pause` agar jendela CMD tidak langsung menutup sendiri.
     - Mendukung parameter opsional `--check` (uji pre-flight tanpa membuka browser) dan `--no-browser`.
2. **Penambahan `.gitattributes`:**
   * Mengunci *line endings* `*.bat` dan `*.cmd` ke `eol=crlf` serta `*.sh` ke `eol=lf` agar tidak pernah berubah ke LF saat commit/checkout di perangkat lain.

### Pembaruan v2.5.8 (30 November 2026)
1. **Penyelarasan Dinamis Kop Surat Antara Menu Pengaturan, Pratinjau A4, dan Berkas PDF:**
   * Memastikan bahwa mode kop surat yang dipilih di menu **Pengaturan** (`/admin/pengaturan.php`) berlaku secara sinkron 100% pada seluruh dokumen:
     - Formulir & Pratinjau DHBA (`/dhba.php` & `/admin/dhba.php`)
     - Hasil Unduh/Simpan PDF DHBA (Daftar Hadir & Berita Acara Halaman 1 & 2)
     - Formulir & Pratinjau Pakta Integritas (`/pakta-integritas.php` & `/admin/pakta-integritas.php`)
     - Hasil Unduh/Simpan PDF Pakta Integritas
     - Ekspor PDF Rekap Kehadiran Siswa (`/admin/export-rekap-pdf.php`)
   * Menambahkan mekanisme *cache invalidation* pada fungsi `save_setting()` dan `get_setting()` agar setiap perubahan mode kop (`image` vs `text`) atau unggahan gambar baru langsung aktif seketika tanpa tertahan cache statis PHP.
   * Menambahkan parameter *cache buster* `?v=` pada tampilan gambar kop di pratinjau browser agar peramban selalu memuat gambar terbaru.
   * Menyertakan garis pembatas horizontal pemisah resmi (`border-bottom: 2px solid #000;`) di bawah kop banner gambar pada pratinjau A4 dan seluruh dokumen PDF sesuai format baku naskah ujian.
2. **Standardisasi Font Resmi Times New Roman di Seluruh Pratinjau & PDF:**
   * Menetapkan font baku **'Times New Roman', Times, serif** secara seragam di seluruh pratinjau naskah A4 (`preview-a4.css` dan `app.css`).
   * Mengonfigurasi seluruh mesin Dompdf (`generate-dhba.php`, `generate-pakta-integritas.php`, `admin/export-rekap-pdf.php`, dan helper di `config/functions.php`) dengan `$options->set('defaultFont', 'Times-Roman');` dan stylesheet `body, table, th, td, p, div, span, li, ol, ul { font-family: 'Times New Roman', Times, serif; }` sehingga font Arial/Helvetica sepenuhnya digantikan oleh Times New Roman resmi.

### Pembaruan v2.5.7 (30 November 2026)
1. **Pemicu Dropdown Waktu 24 Jam Langsung pada Klik Input (`jam_mulai` & `jam_selesai`):**
   * Menambahkan event listener `click` dan `focus` langsung pada kotak input teks waktu (`.time-input-24h`), sehingga pengguna cukup mengklik kotak waktu untuk langsung memunculkan menu dropdown slot waktu 24 jam (`07:00` - `16:00`).
   * Tombol ikon jam (`bi-clock`) tetap berfungsi sebagai tombol toggle buka/tutup menu pop-up.
2. **Penanganan Tata Letak & Overflow Kartu Identitas & Jadwal Ujian (`overflow: visible`):**
   * Mengatur `position: relative; z-index: 30; overflow: visible !important;` pada Kartu 1 dan `.card-body` agar menu dropdown pop-up waktu 24 jam tidak terpotong oleh batasan kartu (`overflow: hidden`) dan tampil leluasa di atas Kartu 2.
   * Mengatur Kartu 2 dengan `position: relative; z-index: 10;`.
3. **Penyempurnaan Struktur HTML Pop-up Waktu & Penghapusan Konflik Datalist:**
   * Dropdown waktu 24 jam telah di-render langsung secara *pre-rendered* di dalam dokumen HTML dengan grid 4 kolom rapi dan penanda status aktif (`is-active`).
   * Menghapus atribut `list="list_jam_24h"` dari input agar browser native tidak memunculkan overlay datalist yang menutupi atau bertabrakan dengan menu dropdown kustom 24 jam.
   * Pilihan jam langsung menutup pop-up, memperbarui nilai input, dan memicu sinkronisasi otomatis ke pratinjau A4 serta redaksi Berita Acara.
   * Input manual tetap aktif dengan format otomatis 24 jam murni tanpa AM/PM.

### Pembaruan v2.5.6 (30 November 2026)
1. **Penataan Ulang Tata Letak Baris Jadwal Ujian (`.jadwal-grid-row`):**
   * Mengganti pembagian grid 3 kolom yang sempit menjadi tata letak proporsional: Sesi Ujian (85px), Ruang Ujian (1fr), dan Waktu Mulai - Selesai (1.6fr).
   * Memberikan ruang horizontal leluasa (~240px+) pada kolom waktu sehingga kedua kotak input waktu dan tanda pemisah strip (`-`) tidak lagi terpotong pada batas kartu formulir.
   * Responsif mobile: pada layar smartphone $\le 640\text{px}$, Sesi dan Ruang otomatis berdampingan di baris atas, sedangkan kolom waktu menempati satu baris penuh di bawahnya.

2. **Kontrol Khusus Waktu 24 Jam (Manual & Pop-up Presets Tanpa AM/PM):**
   * Mengeliminasi ketergantungan pada `<input type="time">` browser yang menampilkan format 12 jam AM/PM ketika locale sistem operasi/peramban pengguna menggunakan Bahasa Inggris (US).
   * Input waktu kini murni format 24 jam (`HH:mm`, `00:00` - `23:59`) tanpa ada teks AM/PM.
   * Input manual: otomatis menyisipkan tanda titik dua (`:`), membatasi jam maksimal 23 dan menit maksimal 59, serta menormalisasi input cepat (misal mengetik `8` otomatis menjadi `08:00` saat selesai).
   * Dilengkapi tombol ikon jam (`bi-clock`) yang membuka pop-up pemilih waktu 24 jam instan dari `07:00` hingga `16:00`.

### Pembaruan v2.5.5 (30 November 2026)
1. **Penyelarasan Input Format Waktu 24 Jam pada DHBA (`includes/dhba-form-component.php`):**
   * Mengubah input `jam_mulai` dan `jam_selesai` menjadi tipe native HTML5 `<input type="time">` dengan atribut `step="60"` dan tampilan terpusat (`.time-24h`).
   * Format input menjamin format waktu resmi 24 jam (`00:00` - `23:59`) dan memunculkan kontrol pemilih waktu jam & menit native yang nyaman pada browser desktop maupun mobile/HP.
   * Nilai waktu tersinkronisasi otomatis dengan mesin pratinjau live dokumen A4 dan penyimpanan database.

2. **Searchable Combobox pada Pemilihan Kelas Ujian (Bisa Diketik & Dropdown):**
   * Menggantikan `<select>` statis dengan komponen Combobox Terpadu (`#kelasCombobox`):
     - Memungkinkan pengawas/operator mengetik nama kelas secara bebas (misal: "XII TKJ", "DKV", "12") untuk memfilter kelas secara instan (*type-to-filter*).
     - Dilengkapi tombol chevron dropdown yang dapat diklik untuk menampilkan seluruh kelas yang dikelompokkan berdasarkan tingkat (Tingkat X, XI, XII) lengkap dengan program keahliannya.
     - Terhubung mulus ke hidden select `#class_id` dan `#nama_kelas` sehingga proses pemanggilan siswa (`/api/get-students.php`), validasi form, dan pratinjau A4 tetap berjalan presisi 100%.

3. **Sinkronisasi Data Kelas di Seluruh Menu Aplikasi (15 Kelas Aktif):**
   * Memperbaiki basis data `database/sas.sqlite` dan `database/database_mysql.sql` dengan mengaktifkan seluruh 15 kelas (`UPDATE kelas SET aktif = 1`). Sebelumnya kelas 5-15 (seluruh kelas XII) bernilai `aktif = 0` sehingga tidak muncul pada formulir presensi.
   * Menyelaraskan seluruh kueri pemanggilan kelas di `dhba.php`, `admin/dhba.php`, `includes/dhba-form-component.php`, `admin/arsip-dhba.php`, `admin/rekap-kehadiran.php`, `admin/siswa.php`, `admin/export-rekap-pdf.php`, dan `arsip.php` dengan pengurutan terstruktur:
     `ORDER BY CASE tingkat WHEN 'X' THEN 1 WHEN 'XI' THEN 2 WHEN 'XII' THEN 3 ELSE 4 END, nama_kelas ASC`.
   * Dashboard Admin kini menampilkan metrik kelas dan siswa aktif 100% sinkron: `15 / 15 Kelas Aktif / Total` dan `262 / 262 Siswa Aktif / Total`.

### Pembaruan v2.5.4 (30 November 2026)
1. **Perbaikan Tombol Hapus Cache Web & Normalisasi URL Bersih (`admin/layout_header.php`):**
   * Menghilangkan penambahan parameter querystring `?_t=` dan `&_t=` pada URL browser saat tombol Hapus Cache (`#btnHapusCacheWeb`) ditekan.
   * Mengatasi bug penggantian regex yang sebelumnya menghasilkan URL cacat `index.php&_t=...` sehingga menyebabkan pesan error server *404 Not Found: The requested resource ... was not found on this server*.
   * Menambahkan pembersih URL otomatis di tag `<head>` menggunakan `history.replaceState()` sehingga jika pengguna membuka halaman dengan sisa parameter `_t=...`, URL di address bar langsung dinormalisasi menjadi bersih kembali.
   * Alur Hapus Cache kini bekerja terpadu: menghapus `sessionStorage`, `localStorage` (tetap menjaga status sidebar), menghapus browser `CacheStorage`, memanggil endpoint `/api/clear-cache.php` (opcache & statcache), dan melakukan *clean reload* tanpa memodifikasi URL browser.

2. **Penambahan Tombol Hapus Log Aktivitas di Dashboard (`admin/index.php`):**
   * Menambahkan tombol **"Hapus Log"** (`btn-secondary btn-sm` beraksen merah dengan ikon tempat sampah) pada header kartu *Log Aktivitas Terbaru* di Dashboard Administrator.
   * Dilengkapi dialog konfirmasi peringatan (*alert confirmation*) sebelum penghapusan dilakukan.
   * Diproteksi secara aman menggunakan validasi CSRF (`verify_csrf()`) dan otentikasi sesi (`require_admin()`).
   * Mengosongkan data log pada tabel `activity_logs` dan memunculkan banner notifikasi sukses (*flash message* hijau) bahwa riwayat log aktivitas telah berhasil dibersihkan.

### Pembaruan v2.5.3 (30 November 2026)
1. **Perpindahan Menu Template Ujian ke Grup Rekap dan Laporan:**
   * Memindahkan menu **Template Ujian & Redaksi Berita Acara** (`/admin/template-ujian.php`) dari grup Pengaturan ke dalam **GRUP 2: REKAP DAN LAPORAN** pada panel admin (`admin/layout_header.php`).
   * Posisi menu kini terintegrasi langsung dengan modul Daftar Hadir & Berita Acara, Rekap Kehadiran, Rekap Kehadiran Harian, dan Arsip DHBA.
2. **Pembersihan & Penghapusan File Tidak Digunakan (Clean Codebase):**
   * Menghapus file-file peninggalan modul lama sebelum penggabungan DHBA yang sudah tidak digunakan:
     - Root: `absensi.php`, `berita-acara.php`, `generate-absensi.php`, `generate-berita-acara.php`
     - Admin: `admin/absensi.php`, `admin/berita-acara.php`, `admin/rekonsiliasi.php`, `admin/import-excel.php`
     - Assets JS: `assets/js/absensi.js`, `assets/js/berita-acara.js`
     - Database: `database/migrate_guru.php`
     - Direktori sampah/analisis: `analysis_data/` dan `tools/`
3. **Penyempurnaan Integrasi Backend Generator DHBA & Preview:**
   * Menambahkan penanganan aksi inline stream (`view_dh`, `view_ba`) pada `generate-dhba.php` agar pratinjau dokumen di tab baru (`/admin/preview.php`) merender dokumen langsung tanpa memerlukan script lama.
   * Menyelaraskan seluruh tautan tombol pada portal publik `arsip.php` agar langsung membuka formulir terpadu `/dhba.php`.

### Pembaruan v2.5.2 (30 November 2026)
1. **Perbaikan Pratinjau Kertas A4 di Panel Admin DHBA (`/admin/dhba.php`):**
   * Menghubungkan stylesheet `assets/css/preview-a4.css` di `admin/layout_header.php`, `admin/dhba.php`, dan `includes/dhba-form-component.php` serta menambahkan definisi dasar `.a4-page` di `assets/css/app.css`.
   * Pratinjau A4 pada Dashboard Admin kini 100% konsisten dengan template naskah resmi: berlatar belakang putih kertas fisik, memiliki bayangan drop-shadow (`box-shadow`), dimensi proporsional A4 210mm x 297mm dengan margin 15mm/20mm, dan font resmi Times New Roman.
   * Mengaktifkan tata letak lengket (*sticky desktop layout*) sehingga panel pratinjau A4 tetap terlihat nyaman di sisi kanan saat pengisian formulir di sisi kiri di-scroll.
   * Menambahkan margin jarak 16px antar halaman A4 (*multi-page document gap*) pada Berita Acara Halaman 1 & 2 di `assets/js/app.js` saat mode auto-fit / pas lebar aktif.

2. **Refaktorisasi Rekap Kehadiran Harian per Tingkat (`/admin/rekap-harian.php` - Zero Dummy Data):**
   * Menghapus seluruh data *dummy / mock seed* (baris ID 2-8 pada tabel `absensi`) sehingga sistem hanya menampilkan rekaman absensi nyata hasil input pengguna.
   * Menghapus fungsi *fallback sintetis* yang sebelumnya mengarang status siswa jika data absensi kosong.
   * Filter dropdown **Kelas** kini difilter secara dinamis **hanya menampilkan kelas yang memiliki inputan absensi pada tanggal terpilih** (`SELECT DISTINCT class_id, nama_kelas, tingkat FROM absensi WHERE tanggal_ujian = :tgl`). Jika tidak ada data absensi pada tanggal tersebut, dropdown menampilkan `-- Tidak Ada Data Kelas --`.
   * Filter dropdown **Mata Pelajaran** difilter dinamis **hanya menampilkan mata pelajaran yang tercatat pada absensi tanggal terpilih** (`SELECT DISTINCT mata_pelajaran FROM absensi WHERE tanggal_ujian = :tgl`). Tidak lagi memuat master seluruh mapel jika absensi kosong.
   * Bila tidak ada data absensi untuk tanggal/filter yang dipilih, seluruh 7 kartu metrik menampilkan angka `0` secara bersih, dan tabel menampilkan pesan informatif *"Tidak ada data siswa yang tercatat pada kriteria filter saat ini"* tanpa memunculkan data buatan.

### Pembaruan v2.5.1 (30 November 2026)
1. **Penataan Menu Navigasi DHBA:**
   * Menu **Daftar Hadir & Berita Acara** dipindahkan ke dalam kelompok dropdown **GRUP 2: REKAP DAN LAPORAN** pada panel admin (`admin/layout_header.php`).
2. **Penyempurnaan Pratinjau Kertas A4 DHBA:**
   * Memperbaiki parsing HTML pada Berita Acara sehingga tag template (`<p>`, `<strong>`, `<ol>`, `<li>`, dsb) di-render sebagai elemen format naskah resmi, bukan teks mentah yang ter-escape.
   * Memperbaiki kop surat pada Halaman 2 Berita Acara (Lampiran Foto) agar selalu menggunakan kop surat resmi terpusat dari fungsi `render_kop_surat_html()`.
   * Menyelaraskan tata letak Pratinjau A4 dengan modul Pakta Integritas, dilengkapi switcher 2 pilihan (*Daftar Hadir* dan *Berita Acara*), tombol *Pas Lebar*, dan tombol *Layar Penuh*.
3. **Penyederhanaan Tombol Aksi & Modal Popup Unduh DHBA:**
   * Tombol aksi formulir diringkas menjadi dua tombol: **"Simpan DHBA"** dan **"Reset"**.
   * Setelah formulir disimpan, muncul modal popup modern (`#modalSuccessDHBA`) yang menyediakan 3 pilihan unduhan instan:
     - 📥 **Download Paket DHBA (.ZIP)**
     - 📄 **Download Berita Acara (PDF)**
     - 📋 **Download Daftar Hadir (PDF)**
   * Dilengkapi tombol navigasi cepat ke Arsip DHBA, Buat Dokumen Baru, dan Tutup.

### Pembaruan v2.5.0 (30 November 2026)
1. **Menu Rekap Kehadiran Harian per Tingkat (`/admin/rekap-harian.php`):**
   * Diletakkan di panel admin pada grup **Rekap dan Laporan**.
   * Menampilkan 7 kartu indikator metrik berwarna:
     - `TOTAL PESERTA` (Aksen Biru)
     - `HADIR` (Aksen Hijau Emerald)
     - `SAKIT (S)` (Aksen Oranye Amber)
     - `IZIN (I)` (Aksen Kuning)
     - `DISPENSASI (D)` (Aksen Biru Muda Sky)
     - `ALPHA / TANPA KET` (Aksen Merah)
     - `TOTAL TIDAK HADIR` (Aksen Ungu)
   * Dilengkapi filter presisi: Tanggal Ujian, Tingkat Kelas (X/XI/XII), Kelas Spesifik, Status Tampil (Default: Hanya Siswa Tidak Hadir), dan Mata Pelajaran.
   * Dilengkapi fitur **Cetak Dokumen (A4)** siap cetak langsung dan tombol **Ekspor Excel (.xls)**.
   * Database telah diisi (*seeded*) dengan data sampel presensi 30 November 2026 yang cocok 100% dengan kebutuhan operasional sekolah.

2. **Penyempurnaan Script Runner `start-server.bat`:**
   * Deteksi otomatis instalasi PHP di `C:\xampp`, `D:\xampp`, `E:\xampp`, `C:\laragon`, `D:\laragon`, `C:\php`, `D:\php`, dan System PATH.
   * Menghindari crash fatal lintas drive dengan secara otomatis mengatur `-d extension_dir="...ext" -d browscap=""`.
   * Otomatis membuat folder penyimpanan (`database`, `uploads`, `uploads/signatures`, `uploads/arsip_pakta`) jika belum ada.
   * Otomatis mendeteksi IP LAN komputer utama dan menampilkan petunjuk URL agar HP/tablet lain dapat langsung mengakses via `http://<IP_KOMPUTER>:8081/`.
   * Deteksi port 8081 jika sudah aktif sehingga tidak menumpuk proses baru.
   * Jendela CMD tidak langsung tertutup jika ada kendala, memudahkan diagnosa.

3. **Penggabungan Formulir & Arsip DHBA:**
   * Formulir Daftar Hadir dan Formulir Berita Acara digabung menjadi satu alur input efisien di `/dhba.php` (Publik) dan `/admin/dhba.php` (Admin).
   * Pratinjau Kertas A4 dapat beralih langsung antara tampilan Berita Acara dan Daftar Hadir dengan 1 kali klik.
   * Menu arsip digabung menjadi **Arsip Daftar Hadir dan Berita Acara** (`/admin/arsip-dhba.php`) dilengkapi tab audit/rekonsiliasi dokumen dan unduh berkas ZIP massal.

4. **Integrasi Pakta Integritas Panitia Pelaksana:**
   * Formulir publik di `/pakta-integritas.php` dan admin di `/admin/pakta-integritas.php`.
   * Menggunakan logo dan kop surat terpusat dari Pengaturan.
   * Dilengkapi tombol modal popup *Buka Arsip Pakta Integritas* di web publik.

5. **Optimalisasi Tampilan Mobile (Mobile Adaptive UI):**
   * Bilah menu navigasi bawah (`.mobile-bottom-nav`) seperti aplikasi native pada smartphone.
   * Drawer menu samping minimalis, judul dan logo tertata rapi.
   * Fitur auto-scale pratinjau A4 agar tidak terpotong pada layar ponsel beresolusi kecil.

---

## 4. PROSEDUR SEBELUM MELAKUKAN UPDATE TERBARU (CHECKLIST)

Setiap kali akan mengimplementasikan perubahan baru di repositori ini, ikuti langkah berikut:
1. **Baca `Catatan.md`** secara saksama untuk memastikan fitur baru tidak melanggar aturan di Bagian 1.
2. Lakukan pengecekan sintaksis PHP dengan:
   ```cmd
   php -l path/to/file.php
   ```
   Pastikan tidak ada sintaks error sebelum file diuji.
3. Pastikan database SQLite `database/sas.sqlite` tetap memiliki integritas data yang valid.
4. Periksa apakah menu baru memerlukan update pada `layout_header.php`, `index.php`, atau `assets/css/app.css`.
5. Uji responsivitas baik pada mode desktop maupun mobile viewport (lebar $\le 768\text{px}$).
6. Dokumentasikan penambahan/perubahan baru ke dalam `Catatan.md` pada bagian **LOG PEMBARUAN TERAKHIR**.
7. Commit dan push ke repository GitHub:
   ```cmd
   git add .
   git commit -m "deskripsi pembaruan"
   git push origin main
   ```
