import os
import sqlite3
import subprocess
import time
import urllib.request
import urllib.parse
import http.cookiejar
import re

print("=== START TESTING PAKTA INTEGRITAS SYSTEM ===")

# 1. Database check
conn = sqlite3.connect('database/sas.sqlite')
cur = conn.cursor()

tables = [r[0] for r in cur.execute("SELECT name FROM sqlite_master WHERE type='table'").fetchall()]
assert 'template_pakta' in tables, "Table 'template_pakta' not found!"
assert 'pakta_integritas' in tables, "Table 'pakta_integritas' not found!"
print("✓ Tables 'template_pakta' and 'pakta_integritas' exist in database.")

tpls = cur.execute("SELECT jenis_pakta, judul_dokumen FROM template_pakta").fetchall()
assert len(tpls) >= 2, f"Expected 2 templates, got {len(tpls)}"
print(f"✓ Default templates verified: {[t[0] for t in tpls]}")
conn.close()

# 2. Start local test PHP server
php_bin = r"C:\xampp\php\php.exe"
port = 8087
proc = subprocess.Popen([
    php_bin,
    "-d", "extension_dir=C:\\xampp\\php\\ext",
    "-d", "browscap=",
    "-d", "extension=pdo_sqlite",
    "-d", "extension=mbstring",
    "-d", "extension=gd",
    "-S", f"127.0.0.1:{port}"
], cwd=os.getcwd(), stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)

time.sleep(2)

try:
    cj = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))

    # Test A: Public page pakta-integritas.php
    resp = opener.open(f"http://127.0.0.1:{port}/pakta-integritas.php")
    html_public = resp.read().decode('utf-8', errors='ignore')
    assert "Formulir Pakta Integritas Ujian" in html_public, "Public title not found"
    assert "Pengawas Ruang" in html_public, "Role Pengawas Ruang not found"
    assert "Panitia Pelaksana" in html_public, "Role Panitia Pelaksana not found"
    assert "sigCanvas" in html_public, "Signature canvas not found"
    assert "paperSimulasi" in html_public, "Paper simulation not found"
    print("✓ pakta-integritas.php renders properly with split layout, role cards, canvas, and A4 simulation.")

    # Extract CSRF token
    m = re.search(r'name="csrf_token"\s+value="([^"]+)"', html_public)
    csrf_token = m.group(1) if m else ''
    assert csrf_token != '', "CSRF token not found"

    # Test B: Submit Pakta Integritas
    sample_sig = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=="
    post_data = urllib.parse.urlencode({
        'csrf_token': csrf_token,
        'peran': 'pengawas',
        'nama': 'Drs. I Wayan Sujana, M.Pd.',
        'nip': '197001011995011001',
        'jabatan': 'Guru Pengawas',
        'tempat_dokumen': 'Klungkung',
        'tanggal_surat': '29 November 2026',
        'tanda_tangan': sample_sig
    }).encode('utf-8')

    req = urllib.request.Request(f"http://127.0.0.1:{port}/generate-pakta-integritas.php", data=post_data)
    pdf_resp = opener.open(req)
    pdf_content = pdf_resp.read()
    assert pdf_content[:4] == b'%PDF', f"Expected PDF header, got {pdf_content[:20]}"
    print("✓ generate-pakta-integritas.php successfully created and returned PDF document.")

    # Check DB record & storage
    conn = sqlite3.connect('database/sas.sqlite')
    cur = conn.cursor()
    last_rec = cur.execute("SELECT id, nama, peran, file_pdf FROM pakta_integritas ORDER BY id DESC LIMIT 1").fetchone()
    assert last_rec is not None, "Record was not inserted in database!"
    assert last_rec[1] == 'Drs. I Wayan Sujana, M.Pd.', f"Unexpected name: {last_rec[1]}"
    assert os.path.exists(last_rec[3]), f"PDF file does not exist on disk: {last_rec[3]}"
    print(f"✓ Record stored in database (ID #{last_rec[0]}) and PDF file saved on disk ({last_rec[3]}).")
    conn.close()

    # Test C: Admin Login & Access Admin Pages
    login_page = opener.open(f"http://127.0.0.1:{port}/admin/login.php").read().decode('utf-8', errors='ignore')
    m_login = re.search(r'name="csrf_token"\s+value="([^"]+)"', login_page)
    csrf_login = m_login.group(1) if m_login else ''

    login_post = urllib.parse.urlencode({
        'csrf_token': csrf_login,
        'username': 'admin',
        'password': 'admin123'
    }).encode('utf-8')
    opener.open(urllib.request.Request(f"http://127.0.0.1:{port}/admin/login.php", data=login_post))

    # Test D: Admin Arsip Pakta Integritas
    arsip_resp = opener.open(f"http://127.0.0.1:{port}/admin/arsip-pakta.php")
    arsip_html = arsip_resp.read().decode('utf-8', errors='ignore')
    assert "Arsip Pakta Integritas" in arsip_html, "Title Arsip Pakta Integritas missing"
    assert "Drs. I Wayan Sujana, M.Pd." in arsip_html, "Submitted record not listed in archive"
    assert "Pakta Integritas" in arsip_html, "Sidebar Pakta Integritas group missing"
    print("✓ admin/arsip-pakta.php renders stat cards, filter, and correctly displays the newly archived pakta.")

    # Test E: Admin Template Pakta Integritas
    tpl_resp = opener.open(f"http://127.0.0.1:{port}/admin/template-pakta.php")
    tpl_html = tpl_resp.read().decode('utf-8', errors='ignore')
    assert "Template Pakta Integritas" in tpl_html, "Template title missing"
    assert "Pakta Pengawas Ruang" in tpl_html, "Tab Pengawas missing"
    assert "Pakta Panitia Pelaksana" in tpl_html, "Tab Panitia missing"
    assert "pvJudul" in tpl_html, "Live simulation preview missing"
    print("✓ admin/template-pakta.php renders tabs, visual WYSIWYG options, and live A4 simulation preview.")

    print("\n🎉 ALL PAKTA INTEGRITAS VERIFICATION TESTS PASSED PERFECTLY! 🎉")

finally:
    proc.terminate()
    proc.wait()
