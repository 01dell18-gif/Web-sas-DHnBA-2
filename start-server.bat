@echo off
setlocal enabledelayedexpansion
title Sistem Administrasi Ujian (SAS) - Local Server
color 0b

:: 1. Pastikan direktori kerja berada di folder lokasi script ini
cd /d "%~dp0"

echo =====================================================================
echo    SISTEM ADMINISTRASI UJIAN (SAS) - SMK NEGERI FYJ Channel
echo    Generator Absensi dan Berita Acara Pelaksanaan Ujian (DHBA A4 PDF)
echo =====================================================================
echo.

:: 2. Deteksi Program PHP di Berbagai Drive, Laragon, & System PATH
set "PHP_BIN="

if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" set "PHP_BIN=D:\xampp\php\php.exe"
if not defined PHP_BIN if exist "E:\xampp\php\php.exe" set "PHP_BIN=E:\xampp\php\php.exe"
if not defined PHP_BIN (
    for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
)
if not defined PHP_BIN (
    for /d %%D in ("D:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHP_BIN=%%D\php.exe"
)
if not defined PHP_BIN if exist "C:\php\php.exe" set "PHP_BIN=C:\php\php.exe"
if not defined PHP_BIN if exist "D:\php\php.exe" set "PHP_BIN=D:\php\php.exe"
if not defined PHP_BIN if exist "%~dp0php\php.exe" set "PHP_BIN=%~dp0php\php.exe"

if not defined PHP_BIN (
    where php >nul 2>nul
    if !errorlevel! equ 0 (
        for /f "tokens=*" %%i in ('where php') do (
            if not defined PHP_BIN set "PHP_BIN=%%i"
        )
    )
)

:: Jika PHP tidak ditemukan, tampilkan pesan error yang jelas dan jangan langsung keluar
if not defined PHP_BIN (
    color 0c
    echo =====================================================================
    echo [ERROR] Program PHP tidak ditemukan di komputer ini!
    echo =====================================================================
    echo Pastikan XAMPP atau Laragon telah terpasang di komputer Anda, atau
    echo tambahkan folder PHP ke dalam System PATH lingkungan Windows.
    echo.
    echo Lokasi yang telah diperiksa secara otomatis:
    echo  - C:\xampp\php\php.exe
    echo  - D:\xampp\php\php.exe
    echo  - E:\xampp\php\php.exe
    echo  - C:\laragon\bin\php\php-*\php.exe
    echo  - D:\laragon\bin\php\php-*\php.exe
    echo  - C:\php\php.exe
    echo  - D:\php\php.exe
    echo  - System PATH (perintah 'php')
    echo =====================================================================
    echo.
    echo Tekan tombol apa saja untuk keluar...
    pause
    exit /b 1
)

:: 3. Pastikan Folder Penyimpanan Terbentuk
if not exist "database" mkdir "database"
if not exist "uploads" mkdir "uploads"
if not exist "uploads\signatures" mkdir "uploads\signatures"
if not exist "uploads\arsip_pakta" mkdir "uploads\arsip_pakta"

:: 4. Tentukan Direktori Ekstensi PHP secara absolut untuk mencegah error lintas drive
for %%F in ("%PHP_BIN%") do (
    set "PHP_DIR=%%~dpF"
)
set "PHP_EXT_DIR=%PHP_DIR%ext"

set "PHP_OPTS="
if exist "%PHP_EXT_DIR%" (
    set PHP_OPTS=-d extension_dir="%PHP_EXT_DIR%" -d browscap="" -d extension=zip -d extension=gd -d extension=pdo_sqlite -d extension=mbstring
) else (
    set PHP_OPTS=-d browscap="" -d extension=zip -d extension=gd -d extension=pdo_sqlite -d extension=mbstring
)

:: 5. Deteksi Alamat IP Lokal Komputer (Untuk Akses dari HP / Perangkat Lain)
set "LOCAL_IP="
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /i /c:"IPv4"') do (
    for /f "tokens=1" %%b in ("%%a") do (
        set "CHECK_IP=%%b"
        echo !CHECK_IP! | findstr /c:"192.168.56." >nul 2>nul
        if errorlevel 1 (
            if not defined LOCAL_IP (
                set "LOCAL_IP=%%b"
            )
        )
    )
)
if not defined LOCAL_IP set "LOCAL_IP=127.0.0.1"

echo [1/3] PHP Terdeteksi : %PHP_BIN%
if exist "%PHP_EXT_DIR%" echo       Folder Ekstensi: %PHP_EXT_DIR%
echo [2/3] Menyiapkan Web Server pada Port 8081...
echo [3/3] Server Aktif dan Siap Digunakan!
echo.
echo =====================================================================
echo  Tautan Akses Aplikasi:
echo  -------------------------------------------------------------------
echo  1. Dari Laptop / Komputer Ini (Lokal):
echo     URL : http://localhost:8081/
echo.
echo  2. Dari HP / Tablet / Laptop Lain (Satu Jaringan Wi-Fi / LAN):
echo     URL : http://%LOCAL_IP%:8081/
echo =====================================================================
echo.
echo Login Administrator / Operator:
echo   Halaman Login : http://localhost:8081/admin/login.php
echo   Username      : admin
echo   Password      : admin123
echo.
echo ---------------------------------------------------------------------
echo CATATAN PENTING:
echo - Jangan tutup jendela CMD ini selama aplikasi sedang digunakan.
echo - Jika jendela ini tertutup, server web akan berhenti.
echo - Tekan [Ctrl + C] di jendela ini untuk menghentikan server.
echo =====================================================================
echo.

:: Cek apakah port 8081 sudah sedang aktif
netstat -ano | findstr ":8081 " >nul 2>nul
if %errorlevel% equ 0 (
    echo [INFO] Server web pada port 8081 sudah dalam kondisi aktif berjalan.
    echo Membuka peramban browser...
    start http://localhost:8081/
    echo.
    echo Tekan tombol apa saja untuk menutup jendela bantuan ini.
    pause >nul
    exit /b 0
)

:: Otomatis buka browser default ke halaman beranda
start http://localhost:8081/

:: Jalankan server PHP dengan binding ke 0.0.0.0 agar dapat diakses oleh HP / perangkat lain
"%PHP_BIN%" %PHP_OPTS% -S 0.0.0.0:8081

echo.
echo =====================================================================
echo Server web telah dihentikan.
echo =====================================================================
pause
