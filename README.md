# Sistem Administrasi Ujian (SAS) - SMK NEGERI FYJ Channel
## Platform Digital Administrasi Ujian: Daftar Hadir & Berita Acara (DHnBA), Pakta Integritas, Rekap Harian, dan Pengarsipan Resmi

Aplikasi **Sistem Administrasi Ujian (SAS) SMK NEGERI FYJ Channel** adalah platform komprehensif, cepat, dan presisi yang dibangun untuk menyederhanakan seluruh tata kelola administrasi ujian sekolah (Sumatif Akhir Semester, Penilaian Sumatif, Ujian Sekolah, dsb.). Sistem ini menggabungkan alur kerja pengawas ruang ujian, panitia pelaksana, dan tim operator administrasi sekolah ke dalam satu platform digital terpadu yang menghasilkan dokumen fisik berstandar resmi A4 PDF dan spreadsheet Excel (`.xls`).

---

## 🌟 Fitur-Fitur Unggulan Sistem

### 1. Formulir Terpadu "Daftar Hadir & Berita Acara" (DHBA)
* **Sekali Input untuk Dua Dokumen Sekaligus:** Pengawas ujian cukup mengisi satu formulir (tanggal, tingkat, kelas, mapel, sesi, ruang, daftar kehadiran siswa, catatan kejadian penting, dan foto pengawasan). Sistem langsung memproses dan menerbitkan **Daftar Hadir Ujian** dan **Berita Acara Ujian** sekaligus tanpa entri ulang.
* **Pratinjau Kertas A4 Instan & Interaktif:** Dilengkapi tombol toggle cepat untuk melihat pratinjau lembar Daftar Hadir dan Berita Acara (2 Halaman resmi + lampiran foto pelaksanaan) secara realtime sebelum disimpan atau dicetak.
* **Canvas Tanda Tangan Digital & Mode Manual:** Pengawas dapat langsung membubuhkan tanda tangan digital di layar sentuh HP/mouse atau memilih mode tanda tangan manual basah setelah dokumen dicetak.
* **Otomasi Redaksi Berita Acara:** Redaksi hari, tanggal terbilang, jam sesi, dan kalkulasi hadir/tidak hadir disusun otomatis sesuai standar resmi tata naskah dinas pendidikan.

### 2. Modul Pakta Integritas Panitia Pelaksana
* **Formulir Resmi Pakta Integritas:** Panitia pelaksana ujian menandatangani komitmen integritas secara digital lengkap dengan data NIP dan jabatan kepanitiaan.
* **Sinkronisasi Kop Surat & Logo Terpusat:** Menggunakan logo dan kepala naskah resmi dari menu Pengaturan tanpa perbedaan format.
* **Penyimpanan Digital & Pratinjau PDF:** Tersimpan otomatis dalam basis data dan dapat dicetak/diunduh sebagai dokumen A4 resmi.
* **Popup Pelihat Arsip Publik:** Pada portal publik, pengawas atau panitia dapat mengklik tombol *"Buka Arsip Pakta Integritas"* untuk melihat data dan mengunduh berkas langsung melalui jendela popup modern.

### 3. Rekap Kehadiran Harian per Tingkat (Statistik 7 Indikator)
* **Dashboard Metrik Kehadiran Harian:**
  - 🟦 `TOTAL PESERTA`: Jumlah kumulatif siswa pada sesi terdaftar
  - 🟩 `HADIR`: Jumlah siswa hadir dan persentase kehadiran
  - 🟧 `SAKIT (S)`: Jumlah siswa izin sakit
  - 🟨 `IZIN (I)`: Jumlah siswa berhalangan izin
  - 🟦 `DISPENSASI (D)`: Jumlah siswa bertugas dinas/sekolah
  - 🟥 `ALPHA / TANPA KET`: Siswa tidak hadir tanpa keterangan
  - 🟪 `TOTAL TIDAK HADIR`: Akumulasi siswa yang absen
* **Penyaringan Presisi:** Filter tanggal pelaksanaan ujian, tingkat kelas (X, XI, XII), kelas spesifik, status tampil (default: hanya siswa tidak hadir untuk monitoring cepat), dan mata pelajaran.
* **Cetak Dokumen (A4) & Ekspor Excel:** Format cetak siap pakai untuk pelaporan cepat harian ke Kepala Sekolah atau Pengawas Pembina.

### 4. Laporan Rekap Kehadiran Siswa (Matriks Resmi per Kelas)
* **Tabel Matriks Berputar (*Rotated Headers*):** Format tabel presensi dengan judul mata pelajaran vertikal untuk efisiensi ruang pandang.
* **Kalkulasi Otomatis Persentase Kehadiran:** Dihitung otomatis dengan rumus:
  $$\text{Persentase Kehadiran} = \frac{\text{Hadir} + \text{Dispensasi}}{\text{Total Mapel}} \times 100\%$$
* **Ekspor Spreadsheet (.xls) & Cetak A4 Landscape:** Format file Excel murni dan cetak PDF A4 lengkap dengan kolom pengesahan wali kelas / panitia.

### 5. Arsip Terpadu & Unduh Sekaligus Berupa ZIP
* **Pencarian & Filter Terintegrasi:** Menyatukan arsip Daftar Hadir, Berita Acara, dan audit status kelengkapan dalam satu tabel terpusat.
* **Universal ZIP Generator:** Unduh arsip dokumen A4 PDF massal per tingkat kelas atau per tanggal ujian dalam 1 file `.zip` (didukung oleh native PHP `ZipArchive` dan Pure-PHP fallback).
* **Audit & Rekonsiliasi Sesi:** Mendeteksi secara otomatis sesi ujian yang belum memiliki daftar hadir atau berita acara sehingga panitia dapat mencegah dokumen tercecer.

### 6. Master Data & Impor/Ekspor Excel Terpadu
* Kelola Data Kelas, Data Siswa (lengkap dengan NIS dan NISN), Data Guru/Pengawas, dan Data Mata Pelajaran.
* Dilengkapi fitur **Impor Excel 3-in-1** untuk memuat ratusan data siswa, guru, dan mata pelajaran dalam hitungan detik beserta template unduhannya.
* Tombol proteksi hapus data massal dilengkapi modal konfirmasi *"Lanjut / Tidak"*.

### 7. Pengalaman Mobile Native (Mobile-First UI)
* **Bilah Navigasi Bawah Modern (`.mobile-bottom-nav`):** Memberikan kenyamanan navigasi satu tangan layaknya aplikasi Android/iOS pada smartphone pengawas.
* **Fitur Pas Lebar Pratinjau A4:** Lembar A4 otomatis menyesuaikan skala layar ponsel agar tidak terpotong saat pengawas melakukan pengecekan di dalam ruangan kelas.
* **Drawer Menu Samping Responsif:** Akses menu layanan yang bersih, cepat, dan ringan diakses dari jaringan internet maupun hotspot lokal.

---

## 🏫 Identitas & Pengaturan Default Sekolah

| Parameter Pengaturan | Nilai Konfigurasi Default |
| --- | --- |
| **Nama Sekolah** | **SMK NEGERI FYJ Channel** |
| **Alamat Sekolah** | Jl. Merpati No. 1 |
| **Kop Surat Baris 1** | PEMERINTAH PROVINSI FYJ |
| **Kop Surat Baris 2** | DINAS PENDIDIKAN KEPEMUDAAN DAN OLAHRAGA |
| **Kop Surat Baris 3** | SMK NEGERI FYJ Channel |
| **Kontak & Telepon** | Telp. (0300) 2002 • Email: smkn@yahoo.com |
| **Website Resmi** | Website: smkn.sch.id |
| **Logo Sekolah** | `storage/uploads/logo/logo_1792652650.png` |
| **Folder Google Drive** | [Tautan Google Drive](https://drive.google.com/drive/folders/1sHpxyW6DbHSp1D7KNN-_xTu8fG9rY35h?usp=sharing) |
| **Format Template Ujian** | Sumatif Akhir Semester (SAS) Ganjil - Tahun Ajaran 2026/2027 |

> *Semua identitas di atas dapat disesuaikan sewaktu-waktu melalui menu **Pengaturan** di panel Admin.*

---

## 🚀 Panduan Menjalankan Aplikasi

### Metode 1: Menggunakan Script `start-server.bat` (Sangat Disarankan di Windows)

Cukup **klik dua kali (double-click)** pada berkas:
```cmd
start-server.bat
```

**Kelebihan script ini:**
1. **Deteksi Otomatis:** Menelusuri instalasi PHP di `C:\xampp`, `D:\xampp`, `E:\xampp`, `C:\laragon`, `D:\laragon`, `C:\php`, `D:\php`, dan System PATH.
2. **Bebas Error Lintas Drive:** Otomatis mengatur direktori ekstensi absolut (`-d extension_dir="...ext"`), sehingga aman jika project berada di drive D: sementara XAMPP di drive C:.
3. **Multi-Device Ready:** Server otomatis diikat ke `0.0.0.0:8081` agar dapat diakses dari smartphone atau perangkat lain.
4. **Tampilan IP Otomatis:** Mendeteksi dan menampilkan alamat IP lokal Wi-Fi komputer Anda secara otomatis.
5. **Aman & Tidak Force-Close:** Jika ada kendala sistem, jendela tidak akan langsung keluar sendiri melainkan menampilkan petunjuk error dan menanti tombol ditekan (`pause`).

---

### Metode 2: Mengakses Aplikasi dari HP / Tablet / Laptop Lain (Satu Jaringan Wi-Fi / LAN)

Aplikasi ini dapat digunakan langsung oleh pengawas ujian dari ruang kelas menggunakan smartphone atau tablet masing-masing tanpa perlu instalasi aplikasi tambahan:

1. **Hubungkan Komputer Server & Smartphone ke Wi-Fi / Hotspot yang Sama.**
2. Jalankan `start-server.bat` pada komputer utama (server sekolah).
3. Perhatikan alamat IP lokal yang muncul di jendela hitam terminal, contoh:
   ```text
   =====================================================================
    Tautan Akses Aplikasi:
    1. Dari Laptop / Komputer Ini (Lokal):
       URL : http://localhost:8081/

    2. Dari HP / Tablet / Laptop Lain (Satu Jaringan Wi-Fi / LAN):
       URL : http://10.10.10.159:8081/
   =====================================================================
   ```
4. Buka browser (Google Chrome / Safari) pada HP atau tablet Anda, lalu ketikkan URL tersebut:
   ```text
   http://10.10.10.159:8081/
   ```
   *(Ganti `10.10.10.159` dengan nomor IP yang tertera pada layar komputer server Anda)*.
5. Pengawas ruang ujian dapat langsung mengisi kehadiran siswa, mengambil foto ruangan dengan kamera HP, membubuhkan tanda tangan digital di layar sentuh, dan mengunduh berkas PDF.

---

### Metode 3: Menjalankan Menggunakan Docker

Bagi pengguna Linux, Mac, atau Windows yang menggunakan Docker:

```bash
docker compose up -d
```

Aplikasi akan aktif pada port `8080`:
* Buka browser ke: `http://localhost:8080/`
* Untuk menghentikan kontainer: `docker compose down`

---

### Metode 4: Menjalankan Manual via Terminal / Command Prompt

Jika ingin menjalankan PHP built-in server secara manual:

```bash
"C:\xampp\php\php.exe" -d extension_dir="C:\xampp\php\ext" -d browscap="" -d extension=pdo_sqlite -d extension=gd -d extension=zip -d extension=mbstring -S 0.0.0.0:8081
```

Lalu buka browser Anda ke: `http://localhost:8081/`

---

## 🔑 Kredensial Hak Akses Pengguna

Sistem menyediakan 2 tingkatan hak akses berbasis peran (Role-Based Access Control):

| Hak Akses | Username | Password | Deskripsi Hak Akses |
| --- | :---: | :---: | --- |
| **Administrator** | `admin` | `admin123` | **Hak Akses Penuh:** Dashboard, DHBA, Rekap Harian, Rekap Matriks, Arsip Dokumen, Master Kelas, Siswa, Guru, Mapel, Impor Excel, Editor Template Ujian WYSIWYG, Pengaturan Sekolah/Kop, Manajemen Pengguna, dan Profil Akun. |
| **Operator** | `operator` | `operator123` | **Hak Operasional:** Dashboard, DHBA, Rekap Harian, Rekap Matriks, Arsip Dokumen, Data Master, Impor Excel, dan Profil Akun (tanpa akses ke menu Pengaturan & Template). |

---

## 📁 Struktur Menu & Navigasi Panel Admin

Sistem panel admin disusun menjadi 4 kelompok menu terpadu:

### 📊 Dashboard
* **Ringkasan Realtime:** Total kelas, siswa, guru, sesi ujian terdata, status Google Drive, alert selisih dokumen rekonsiliasi, pembersihan riwayat log aktivitas (tombol Hapus Log), dan pintasan cepat input.

### 🏢 GRUP 1: DATA MASTER
* **Data Kelas (`/admin/kelas.php`):** Kelola rombongan belajar tingkat X, XI, XII.
* **Data Siswa (`/admin/siswa.php`):** Kelola data peserta ujian, filter per kelas, ekspor Excel `.xls`.
* **Data Guru (`/admin/guru.php`):** Master pendidik & pengawas ujian, ceklis akses cepat, ekspor Excel `.xls`.
* **Data Mata Pelajaran (`/admin/mapel.php`):** Master kurikulum ujian (Umum, Kejuruan, Muatan Lokal), sinkron otomatis ke formulir pengawas.
* **Impor Data Excel (`/admin/import-siswa.php`):** Fasilitas unggah massal Siswa, Guru, dan Mapel berformat `.xls`.

### 📈 GRUP 2: REKAP DAN LAPORAN
* **Daftar Hadir & Berita Acara (`/admin/dhba.php`):** Entri cepat DHBA dari panel admin.
* **Rekap Kehadiran Harian (`/admin/rekap-harian.php`):** Monitoring harian per tingkat dengan 7 kartu status warna, filter presisi, cetak A4, dan ekspor Excel.
* **Rekap Kehadiran Siswa (`/admin/rekap-kehadiran.php`):** Rekapitulasi matriks kehadiran kelas dengan judul mapel vertikal (*rotated headers*), persentase kehadiran, ekspor Excel, dan cetak PDF Landscape.
* **Arsip Daftar Hadir dan Berita Acara (`/admin/arsip-dhba.php`):** Pengarsipan terpadu DHBA, audit rekonsiliasi selisih dokumen, filter status, dan unduh massal berkas ZIP per tingkat/tanggal.
* **Template Ujian & Redaksi Berita Acara (`/admin/template-ujian.php`):** Editor WYSIWYG redaksi berita acara, variabel dinamis, dan konfigurasi template nama ujian.

### 🛡️ GRUP 3: PAKTA INTEGRITAS
* **Formulir Pakta Integritas (`/admin/pakta-integritas.php`):** Input data dan tanda tangan panitia pelaksana.
* **Arsip Pakta Integritas (`/admin/arsip-pakta.php`):** Tabel rekaman dokumen pakta integritas dan fitur cetak/unduh PDF.
* **Template Pakta Integritas (`/admin/template-pakta.php`):** Editor redaksi dan butir pakta integritas resmi.

### ⚙️ GRUP 4: PENGATURAN
* **Pengaturan Sekolah (`/admin/pengaturan.php`):** Pengaturan nama sekolah, alamat, kop surat naskah, unggah logo, dan tautan Google Drive.
* **Manajemen Pengguna (`/admin/users.php`):** Tambah, ubah peran, dan kelola password akun admin/operator.
* **Profil Akun (`/admin/profil.php`):** Unggah avatar profil, ganti nama, dan perbarui password akun pribadi.

---

## 🗄️ Basis Data Terpasang (Pre-Seeded)

Aplikasi telah dilengkapi basis data SQLite mandiri di:
```text
database/sas.sqlite
```
Basis data ini telah terisi penuh (*pre-seeded*) dengan:
* **Identitas Resmi:** SMK NEGERI FYJ Channel.
* **15 Kelas Terdaftar & Siap Pakai:** Terdiri dari 11 kelas Tingkat XII (XII AK, XII BD 1, XII BD 2, XII DKV, XII LPB, XII LPKKK 1, XII LPKKK 2, XII MP 1, XII MP 2, XII TKJ, XII TSM), 3 kelas Tingkat XI (XI MP 2, XI TSM 1, XI TSM 2), dan 1 kelas Tingkat X (X LPKKK 1).
* **262 Siswa Aktif:** Lengkap dengan nomor NIS, NISN, dan rombel di seluruh 15 kelas.
* **Data Pendidik & Mata Pelajaran:** Siap dipilih melalui auto-complete / searchable dropdown pada formulir ujian.
* **Riwayat Sesi Ujian & Berita Acara:** Tersimpan untuk simulasi langsung pelaporan harian dan rekonsiliasi.

*(Tersedia pula skema cadangan MySQL di `database/database_mysql.sql` jika sewaktu-waktu ingin dialihkan ke server database MySQL/MariaDB).*

---

## 🛠️ Catatan Pemeliharaan & Pengembangan

Bagi pengembang atau AI assistant yang akan melakukan modifikasi lebih lanjut:
* **Wajib membaca file `Catatan.md` terlebih dahulu** sebelum melakukan pembaruan apapun pada kode sumber sistem ini.
* Seluruh file PHP yang dimodifikasi wajib diverifikasi dengan `php -l` bebas error.
* Repositori GitHub resmi: [https://github.com/01dell18-gif/Web-sas-DHnBA-2.git](https://github.com/01dell18-gif/Web-sas-DHnBA-2.git) (Branch `main`).

---
*© 2026 SMK NEGERI FYJ Channel — Sistem Administrasi Ujian Terpadu.*
