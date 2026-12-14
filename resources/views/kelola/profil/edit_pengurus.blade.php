@extends('layouts.form')

@section('title', 'Edit Pengurus — JEB')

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
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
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
        .form-group select {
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

        .form-group input::placeholder {
            color: #b0b0b0;
        }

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
        }

        .file-name-display {
            padding: 0 15px;
            display: flex;
            align-items: center;
            color: #b0b0b0;
            flex-grow: 1;
            font-size: 0.9rem;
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
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            transition: 0.2s;
        }
        .btn-hapus-foto-lama:hover {
            background: #dc2626;
            transform: scale(1.1);
        }
    </style>
@endsection

@section('content')
    <div class="page-container">
        <div class="form-header">
            <div>
                <h1>Edit Pengurus</h1>
                <p>Kelola Profil Sanggar</p>
            </div>
            <div class="header-actions">
                @if(auth()->user()->peran === 'superadmin')
                    <a href="#" onclick="showPopupBatal('{{ route('superadmin.kelola-profil') }}'); return false;" class="btn-batal">
                        <i class="fas fa-times"></i> Batal
                    </a>
                @elseif(auth()->user()->peran === 'admin')
                    <a href="#" onclick="showPopupBatal('{{ route('admin.kelola-profil') }}'); return false;" class="btn-batal">
                        <i class="fas fa-times"></i> Batal
                    </a>
                @endif
                <button type="button" onclick="showPopupSimpan('formEditPengurus')" form="formEditPengurus" class="btn-simpan"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </div>

        <div class="form-body">
            <form id="formEditPengurus" action="{{ auth()->user()->peran === 'superadmin' ? route('superadmin.update-pengurus', $pengurus->id) : route('admin.update-pengurus', $pengurus->id) }}" method="POST" enctype="multipart/form-data">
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

                {{-- Menampilkan multi-foto pengurus saat ini --}}
                @if($pengurus->galeri && $pengurus->galeri->isNotEmpty())
                <div class="form-group">
                    <label>Foto Profil / Kegiatan Pengurus Saat Ini (Klik tombol merah untuk menghapus)</label>
                    <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 10px;">
                        @foreach($pengurus->galeri as $foto)
                            <div id="foto-lama-box-{{ $foto->id }}" style="position: relative; display: inline-block;">
                                <img src="{{ asset('storage/' . $foto->path) }}" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #c0c0c0;">
                                <button type="button" class="btn-hapus-foto-lama" onclick="tandaiHapusFoto({{ $foto->id }})" title="Hapus gambar ini">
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
                    <label>Unggah Foto Tambahan Baru (Bisa pilih lebih dari satu)</label>
                    <div class="custom-file-wrapper">
                        <label for="foto" class="btn-pilih-file">Pilih File</label>
                        <span class="file-name-display" id="fileNameDisplay">Kosongkan jika tidak ingin menambah foto...</span>
                        <input type="file" id="foto" name="foto[]" accept="image/jpeg,image/png,image/jpg" style="display:none" onchange="updateFileNameAndPreview(this)" multiple>
                    </div>
                    <div class="form-helper">Format: JPG, PNG. Maks 2MB per file.</div>
                    <div id="imagePreviewContainer" style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 12px;"></div>
                </div>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $pengurus->nama) }}" placeholder="Masukkan nama lengkap pengurus..." required>
                </div>

                <div class="form-group">
                    <label for="jabatan">Jabatan</label>
                    <select id="jabatan" name="jabatan" required>
                        <option value="Ketua" {{ old('jabatan', $pengurus->jabatan) == 'Ketua' ? 'selected' : '' }}>Ketua</option>
                        <option value="Sekretaris" {{ old('jabatan', $pengurus->jabatan) == 'Sekretaris' ? 'selected' : '' }}>Sekretaris</option>
                        <option value="Bendahara" {{ old('jabatan', $pengurus->jabatan) == 'Bendahara' ? 'selected' : '' }}>Bendahara</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="instagram">Instagram</label>
                    <input type="text" id="instagram" name="instagram" value="{{ old('instagram', $pengurus->instagram) }}" placeholder="Contoh: @username">
                </div>

                <div class="form-group">
                    <label for="hp">No Handphone</label>
                    <input type="text" id="hp" name="no_hp" value="{{ old('no_hp', $pengurus->no_handphone) }}" placeholder="Masukkan no handphone pengurus..." required>
                </div>
                                <div class="form-group">
                    <label for="nia">Nomor Induk Anggota (NIA)</label>
                    <input type="text" id="nia" name="nia" value="{{ old('nia', $pengurus->nia ?? $pelatih->nia ?? $anggota->nia ?? '') }}" placeholder="Masukkan NIA..." required>
                </div>

                <!-- Input Masa Bakti / Periode / Bergabung Sejak - Opsional -->
                <div class="form-group">
                    <label for="masa_bakti">Masa Bakti / Periode / Bergabung Sejak</label>
                    <input type="text" id="masa_bakti" name="masa_bakti" value="{{ old('masa_bakti', $pengurus->masa_bakti ?? $pelatih->masa_bakti ?? $anggota->masa_bakti ?? '') }}" placeholder="Contoh: 2023 - Sekarang atau Tahun 2024">
                </div>

                <!-- Input Deskripsi - Opsional -->
                <div class="form-group">
                    <label for="deskripsi">Deskripsi Singkat</label>
                    <textarea id="deskripsi" name="deskripsi" rows="4" style="width: 100%; padding: 12px 20px; border: 1px solid #A87C7C; border-radius: 16px; font-family: 'Poppins', sans-serif;" placeholder="Masukkan deskripsi profil personel...">{{ old('deskripsi', $pengurus->deskripsi ?? $pelatih->deskripsi ?? $anggota->deskripsi ?? '') }}</textarea>
                </div>

                <!-- Input Prestasi - Opsional -->
                <div class="form-group">
                    <label for="prestasi">Prestasi</label>
                    <textarea id="prestasi" name="prestasi" rows="3" style="width: 100%; padding: 12px 20px; border: 1px solid #A87C7C; border-radius: 16px; font-family: 'Poppins', sans-serif;" placeholder="Masukkan daftar prestasi...">{{ old('prestasi', $pengurus->prestasi ?? $pelatih->prestasi ?? $anggota->prestasi ?? '') }}</textarea>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="aktif" {{ old('status', $pengurus->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $pengurus->status) == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Fungsi Pelacak Tombol Hapus Foto Lama
        function tandaiHapusFoto(idFoto) {
            if(confirm('Apakah Anda yakin ingin menghapus foto ini dari profil pengurus?')) {
                const wadah = document.getElementById('wadahInputHapusFoto');
                
                const inputHidden = document.createElement('input');
                inputHidden.type = 'hidden';
                inputHidden.name = 'hapus_foto[]';
                inputHidden.value = idFoto;
                wadah.appendChild(inputHidden);

                const boxFoto = document.getElementById('foto-lama-box-' + idFoto);
                if(boxFoto) {
                    boxFoto.remove();
                }
            }
        }

        // Penanganan Akumulasi File Baru Live Preview
        let kumpulanFilePengurus = [];
        let inputFotoPengurus = null;

        function updateFileNameAndPreview(input) {
            inputFotoPengurus = input;
            const display = document.getElementById('fileNameDisplay');
            const container = document.getElementById('imagePreviewContainer');

            if (input.files && input.files.length > 0) {
                for (let i = 0; i < input.files.length; i++) {
                    kumpulanFilePengurus.push(input.files[i]);
                }

                const dataTransferObat = new DataTransfer();
                kumpulanFilePengurus.forEach((file) => dataTransferObat.items.add(file));
                input.files = dataTransferObat.files;

                renderPreviewPengurus(container, input);
                display.textContent = kumpulanFilePengurus.length + ' foto siap diunggah';
                display.style.color = "#333";
            }
        }

        function renderPreviewPengurus(container, input) {
            window.renderPreviewMultiUpload(
                input || inputFotoPengurus,
                kumpulanFilePengurus,
                container,
                document.getElementById('fileNameDisplay'),
                'Kosongkan jika tidak ingin menambah foto...'
            );
        }
    </script>
@endsection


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

{{-- Popup Batal & Simpan --}}
@include('popup.batal')
@include('popup.simpan')

@push('scripts')
<script>
    document.body.classList.add('page-form');
</script>
@endpush