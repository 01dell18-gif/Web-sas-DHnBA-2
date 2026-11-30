/**
 * Logika Formulir & Pratinjau Terpadu DHBA (Daftar Hadir & Berita Acara)
 * Generator Absensi dan Berita Acara Ujian - SMK NEGERI FYJ Channel
 */

document.addEventListener('DOMContentLoaded', function() {
    // =========================================================
    // 1. Inisialisasi Tanda Tangan Canvas
    // =========================================================
    const canvas1 = document.getElementById('canvas_ttd_pengawas_1');
    const canvas2 = document.getElementById('canvas_ttd_pengawas_2');
    const hiddenTtd1 = document.getElementById('ttd_pengawas_1_data');
    const hiddenTtd2 = document.getElementById('ttd_pengawas_2_data');
    const btnClear1 = document.getElementById('btnClearTtd1');
    const btnClear2 = document.getElementById('btnClearTtd2');
    const signatureModeRadios = document.querySelectorAll('input[name="signature_mode"]');
    const canvasContainer = document.getElementById('canvasContainer');
    const manualSignNotice = document.getElementById('manualSignNotice');

    let pad1 = null;
    let pad2 = null;

    if (canvas1 && typeof SimpleSignaturePad !== 'undefined') {
        pad1 = new SimpleSignaturePad(canvas1, {
            onChange: (dataUrl) => {
                if (hiddenTtd1) hiddenTtd1.value = dataUrl;
                updatePreviewSignature();
            }
        });
        if (btnClear1) btnClear1.addEventListener('click', () => { pad1.clear(); if (hiddenTtd1) hiddenTtd1.value = ''; updatePreviewSignature(); });
    }

    if (canvas2 && typeof SimpleSignaturePad !== 'undefined') {
        pad2 = new SimpleSignaturePad(canvas2, {
            onChange: (dataUrl) => {
                if (hiddenTtd2) hiddenTtd2.value = dataUrl;
                updatePreviewSignature();
            }
        });
        if (btnClear2) btnClear2.addEventListener('click', () => { pad2.clear(); if (hiddenTtd2) hiddenTtd2.value = ''; updatePreviewSignature(); });
    }

    if (signatureModeRadios) {
        signatureModeRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'digital') {
                    if (canvasContainer) canvasContainer.style.display = 'block';
                    if (manualSignNotice) manualSignNotice.style.display = 'none';
                } else {
                    if (canvasContainer) canvasContainer.style.display = 'none';
                    if (manualSignNotice) manualSignNotice.style.display = 'block';
                }
                updatePreviewSignature();
            });
        });
    }

    // =========================================================
    // 2. Mobile Tabs Switcher (Formulir vs Pratinjau Kertas A4)
    // =========================================================
    const tabBtns = document.querySelectorAll('.mobile-tab-btn');
    const panelForm = document.getElementById('panelForm');
    const panelPreview = document.getElementById('panelPreview');

    if (window.innerWidth <= 1023 && panelPreview) {
        panelPreview.style.display = 'none';
        if (panelForm) panelForm.style.display = 'block';
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            tabBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const tab = this.getAttribute('data-tab');
            if (tab === 'form') {
                if (panelForm) panelForm.style.display = 'block';
                if (panelPreview) panelPreview.style.display = 'none';
            } else {
                if (panelForm) panelForm.style.display = 'none';
                if (panelPreview) {
                    panelPreview.style.display = 'block';
                    updateLivePreview();
                    requestAnimationFrame(() => {
                        if (typeof window.refreshA4PreviewFit === 'function') {
                            window.refreshA4PreviewFit();
                        }
                    });
                }
            }
        });
    });

    // =========================================================
    // 3. Switcher Pratinjau Dokumen A4 (Daftar Hadir vs Berita Acara)
    // =========================================================
    const btnSwitchDH = document.getElementById('btnSwitchDH');
    const btnSwitchBA = document.getElementById('btnSwitchBA');
    const previewDHContainer = document.getElementById('previewDHContainer');
    const previewBAContainer = document.getElementById('previewBAContainer');

    window.switchA4Preview = function(docType) {
        if (docType === 'dh') {
            if (btnSwitchDH) btnSwitchDH.classList.add('active');
            if (btnSwitchBA) btnSwitchBA.classList.remove('active');
            if (previewDHContainer) previewDHContainer.style.display = 'block';
            if (previewBAContainer) previewBAContainer.style.display = 'none';
        } else {
            if (btnSwitchDH) btnSwitchDH.classList.remove('active');
            if (btnSwitchBA) btnSwitchBA.classList.add('active');
            if (previewDHContainer) previewDHContainer.style.display = 'none';
            if (previewBAContainer) previewBAContainer.style.display = 'block';
        }

        // Segarkan skala dan fitting kertas
        requestAnimationFrame(() => {
            if (typeof window.refreshA4PreviewFit === 'function') {
                window.refreshA4PreviewFit();
            }
        });
    };

    if (btnSwitchDH) {
        btnSwitchDH.addEventListener('click', () => window.switchA4Preview('dh'));
    }
    if (btnSwitchBA) {
        btnSwitchBA.addEventListener('click', () => window.switchA4Preview('ba'));
    }

    // =========================================================
    // 4. Pengelolaan Siswa & Sinkronisasi Presensi
    // =========================================================
    const classSelect = document.getElementById('class_id');
    const studentsContainer = document.getElementById('studentsContainer');
    const studentLoading = document.getElementById('studentLoading');
    const btnSetAllHadir = document.getElementById('btnSetAllHadir');
    let activeStudents = [];

    if (classSelect) {
        classSelect.addEventListener('change', function() {
            const classId = this.value;
            const opt = this.options[this.selectedIndex];
            const inputNamaKelas = document.getElementById('nama_kelas');
            if (opt && opt.value && inputNamaKelas) {
                inputNamaKelas.value = opt.getAttribute('data-nama') || opt.text.trim();
            }

            if (!classId) {
                if (studentsContainer) {
                    studentsContainer.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 1.5rem;">Silakan pilih kelas terlebih dahulu.</div>';
                }
                activeStudents = [];
                updateStudentTablePreview([]);
                updateRekap();
                updateLivePreview();
                return;
            }

            if (studentLoading) studentLoading.style.display = 'block';
            if (studentsContainer) studentsContainer.innerHTML = '';

            fetch('/api/get-students.php?class_id=' + encodeURIComponent(classId))
                .then(res => res.json())
                .then(res => {
                    if (studentLoading) studentLoading.style.display = 'none';
                    if (res.success && res.students) {
                        activeStudents = res.students;
                        renderStudentFormInputs(res.students);
                        updateStudentTablePreview(res.students);
                        updateRekap();
                        updateLivePreview();
                    } else {
                        if (studentsContainer) {
                            studentsContainer.innerHTML = `<div class="alert alert-danger">${res.message || 'Gagal memuat siswa.'}</div>`;
                        }
                    }
                })
                .catch(err => {
                    if (studentLoading) studentLoading.style.display = 'none';
                    if (studentsContainer) {
                        studentsContainer.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan koneksi saat memuat data siswa.</div>';
                    }
                });
        });
    }

    function renderStudentFormInputs(students) {
        if (!studentsContainer) return;
        if (students.length === 0) {
            studentsContainer.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 1.5rem;">Tidak ada siswa aktif di kelas ini.</div>';
            return;
        }

        let html = '<div class="table-responsive"><table class="table" style="font-size: 0.85rem;">';
        html += '<thead><tr><th style="width:30px;">No</th><th>Nama Siswa</th><th style="text-align:center;">Status Kehadiran</th></tr></thead><tbody>';

        students.forEach((s, idx) => {
            html += `
                <tr>
                    <td>${idx + 1}</td>
                    <td>
                        <strong>${escapeHtml(s.nama)}</strong>
                        <div style="font-size: 0.75rem; color: var(--text-muted);">${s.nis ? 'NIS: ' + escapeHtml(s.nis) : ''}</div>
                        <input type="hidden" name="students[${s.id}][id]" value="${s.id}">
                        <input type="hidden" name="students[${s.id}][nama]" value="${escapeHtml(s.nama)}">
                        <input type="hidden" name="students[${s.id}][nis]" value="${escapeHtml(s.nis || '')}">
                    </td>
                    <td style="text-align: center; white-space: nowrap;">
                        <select name="students[${s.id}][status]" class="form-select form-select-sm student-status-select" data-id="${s.id}" style="width: auto; display: inline-block;">
                            <option value="Hadir" selected>Hadir</option>
                            <option value="Dispensasi">Dispensasi</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Tidak Hadir">Tidak Hadir (Alpa)</option>
                        </select>
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table></div>';
        studentsContainer.innerHTML = html;

        document.querySelectorAll('.student-status-select').forEach(select => {
            select.addEventListener('change', function() {
                updateStudentStatusInPreview(this.getAttribute('data-id'), this.value);
                updateRekap();
                updateLivePreview();
            });
        });
    }

    if (btnSetAllHadir) {
        btnSetAllHadir.addEventListener('click', function() {
            document.querySelectorAll('.student-status-select').forEach(select => {
                select.value = 'Hadir';
            });
            activeStudents.forEach(s => {
                updateStudentStatusInPreview(s.id, 'Hadir');
            });
            updateRekap();
            updateLivePreview();
        });
    }

    function updateStudentTablePreview(students) {
        const tbody = document.getElementById('pvDHStudentTbody');
        if (!tbody) return;

        if (students.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding: 2rem; color:#666; border: 1px solid #000;">(Silakan pilih kelas pada formulir di sebelah kiri)</td></tr>';
            return;
        }

        let html = '';
        students.forEach((s, idx) => {
            html += `
                <tr id="pvDHStudentRow_${s.id}">
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; width: 35px;">${idx + 1}</td>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; width: 85px;">${escapeHtml(s.nis || '-')}</td>
                    <td style="border: 1px solid #000; padding: 4px;">${escapeHtml(s.nama)}</td>
                    <td style="border: 1px solid #000; padding: 4px; text-align: center; font-weight: 600; width: 100px;" id="pvDHStatus_${s.id}">Hadir</td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    function updateStudentStatusInPreview(studentId, status) {
        const el = document.getElementById(`pvDHStatus_${studentId}`);
        if (el) {
            el.textContent = status;
            if (status === 'Tidak Hadir') {
                el.style.color = '#dc2626';
            } else if (status === 'Sakit' || status === 'Izin') {
                el.style.color = '#ca8a04';
            } else if (status === 'Dispensasi') {
                el.style.color = '#0284c7';
            } else {
                el.style.color = '#000000';
            }
        }
    }

    function updateRekap() {
        const statuses = {
            'Hadir': 0,
            'Dispensasi': 0,
            'Izin': 0,
            'Sakit': 0,
            'Tidak Hadir': 0
        };

        const selects = document.querySelectorAll('.student-status-select');
        selects.forEach(s => {
            if (statuses[s.value] !== undefined) {
                statuses[s.value]++;
            }
        });

        const total = selects.length;
        const totalTidakHadir = statuses['Dispensasi'] + statuses['Izin'] + statuses['Sakit'] + statuses['Tidak Hadir'];

        // Update badge di formulir
        if (document.getElementById('rekapHadirForm')) document.getElementById('rekapHadirForm').textContent = statuses['Hadir'];
        if (document.getElementById('rekapDispensasiForm')) document.getElementById('rekapDispensasiForm').textContent = statuses['Dispensasi'];
        if (document.getElementById('rekapIzinForm')) document.getElementById('rekapIzinForm').textContent = statuses['Izin'];
        if (document.getElementById('rekapSakitForm')) document.getElementById('rekapSakitForm').textContent = statuses['Sakit'];
        if (document.getElementById('rekapTidakHadirForm')) document.getElementById('rekapTidakHadirForm').textContent = statuses['Tidak Hadir'];
        if (document.getElementById('rekapTotalForm')) document.getElementById('rekapTotalForm').textContent = total;

        // Auto-update input sinkron Berita Acara
        const inputSeharusnya = document.getElementById('peserta_seharusnya');
        const inputHadir = document.getElementById('peserta_hadir');
        const inputTidakHadir = document.getElementById('peserta_tidak_hadir');
        if (inputSeharusnya) inputSeharusnya.value = total;
        if (inputHadir) inputHadir.value = statuses['Hadir'];
        if (inputTidakHadir) inputTidakHadir.value = totalTidakHadir;

        // Update tabel rekap pada Pratinjau Daftar Hadir A4
        if (document.getElementById('pvDHRekapHadir')) document.getElementById('pvDHRekapHadir').textContent = statuses['Hadir'];
        if (document.getElementById('pvDHRekapDispensasi')) document.getElementById('pvDHRekapDispensasi').textContent = statuses['Dispensasi'];
        if (document.getElementById('pvDHRekapIzin')) document.getElementById('pvDHRekapIzin').textContent = statuses['Izin'];
        if (document.getElementById('pvDHRekapSakit')) document.getElementById('pvDHRekapSakit').textContent = statuses['Sakit'];
        if (document.getElementById('pvDHRekapTidakHadir')) document.getElementById('pvDHRekapTidakHadir').textContent = statuses['Tidak Hadir'];
        if (document.getElementById('pvDHRekapTotal')) document.getElementById('pvDHRekapTotal').textContent = total;
    }

    // =========================================================
    // 5. Unggah & Kompresi Foto Lampiran Berita Acara
    // =========================================================
    const inputFoto = document.getElementById('foto_kegiatan');
    const fotoPreviewBox = document.getElementById('fotoPreviewBox');
    const fotoThumbnailsList = document.getElementById('fotoThumbnailsList');
    const fotoCountEl = document.getElementById('fotoCount');
    const btnClearPhotos = document.getElementById('btnClearPhotos');
    const pvBAFotoGrid = document.getElementById('pvBAFotoGrid');
    const hiddenFotoJson = document.getElementById('foto_base64_json');

    let loadedPhotoDataUrls = [];

    function compressImageFile(file, maxDimension = 1200, quality = 0.82) {
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    let w = img.width;
                    let h = img.height;
                    if (w > maxDimension || h > maxDimension) {
                        if (w > h) {
                            h = Math.round((h * maxDimension) / w);
                            w = maxDimension;
                        } else {
                            w = Math.round((w * maxDimension) / h);
                            h = maxDimension;
                        }
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);
                    const dataUrl = canvas.toDataURL('image/jpeg', quality);
                    resolve({
                        name: file.name,
                        size: (Math.round((dataUrl.length * 3 / 4) / 1024)) + ' KB',
                        dataUrl: dataUrl
                    });
                };
                img.onerror = function() {
                    resolve({
                        name: file.name,
                        size: (file.size / 1024).toFixed(1) + ' KB',
                        dataUrl: e.target.result
                    });
                };
                img.src = e.target.result;
            };
            reader.onerror = function() {
                resolve(null);
            };
            reader.readAsDataURL(file);
        });
    }

    if (inputFoto) {
        inputFoto.addEventListener('change', async function() {
            const files = Array.from(this.files || []);
            if (files.length === 0) {
                clearPhotos();
                return;
            }

            if (files.length > 4) {
                alert('Maksimal 4 foto dokumentasi yang dapat dipilih.');
                this.value = '';
                clearPhotos();
                return;
            }

            loadedPhotoDataUrls = [];
            if (fotoThumbnailsList) {
                fotoThumbnailsList.innerHTML = '<div style="grid-column: 1 / -1; font-size: 0.75rem; color: #64748b; padding: 4px;">⏳ Memproses & mengoptimasi foto...</div>';
            }
            if (fotoPreviewBox) fotoPreviewBox.style.display = 'block';

            let loadedList = [];
            for (let idx = 0; idx < files.length; idx++) {
                const res = await compressImageFile(files[idx]);
                if (res) {
                    res.index = idx + 1;
                    loadedList.push(res);
                }
            }

            loadedPhotoDataUrls = loadedList;
            if (fotoThumbnailsList) fotoThumbnailsList.innerHTML = '';

            loadedPhotoDataUrls.forEach((item) => {
                if (fotoThumbnailsList) {
                    const thumb = document.createElement('div');
                    thumb.style.cssText = 'border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px; background: #fff; text-align: center;';
                    thumb.innerHTML = `
                        <img src="${item.dataUrl}" style="width: 100%; height: 60px; object-fit: cover; border-radius: 4px; display: block;" alt="Foto ${item.index}">
                        <div style="font-size: 0.65rem; color: #64748b; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${item.name}">${item.name} (${item.size})</div>
                    `;
                    fotoThumbnailsList.appendChild(thumb);
                }
            });

            if (fotoCountEl) fotoCountEl.textContent = loadedPhotoDataUrls.length;

            if (hiddenFotoJson) {
                hiddenFotoJson.value = JSON.stringify(loadedPhotoDataUrls.map(item => item.dataUrl));
            }

            renderBAFotoGridPreview();
        });
    }

    if (btnClearPhotos) {
        btnClearPhotos.addEventListener('click', clearPhotos);
    }

    function clearPhotos() {
        if (inputFoto) inputFoto.value = '';
        loadedPhotoDataUrls = [];
        if (fotoThumbnailsList) fotoThumbnailsList.innerHTML = '';
        if (fotoPreviewBox) fotoPreviewBox.style.display = 'none';
        if (fotoCountEl) fotoCountEl.textContent = '0';
        if (hiddenFotoJson) hiddenFotoJson.value = '';
        renderBAFotoGridPreview();
    }

    function renderBAFotoGridPreview() {
        if (!pvBAFotoGrid) return;
        if (loadedPhotoDataUrls.length === 0) {
            pvBAFotoGrid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 30px; color: #64748b; border: 1px dashed #cbd5e1; border-radius: 6px;">
                    (Belum ada foto dokumentasi yang diunggah)
                </div>
            `;
            return;
        }

        let html = '';
        loadedPhotoDataUrls.forEach((item, idx) => {
            html += `
                <div style="border: 1px solid #94a3b8; border-radius: 4px; padding: 6px; background: #fff; text-align: center;">
                    <img src="${item.dataUrl}" style="width: 100%; height: 180px; object-fit: cover; border-radius: 3px; display: block; margin-bottom: 4px;" alt="Dokumentasi ${idx + 1}">
                    <div style="font-size: 8pt; color: #334155; font-weight: 600;">Foto Dokumentasi #${idx + 1}</div>
                </div>
            `;
        });
        pvBAFotoGrid.innerHTML = html;
    }

    // =========================================================
    // 6. Sinkronisasi Live Preview A4 (Daftar Hadir & Berita Acara)
    // =========================================================
    const watchedInputs = [
        'nama_ujian', 'tahun_ajaran', 'semester', 'tanggal_ujian', 'mata_pelajaran',
        'sesi', 'ruang', 'jam_mulai', 'jam_selesai', 'class_id', 'nama_kelas',
        'peserta_seharusnya', 'peserta_hadir', 'peserta_tidak_hadir',
        'blangko_berita_acara', 'blangko_daftar_hadir', 'catatan_pelaksanaan',
        'nama_pengawas_1', 'nip_pengawas_1', 'nama_pengawas_2', 'nip_pengawas_2'
    ];

    watchedInputs.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updateLivePreview);
            el.addEventListener('change', updateLivePreview);
        }
    });

    // Helper interpolasi template teks editorial
    function renderEditorialHtml(text, vars, isRawHtml = false) {
        if (!text) return '';
        let result = String(text);

        if (!isRawHtml) {
            // Plain text (seperti judul berita acara): escape HTML lalu interpolasi
            result = result
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            for (const [key, val] of Object.entries(vars)) {
                const cleanVal = String(val ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
                const regex = new RegExp('\\[' + key + '\\]', 'gi');
                result = result.replace(regex, cleanVal);
            }

            return result.replace(/\r\n|\r|\n/g, '<br>');
        } else {
            // Rich HTML template (seperti redaksi_isi dari database):
            // Pertahankan tag HTML format (<p>, <strong>, <ol>, <li>, dll) dan substitusi placeholder [var]
            for (const [key, val] of Object.entries(vars)) {
                const cleanVal = String(val ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                const formattedVal = (key === 'catatan_pelaksanaan' || key === 'catatan')
                    ? cleanVal.replace(/\r\n|\r|\n/g, '<br>')
                    : cleanVal;

                const regex = new RegExp('\\[' + key + '\\]', 'gi');
                result = result.replace(regex, formattedVal);
            }

            return result;
        }
    }

    function updateLivePreview() {
        const templateId = document.getElementById('template_id')?.value;
        const templates = window.EXAM_TEMPLATES || [];
        let tpl = templates.find(t => String(t.id) === String(templateId)) || templates[0] || {};

        const namaUjian = document.getElementById('nama_ujian')?.value.trim() || tpl.nama_ujian || 'SUMATIF AKHIR SEMESTER (SAS) GANJIL';
        const tahunAjaran = document.getElementById('tahun_ajaran')?.value.trim() || tpl.tahun_ajaran || '2026/2027';
        const semester = document.getElementById('semester')?.value || 'Ganjil';
        const mapel = document.getElementById('mata_pelajaran')?.value.trim() || '-';
        const sesi = document.getElementById('sesi')?.value.trim() || '1';
        const ruang = document.getElementById('ruang')?.value.trim() || 'Lab 1';
        const jamMulai = document.getElementById('jam_mulai')?.value || '07:30';
        const jamSelesai = document.getElementById('jam_selesai')?.value || '09:30';
        const tglStr = document.getElementById('tanggal_ujian')?.value || '';

        const seh = document.getElementById('peserta_seharusnya')?.value || '0';
        const had = document.getElementById('peserta_hadir')?.value || '0';
        const thad = document.getElementById('peserta_tidak_hadir')?.value || '0';

        const blangkoBa = document.getElementById('blangko_berita_acara')?.value || '1';
        const blangkoDh = document.getElementById('blangko_daftar_hadir')?.value || '1';
        const catatan = document.getElementById('catatan_pelaksanaan')?.value.trim() || 'Pelaksanaan ujian berjalan tertib, aman, dan lancar.';

        const namaP1 = document.getElementById('nama_pengawas_1')?.value.trim() || 'Pengawas I';
        const nipP1 = document.getElementById('nip_pengawas_1')?.value.trim() || '';
        const rawNamaP2 = document.getElementById('nama_pengawas_2')?.value.trim();
        const nipP2 = document.getElementById('nip_pengawas_2')?.value.trim() || '';

        const sekolah = window.SCHOOL_NAME || 'SMK NEGERI FYJ Channel';

        // Kelas
        const inputNamaKelas = document.getElementById('nama_kelas');
        let kelasVal = inputNamaKelas ? inputNamaKelas.value.trim() : '';
        if (!kelasVal && classSelect && classSelect.selectedIndex > 0) {
            const opt = classSelect.options[classSelect.selectedIndex];
            kelasVal = opt.getAttribute('data-nama') || opt.text.trim();
        }
        if (!kelasVal) kelasVal = '-';

        // Format tanggal
        const tglFormatted = formatTanggalIndo(tglStr);
        const tglParts = parseDateIndo(tglStr);
        const tglTeks = terbilang(tglParts.tanggal);
        const tahunTeks = terbilang(tglParts.tahun);

        // ============================================
        // A. SINKRONISASI PRATINJAU DAFTAR HADIR (DH)
        // ============================================
        const pvDHNamaUjian = document.getElementById('pvDHNamaUjian');
        if (pvDHNamaUjian) pvDHNamaUjian.textContent = namaUjian.toUpperCase();

        const pvDHTahunAjaran = document.getElementById('pvDHTahunAjaran');
        if (pvDHTahunAjaran) pvDHTahunAjaran.textContent = tahunAjaran;

        const pvDHHariTanggal = document.getElementById('pvDHHariTanggal');
        if (pvDHHariTanggal) pvDHHariTanggal.textContent = tglFormatted;

        const pvDHKelas = document.getElementById('pvDHKelas');
        if (pvDHKelas) pvDHKelas.textContent = kelasVal;

        const pvDHMataPelajaran = document.getElementById('pvDHMataPelajaran');
        if (pvDHMataPelajaran) pvDHMataPelajaran.textContent = mapel;

        const pvDHSesi = document.getElementById('pvDHSesi');
        if (pvDHSesi) pvDHSesi.textContent = sesi;

        const pvDHRuang = document.getElementById('pvDHRuang');
        if (pvDHRuang) pvDHRuang.textContent = ruang;

        const pvDHWaktu = document.getElementById('pvDHWaktu');
        if (pvDHWaktu) pvDHWaktu.textContent = `${jamMulai} - ${jamSelesai} WITA`;

        const pvDHSemester = document.getElementById('pvDHSemester');
        if (pvDHSemester) pvDHSemester.textContent = semester;

        // Tanda tangan & identitas pengawas DH
        const pvDHNamaPengawas1 = document.getElementById('pvDHNamaPengawas1');
        if (pvDHNamaPengawas1) pvDHNamaPengawas1.textContent = namaP1;

        const pvDHNipPengawas1 = document.getElementById('pvDHNipPengawas1');
        if (pvDHNipPengawas1) pvDHNipPengawas1.textContent = nipP1 ? 'NIP. ' + nipP1 : 'NIP. -';

        const pvDHColPengawas1 = document.getElementById('pvDHColPengawas1');
        const pvDHColPengawas2 = document.getElementById('pvDHColPengawas2');
        const pvDHNamaPengawas2 = document.getElementById('pvDHNamaPengawas2');
        const pvDHNipPengawas2 = document.getElementById('pvDHNipPengawas2');

        if (rawNamaP2) {
            if (pvDHColPengawas2) pvDHColPengawas2.style.display = 'block';
            if (pvDHColPengawas1) pvDHColPengawas1.style.marginLeft = '0';
            if (pvDHNamaPengawas2) pvDHNamaPengawas2.textContent = rawNamaP2;
            if (pvDHNipPengawas2) pvDHNipPengawas2.textContent = nipP2 ? 'NIP. ' + nipP2 : 'NIP. -';
        } else {
            if (pvDHColPengawas2) pvDHColPengawas2.style.display = 'none';
            if (pvDHColPengawas1) pvDHColPengawas1.style.marginLeft = 'auto';
        }

        // ============================================
        // B. SINKRONISASI PRATINJAU BERITA ACARA (BA)
        // ============================================
        const vars = {
            nama_ujian: namaUjian,
            tahun_ajaran: tahunAjaran,
            hari: tglParts.hari,
            tanggal: tglParts.tanggal,
            tanggal_teks: tglTeks,
            tanggal_terbilang: tglTeks,
            bulan: tglParts.bulan,
            tahun: tglParts.tahun,
            tahun_teks: tahunTeks,
            tahun_terbilang: tahunTeks,
            jam_mulai: jamMulai,
            jam_selesai: jamSelesai,
            mata_pelajaran: mapel,
            ruang: ruang,
            kelas: kelasVal,
            Kelas: kelasVal,
            peserta_seharusnya: seh,
            peserta_hadir: had,
            peserta_tidak_hadir: thad,
            blangko_berita_acara: blangkoBa,
            blangko_daftar_hadir: blangkoDh,
            sekolah: sekolah,
            catatan_pelaksanaan: catatan,
            catatan: catatan
        };

        const pvBAJudulDoc = document.getElementById('pvBAJudulDoc');
        if (pvBAJudulDoc) {
            const rawTitle = tpl.judul_berita_acara || 'BERITA ACARA\nPENYELENGGARAAN [nama_ujian]\nTAHUN AJARAN [tahun_ajaran]';
            pvBAJudulDoc.innerHTML = renderEditorialHtml(rawTitle, vars, false);
        }

        const pvBATahunAjaran = document.getElementById('pvBATahunAjaran');
        if (pvBATahunAjaran) pvBATahunAjaran.textContent = tahunAjaran;

        const pvBAContent = document.getElementById('pvBABeritaAcaraContent');
        if (pvBAContent) {
            let fullRedaksi = tpl.redaksi_isi || '';
            if (!fullRedaksi) {
                fullRedaksi = `<p>${tpl.redaksi_pembuka || 'Pada hari ini [hari], tanggal [tanggal] ([tanggal_teks]) bulan [bulan] tahun [tahun] ([tahun_teks]):'}</p>` +
                    `<ol style="margin: 6px 0 12px 24px; padding: 0;">` +
                    `<li style="margin-bottom: 8px;">Telah diselenggarakan <strong>[nama_ujian]</strong> Tahun Ajaran <strong>[tahun_ajaran]</strong> dari pukul <strong>[jam_mulai]</strong> sampai dengan pukul <strong>[jam_selesai]</strong> WITA.` +
                    `<ul style="list-style-type: disc; margin: 4px 0 6px 20px; padding: 0;">` +
                    `<li>Pada Sekolah: <strong>[sekolah]</strong></li>` +
                    `<li>Kelas: <strong>[kelas]</strong></li>` +
                    `<li>Mata Pelajaran: <strong>[mata_pelajaran]</strong></li>` +
                    `<li>Ruang: <strong>[ruang]</strong></li>` +
                    `<li>Jumlah Peserta Seharusnya: <strong>[peserta_seharusnya]</strong> orang</li>` +
                    `<li>Jumlah Peserta yang Tidak Hadir: <strong>[peserta_tidak_hadir]</strong> orang</li>` +
                    `<li>Jumlah Peserta yang Hadir: <strong>[peserta_hadir]</strong> orang</li>` +
                    `</ul></li>` +
                    `<li style="margin-bottom: 8px;">${(tpl.redaksi_poin_2 || 'Telah dibuka sampul berkas soal dan lembar jawaban dalam keadaan tertutup dan disegel baik.').replace(/^\s*2\.\s*/i, '').replace(/\n/g, '<br>')}</li>` +
                    `<li style="margin-bottom: 8px;"><strong>${(tpl.label_catatan || 'Catatan selama pelaksanaan ujian:').replace(/^\s*3\.\s*/i, '')}</strong><br><em>[catatan_pelaksanaan]</em></li>` +
                    `</ol><p style="margin-top: 15px;">Berita Acara ini dibuat dengan sesungguhnya.</p>`;
            }
            pvBAContent.innerHTML = renderEditorialHtml(fullRedaksi, vars, true);
        }

        // Pengawas BA Hal 1
        const pvBANamaPengawas1 = document.getElementById('pvBANamaPengawas1');
        if (pvBANamaPengawas1) pvBANamaPengawas1.textContent = namaP1;

        const pvBANipPengawas1 = document.getElementById('pvBANipPengawas1');
        if (pvBANipPengawas1) pvBANipPengawas1.textContent = nipP1 ? 'NIP. ' + nipP1 : 'NIP. -';

        const pvBAColPengawas1 = document.getElementById('pvBAColPengawas1');
        const pvBAColPengawas2 = document.getElementById('pvBAColPengawas2');
        const pvBANamaPengawas2 = document.getElementById('pvBANamaPengawas2');
        const pvBANipPengawas2 = document.getElementById('pvBANipPengawas2');

        if (rawNamaP2) {
            if (pvBAColPengawas2) pvBAColPengawas2.style.display = 'block';
            if (pvBAColPengawas1) pvBAColPengawas1.style.marginLeft = '0';
            if (pvBANamaPengawas2) pvBANamaPengawas2.textContent = rawNamaP2;
            if (pvBANipPengawas2) pvBANipPengawas2.textContent = nipP2 ? 'NIP. ' + nipP2 : 'NIP. -';
        } else {
            if (pvBAColPengawas2) pvBAColPengawas2.style.display = 'none';
            if (pvBAColPengawas1) pvBAColPengawas1.style.marginLeft = 'auto';
        }

        // BA Halaman 2: Lampiran Foto
        const pvBALpNamaUjian = document.getElementById('pvBALpNamaUjian');
        if (pvBALpNamaUjian) pvBALpNamaUjian.textContent = namaUjian;

        const pvBALpMapel = document.getElementById('pvBALpMapel');
        if (pvBALpMapel) pvBALpMapel.textContent = mapel;

        const pvBALpKelas = document.getElementById('pvBALpKelas');
        if (pvBALpKelas) pvBALpKelas.textContent = kelasVal;

        const pvBALpRuang = document.getElementById('pvBALpRuang');
        if (pvBALpRuang) pvBALpRuang.textContent = ruang;

        const pvBALpTanggal = document.getElementById('pvBALpTanggal');
        if (pvBALpTanggal) pvBALpTanggal.textContent = tglFormatted;

        // Pengawas BA Hal 2
        const pvBANamaPengawas1_P2 = document.getElementById('pvBANamaPengawas1_Page2');
        if (pvBANamaPengawas1_P2) pvBANamaPengawas1_P2.textContent = namaP1;

        const pvBANipPengawas1_P2 = document.getElementById('pvBANipPengawas1_Page2');
        if (pvBANipPengawas1_P2) pvBANipPengawas1_P2.textContent = nipP1 ? 'NIP. ' + nipP1 : 'NIP. -';

        const pvBAColPengawas1_P2 = document.getElementById('pvBAColPengawas1_Page2');
        const pvBAColPengawas2_P2 = document.getElementById('pvBAColPengawas2_Page2');
        const pvBANamaPengawas2_P2 = document.getElementById('pvBANamaPengawas2_Page2');
        const pvBANipPengawas2_P2 = document.getElementById('pvBANipPengawas2_Page2');

        if (rawNamaP2) {
            if (pvBAColPengawas2_P2) pvBAColPengawas2_P2.style.display = 'block';
            if (pvBAColPengawas1_P2) pvBAColPengawas1_P2.style.marginLeft = '0';
            if (pvBANamaPengawas2_P2) pvBANamaPengawas2_P2.textContent = rawNamaP2;
            if (pvBANipPengawas2_P2) pvBANipPengawas2_P2.textContent = nipP2 ? 'NIP. ' + nipP2 : 'NIP. -';
        } else {
            if (pvBAColPengawas2_P2) pvBAColPengawas2_P2.style.display = 'none';
            if (pvBAColPengawas1_P2) pvBAColPengawas1_P2.style.marginLeft = 'auto';
        }

        updatePreviewSignature();
    }

    function updatePreviewSignature() {
        const isDigital = document.querySelector('input[name="signature_mode"]:checked')?.value === 'digital';
        const imgDHP1 = document.getElementById('pvDHSignImg1');
        const imgDHP2 = document.getElementById('pvDHSignImg2');
        const imgBAP1_1 = document.getElementById('pvBASignImg1');
        const imgBAP2_1 = document.getElementById('pvBASignImg2');
        const imgBAP1_2 = document.getElementById('pvBASignImg1_Page2');
        const imgBAP2_2 = document.getElementById('pvBASignImg2_Page2');
        const rawNamaP2 = document.getElementById('nama_pengawas_2')?.value.trim();

        const ttd1 = hiddenTtd1?.value || '';
        const ttd2 = hiddenTtd2?.value || '';

        if (isDigital) {
            if (ttd1) {
                if (imgDHP1) { imgDHP1.src = ttd1; imgDHP1.style.display = 'block'; }
                if (imgBAP1_1) { imgBAP1_1.src = ttd1; imgBAP1_1.style.display = 'block'; }
                if (imgBAP1_2) { imgBAP1_2.src = ttd1; imgBAP1_2.style.display = 'block'; }
            } else {
                if (imgDHP1) imgDHP1.style.display = 'none';
                if (imgBAP1_1) imgBAP1_1.style.display = 'none';
                if (imgBAP1_2) imgBAP1_2.style.display = 'none';
            }

            if (rawNamaP2 && ttd2) {
                if (imgDHP2) { imgDHP2.src = ttd2; imgDHP2.style.display = 'block'; }
                if (imgBAP2_1) { imgBAP2_1.src = ttd2; imgBAP2_1.style.display = 'block'; }
                if (imgBAP2_2) { imgBAP2_2.src = ttd2; imgBAP2_2.style.display = 'block'; }
            } else {
                if (imgDHP2) imgDHP2.style.display = 'none';
                if (imgBAP2_1) imgBAP2_1.style.display = 'none';
                if (imgBAP2_2) imgBAP2_2.style.display = 'none';
            }
        } else {
            // Mode Manual
            if (imgDHP1) imgDHP1.style.display = 'none';
            if (imgDHP2) imgDHP2.style.display = 'none';
            if (imgBAP1_1) imgBAP1_1.style.display = 'none';
            if (imgBAP2_1) imgBAP2_1.style.display = 'none';
            if (imgBAP1_2) imgBAP1_2.style.display = 'none';
            if (imgBAP2_2) imgBAP2_2.style.display = 'none';
        }
    }

    // =========================================================
    // 7. Helpers Tanggal & Terbilang Bahasa Indonesia
    // =========================================================
    function parseDateIndo(dateStr) {
        if (!dateStr) {
            return { hari: 'Minggu', tanggal: 29, bulan: 'November', tahun: 2026 };
        }
        const parts = dateStr.split('-');
        if (parts.length !== 3) {
            return { hari: '-', tanggal: '-', bulan: '-', tahun: '-' };
        }

        const d = new Date(dateStr);
        const hariArr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        const bulanArr = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return {
            hari: hariArr[d.getDay()] || '',
            tanggal: parseInt(parts[2], 10),
            bulan: bulanArr[parseInt(parts[1], 10)] || '',
            tahun: parseInt(parts[0], 10)
        };
    }

    function formatTanggalIndo(dateStr) {
        if (!dateStr) return '-';
        const parts = parseDateIndo(dateStr);
        if (parts.hari === '-') return dateStr;
        return `${parts.hari}, ${parts.tanggal} ${parts.bulan} ${parts.tahun}`;
    }

    function terbilang(n) {
        n = parseInt(n, 10);
        if (isNaN(n)) return '';
        const huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        if (n < 12) return huruf[n];
        if (n < 20) return terbilang(n - 10) + ' belas';
        if (n < 100) return terbilang(Math.floor(n / 10)) + ' puluh' + (n % 10 !== 0 ? ' ' + terbilang(n % 10) : '');
        if (n < 200) return 'seratus' + (n % 100 !== 0 ? ' ' + terbilang(n % 100) : '');
        if (n < 1000) return terbilang(Math.floor(n / 100)) + ' ratus' + (n % 100 !== 0 ? ' ' + terbilang(n % 100) : '');
        if (n < 2000) return 'seribu' + (n % 1000 !== 0 ? ' ' + terbilang(n % 1000) : '');
        if (n < 1000000) return terbilang(Math.floor(n / 1000)) + ' ribu' + (n % 1000 !== 0 ? ' ' + terbilang(n % 1000) : '');
        return String(n);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // =========================================================
    // 8. Penanganan Simpan DHBA & Tampilan Modal Popup Unduh
    // =========================================================
    const formDHBA = document.getElementById('formDHBA');
    const btnSimpanDHBA = document.getElementById('btnSimpanDHBA');

    if (formDHBA) {
        formDHBA.addEventListener('submit', function(e) {
            e.preventDefault();

            // Validasi Input Wajib
            const classSelect = document.getElementById('class_id');
            if (!classSelect || !classSelect.value) {
                alert('Silakan pilih Kelas Ujian terlebih dahulu!');
                classSelect?.focus();
                return;
            }

            const mapelInput = document.getElementById('mata_pelajaran');
            if (!mapelInput || !mapelInput.value.trim()) {
                alert('Silakan isi Mata Pelajaran!');
                mapelInput?.focus();
                return;
            }

            const p1Input = document.getElementById('nama_pengawas_1');
            if (!p1Input || !p1Input.value.trim()) {
                alert('Silakan isi Nama Pengawas I!');
                p1Input?.focus();
                return;
            }

            // Simpan Tanda Tangan Digital ke Hidden Input jika mode digital
            const isDigital = document.querySelector('input[name="signature_mode"]:checked')?.value === 'digital';
            if (isDigital) {
                if (pad1 && !pad1.isEmpty()) {
                    if (hiddenTtd1) hiddenTtd1.value = pad1.toDataURL();
                }
                if (pad2 && !pad2.isEmpty()) {
                    if (hiddenTtd2) hiddenTtd2.value = pad2.toDataURL();
                }
            }

            // Tampilkan status loading pada tombol Simpan
            const originalBtnHtml = btnSimpanDHBA ? btnSimpanDHBA.innerHTML : 'Simpan DHBA';
            if (btnSimpanDHBA) {
                btnSimpanDHBA.disabled = true;
                btnSimpanDHBA.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Menyimpan Dokumen DHBA...';
            }

            const formData = new FormData(formDHBA);
            formData.append('action', 'save_ajax');

            fetch('/generate-dhba.php', {
                method: 'POST',
                body: formData
            })
            .then(res => {
                if (!res.ok) {
                    throw new Error('Terjadi kesalahan pada server (Status ' + res.status + ')');
                }
                return res.json();
            })
            .then(data => {
                if (btnSimpanDHBA) {
                    btnSimpanDHBA.disabled = false;
                    btnSimpanDHBA.innerHTML = originalBtnHtml;
                }

                if (data.status === 'success') {
                    if (typeof showModalDownloadDHBA === 'function') {
                        showModalDownloadDHBA(data);
                    } else {
                        alert('Dokumen DHBA berhasil disimpan!');
                    }
                } else {
                    alert(data.message || 'Gagal menyimpan dokumen DHBA.');
                }
            })
            .catch(err => {
                if (btnSimpanDHBA) {
                    btnSimpanDHBA.disabled = false;
                    btnSimpanDHBA.innerHTML = originalBtnHtml;
                }
                console.error(err);
                alert('Gagal menyimpan dokumen: ' + err.message);
            });
        });
    }

    // Eksekusi awal saat DOM siap
    updateLivePreview();
});
