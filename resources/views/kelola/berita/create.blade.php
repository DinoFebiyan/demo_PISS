@extends('layouts.form')

@section('title', 'Tambah Berita — JEB')

@section('styles')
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

        .select-status:invalid {
            color: #b0b0b0;
        }

        /* ==========================================
           ✅ AI GENERATE WRAPPER
           Desktop: button natural width, rata kanan
           Mobile: full width
           ========================================== */
        .ai-generate-wrapper {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 15px;
            width: 100%;
            align-items: flex-end;      /* ✅ Desktop: rata kanan */
        }

        .prompt-input {
            padding: 10px 20px;
            border: 1px solid #D4A017;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            width: 100%;
            outline: none;
            transition: all 0.3s ease;
            background: #fff;
            box-sizing: border-box;
            align-self: stretch;        /* ✅ Prompt full width kalau muncul */
        }

        .prompt-input:focus {
            border-color: #B08A2D;
            box-shadow: 0 0 0 2px rgba(212, 160, 23, 0.2);
        }

        .btn-generate-ai {
            background: #FEF9E7;
            border: 1px dashed #D4A017;
            color: #B08A2D;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            transition: all 0.25s ease;
            white-space: nowrap;
            width: auto;                /* ✅ Desktop: natural width */
            max-width: 100%;
            box-sizing: border-box;
        }

        .btn-generate-ai:hover {
            background: #E4C15A;
            color: #fff;
            border-style: solid;
        }

        .btn-generate-ai:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .btn-generate-ai .fa-spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to   { transform: rotate(360deg); }
        }

        /* ==========================================
           ✅ REKOMENDASI JUDUL (INPUT + DROPDOWN)
           ========================================== */
        .judul-input-row {
            display: flex;
            gap: 8px;
            align-items: stretch;
        }

        .form-group .judul-input-row input {
            flex: 1 1 auto;
            min-width: 0;
        }

        .btn-rekomendasi-judul {
            display: none;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 0 14px;
            border: 1px solid #D4A017;
            border-radius: 12px;
            background: #FEF9E7;
            color: #B08A2D;
            font-family: 'Poppins', sans-serif;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }

        .btn-rekomendasi-judul:hover {
            background: #E4C15A;
            color: #fff;
        }

        .judul-rekomendasi-dropdown {
            display: none;
            margin-top: 8px;
            border: 1px solid #A87C7C;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            max-height: 220px;
            overflow-y: auto;
        }

        .judul-rekomendasi-item {
            display: block;
            width: 100%;
            text-align: left;
            padding: 11px 18px;
            border: none;
            border-bottom: 1px solid #F0E4E4;
            background: #fff;
            color: #333;
            font-family: 'Poppins', sans-serif;
            font-size: 0.88rem;
            line-height: 1.4;
            cursor: pointer;
            transition: background 0.15s ease;
        }

        .judul-rekomendasi-item:last-child {
            border-bottom: none;
        }

        .judul-rekomendasi-item:hover {
            background: #FEF9E7;
            color: #8A4B4B;
        }

        @media (max-width: 640px) {
            .judul-input-row {
                flex-direction: column;
            }
            .btn-rekomendasi-judul {
                width: 100%;
                padding: 10px 14px;
            }
        }

        /* ==========================================
           ✅ FIX: TINYMCE RESPONSIVE
           ========================================== */
        .tox-tinymce {
            max-width: 100% !important;
            border-radius: 15px !important;
            box-sizing: border-box !important;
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

            /* ✅ Generate AI button full width di mobile */
            .ai-generate-wrapper {
                align-items: stretch !important;    /* ✅ Full width di mobile */
            }
            .btn-generate-ai {
                width: 100% !important;
                justify-content: center !important;
            }

            /* ✅ TinyMCE: full width di mobile */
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
                <h1>Tambah Berita</h1>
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

                <button type="button" onclick="handleSimpanBerita('formTambahBerita')" class="btn-simpan">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </div>

        <div class="form-body">
            <form id="formTambahBerita" action="{{ auth()->user()->peran == 'superadmin'
        ? route('superadmin.store-berita')
        : route('admin.store-berita') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="form-group">
                    <label>Foto Header (Bisa pilih lebih dari satu)</label>
                    <div class="custom-file-wrapper">
                        <label for="foto" class="btn-pilih-file">Pilih File</label>
                        <span class="file-name-display" id="fileNameDisplay">Masukkan header berita...</span>
                        <input type="file" id="foto" name="foto[]" accept="image/jpeg,image/png,image/jpg,image/webp,image/heic,image/heif,.heic,.heif"
                            style="display:none" onchange="updateFileNameAndPreview(this)" multiple>
                    </div>
                    <div class="form-helper">Format: JPG, PNG, WEBP, HEIC. Maks 2MB per file.</div>
                    <div id="imagePreviewContainer" style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;">
                    </div>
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
                    <div class="judul-input-row">
                        <input type="text" name="judul" id="judul_berita" value="{{ old('judul_berita') }}"
                            placeholder="Masukkan judul berita..." required>
                        <button type="button" id="btn-rekomendasi-judul" class="btn-rekomendasi-judul">
                            <i class="fas fa-wand-magic-sparkles"></i> Gunakan rekomendasi judul
                        </button>
                    </div>
                    <div id="judul-rekomendasi-dropdown" class="judul-rekomendasi-dropdown"></div>
                </div>

                <div class="form-group">
                    <label>Jenis Berita</label>
                    <select name="jenis_berita" id="jenis_berita" class="select-status" required>
                        <option value="" disabled selected hidden>Pilih jenis berita...</option>
                        <option value="Pengumuman" {{ old('jenis_berita') == 'Pengumuman' ? 'selected' : '' }}>Pengumuman
                        </option>
                        <option value="Prestasi" {{ old('jenis_berita') == 'Prestasi' ? 'selected' : '' }}>Prestasi</option>
                        <option value="Kolaborasi" {{ old('jenis_berita') == 'Kolaborasi' ? 'selected' : '' }}>Kolaborasi
                        </option>
                        <option value="Event" {{ old('jenis_berita') == 'Event' ? 'selected' : '' }}>Event</option>
                        <option value="Lainnya" {{ old('jenis_berita') == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>

                <div class="form-group">

                    <label>Isi Berita</label>
                    <div class="ai-generate-wrapper">

                        <input type="text" id="prompt-ai" class="prompt-input"
                            placeholder="Ketik instruksi/prompt untuk AI di sini..." style="display: none;">

                        <button type="button" id="btn-generate-ai" class="btn-generate-ai">
                            <img src="https://www.gstatic.com/lamda/images/gemini_sparkle_v002_d4735304ff6292a690345.svg"
                                alt="Gemini" style="width: 16px; height: 16px; object-fit: contain;">
                            <span id="btn-text">Generate dengan AI</span>
                        </button>
                    </div>

                    <textarea id="isi_berita_editor" name="isi" rows="6"
                        placeholder="Masukkan isi berita...">{{ old('isi_berita') }}</textarea>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required class="select-status">
                        <option value="" disabled selected hidden>Masukkan status berita...</option>
                        <option value="tayang" {{ old('status') == 'tayang' ? 'selected' : '' }}>Tayang</option>
                        <option value="tidak ditayangkan" {{ old('status') == 'tidak ditayangkan' ? 'selected' : '' }}>Tidak
                            Ditayangkan</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    {{-- Popup --}}
    @include('popup.validasi')
    @include('popup.batal')
    @include('popup.simpan')
@endsection

@push('scripts')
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
        document.body.classList.add('page-form');

        let kumpulanFileBerita = [];
        let uploadAbortController = null;
        let inputFotoBerita = null;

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

        function renderPreviewBerita(container, input) {
            const targetInput = input || inputFotoBerita;
            window.renderPreviewMultiUpload(
                targetInput,
                kumpulanFileBerita,
                container,
                document.getElementById('fileNameDisplay'),
                'Masukkan header berita...',
                function (files) {
                    tampilkanStatusUpload(files.length + ' foto siap diunggah', 100, false);
                }
            );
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

            inputFotoBerita = input;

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
                        tampilkanStatusUpload('Sedang mengompres foto...', p.overallPercent || 0, true);
                    }
                });

                hasil.files.forEach((file) => kumpulanFileBerita.push(file));

                const dataTransfer = new DataTransfer();
                kumpulanFileBerita.forEach((file) => dataTransfer.items.add(file));
                input.files = dataTransfer.files;

                renderPreviewBerita(container, input);
                display.textContent = kumpulanFileBerita.length + ' foto siap diunggah';
                display.style.color = '#333';

                tampilkanStatusUpload(kumpulanFileBerita.length + ' foto siap diunggah', 100, false);
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    const dataTransfer = new DataTransfer();
                    previousFiles.forEach((file) => dataTransfer.items.add(file));
                    input.files = dataTransfer.files;
                    kumpulanFileBerita = previousFiles.slice();

                    renderPreviewBerita(container, input);
                    const info = kumpulanFileBerita.length
                        ? kumpulanFileBerita.length + ' foto sebelumnya tetap dipilih.'
                        : 'Belum ada foto yang dipilih.';
                    tampilkanStatusUpload('Kompresi dibatalkan. ' + info, 0, false);
                    display.textContent = kumpulanFileBerita.length + ' file dipilih';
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

   <script src="https://cdn.tiny.cloud/1/{{ config('services.tinymce.key') }}/tinymce/8/tinymce.min.js"
        referrerpolicy="origin"></script>

    <script>
        // ✅ Deteksi mobile untuk atur tinggi editor
        const isMobile = window.matchMedia('(max-width: 640px)').matches;

        tinymce.init({
            selector: '#isi_berita_editor',
            ui_container: 'body',
            height: isMobile ? 420 : 500,   // ✅ Desktop 500px (dari 600, biar tidak terlalu panjang)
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
            content_style: "body { font-family: Poppins, sans-serif; font-size:14px; line-height:1.8; }",
            relative_urls: false,
            remove_script_host: false,
            convert_urls: false,
            valid_elements: '*[*]',
            extended_valid_elements: 'img[class|src|border=0|alt|title|width|height|style|data-mce-src|data-mce-json]',
            image_advtab: true
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btnGenerate = document.getElementById('btn-generate-ai');
            const promptInput = document.getElementById('prompt-ai');
            const promptContainer = document.getElementById('prompt-extra-container');
            const fileInput = document.getElementById('foto');
            const btnText = document.getElementById('btn-text');
            const judulInput = document.getElementById('judul_berita');
            const btnRekomendasi = document.getElementById('btn-rekomendasi-judul');
            const rekomendasiDropdown = document.getElementById('judul-rekomendasi-dropdown');

            if (!btnGenerate) return;

            const API_URL = '{{ route("generate.ai.berita") }}';

            let loadingInterval = null;
            const loadingFrames = ['Memproses.', 'Memproses..', 'Memproses...', 'Memproses....', 'Memproses...', 'Memproses..', 'Memproses.'];

            function mulaiAnimasiMemproses() {
                if (!btnText) return;
                let i = 0;
                btnText.innerText = loadingFrames[0];
                loadingInterval = setInterval(function () {
                    i = (i + 1) % loadingFrames.length;
                    btnText.innerText = loadingFrames[i];
                }, 400);
            }

            function hentikanAnimasiMemproses() {
                if (loadingInterval) {
                    clearInterval(loadingInterval);
                    loadingInterval = null;
                }
            }

            function tutupRekomendasiJudul() {
                if (rekomendasiDropdown) {
                    rekomendasiDropdown.style.display = 'none';
                }
            }

            function renderJudulRekomendasi(titles) {
                if (!btnRekomendasi || !rekomendasiDropdown) return;

                rekomendasiDropdown.innerHTML = '';

                if (!Array.isArray(titles) || titles.length === 0) {
                    btnRekomendasi.style.display = 'none';
                    rekomendasiDropdown.style.display = 'none';
                    return;
                }

                titles.forEach(function (title) {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'judul-rekomendasi-item';
                    item.textContent = title;
                    item.addEventListener('click', function () {
                        if (judulInput) {
                            judulInput.value = title;
                            judulInput.dispatchEvent(new Event('input', { bubbles: true }));
                        }
                        tutupRekomendasiJudul();
                    });
                    rekomendasiDropdown.appendChild(item);
                });

                btnRekomendasi.style.display = 'inline-flex';
                rekomendasiDropdown.style.display = 'none';

                btnRekomendasi.onclick = function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    rekomendasiDropdown.style.display =
                        (rekomendasiDropdown.style.display === 'block') ? 'none' : 'block';
                };
            }

            document.addEventListener('click', function (e) {
                if (!rekomendasiDropdown) return;
                if (e.target === btnRekomendasi || btnRekomendasi.contains(e.target)) return;
                if (!rekomendasiDropdown.contains(e.target)) {
                    tutupRekomendasiJudul();
                }
            });

            btnGenerate.addEventListener('click', async function () {
                if (window._uploadProcessing) {
                    alert('Mohon tunggu, foto sedang diproses.');
                    return;
                }

                const judul = document.getElementById('judul_berita').value.trim();
                const jenis = document.getElementById('jenis_berita').value || '';
                const promptText = promptInput ? promptInput.value.trim() : '';

                const formData = new FormData();
                formData.append('judul', judul);
                formData.append('jenis_berita', jenis);
                formData.append('prompt', promptText);

                if (fileInput && fileInput.files.length > 0) {
                    for (let i = 0; i < fileInput.files.length; i++) {
                        formData.append('foto[]', fileInput.files[i]);
                    }
                }

                btnGenerate.disabled = true;
                const originalText = btnText ? btnText.innerText : btnGenerate.innerHTML;
                if (btnText) {
                    mulaiAnimasiMemproses();
                } else {
                    btnGenerate.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                }

                try {
                    const response = await fetch(API_URL, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: formData
                    });

                    if (!response.ok) {
                        const errorText = await response.text();
                        let errorMessage = `Server Error (${response.status})`;
                        try {
                            const errorJson = JSON.parse(errorText);
                            errorMessage = errorJson.message || errorMessage;
                        } catch (e) {
                            console.error("HTML Error Response:", errorText);
                        }
                        throw new Error(errorMessage);
                    }

                    const data = await response.json();

                    if (!data.success || !data.content) {
                        throw new Error(data.message || 'Gagal generate dari server.');
                    }

                    renderJudulRekomendasi(data.titles);

                    if (window.tinymce && tinymce.get('isi_berita_editor')) {
                        tinymce.get('isi_berita_editor').setContent(data.content);
                        tinymce.get('isi_berita_editor').save();
                    } else {
                        document.getElementById('isi_berita_editor').value = data.content;
                    }

                    if (promptContainer) {
                        promptContainer.style.display = 'block';
                    }
                    if (promptInput) {
                        promptInput.style.display = 'block';
                    }

                    hentikanAnimasiMemproses();
                    if (btnText) {
                        btnText.innerText = 'Re-generate Berita';
                    } else {
                        btnGenerate.innerHTML = '<i class="fas fa-sync-alt"></i> Re-generate Berita';
                    }

                } catch (err) {
                    hentikanAnimasiMemproses();
                    console.error(err);
                    alert('Terjadi kesalahan: ' + err.message);
                    if (btnText) btnText.innerText = originalText;
                } finally {
                    btnGenerate.disabled = false;
                }
            });
        });
    </script>


    <script>
        function validateFormBerita() {
            const errors = [];

            const fotoInput = document.getElementById('foto');
            if (!fotoInput.files || fotoInput.files.length === 0) {
                errors.push('Foto header berita belum dipilih');
            }

            const judul = document.getElementById('judul_berita');
            if (!judul.value.trim()) {
                errors.push('Judul berita belum diisi');
            } else if (judul.value.trim().length < 5) {
                errors.push('Judul berita minimal 5 karakter');
            }

            const jenis = document.getElementById('jenis_berita');
            if (!jenis.value) {
                errors.push('Jenis berita belum dipilih');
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

            const status = document.querySelector('select[name="status"]');
            if (!status.value) {
                errors.push('Status berita belum dipilih');
            }

            return errors;
        }

        function handleSimpanBerita(formId) {
            if (window._uploadProcessing) {
                showPopupValidasi(['Mohon tunggu, foto sedang diproses...']);
                return;
            }

            const errors = validateFormBerita();

            if (errors.length > 0) {
                showPopupValidasi(errors);
                return;
            }

            showPopupSimpan(formId);
        }
    </script>


    <script>
        window._urlBatalBerita = '{{ auth()->user()->peran === "superadmin"
        ? route("superadmin.kelola-berita")
        : route("admin.kelola-berita") }}';

        window.batalkanForm = function () {
            if (typeof hidePopupBatal === 'function') {
                hidePopupBatal();
            }
            window.location.href = window._urlBatalBerita;
        };
    </script>
@endpush