@echo off
setlocal
title Sistem Administrasi Ujian (SAS) - Local Server
color 0b

REM =====================================================================
REM Sistem Administrasi Ujian (SAS) - SMK NEGERI FYJ Channel
REM Script Runner Multi-Perangkat (Windows 10/11, Cross-Drive & LAN Ready)
REM =====================================================================

set "ARG_MODE=%~1"
set "OPT_CHECK=0"
set "OPT_NOBROWSER=0"
if /i "%ARG_MODE%"=="--check" set "OPT_CHECK=1"
if /i "%ARG_MODE%"=="--no-browser" set "OPT_NOBROWSER=1"

REM 1. Pastikan direktori kerja berada di folder aplikasi (support UNC path)
pushd "%~dp0" >nul 2>&1
if errorlevel 1 goto :ERR_DIR
set "APP_DIR=%CD%"

echo =====================================================================
echo    SISTEM ADMINISTRASI UJIAN (SAS) - SMK NEGERI FYJ Channel
echo    Generator Daftar Hadir ^& Berita Acara Ujian (DHBA A4 PDF)
echo =====================================================================
echo.

REM 2. Deteksi Program PHP di Perangkat Ini
set "PHP_BIN="
call :FIND_PHP
if not defined PHP_BIN goto :NO_PHP

REM 3. Inisialisasi Folder Storage & Database
call :ENSURE_DIRS

REM 4. Konfigurasi Opsi PHP Cross-Drive & Ekstensi Wajib
for %%F in ("%PHP_BIN%") do set "PHP_DIR=%%~dpF"
if "%PHP_DIR:~-1%"=="\" set "PHP_DIR=%PHP_DIR:~0,-1%"
set "PHP_EXT_DIR=%PHP_DIR%\ext"

set PHP_EXT_ARG=
if exist "%PHP_EXT_DIR%" set PHP_EXT_ARG=-d extension_dir="%PHP_EXT_DIR%"
set PHP_COMMON_OPTS=-d browscap= -d upload_tmp_dir="storage\tmp" -d error_log="storage\php_error.log" -d upload_max_filesize=64M -d post_max_size=64M -d memory_limit=256M -d max_execution_time=300 -d date.timezone=Asia/Makassar

set "PHP_EXT_OPTS="
call :ENSURE_EXT pdo_sqlite
call :ENSURE_EXT mbstring
call :ENSURE_EXT gd gd2
call :ENSURE_EXT zip
call :ENSURE_EXT fileinfo

REM Pre-flight Check PHP & Ekstensi menggunakan path relatif & file sementara
set "PHP_VER=Unknown"
del /q "storage\tmp\_php_ver.txt" >nul 2>&1
"%PHP_BIN%" %PHP_EXT_ARG% %PHP_COMMON_OPTS%%PHP_EXT_OPTS% -r "echo PHP_VERSION;" > "storage\tmp\_php_ver.txt" 2>nul
if errorlevel 1 goto :PHP_ERROR
if exist "storage\tmp\_php_ver.txt" set /p PHP_VER=<"storage\tmp\_php_ver.txt"
del /q "storage\tmp\_php_ver.txt" >nul 2>&1
if "%PHP_VER%"=="Unknown" goto :PHP_ERROR

set "EXT_STATUS="
del /q "storage\tmp\_php_ext.txt" >nul 2>&1
"%PHP_BIN%" %PHP_EXT_ARG% %PHP_COMMON_OPTS%%PHP_EXT_OPTS% -r "foreach(array('pdo_sqlite','gd','zip','mbstring') as $e){ echo $e.'='.(extension_loaded($e)?'OK':'NO').' '; }" > "storage\tmp\_php_ext.txt" 2>nul
if errorlevel 1 goto :PHP_ERROR
if exist "storage\tmp\_php_ext.txt" set /p EXT_STATUS=<"storage\tmp\_php_ext.txt"
del /q "storage\tmp\_php_ext.txt" >nul 2>&1
if not defined EXT_STATUS goto :PHP_ERROR

REM Cek jika database sqlite belum ada dan seed.php tersedia
if not exist "database\sas.sqlite" call :AUTO_SEED

REM 5. Deteksi IP LAN / Wi-Fi (Prioritaskan 192.168.* dan 10.*, abaikan 127/169.254/192.168.56)
set "LOCAL_IP="
set "FALLBACK_IP="
set "ALL_IPS="
call :DETECT_IPS
if not defined LOCAL_IP set "LOCAL_IP=%FALLBACK_IP%"
if not defined LOCAL_IP set "LOCAL_IP=127.0.0.1"

setlocal enabledelayedexpansion
echo [1/3] PHP Terdeteksi  : !PHP_BIN! (v!PHP_VER!)
if exist "!PHP_EXT_DIR!" echo       Folder Ekstensi : !PHP_EXT_DIR!
echo       Status Ekstensi : !EXT_STATUS!
echo [2/3] Direktori Kerja : !APP_DIR!
echo [3/3] Server Port     : 8081 (Binding 0.0.0.0 - Multi-Device LAN Ready)
endlocal
echo.
echo =====================================================================
echo  Tautan Akses Aplikasi:
echo  -------------------------------------------------------------------
echo  1. Dari Laptop / Komputer Ini (Lokal):
echo     URL : http://localhost:8081/
echo.
echo  2. Dari HP / Tablet / Laptop Lain (Satu Jaringan Wi-Fi / LAN):
echo     URL : http://%LOCAL_IP%:8081/
if defined ALL_IPS if not "%ALL_IPS%"=="%LOCAL_IP%" echo     Semua IP LAN  : %ALL_IPS%
echo =====================================================================
echo.
echo Login Administrator / Operator:
echo   Halaman Login : http://localhost:8081/admin/login.php
echo   Username      : admin
echo   Password      : admin123
echo.
echo Catatan Akses Perangkat Lain (HP/Tablet):
echo - Pastikan komputer ini dan HP terhubung ke Wi-Fi / LAN yang sama.
echo - Jika HP tidak bisa membuka tautan di atas, izinkan port 8081 atau
echo   program PHP di Windows Defender Firewall.
echo ---------------------------------------------------------------------
echo CATATAN PENTING:
echo - Jangan tutup jendela CMD ini selama aplikasi sedang digunakan.
echo - Tekan [Ctrl + C] di jendela ini untuk menghentikan server.
echo =====================================================================
echo.

REM 6. Cek apakah port 8081 sedang berstatus LISTENING
set "PORT_PID="
for /f "tokens=5" %%P in ('netstat -ano 2^>nul ^| findstr /R /C:":8081 .*LISTENING"') do call :SET_PORT_PID %%P

if "%OPT_CHECK%"=="1" goto :DO_CHECK_EXIT
if defined PORT_PID goto :PORT_IN_USE

:START_SERVER
if "%OPT_NOBROWSER%"=="0" start "" "http://localhost:8081/"
echo Menjalankan web server PHP pada 0.0.0.0:8081...
echo.
"%PHP_BIN%" %PHP_EXT_ARG% %PHP_COMMON_OPTS%%PHP_EXT_OPTS% -S 0.0.0.0:8081
set "SRV_EXIT=%errorlevel%"
echo.
echo =====================================================================
if not "%SRV_EXIT%"=="0" echo [PERINGATAN] Server berhenti dengan kode error: %SRV_EXIT%
if not "%SRV_EXIT%"=="0" echo Periksa apakah port 8081 diblokir firewall atau dipakai aplikasi lain.
echo Server web telah dihentikan.
echo =====================================================================
popd >nul 2>&1
pause
exit /b %SRV_EXIT%

REM =====================================================================
REM SUBROUTINE: PENGECEKAN MODE --check
REM =====================================================================
:DO_CHECK_EXIT
if defined PORT_PID echo [CHECK] Port 8081 saat ini sedang digunakan oleh PID %PORT_PID%.
if not defined PORT_PID echo [CHECK] Port 8081 tersedia (siap digunakan).
echo [CHECK] Pre-flight check selesai tanpa error.
popd >nul 2>&1
exit /b 0

REM =====================================================================
REM SUBROUTINE: PENANGANAN PORT 8081 SUDAH AKTIF
REM =====================================================================
:PORT_IN_USE
echo [INFO] Port 8081 sudah dalam kondisi aktif berjalan (PID: %PORT_PID%).
echo.
echo Pilih tindakan yang ingin dilakukan:
echo   [1] Buka aplikasi di browser sekarang (Default)
echo   [2] Restart server (hentikan proses lama PID %PORT_PID% ^& jalankan ulang)
echo   [3] Keluar
echo.
set "USER_CHOICE=1"
set /p "USER_CHOICE=Masukkan pilihan [1/2/3] lalu tekan Enter: "
if "%USER_CHOICE%"=="2" goto :RESTART_PORT
if "%USER_CHOICE%"=="3" goto :CLEAN_EXIT
echo Membuka peramban browser...
start "" "http://localhost:8081/"
echo.
echo Tekan tombol apa saja untuk menutup jendela ini...
pause >nul
popd >nul 2>&1
exit /b 0

:RESTART_PORT
echo Menghentikan proses lama (PID %PORT_PID%)...
taskkill /F /PID %PORT_PID% >nul 2>&1
ping -n 2 127.0.0.1 >nul
goto :START_SERVER

:CLEAN_EXIT
popd >nul 2>&1
exit /b 0

REM =====================================================================
REM SUBROUTINE: DETEKSI PHP MULTI-PERANGKAT
REM =====================================================================
:FIND_PHP
call :TRY_PHP "php\php.exe"
if defined PHP_BIN goto :eof
for /f "delims=" %%I in ('where php.exe 2^>nul') do call :TRY_PHP "%%I"
if defined PHP_BIN goto :eof
for %%D in (C D E F G) do call :CHECK_DRIVE_PHP %%D
if defined PHP_BIN goto :eof
call :TRY_PHP "C:\Program Files\PHP\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "C:\Program Files (x86)\PHP\php.exe"
if defined PHP_BIN goto :eof
for /d %%P in ("C:\tools\php*") do call :TRY_PHP "%%~P\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "%USERPROFILE%\scoop\shims\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "%USERPROFILE%\scoop\apps\php\current\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "%USERPROFILE%\.config\herd-lite\bin\php.exe"
goto :eof

:CHECK_DRIVE_PHP
if defined PHP_BIN goto :eof
set "DRV=%~1"
call :TRY_PHP "%DRV%:\xampp\php\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "%DRV%:\xampp8\php\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "%DRV%:\xampp-php8\php\php.exe"
if defined PHP_BIN goto :eof
for /d %%L in ("%DRV%:\laragon\bin\php\php-*") do call :TRY_PHP "%%~L\php.exe"
if defined PHP_BIN goto :eof
for /d %%W in ("%DRV%:\wamp64\bin\php\php*") do call :TRY_PHP "%%~W\php.exe"
if defined PHP_BIN goto :eof
for /d %%W in ("%DRV%:\wamp\bin\php\php*") do call :TRY_PHP "%%~W\php.exe"
if defined PHP_BIN goto :eof
call :TRY_PHP "%DRV%:\php\php.exe"
goto :eof

:TRY_PHP
if defined PHP_BIN goto :eof
set "CAND=%~1"
if not exist "%CAND%" goto :eof
"%CAND%" -n -v >nul 2>&1
if errorlevel 1 goto :eof
set "PHP_BIN=%CAND%"
goto :eof

REM =====================================================================
REM SUBROUTINE: INISIALISASI DIREKTORI STORAGE
REM =====================================================================
:ENSURE_DIRS
for %%D in (database storage storage\absensi storage\berita-acara storage\pakta-integritas storage\sessions storage\tmp storage\uploads storage\uploads\avatars storage\uploads\dokumentasi storage\uploads\kegiatan storage\uploads\logo) do call :MK_ONE "%%D"
goto :eof

:MK_ONE
if not exist "%~1" mkdir "%~1" >nul 2>&1
goto :eof

REM =====================================================================
REM SUBROUTINE: SMART EXTENSION LOADER (BEBAS WARNING DUPLIKAT)
REM =====================================================================
:ENSURE_EXT
set "EXT_PRIMARY=%~1"
set "EXT_FALLBACK=%~2"
"%PHP_BIN%" %PHP_EXT_ARG% %PHP_COMMON_OPTS% -r "exit(extension_loaded('%EXT_PRIMARY%')?0:1);" >nul 2>&1
if not errorlevel 1 goto :eof
if exist "%PHP_EXT_DIR%\php_%EXT_PRIMARY%.dll" goto :ADD_EXT_PRIMARY
if not defined EXT_FALLBACK goto :eof
if exist "%PHP_EXT_DIR%\php_%EXT_FALLBACK%.dll" goto :ADD_EXT_FALLBACK
goto :eof

:ADD_EXT_PRIMARY
set "PHP_EXT_OPTS=%PHP_EXT_OPTS% -d extension=%EXT_PRIMARY%"
goto :eof

:ADD_EXT_FALLBACK
set "PHP_EXT_OPTS=%PHP_EXT_OPTS% -d extension=%EXT_FALLBACK%"
goto :eof

REM =====================================================================
REM SUBROUTINE: AUTO SEED DATABASE BILA BELUM ADA
REM =====================================================================
:AUTO_SEED
if not exist "database\seed.php" goto :eof
echo [INFO] Menginisialisasi database SQLite awal...
"%PHP_BIN%" %PHP_EXT_ARG% %PHP_COMMON_OPTS%%PHP_EXT_OPTS% "database\seed.php" >nul 2>&1
goto :eof

REM =====================================================================
REM SUBROUTINE: DETEKSI IP LAN / WI-FI
REM =====================================================================
:DETECT_IPS
for /f "tokens=2 delims=:" %%A in ('ipconfig 2^>nul ^| findstr /i /c:"IPv4"') do call :CHECK_IP_LINE "%%A"
goto :eof

:CHECK_IP_LINE
set "CAND_IP="
for /f "tokens=1" %%B in ("%~1") do set "CAND_IP=%%B"
if not defined CAND_IP goto :eof
if "%CAND_IP:~0,4%"=="127." goto :eof
if "%CAND_IP:~0,8%"=="169.254." goto :eof
if "%CAND_IP:~0,11%"=="192.168.56." goto :eof
if not defined ALL_IPS goto :SET_FIRST_ALL_IP
set "ALL_IPS=%ALL_IPS%, %CAND_IP%"
goto :CHECK_IP_PRIORITY

:SET_FIRST_ALL_IP
set "ALL_IPS=%CAND_IP%"

:CHECK_IP_PRIORITY
if defined LOCAL_IP goto :CHECK_IP_FALLBACK
if "%CAND_IP:~0,8%"=="192.168." goto :SET_LOCAL_IP
if "%CAND_IP:~0,3%"=="10." goto :SET_LOCAL_IP
goto :CHECK_IP_FALLBACK

:SET_LOCAL_IP
set "LOCAL_IP=%CAND_IP%"
goto :eof

:CHECK_IP_FALLBACK
if not defined FALLBACK_IP set "FALLBACK_IP=%CAND_IP%"
goto :eof

:SET_PORT_PID
if not defined PORT_PID set "PORT_PID=%~1"
goto :eof

REM =====================================================================
REM BLOK PENANGANAN ERROR (TIDAK PERNAH LANGSUNG KELUAR)
REM =====================================================================
:NO_PHP
color 0c
echo =====================================================================
echo [ERROR] Program PHP tidak ditemukan di perangkat ini!
echo =====================================================================
setlocal enabledelayedexpansion
echo Pastikan XAMPP, Laragon, WAMP, atau PHP sudah terpasang, atau letakkan
echo folder PHP portabel di: !APP_DIR!\php\php.exe
echo.
echo Lokasi yang sudah diperiksa secara otomatis:
echo  - Folder Aplikasi  : !APP_DIR!\php\php.exe
endlocal
echo  - System PATH      : perintah 'php.exe'
echo  - Drive C s.d. G   : xampp, xampp8, laragon, wamp64, wamp, php
echo  - Program Files    : PHP
echo  - Scoop / Herd     : direktori profil pengguna
echo =====================================================================
echo.
popd >nul 2>&1
if "%OPT_CHECK%"=="0" pause
exit /b 1

:PHP_ERROR
color 0c
echo =====================================================================
echo [ERROR] Program PHP ditemukan tetapi gagal dijalankan!
echo =====================================================================
setlocal enabledelayedexpansion
echo Lokasi PHP : !PHP_BIN!
echo Opsi CLI   : !PHP_EXT_ARG! !PHP_COMMON_OPTS!!PHP_EXT_OPTS!
endlocal
echo.
echo Kemungkinan penyebab:
echo  - File instalasi PHP/XAMPP rusak atau Visual C++ Redistributable
echo    belum terpasang pada perangkat Windows ini.
echo =====================================================================
echo.
popd >nul 2>&1
if "%OPT_CHECK%"=="0" pause
exit /b 1

:ERR_DIR
color 0c
echo [ERROR] Gagal berpindah ke direktori aplikasi.
if "%OPT_CHECK%"=="0" pause
exit /b 1
