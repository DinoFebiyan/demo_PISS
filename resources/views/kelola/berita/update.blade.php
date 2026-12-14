@extends('layouts.form')

@section('title', 'Edit Berita — JEB')

@section('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap"
        rel="stylesheet">
    <style>
        .page-container {
            max-width: 1000px;
            margin: 2rem auto;
            background: #EAEAEA;
            border-radius: 14px;
            border: 1px solid #dcdcdc;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .form-header {
            background: #5B1A1A;
            padding: 1.2rem 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 4px solid #E4C15A;
        }

        .form-header h1 {
            color: white;
            font-size: 1.8rem;
            margin: 0;
            font-family: 'Playfair Display', serif;
        }

        .form-header p {
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
            font-family: 'Poppins', sans-serif;
            font-size: 0.85rem;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn-batal,
        .btn-simpan {
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            border: none;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
        }

        .btn-batal {
            background: white;
            color: #FF4D4D;
            border: 1px solid #FF4D4D;
        }

        .btn-simpan {
            background: white;
            color: #007BFF;
            border: 1px solid #007BFF;
        }

        .form-body {
            padding: 2.5rem;
            font-family: 'Poppins', sans-serif;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            font-weight: 500;
            color: #8A4B4B;
            display: block;
            margin-bottom: 8px;
            font-size: 1.05rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 20px;
            border: 1px solid #A87C7C;
            border-radius: 30px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            background: #fff;
            box-sizing: border-box;
            outline: none;
        }

        .form-group textarea {
            border-radius: 15px;
            resize: vertical;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #b0b0b0;
        }

        /* ==========================================
           ✅ CUSTOM FILE WRAPPER
           ========================================== */
        .custom-file-wrapper {
            display: flex;
            border: 1px solid #A87C7C;
            border-radius: 30px;
            overflow: hidden;
            background: #fff;
            align-items: stretch;
            min-height: 48px;
        }

        /* ==========================================
           ✅ TOMBOL PILIH FILE — specificity tinggi
           ========================================== */
        .form-group .btn-pilih-file {
            background: #531919 !important;
            color: white !important;
            padding: 0 25px !important;
            cursor: pointer;
            border-right: 1px solid #A87C7C;
            margin: 0 !important;
            font-weight: 500;
            font-size: 0.9rem;
            white-space: nowrap;
            flex-shrink: 0;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            align-self: stretch !important;
            line-height: 1 !important;
            text-align: center;
            box-sizing: border-box;
            min-height: 46px;
            border-radius: 0;
        }

        .file-name-display {
            padding: 12px 15px;
            display: flex;
            align-items: center;
            color: #b0b0b0;
            flex-grow: 1;
            font-size: 0.9rem;
            min-width: 0;
            line-height: 1.3;
            word-break: break-word;
        }

        .form-helper {
            font-size: 0.8rem;
            color: #888;
            margin-top: 6px;
            margin-left: 10px;
        }

        select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%238A4B4B' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: calc(100% - 20px) center;
        }

        .select-status {
            width: 100%;
            padding: 12px 20px;
            border-radius: 30px;
            border: 1px solid #A87C7C;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            background: #fff;
            color: #333;
        }

        /* Style khusus untuk tombol hapus foto lama */
        .btn-hapus-foto-lama {
            position: absolute;
            top: -6px;
            right: -6px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            transition: 0.2s;
        }

        .btn-hapus-foto-lama:hover {
            background: #dc2626;
            transform: scale(1.1);
        }

        /* Memastikan dialog TinyMCE selalu di atas elemen lain */
        .tox-tinymce-aux {
            z-index: 99999 !important;
        }

        .tox .tox-dialog-wrap {
            z-index: 99999 !important;
        }

        /* ==========================================
           ✅ FIX: TINYMCE RESPONSIVE + SCROLL
           ========================================== */
        .tox-tinymce {
            max-width: 100% !important;
            border-radius: 15px !important;
            box-sizing: border-box !important;
            overflow: visible !important;
        }

        .tox .tox-edit-area,
        .tox .tox-edit-area__iframe {
            overflow: visible !important;
        }

        .tox .tox-edit-area__iframe {
            min-height: 300px !important;
        }

        .tox .tox-toolbar-overlord,
        .tox .tox-toolbar__overflow,
        .tox .tox-toolbar__primary {
            max-width: 100% !important;
        }

        /* ==========================================
           ✅ FIX: RESPONSIVE HEADER FORM DI MOBILE
           ========================================== */
        @media (max-width: 640px) {
            .form-header {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
                padding: 1.2rem 1.5rem !important;
            }
            
            .form-header h1 {
                font-size: 1.4rem !important;
            }
            
            .form-header p {
                font-size: 0.78rem !important;
            }
            
            .header-actions {
                width: 100% !important;
                display: flex !important;
                gap: 10px !important;
            }
            
            .btn-batal,
            .btn-simpan {
                flex: 1 !important;
                justify-content: center !important;
                padding: 10px 14px !important;
                font-size: 0.85rem !important;
            }

            .form-body {
                padding: 1.5rem !important;
            }

            /* ✅ Kecilkan tombol pilih file di mobile */
            .form-group .btn-pilih-file {
                padding: 0 16px !important;
                font-size: 0.8rem !important;
            }
            .file-name-display {
                font-size: 0.8rem !important;
                padding: 10px 12px !important;
                line-height: 1.3 !important;
            }

            .tox-tinymce {
                width: 100% !important;
                margin: 0 auto !important;
            }
            .tox .tox-toolbar-overlord {
                overflow-x: auto !important;
            }
            .tox .tox-toolbar__primary {
                flex-wrap: nowrap !important;
            }
            .tox .tox-edit-area__iframe {
                width: 100% !important;
            }
        }
    </style>
@endsection

@section('content')
    <div class="page-container">
        <div class="form-header">
            <div>
                <h1>Edit Berita</h1>
                <p>Kelola Berita</p>
            </div>
            <div class="header-actions">
                @if(auth()->user()->peran === 'superadmin')
                    <a href="#" onclick="showPopupBatal(); return false;" class="btn-batal">
                        <i class="fas fa-times"></i> Batal
                    </a>
                @elseif(auth()->user()->peran === 'admin')
                    <a href="#" onclick="showPopupBatal(); return false;" class="btn-batal">
                        <i class="fas fa-times"></i> Batal
                    </a>
                @endif
                <button type="button" onclick="handleSimpanEditBerita('formEditBerita')" class="btn-simpan">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </div>

        <div class="form-body">
            <form id="formEditBerita"
                action="{{ auth()->user()->peran === 'superadmin' ? route('superadmin.update-berita', $berita->id) : route('admin.update-berita', $berita->id) }}"
                method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @if(session('success'))
                    <div
                        style="background:#dcfce7; color:#16a34a; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:0.85rem; border-left:4px solid #16a34a;">
                        <i class="fas fa-check-circle"></i> {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div
                        style="background:#fee2e2; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:0.85rem; border-left:4px solid #dc2626;">
                        <i class="fas fa-exclamation-circle"></i> Harap perbaiki kesalahan pada form.
                        <ul style="margin: 5px 0 0 0; padding-left: 20px; color: #dc2626;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Menampilkan Gambar Header Berita Saat Ini dari Database --}}
                @if($berita->galeri && $berita->galeri->isNotEmpty())
                    <div class="form-group">
                        <label>Gambar Header Berita Saat Ini (Klik tombol merah untuk menghapus)</label>
                        <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 10px;">
                            @foreach($berita->galeri as $foto)
                                <div id="foto-lama-box-{{ $foto->id }}" style="position: relative; display: inline-block;">
                                    <img src="{{ asset('storage/' . $foto->path) }}"
                                        style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #c0c0c0;">
                                    <button type="button" class="btn-hapus-foto-lama" onclick="tandaiHapusFoto({{ $foto->id }})"
                                        title="Hapus gambar ini">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div id="wadahInputHapusFoto"></div>

                {{-- Tambah Foto Baru --}}
                <div class="form-group">
                    <label>Unggah Gambar Tambahan Baru (Bisa pilih lebih dari satu)</label>
                    <div class="custom-file-wrapper {{ $errors->has('foto') ? 'is-invalid' : '' }}">
                        <label for="foto" class="btn-pilih-file">Pilih File</label>
                        <span class="file-name-display" id="fileNameDisplay">Kosongkan jika tidak ingin menambah gambar...</span>
                        <input type="file" id="foto" name="foto[]" accept="image/jpeg,image/png,image/jpg,image/webp,image/heic,image/heif,.heic,.heif"
                            style="display:none" onchange="updateFileNameAndPreview(this)" multiple>
                    </div>
                    <div class="form-helper">Format: JPG, PNG, WEBP, HEIC (foto iPhone/Mac otomatis dikonversi &amp; dikompres). Maks 2MB per file.</div>
                    <div id="imagePreviewContainer" style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;"></div>
                    <div id="uploadStatusBox" style="display:none; margin-top:12px; padding:12px 14px; border:1px solid #EAD7D7; border-radius:10px; background:#FFF9F9;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:8px;">
                            <span id="uploadStatusText" style="font-size:0.82rem; color:#5b3b3b; font-weight:600;">Memproses...</span>
                            <button type="button" id="uploadCancelBtn" style="display:none; background:#E53935; color:#fff; border:none; border-radius:6px; padding:5px 12px; font-size:0.78rem; font-weight:700; cursor:pointer;">Batalkan</button>
                        </div>
                        <div style="height:8px; background:#F3E1E1; border-radius:999px; overflow:hidden;">
                            <div id="uploadProgressBar" style="height:100%; width:0%; background:linear-gradient(90deg,#C0392B,#E67E22); transition:width .2s ease;"></div>
                        </div>
                    </div>
                </div>

                {{-- Judul Berita --}}
                <div class="form-group">
                    <label>Judul Berita</label>
                    <input type="text" name="judul" id="edit_judul_berita" value="{{ old('judul', $berita->judul) }}"
                        placeholder="Masukkan judul berita..." required>
                </div>

                {{-- Isi Berita --}}
                <div class="form-group">
                    <label>Isi Berita</label>
                    <textarea id="isi_berita_editor" name="isi" rows="6" placeholder="Masukkan isi berita..." required>{{ old('isi', $berita->isi_berita) }}</textarea>
                </div>

                {{-- Jenis Berita --}}
                <div class="form-group">
                    <label>Jenis Berita</label>
                    <select name="jenis_berita" id="edit_jenis_berita" class="select-status" required>
                        <option value="Pengumuman" {{ old('jenis_berita', $berita->jenis_berita) == 'Pengumuman' ? 'selected' : '' }}>Pengumuman</option>
                        <option value="Prestasi" {{ old('jenis_berita', $berita->jenis_berita) == 'Prestasi' ? 'selected' : '' }}>Prestasi</option>
                        <option value="Kolaborasi" {{ old('jenis_berita', $berita->jenis_berita) == 'Kolaborasi' ? 'selected' : '' }}>Kolaborasi</option>
                        <option value="Event" {{ old('jenis_berita', $berita->jenis_berita) == 'Event' ? 'selected' : '' }}>Event</option>
                        <option value="Lainnya" {{ old('jenis_berita', $berita->jenis_berita) == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>

                {{-- Status Tayang --}}
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status_berita" required class="select-status">
                        <option value="tayang" {{ old('status', $berita->status) == 'tayang' ? 'selected' : '' }}>Tayang</option>
                        <option value="tidak ditayangkan" {{ old('status', $berita->status) == 'tidak ditayangkan' ? 'selected' : '' }}>Tidak Ditayangkan</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    {{-- Popup --}}
    @include('popup.validasi')
    @include('popup.batal')
    @include('popup.simpan')

    @verbatim
    <script>
(function () {
    var heic2anyPromise = null;
    var DEFAULT_THRESHOLD = 2 * 1024 * 1024;

    function loadHeic2Any() {
        if (window.heic2any) {
            return Promise.resolve(window.heic2any);
        }
        if (!heic2anyPromise) {
            heic2anyPromise = new Promise(function (resolve, reject) {
                var script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js';
                script.onload = function () { resolve(window.heic2any); };
                script.onerror = function () { reject(new Error('Gagal memuat konverter HEIC')); };
                document.head.appendChild(script);
            });
        }
        return heic2anyPromise;
    }

    function isHeic(file) {
        var type = (file.type || '').toLowerCase();
        var name = (file.name || '').toLowerCase();
        return type === 'image/heic' || type === 'image/heif'
            || name.slice(-5) === '.heic' || name.slice(-5) === '.heif';
    }

    function makeAbortError() {
        var err = new Error('Dibatalkan');
        err.name = 'AbortError';
        return err;
    }

    function throwIfAborted(signal) {
        if (signal && signal.aborted) {
            throw makeAbortError();
        }
    }

    function loadImage(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Gagal membaca gambar')); };
            img.src = url;
        });
    }

    function canvasToBlob(canvas, quality) {
        return new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', quality); });
    }

    function baseName(name) {
        return (name || 'foto').replace(/\.[^.]+$/, '');
    }

    function report(handler, data) {
        if (typeof handler === 'function') {
            try { handler(data); } catch (e) { /* abaikan */ }
        }
    }

    async function convertHeic(file, signal, onProgress, ctx) {
        throwIfAborted(signal);
        report(onProgress, Object.assign({}, ctx, { filePercent: 0.1, message: 'Mengonversi HEIC ke JPEG...' }));
        var heic2any = await loadHeic2Any();
        throwIfAborted(signal);
        var result = await heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 });
        throwIfAborted(signal);
        var blob = Array.isArray(result) ? result[0] : result;
        report(onProgress, Object.assign({}, ctx, { filePercent: 0.5, message: 'Konversi HEIC selesai' }));
        return new File([blob], baseName(file.name) + '.jpg', { type: 'image/jpeg' });
    }

    async function compressFile(file, options, signal, onProgress, ctx) {
        var maxDimension = options.maxDimension || 1600;
        var maxBytes = options.maxBytes || (2 * 1024 * 1024);

        throwIfAborted(signal);
        report(onProgress, Object.assign({}, ctx, { filePercent: 0.05, message: 'Membaca foto...' }));
        var img = await loadImage(file);
        throwIfAborted(signal);

        var width = img.naturalWidth || img.width;
        var height = img.naturalHeight || img.height;
        var scale = Math.min(1, maxDimension / Math.max(width, height));
        width = Math.max(1, Math.round(width * scale));
        height = Math.max(1, Math.round(height * scale));

        report(onProgress, Object.assign({}, ctx, { filePercent: 0.25, message: 'Menyiapkan kanvas...' }));
        var canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        var c2d = canvas.getContext('2d');
        c2d.fillStyle = '#ffffff';
        c2d.fillRect(0, 0, width, height);
        c2d.drawImage(img, 0, 0, width, height);
        throwIfAborted(signal);

        var quality = 0.85;
        var blob = await canvasToBlob(canvas, quality);
        report(onProgress, Object.assign({}, ctx, { filePercent: 0.5, message: 'Mengompres foto...' }));

        var attempt = 0;
        while (blob && blob.size > maxBytes && quality > 0.5) {
            throwIfAborted(signal);
            quality = Math.round((quality - 0.1) * 10) / 10;
            blob = await canvasToBlob(canvas, quality);
            attempt++;
            report(onProgress, Object.assign({}, ctx, { filePercent: Math.min(0.85, 0.5 + attempt * 0.08), message: 'Mengompres foto...' }));
        }

        var cw = width;
        var ch = height;
        while (blob && blob.size > maxBytes && Math.max(cw, ch) > 800) {
            throwIfAborted(signal);
            cw = Math.max(1, Math.round(cw * 0.85));
            ch = Math.max(1, Math.round(ch * 0.85));
            var rc = document.createElement('canvas');
            rc.width = cw;
            rc.height = ch;
            var rctx = rc.getContext('2d');
            rctx.fillStyle = '#ffffff';
            rctx.fillRect(0, 0, cw, ch);
            rctx.drawImage(img, 0, 0, cw, ch);
            blob = await canvasToBlob(rc, Math.max(0.5, quality));
            report(onProgress, Object.assign({}, ctx, { filePercent: 0.9, message: 'Memperkecil dimensi...' }));
        }

        if (!blob) { return file; }
        report(onProgress, Object.assign({}, ctx, { filePercent: 1, message: 'Selesai' }));
        return new File([blob], baseName(file.name) + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
    }

    window.normalizeImageFiles = async function (files, options) {
        options = options || {};
        var signal = options.signal;
        var onProgress = options.onProgress;
        var maxBytes = options.maxBytes || (2 * 1024 * 1024);
        var compressThreshold = options.compressThreshold || DEFAULT_THRESHOLD;

        var list = Array.prototype.slice.call(files || []);
        var tasks = list.map(function (file) {
            var heic = isHeic(file);
            var needsCompress = file.size > compressThreshold;
            return { file: file, heic: heic, process: heic || needsCompress };
        });

        var toProcess = tasks.filter(function (task) { return task.process; });
        var totalToProcess = toProcess.length;
        var results = list.slice();
        var done = 0;
        var compressed = 0;
        var converted = 0;

        if (totalToProcess === 0) {
            return { files: results, total: list.length, processed: 0, compressed: 0, converted: 0 };
        }

        var processIndex = 0;

        async function runTask(task) {
            var indexInProcess = processIndex;
            processIndex++;
            var fileIndex = list.indexOf(task.file);
            var ctx = {
                fileIndex: fileIndex,
                fileCount: list.length,
                fileName: task.file.name,
                processIndex: indexInProcess + 1,
                processCount: totalToProcess
            };

            function basePercent(filePercent) {
                var clamped = Math.max(0, Math.min(1, filePercent));
                return ((indexInProcess + clamped) / totalToProcess) * 100;
            }

            function localProgress(data) {
                var payload = Object.assign({}, data);
                payload.overallPercent = basePercent(payload.filePercent || 0);
                payload.processed = done;
                payload.processCount = totalToProcess;
                report(onProgress, payload);
            }

            var working = task.file;
            if (task.heic) {
                working = await convertHeic(task.file, signal, localProgress, Object.assign({}, ctx, { overallPercent: basePercent(0) }));
                converted++;
            }
            throwIfAborted(signal);

            var result = working;
            if (working.size > maxBytes) {
                result = await compressFile(working, options, signal, localProgress, Object.assign({}, ctx, { overallPercent: basePercent(0.5) }));
                compressed++;
            }

            results[fileIndex] = result;
            done++;
            report(onProgress, Object.assign({}, ctx, {
                overallPercent: basePercent(1),
                filePercent: 1,
                processed: done,
                processCount: totalToProcess,
                processedFile: result,
                message: 'Selesai'
            }));
        }

        for (var i = 0; i < tasks.length; i++) {
            if (tasks[i].process) {
                await runTask(tasks[i]);
            }
        }

        return { files: results, total: list.length, processed: totalToProcess, compressed: compressed, converted: converted };
    };
})();
    </script>
    @endverbatim
    <script>
        // FUNGSI BARU: Memasukkan ID foto ke input hidden dan menyembunyikannya dari UI
        function tandaiHapusFoto(idFoto) {
            if (confirm('Apakah Anda yakin ingin menghapus gambar ini dari berita?')) {
                const wadah = document.getElementById('wadahInputHapusFoto');

                // Buat elemen input hidden baru
                const inputHidden = document.createElement('input');
                inputHidden.type = 'hidden';
                inputHidden.name = 'hapus_foto[]';
                inputHidden.value = idFoto;
                wadah.appendChild(inputHidden);

                // Hilangkan box foto dari tampilan layar
                const boxFoto = document.getElementById('foto-lama-box-' + idFoto);
                if (boxFoto) {
                    boxFoto.remove();
                }
            }
        }

        // Penanganan Akumulasi Gambar Baru
        let kumpulanFileBerita = [];
        let uploadAbortController = null;

        function tampilkanStatusUpload(pesan, persen, bisaBatal) {
            const box = document.getElementById('uploadStatusBox');
            const text = document.getElementById('uploadStatusText');
            const bar = document.getElementById('uploadProgressBar');
            const btn = document.getElementById('uploadCancelBtn');
            if (!box) {
                return;
            }
            box.style.display = 'block';
            if (text && pesan !== undefined) {
                text.textContent = pesan;
            }
            if (bar && persen !== undefined) {
                bar.style.width = Math.max(0, Math.min(100, persen)) + '%';
            }
            if (btn) {
                btn.style.display = bisaBatal ? 'inline-block' : 'none';
            }
        }

        function renderPreviewBerita(container) {
            container.innerHTML = '';
            kumpulanFileBerita.forEach((file) => {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const wrapper = document.createElement('div');
                    wrapper.style.position = 'relative';
                    wrapper.style.display = 'inline-block';

                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.width = '100px';
                    img.style.height = '100px';
                    img.style.objectFit = 'cover';
                    img.style.borderRadius = '6px';
                    img.style.border = '1px dashed #A87C7C';

                    wrapper.appendChild(img);
                    container.appendChild(wrapper);
                };
                reader.readAsDataURL(file);
            });
        }

        (function pasangTombolBatal() {
            const btn = document.getElementById('uploadCancelBtn');
            if (btn) {
                btn.addEventListener('click', function () {
                    if (uploadAbortController) {
                        uploadAbortController.abort();
                    }
                });
            }
        })();

        async function updateFileNameAndPreview(input) {
            const display = document.getElementById('fileNameDisplay');
            const container = document.getElementById('imagePreviewContainer');

            if (!input.files || input.files.length === 0) {
                return;
            }

            const previousFiles = kumpulanFileBerita.slice();
            const files = Array.from(input.files);

            display.textContent = 'Memeriksa ukuran foto...';
            display.style.color = '#A87C7C';
            input.disabled = true;
            window._uploadProcessing = true;
            uploadAbortController = new AbortController();

            try {
                const hasil = await window.normalizeImageFiles(files, {
                    maxDimension: 1600,
                    maxBytes: 2 * 1024 * 1024,
                    compressThreshold: 2 * 1024 * 1024,
                    signal: uploadAbortController.signal,
                    onProgress: function (p) {
                        const total = p.processCount || 0;
                        const nomor = p.processIndex || 0;
                        let pesan = 'Memproses ' + nomor + '/' + total + ': ' + (p.fileName || 'foto');
                        if (p.message) {
                            pesan += ' — ' + p.message;
                        }
                        tampilkanStatusUpload(pesan, p.overallPercent || 0, true);
                    }
                });

                hasil.files.forEach((file) => kumpulanFileBerita.push(file));

                const dataTransfer = new DataTransfer();
                kumpulanFileBerita.forEach((file) => dataTransfer.items.add(file));
                input.files = dataTransfer.files;

                renderPreviewBerita(container);
                display.textContent = kumpulanFileBerita.length + ' file baru dipilih (terakumulasi)';
                display.style.color = '#333';

                if (hasil.processed > 0) {
                    const bagian = [];
                    if (hasil.converted > 0) {
                        bagian.push(hasil.converted + ' foto HEIC dikonversi');
                    }
                    if (hasil.compressed > 0) {
                        bagian.push(hasil.compressed + ' foto dikompres');
                    }
                    const ringkas = bagian.length ? bagian.join(', ') + '. ' : '';
                    tampilkanStatusUpload('Selesai. ' + ringkas + 'Total ' + kumpulanFileBerita.length + ' foto baru siap diunggah.', 100, false);
                } else {
                    tampilkanStatusUpload('Semua foto sudah ≤ 2MB, tidak perlu dikompres. Total ' + kumpulanFileBerita.length + ' foto baru siap diunggah.', 100, false);
                }
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    const dataTransfer = new DataTransfer();
                    previousFiles.forEach((file) => dataTransfer.items.add(file));
                    input.files = dataTransfer.files;
                    kumpulanFileBerita = previousFiles.slice();

                    renderPreviewBerita(container);
                    const info = kumpulanFileBerita.length
                        ? kumpulanFileBerita.length + ' foto sebelumnya tetap dipilih.'
                        : 'Belum ada foto baru yang dipilih.';
                    tampilkanStatusUpload('Kompresi dibatalkan. ' + info, 0, false);
                    display.textContent = kumpulanFileBerita.length + ' file baru dipilih';
                    display.style.color = '#333';
                } else {
                    console.error(err);
                    tampilkanStatusUpload('Gagal memproses foto: ' + (err && err.message ? err.message : 'kesalahan tidak diketahui'), 0, false);
                    display.textContent = 'Gagal memproses foto';
                    display.style.color = '#E53935';
                }
            } finally {
                input.disabled = false;
                window._uploadProcessing = false;
                uploadAbortController = null;
            }
        }
    </script>

    {{-- Memuat Library Resmi TinyMCE dari CDN Cloud --}}
    <script src="https://cdn.tiny.cloud/1/{{ config('services.tinymce.key') }}/tinymce/8/tinymce.min.js"
        referrerpolicy="origin"></script>

    <script>
        // ✅ Deteksi mobile untuk atur tinggi editor
        const isMobile = window.matchMedia('(max-width: 640px)').matches;

        tinymce.init({
            selector: '#isi_berita_editor',
            ui_container: 'body',
            height: isMobile ? 500 : 600,
            min_height: 350,
            resize: true,
            menubar: isMobile ? false : 'file edit view insert format table tools',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'media', 'table', 'charmap', 'preview',
                'searchreplace', 'visualblocks', 'fullscreen', 'insertdatetime', 'wordcount'
            ],
            toolbar: isMobile
                ? 'undo redo | bold italic underline | bullist numlist | link image | removeformat'
                : [
                    'undo redo | blocks fontfamily fontsize',
                    '| bold italic underline strikethrough',
                    '| forecolor backcolor',
                    '| alignleft aligncenter alignright alignjustify',
                    '| bullist numlist',
                    '| outdent indent',
                    '| link image media',
                    '| table',
                    '| charmap',
                    '| removeformat',
                    '| fullscreen preview'
                ].join(' '),

            setup: function (editor) {
                editor.on('change keyup NodeChange', function () {
                    editor.save();
                });
            },

            automatic_uploads: true,
            image_title: true,

            images_upload_handler: (blobInfo) => new Promise((resolve, reject) => {
                let xhr = new XMLHttpRequest();
                let targetUrl = '{{ auth()->user()->peran === "superadmin" ? route("superadmin.berita.upload-gambar") : route("admin.berita.upload-gambar") }}';
                xhr.open('POST', targetUrl);

                let metaToken = document.querySelector('meta[name="csrf-token"]');
                if (metaToken) {
                    xhr.setRequestHeader('X-CSRF-TOKEN', metaToken.content);
                } else {
                    return reject('Meta tag CSRF token tidak ditemukan!');
                }

                xhr.onload = function () {
                    if (xhr.status < 200 || xhr.status >= 300) {
                        return reject('HTTP Error: ' + xhr.status);
                    }
                    try {
                        let json = JSON.parse(xhr.responseText);
                        if (!json || typeof json.location !== 'string') {
                            return reject('Response JSON tidak valid');
                        }
                        resolve(json.location);
                    } catch (e) {
                        reject('Gagal menguraikan JSON dari server');
                    }
                };

                xhr.onerror = function () {
                    reject('Gagal mengunggah gambar karena kesalahan koneksi.');
                };

                let formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());
                xhr.send(formData);
            }),

            font_family_formats:
                'Arial=arial,helvetica,sans-serif;' +
                'Calibri=calibri,sans-serif;' +
                'Cambria=cambria,serif;' +
                'Times New Roman=times new roman,times;' +
                'Georgia=georgia,serif;' +
                'Poppins=Poppins,sans-serif',
            fontsize_formats:
                '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt 28pt 32pt 36pt 48pt 72pt',
            toolbar_mode: 'sliding',
            branding: false,
            content_style: "html, body { font-family: Poppins, sans-serif; font-size: 14px; line-height: 1.8; overflow-y: auto !important; }",
            relative_urls: false,
            remove_script_host: false,
            convert_urls: false,
            valid_elements: '*[*]',
            extended_valid_elements: 'img[class|src|border=0|alt|title|width|height|style|data-mce-src|data-mce-json]',
            image_advtab: true
        });
    </script>

{{-- =========================================================
     VALIDASI FORM SEBELUM SIMPAN (Edit Berita)
     ========================================================= --}}
<script>
function validateFormEditBerita() {
    const errors = [];

    const fotoInput = document.getElementById('foto');
    if (fotoInput.files.length > 0) {
        for (let i = 0; i < fotoInput.files.length; i++) {
            const file = fotoInput.files[i];
            const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
            if (!allowed.includes(file.type)) {
                errors.push('Format foto harus JPG, PNG, atau WEBP');
                break;
            }
            if (file.size > 2 * 1024 * 1024) {
                errors.push('Ukuran foto maksimal 2MB');
                break;
            }
        }
    }

    const judul = document.getElementById('edit_judul_berita');
    if (!judul.value.trim()) {
        errors.push('Judul berita belum diisi');
    } else if (judul.value.trim().length < 5) {
        errors.push('Judul berita minimal 5 karakter');
    }

    let isiContent = '';
    if (window.tinymce && tinymce.get('isi_berita_editor')) {
        isiContent = tinymce.get('isi_berita_editor').getContent({ format: 'text' }).trim();
    } else {
        isiContent = document.getElementById('isi_berita_editor').value.trim();
    }
    if (!isiContent) {
        errors.push('Isi berita belum diisi');
    }

    const jenis = document.getElementById('edit_jenis_berita');
    if (!jenis.value) {
        errors.push('Jenis berita belum dipilih');
    }

    const status = document.getElementById('edit_status_berita');
    if (!status.value) {
        errors.push('Status berita belum dipilih');
    }

    return errors;
}

function handleSimpanEditBerita(formId) {
    if (window._uploadProcessing) {
        showPopupValidasi(['Mohon tunggu, foto sedang diproses...']);
        return;
    }

    const errors = validateFormEditBerita();

    if (errors.length > 0) {
        showPopupValidasi(errors);
        return;
    }

    showPopupSimpan(formId);
}
</script>


<script>
    window._urlBatalEditBerita = '{{ auth()->user()->peran === "superadmin"
        ? route("superadmin.kelola-berita")
        : route("admin.kelola-berita") }}';

    window.batalkanForm = function () {
        if (typeof hidePopupBatal === 'function') {
            hidePopupBatal();
        }
        window.location.href = window._urlBatalEditBerita;   // ✅ FIX
    };
</script>


@if ($errors->any())
<div id="popup-server-inline" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9999;align-items:center;justify-content:center;padding:24px;font-family:'Plus Jakarta Sans',sans-serif;">
    <div style="background:#FFF5F5;border-radius:16px;padding:36px 28px;box-shadow:0 8px 32px rgba(0,0,0,0.18);width:100%;max-width:420px;text-align:center;">
        <div style="width:72px;height:72px;border-radius:50%;background:#FECACA;color:#E53935;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:28px;font-weight:700;">✕</div>
        <p style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#475569;margin-bottom:8px;">Server Error</p>
        <h2 style="font-size:18px;font-weight:800;color:#E53935;margin-bottom:10px;">Format Data Tidak Sesuai</h2>
        <p style="font-size:13.5px;color:#475569;line-height:1.65;margin-bottom:16px;">Periksa kembali data yang Anda masukkan:</p>
        <ul style="text-align:left;font-size:13px;color:#991b1b;margin-bottom:20px;padding-left:18px;">
            @foreach ($errors->all() as $error)
            <li style="margin-bottom:4px;">{{ $error }}</li>
            @endforeach
        </ul>
        <button onclick="document.getElementById('popup-server-inline').style.display='none';" style="display:inline-block;padding:12px 32px;border:none;border-radius:10px;background:#E53935;color:#fff;font-size:14.5px;font-weight:700;font-family:inherit;cursor:pointer;width:100%;">Coba Lagi</button>
    </div>
</div>
<script>
    window.addEventListener('load', function() {
        document.getElementById('popup-server-inline').style.display = 'flex';
    });
</script>
@endif
@endsection

@push('scripts')
<script>
    document.body.classList.add('page-form');
</script>
@endpush