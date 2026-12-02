# Panduan Menjalankan Web dengan Docker

Aplikasi **Web SAS - Generator Daftar Hadir & Berita Acara Ujian (DHBA)** telah dilengkapi dengan konfigurasi Docker aktif (`Dockerfile` & `docker-compose.yml`) yang siap dijalankan di berbagai server maupun komputer lokal.

---

## 1. Persyaratan Sistem
Pastikan telah menginstal:
- **Docker Engine** (versi 20.10 ke atas) atau **Docker Desktop**
- **Docker Compose** (v2 ke atas)

---

## 2. Cara Menjalankan Aplikasi

### Menjalankan Container (Background)
Buka terminal pada direktori proyek, lalu jalankan:
```bash
docker compose up -d --build
```
Perintah ini akan secara otomatis:
1. Membangun image PHP 8.2 Apache dengan ekstensi `pdo_sqlite`, `gd`, `zip`, `mbstring`.
2. Mengatur perizinan folder penyimpanan berkas PDF (`storage/`) dan database (`database/`).
3. Menjalankan web server pada port `8081` (dapat diakses melalui browser di `http://localhost:8081`).

---

## 3. Mengakses Web
- **Halaman Publik**: [http://localhost:8081/](http://localhost:8081/)
- **Formulir DHBA Terpadu**: [http://localhost:8081/dhba.php](http://localhost:8081/dhba.php)
- **Pakta Integritas Ujian**: [http://localhost:8081/pakta-integritas.php](http://localhost:8081/pakta-integritas.php)
- **Arsip Dokumen Publik**: [http://localhost:8081/arsip.php](http://localhost:8081/arsip.php)
- **Panel Administrator**: [http://localhost:8081/admin/login.php](http://localhost:8081/admin/login.php)
  - Username: `admin`
  - Password: `admin123`

---

## 4. Perintah Berguna Lainnya

### Melihat Log Real-time:
```bash
docker compose logs -f web-sas
```

### Menghentikan Container:
```bash
docker compose down
```

### Merestart Container:
```bash
docker compose restart
```

---

## 5. Persistensi Data (Volumes)
Seluruh data berikut tersimpan secara persisten di folder host lokal (tidak akan hilang saat container dimatikan atau di-rebuild):
- `./database`: Database SQLite (`sas.sqlite`)
- `./storage`: Berkas PDF resmi (`storage/absensi/`, `storage/berita-acara/`, `storage/pakta-integritas/`) dan foto kegiatan (`storage/uploads/kegiatan/`)
- `./assets`: Gaya CSS dan skrip JavaScript aplikasi
