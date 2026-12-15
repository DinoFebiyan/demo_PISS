@extends('layouts.form')

@section('title', 'Edit Referensi AI — JEB')

@section('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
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

        .header-actions { display: flex; gap: 12px; }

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

        .btn-batal { background: white; color: #FF4D4D; border: 1px solid #FF4D4D; }
        .btn-simpan { background: white; color: #007BFF; border: 1px solid #007BFF; }

        .form-body { padding: 2.5rem; font-family: 'Poppins', sans-serif; }

        .form-group { margin-bottom: 1.5rem; }

        .form-group label {
            font-weight: 500;
            color: #8A4B4B;
            display: block;
            margin-bottom: 8px;
            font-size: 1.05rem;
        }

        .form-group input[type="text"],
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
            line-height: 1.6;
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder { color: #b0b0b0; }

        .custom-file-wrapper {
            display: flex;
            border: 1px solid #A87C7C;
            border-radius: 30px;
            overflow: hidden;
            background: #fff;
            align-items: center;
        }

        .btn-pilih-file {
            background: #531919;
            color: white !important;
            padding: 12px 25px;
            cursor: pointer;
            border-right: 1px solid #A87C7C;
            margin-bottom: 0 !important;
            font-weight: 500;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .file-name-display {
            padding: 0 15px;
            display: flex;
            align-items: center;
            color: #b0b0b0;
            flex-grow: 1;
            font-size: 0.9rem;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .form-helper {
            font-size: 0.8rem;
            color: #888;
            margin-top: 6px;
            margin-left: 10px;
        }

        .preview-wrap { margin-top: 14px; }

        .preview-img {
            width: 140px;
            height: 110px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #c0c0c0;
            display: none;
        }

        .gambar-lama {
            width: 140px;
            height: 110px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #c0c0c0;
        }

        .hapus-gambar-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #b91c1c;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
        }

        .hapus-gambar-label input {
            width: 16px;
            height: 16px;
            accent-color: #dc2626;
            cursor: pointer;
        }

        @media (max-width: 640px) {
            .form-header {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 15px !important;
                padding: 1.2rem 1.5rem !important;
            }
            .form-header h1 { font-size: 1.4rem !important; }
            .form-header p { font-size: 0.78rem !important; }
            .header-actions { width: 100% !important; display: flex !important; gap: 10px !important; }
            .btn-batal, .btn-simpan { flex: 1 !important; justify-content: center !important; padding: 10px 14px !important; font-size: 0.85rem !important; }
            .form-body { padding: 1.5rem !important; }
        }
    </style>
@endsection

@section('content')
    <div class="page-container">
        <div class="form-header">
            <div>
                <h1>Edit Referensi AI</h1>
                <p>Data &amp; foto referensi untuk membantu AI sanggar</p>
            </div>
            <div class="header-actions">
                <a href="#" onclick="showPopupBatal(); return false;" class="btn-batal">
                    <i class="fas fa-times"></i> Batal
                </a>
                <button type="button" onclick="handleSimpanEditReferensi('formEditReferensi')" class="btn-simpan">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </div>

        <div class="form-body">
            <form id="formEditReferensi" action="{{ route($routePrefix.'.update-referensi-tari', $referensi->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @if($errors->any())
                    <div style="background:#fee2e2; color:#b91c1c; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:0.85rem; border-left:4px solid #dc2626;">
                        <i class="fas fa-exclamation-circle"></i> Harap perbaiki kesalahan pada form.
                        <ul style="margin: 5px 0 0 0; padding-left: 20px; color: #dc2626;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($referensi->gambar_referensi && \Illuminate\Support\Facades\Storage::disk('public')->exists($referensi->gambar_referensi))
                <div class="form-group">
                    <label>Gambar Referensi Saat Ini</label>
                    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                        <img src="{{ asset('storage/'.$referensi->gambar_referensi) }}" alt="{{ $referensi->nama_tari }}" class="gambar-lama">
                        <label class="hapus-gambar-label">
                            <input type="checkbox" name="hapus_gambar" value="1">
                            Hapus gambar ini
                        </label>
                    </div>
                </div>
                @endif

                <div class="form-group">
                    <label>Ganti / Tambah Gambar Referensi (Opsional)</label>
                    <div class="custom-file-wrapper">
                        <label for="gambar_referensi" class="btn-pilih-file">Pilih File</label>
                        <span class="file-name-display" id="fileNameDisplay">Kosongkan jika tidak ingin mengganti gambar...</span>
                        <input type="file" id="gambar_referensi" name="gambar_referensi" accept="image/jpeg,image/png,image/jpg,image/webp" style="display:none" onchange="updateFileNameAndPreview(this)">
                    </div>
                    <div class="form-helper">Format: JPG, PNG, WEBP. Maks 2MB. Mengunggah gambar baru akan menggantikan gambar lama.</div>
                    <div class="preview-wrap"><img id="previewGambar" class="preview-img" alt="Preview gambar referensi"></div>
                </div>

                <div class="form-group">
                    <label>Kategori Referensi</label>
                    <select name="kategori" id="kategori_referensi">
                        <option value="tari" {{ old('kategori', $referensi->kategori ?? 'tari') == 'tari' ? 'selected' : '' }}>Tarian Tradisional / Kreasi</option>
                        <option value="event" {{ old('kategori', $referensi->kategori ?? 'tari') == 'event' ? 'selected' : '' }}>Festival / Event Sanggar</option>
                        <option value="busana" {{ old('kategori', $referensi->kategori ?? 'tari') == 'busana' ? 'selected' : '' }}>Busana, Mahkota &amp; Properti (Katalog)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nama Referensi (Tari / Event / Busana)</label>
                    <input type="text" name="nama_tari" id="nama_tari" value="{{ old('nama_tari', $referensi->nama_tari) }}" placeholder="Contoh: Tari Jejer Gandrung / Festival Joget Gandrung / Mahkota Omprog" required>
                </div>

                <div class="form-group">
                    <label>Detail Busana / Spesifikasi Bahan &amp; Ornamen</label>
                    <textarea name="nama_busana" id="nama_busana" rows="3" placeholder="Contoh: kebaya beludru hitam, selendang kuning, ornamen omprog keemasan...">{{ old('nama_busana', $referensi->nama_busana) }}</textarea>
                </div>

                <div class="form-group">
                    <label>Gerakan Khas</label>
                    <textarea name="gerakan_khas" id="gerakan_khas" rows="3" placeholder="Contoh: gerakan kipas dan selendang, langkah jinjit...">{{ old('gerakan_khas', $referensi->gerakan_khas) }}</textarea>
                </div>

                <div class="form-group">
                    <label>Filosofi</label>
                    <textarea name="filosofi" id="filosofi" rows="4" placeholder="Makna dan nilai budaya dari tarian ini...">{{ old('filosofi', $referensi->filosofi) }}</textarea>
                </div>
            </form>
        </div>
    </div>

    <script>
        function updateFileNameAndPreview(input) {
            const display = document.getElementById('fileNameDisplay');
            const preview = document.getElementById('previewGambar');

            if (input.files && input.files.length > 0) {
                const file = input.files[0];
                display.textContent = file.name;
                display.style.color = '#333';

                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                display.textContent = 'Kosongkan jika tidak ingin mengganti gambar...';
                display.style.color = '#b0b0b0';
                preview.style.display = 'none';
            }
        }

        function validateFormEditReferensi() {
            const errors = [];

            const nama = document.getElementById('nama_tari');
            if (!nama.value.trim()) {
                errors.push('Nama referensi belum diisi');
            }

            const inputGambar = document.getElementById('gambar_referensi');
            if (inputGambar.files && inputGambar.files.length > 0) {
                const file = inputGambar.files[0];
                const allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                if (!allowed.includes(file.type)) {
                    errors.push('Format gambar harus JPG, PNG, atau WEBP');
                } else if (file.size > 2 * 1024 * 1024) {
                    errors.push('Ukuran gambar maksimal 2MB');
                }
            }

            return errors;
        }

        function handleSimpanEditReferensi(formId) {
            const errors = validateFormEditReferensi();

            if (errors.length > 0) {
                showPopupValidasi(errors);
                return;
            }

            showPopupSimpan(formId);
        }
    </script>

    @include('popup.validasi')
    @include('popup.batal')
    @include('popup.simpan')

    <script>
        window._urlBatalEditReferensi = '{{ route($routePrefix.".kelola-referensi-tari") }}';

        window.batalkanForm = function () {
            if (typeof hidePopupBatal === 'function') {
                hidePopupBatal();
            }
            window.location.href = window._urlBatalEditReferensi;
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
