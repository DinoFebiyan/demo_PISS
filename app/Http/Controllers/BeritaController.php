<?php

namespace App\Http\Controllers;

use App\Helpers\DatabaseHelper;
use App\Helpers\SanitizeHelper;
use App\Helpers\UploadHelper;
use App\Models\Berita;
use App\Models\Galeri;
use App\Models\LogAktivitas;
use App\Models\ReferensiTari;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class BeritaController extends Controller
{
    // Fungsi untuk menyimpan gambar dengan watermark
    private function simpanDenganWatermark($file)
    {
        $manager = new ImageManager(new Driver);

        $filename =
            time().'_'.
            uniqid().'.'.
            $file->getClientOriginalExtension();

        // Baca gambar asli
        $image = $manager->read(
            $file->getRealPath()
        );

        // Baca watermark
        $watermark = $manager->read(
            public_path('img/watermark/logo-jeb.png')
        );

        // Resize watermark
        $watermark->scale(
            width: 300
        );

        // Tempel watermark di tengah
        $image->place(
            $watermark,
            'center'
        );

        Storage::disk('public')->makeDirectory('berita');


        // Simpan hasil watermark
        $image->save(
            Storage::disk('public')->path('berita/'.$filename)
        );

        return 'berita/'.$filename;
    }

    /**
     * Encode gambar menjadi inline_data Gemini yang ringan.
     * Diperkecil maksimal 640px (proporsional) dan dikompres JPEG 70
     * agar payload JSON tetap kecil untuk Render Free Tier.
     */
    private function encodeImageForGemini(string $filePath): ?array
    {
        try {
            $manager = new ImageManager(new Driver);
            $image = $manager->read($filePath);
            $image->scaleDown(width: 640);

            $encoded = $image->toJpeg(70)->toString();

            if ($encoded === '') {
                throw new \RuntimeException('Hasil encode gambar kosong');
            }

            return [
                'mime_type' => 'image/jpeg',
                'data'      => base64_encode($encoded),
            ];
        } catch (\Throwable $e) {
            $contents = @file_get_contents($filePath);

            if ($contents === false || $contents === '') {
                return null;
            }

            $mime = @mime_content_type($filePath);

            return [
                'mime_type' => is_string($mime) && str_starts_with($mime, 'image/') ? $mime : 'image/jpeg',
                'data'      => base64_encode($contents),
            ];
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $statuses = $request->input('status', []); // Menangkap array status dari filter

        $query = Berita::with(['user', 'galeri']);

        // 1. Global Search (Judul, Isi Berita, Nama Penulis)
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('judul', DatabaseHelper::likeOperator(), '%'.$search.'%')
                    ->orWhere('isi_berita', DatabaseHelper::likeOperator(), '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', DatabaseHelper::likeOperator(), '%'.$search.'%');
                    });
            });
        }

        // 2. Multi-Filter Status Checkbox
        if (! empty($statuses)) {
            $query->whereIn('status', $statuses);
        }

        $beritas = $query->latest()->paginate(10)->withQueryString();
        $beritas->withPath(route('umum.berita'));
        // Hitung total statistik riil data murni database
        $totalBerita = Berita::count();
        $ditayangkan = Berita::where('status', 'tayang')->count();
        $tidakDitayangkan = Berita::where('status', 'tidak ditayangkan')->count();

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return view('kelola.berita.indexSuperadmin', compact('beritas', 'totalBerita', 'ditayangkan', 'tidakDitayangkan'));
        } elseif ($role === 'admin') {
            return view('kelola.berita.indexAdmin', compact('beritas', 'totalBerita', 'ditayangkan', 'tidakDitayangkan'));
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('kelola.berita.create');
    }

    /**
     * Pesan validasi berbahasa Indonesia untuk form berita (TC-BRT-002, TD-N07).
     */
    private function pesanValidasiBerita(): array
    {
        // PERBAIKAN (TC-BRT-002): pesan validasi sebelumnya bahasa Inggris bawaan Laravel,
        // sekarang diganti pesan bahasa Indonesia sesuai test case.
        $pesanFoto = 'Format atau ukuran foto tidak sesuai';

        return [
            'judul.required' => 'Judul tidak boleh kosong',
            'judul.string' => 'Judul tidak valid',
            'judul.max' => 'Judul maksimal 255 karakter',
            'isi.required' => 'Isi berita tidak boleh kosong',
            'isi.string' => 'Isi berita tidak valid',
            'jenis_berita.required' => 'Jenis berita wajib dipilih',
            'jenis_berita.in' => 'Jenis berita tidak sah',
            'status.required' => 'Status berita wajib dipilih',
            'status.in' => 'Status berita tidak sah',
            'foto.required' => 'Foto berita wajib diunggah',
            'foto.array' => 'Foto berita tidak valid',
            'foto.*.image' => $pesanFoto,
            'foto.*.mimes' => $pesanFoto,
            'foto.*.max' => $pesanFoto,
            'hapus_foto.*.exists' => 'Foto yang akan dihapus tidak ditemukan',
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'jenis_berita' => 'required|in:Pengumuman,Prestasi,Kolaborasi,Event,Lainnya',
            'status' => 'required|in:tayang,tidak ditayangkan',
            'foto' => 'required|array',
            // PERBAIKAN (TD-N07): batas ukuran foto diubah dari max:4096 (4 MB) menjadi max:2048 (2 MB)
            'foto.*' => 'image|mimes:jpeg,png,jpg|max:2048',
        // PERBAIKAN (TC-BRT-002): pakai pesan validasi bahasa Indonesia
        ], $this->pesanValidasiBerita());

        $request->merge(['isi' => SanitizeHelper::sanitize($request->isi)]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if (! UploadHelper::isImageMimeValid($file)) {
                    return back()->withErrors(['foto' => 'Salah satu file bukan gambar yang valid.']);
                }
            }
        }

        $berita = Berita::create([
            'judul' => $request->judul,
            'isi_berita' => $request->isi,
            'jenis_berita' => $request->jenis_berita,
            'status' => $request->status,
            'user_id' => auth()->id(),
        ]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                $path = $this->simpanDenganWatermark($file);

                Galeri::create([
                    'sumber_id' => $berita->id,
                    'path' => $path,
                    'nama_file' => uniqid().'_'.$file->getClientOriginalName(),
                    'kategori' => 'berita',
                    'is_watermark' => true,
                ]);
            }
        }

        LogAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menambahkan berita baru: '.$request->judul,
            'waktu' => now(),
        ]);

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return redirect()->route('superadmin.kelola-berita')->with('success', 'Berita berhasil ditambahkan dengan multi-foto.');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.kelola-berita')->with('success', 'Berita berhasil ditambahkan dengan multi-foto.');
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('superadmin.kelola-berita');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $berita = Berita::with('galeri')->findOrFail($id);

        return view('kelola.berita.update', compact('berita'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $berita = Berita::findOrFail($id);

        $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string',
            'jenis_berita' => 'required|in:Pengumuman,Prestasi,Kolaborasi,Event,Lainnya',
            'status' => 'required|in:tayang,tidak ditayangkan',
            'foto' => 'nullable|array',
            // PERBAIKAN (TD-N07): batas ukuran foto diubah dari max:4096 (4 MB) menjadi max:2048 (2 MB)
            'foto.*' => 'image|mimes:jpeg,png,jpg|max:2048',
            'hapus_foto' => 'nullable|array',
            'hapus_foto.*' => 'exists:galeri,id',
        // PERBAIKAN (TC-BRT-002): pakai pesan validasi bahasa Indonesia
        ], $this->pesanValidasiBerita());

        $request->merge(['isi' => SanitizeHelper::sanitize($request->isi)]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if (! UploadHelper::isImageMimeValid($file)) {
                    return back()->withErrors(['foto' => 'Salah satu file bukan gambar yang valid.']);
                }
            }
        }

        $berita->update([
            'judul' => $request->judul,
            'isi_berita' => $request->isi,
            'jenis_berita' => $request->jenis_berita,
            'status' => $request->status,
        ]);

        if ($request->filled('hapus_foto')) {
            foreach ($request->hapus_foto as $fotoId) {
                $fotoLama = Galeri::where('sumber_id', $berita->id)
                    ->where('kategori', 'berita')
                    ->find($fotoId);

                if ($fotoLama) {
                    if (Storage::disk('public')->exists($fotoLama->path)) {
                        Storage::disk('public')->delete($fotoLama->path);
                    }
                    $fotoLama->delete();
                }
            }
        }

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                $path = $this->simpanDenganWatermark($file);

                Galeri::create([
                    'sumber_id' => $berita->id,
                    'path' => $path,
                    'nama_file' => uniqid().'_'.$file->getClientOriginalName(),
                    'kategori' => 'berita',
                    'is_watermark' => true,
                ]);
            }
        }

        LogAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Memperbarui data berita: '.$berita->judul,
            'waktu' => now(),
        ]);

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return redirect()->route('superadmin.kelola-berita')->with('success', 'Berita berhasil diperbarui.');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.kelola-berita')->with('success', 'Berita berhasil diperbarui.');
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }

    /**
     * Endpoint upload gambar dari TinyMCE editor.
     * Mengembalikan JSON { location: url } sesuai format TinyMCE.
     */
    public function uploadGambar(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:4096',
        ]);

        $file = $request->file('file');

        // REMEDIASI: Menambahkan proteksi MIME riil tambahan sebelum memproses berkas TinyMCE
        if (! UploadHelper::isImageMimeValid($file)) {
            return response()->json(['error' => 'Berkas tidak valid.'], 400);
        }

        $path = $this->simpanDenganWatermark($file);

        return response()->json([
            'location' => Storage::disk('public')->url($path),
        ]);
    }

    public function generateAiBerita(Request $request)
    {
        set_time_limit(180);

        try {
            $request->validate([
                'judul'        => 'nullable|string|max:255',
                'jenis_berita' => 'nullable|string|max:100',
                'prompt'       => 'nullable|string|max:1000',
                'foto'         => 'required|array|min:1|max:5',
                'foto.*'       => 'image|mimes:jpeg,png,jpg,webp|max:2048',
            ], [
                'foto.required' => 'Foto berita wajib diunggah',
                'foto.array'    => 'Foto berita wajib diunggah',
                'foto.min'      => 'Foto berita wajib diunggah',
                'foto.max'      => 'Maksimal 5 foto yang dapat dianalisis sekaligus',
                'foto.*.image'  => 'Format foto tidak sesuai',
                'foto.*.mimes'  => 'Format foto harus JPEG, PNG, JPG, atau WEBP',
                'foto.*.max'    => 'Foto berita maksimal 2 MB per file',
            ]);

            $judul      = trim($request->input('judul', ''));
            $jenis      = trim($request->input('jenis_berita') ?: 'Event / Pentas');
            $promptUser = trim($request->input('prompt', ''));

            // 1. Category-Aware Context Retrieval (Prioritaskan kategori serupa, lalu fallback terbaru)
            $beritaSejenis = Berita::where('status', 'tayang')
                ->where('jenis_berita', $jenis)
                ->latest()
                ->take(4)
                ->get();

            $beritaTerdahulu =$beritaSejenis;

            if ($beritaTerdahulu->count() < 4) {$sisa = 4 - $beritaTerdahulu->count();$beritaTambahan = Berita::where('status', 'tayang')
                    ->whereNotIn('id', $beritaTerdahulu->pluck('id'))
                    ->latest()
                    ->take($sisa)
                    ->get();

                $beritaTerdahulu = $beritaTerdahulu->concat($beritaTambahan);
            }

            $referensiKonteks = "";
            if ($beritaTerdahulu->isNotEmpty()) {$referensiKonteks .= "\n--- REFERENSI GAYA PENULISAN & ISTILAH BUDAYA SANGGAR TARI JEB ---\n"
                    . "Pelajari contoh berita resmi Sanggar Tari JEB berikut untuk memahami diksi jurnalistik, istilah tari/kostum khas Banyuwangi, dan struktur penyampaian.\n"
                    . "ATURAN KETAT REFERENSI BERITA:\n"
                    . "- DILARANG menyalin isi berita lama.\n"
                    . "- DILARANG mengambil nama orang, tanggal, lokasi, atau capaian dari berita lama.\n"
                    . "- Gunakan HANYA sebagai referensi gaya bahasa dan struktur penyampaian.\n";

                foreach ($beritaTerdahulu as$index => $b) {$isiRingkas = \Illuminate\Support\Str::limit(
                        trim(preg_replace('/\s+/', ' ', strip_tags($b->isi_berita))),
                        600
                    );

                    $referensiKonteks .= "\n=== CONTOH " . ($index + 1) . " ({$b->jenis_berita}) ===\n"
                        . "Judul: {$b->judul}\n"
                        . "Ringkasan Isi: {$isiRingkas}\n";
                }
            }

            // 1b. Knowledge Base Referensi Tari (konteks visual & budaya multimodal)
            $referensiTari = ReferensiTari::orderBy('nama_tari')->get();
            $referensiTariTeks = '';$referensiVisualParts = [];

            if ($referensiTari->isNotEmpty()) {$referensiTariTeks .= "\n--- KNOWLEDGE BASE REFERENSI TARI SANGGAR JEB ---\n"
                    . "Berikut adalah kamus visual dan budaya resmi milik Sanggar Tari JEB:\n"
                    . "ATURAN IDENTIFIKASI TARIAN (WAJIB DIPATUHI):\n"
                    . "1. Bandingkan ciri visual pada [FOTO KEGIATAN BARU...] (mahkota/omprog, hiasan bunga/janur/dedaunan, warna & motif busana, selendang/sampur, properti kipas, riasan, dan pose) dengan setiap [GAMBAR REFERENSI VISUAL: ...] serta deskripsi Nama Busana, Gerakan Khas, dan Filosofi di bawah ini.\n"
                    . "2. APABILA foto kegiatan baru menunjukkan kecocokan visual dengan salah satu tarian dalam daftar referensi, kamu WAJIB menyebutkan nama tarian tersebut secara eksplisit di dalam artikel (contoh: 'Tari Seblang Olehsari' atau 'Tari Jejer Gandrung'), serta memasukkan istilah busana, gerakan khas, dan filosofi budayanya ke dalam narasi berita.\n"
                    . "3. Hanya jika foto benar-benar bukan pertunjukan/latihan tari (misalnya foto rapat pengurus atau gedung kosong), barulah hindari menyebut nama tarian.\n";

                foreach ($referensiTari as$index => $ref) {$referensiTariTeks .= "\n=== REFERENSI " . ($index + 1) . ": {$ref->nama_tari} ===\n";

                    if (!empty($ref->nama_busana)) {$referensiTariTeks .= "Nama Busana: {$ref->nama_busana}\n";
                    }
                    if (!empty($ref->gerakan_khas)) {$referensiTariTeks .= "Gerakan Khas: {$ref->gerakan_khas}\n";
                    }
                    if (!empty($ref->filosofi)) {
                        $referensiTariTeks .= "Filosofi: {$ref->filosofi}\n";
                    }

                    if (!empty($ref->gambar_referensi) && Storage::disk('public')->exists($ref->gambar_referensi)) {
                        $fullPath = Storage::disk('public')->path($ref->gambar_referensi);
                        $encodedReferensi = $this->encodeImageForGemini($fullPath);

                        if ($encodedReferensi !== null) {
                            $referensiVisualParts[] = ['text' => "[GAMBAR REFERENSI VISUAL: {$ref->nama_tari}]"];
                            $referensiVisualParts[] = [
                                'inline_data' => [
                                    'mime_type' => $encodedReferensi['mime_type'],
                                    'data'      => $encodedReferensi['data'],
                                ],
                            ];
                        }
                    }
                }
            }

            // 2. Ambil & Validasi API Key Gemini
            $apiKey = config('services.gemini.key');
            if (empty($apiKey)) {
                return response()->json([
                    'success' => false,
                    'message' => 'GEMINI_API_KEY belum dikonfigurasi di environment server',
                ], 500);
            }

            // 3. Logika Judul yang Konsisten
            if (!empty($judul)) {$instruksiJudul = "Gunakan judul utama berikut dan tampilkan di bagian paling atas menggunakan tag <h3>{$judul}</h3> diikuti garis pemisah <hr>.";
            } else {
                $instruksiJudul = "Karena pengurus belum mengisi judul, buatkan 3 rekomendasi judul berita yang menarik, jurnalistik, dan memuat nama tarian jika teridentifikasi. Tampilkan di bagian paling atas menggunakan format:\n<h3>Rekomendasi Judul:</h3>\n<ul>\n<li>Judul alternatif 1</li>\n<li>Judul alternatif 2</li>\n<li>Judul alternatif 3</li>\n</ul>\n<hr>";
            }

            $instruksiTambahan = "";
            if (!empty($promptUser)) {$instruksiTambahan = "\nCatatan Khusus / Arahan Tambahan dari Pengurus:\n\"{$promptUser}\"\nPastikan seluruh arahan di atas terakomodasi secara akurat dalam artikel.\n";
            }

            // 4. Susun Prompt Final dengan Few-Shot Structural Scaffolding
            $promptFinal = <<<PROMPT
    Kamu adalah jurnalis senior untuk Sanggar Seni Jiwa Etnik Blambangan (Sanggar Tari JEB), Banyuwangi. Analisis foto kegiatan baru yang dilampirkan berdasarkan Knowledge Base Referensi Tari, lalu susun draf artikel berita yang kaya tipografi HTML dan siap tayang di editor TinyMCE.

    Kategori Kegiatan: {$jenis}
    {$instruksiJudul}
    {$instruksiTambahan}
    {$referensiKonteks}
    {$referensiTariTeks}

    Panduan Penulisan sesuai Kategori:
    - Jika 'Latihan Rutin': fokus pada semangat penari, detail olah gerak (wiraga, wirama, wirasa), dan proses latihan di sanggar.
    - Jika 'Event / Pentas' atau 'Event': fokus pada kemeriahan acara, identifikasi tarian yang dibawakan, detail busana/tata rias adat, dan antusiasme penonton.
    - Jika 'Prestasi': fokus pada rasa bangga, penghargaan, dan dedikasi tim sanggar.
    - Jika 'Pengumuman': fokus pada informasi inti yang jelas, waktu, tempat, dan ajakan.

    ATURAN TIPOGRAFI & FORMAT HTML (TINYMCE):
    1. Awali artikel dengan blok judul sesuai instruksi di atas (tag <h3> diikuti <hr>).
    2. Paragraf pembuka WAJIB diawali dengan dateline kota: <p><strong>BANYUWANGI —</strong> ...</p> yang merangkum inti kegiatan (5W+1H) serta nama tarian apabila teridentifikasi dari referensi.
    3. Gunakan elemen tipografi HTML berikut secara proporsional agar artikel berstruktur jurnalistik:
    - <strong>kata/frasa penting</strong> untuk penekanan poin utama.
    - <em>nama tarian atau istilah daerah/kesenian</em> (misalnya <em>Tari Seblang Olehsari</em>, <em>omprog</em>, <em>sampur</em>).
    - <blockquote>...</blockquote> untuk kutipan bermakna dari pimpinan sanggar mengenai makna budaya/filosofi tarian.
    - <ul><li><strong>Aspek:</strong> Penjelasan...</li></ul> untuk menjabarkan poin-poin penting pertunjukan (seperti Tarian Utama, Tata Busana & Atribut, dan Nilai Filosofi).
    - Tabel sederhana <table> (dengan <thead> dan <tbody>) jika terdapat rincian unsur pertunjukan atau susunan informasi yang relevan.
    4. ATURAN ANTI-HALUSINASI FAKTA: Jangan mengarang nama orang, tanggal spesifik, jam jadwal acara, atau lokasi gedung yang tidak terlihat di foto maupun tidak tertulis pada catatan pengurus.
    5. Seluruh paragraf wajib dibungkus dengan tag <p>. Buat narasi artikel utuh sepanjang 300–450 kata dan pastikan selesai sempurna hingga tag penutup </p> terakhir tanpa terpotong.
    6. Keluarkan HANYA kode HTML murni tanpa blok markdown (```html) maupun penjelasan tambahan di luar artikel.

    CONTOH STRUKTUR OUTPUT YANG DIHARAPKAN:
    <h3>Rekomendasi Judul:</h3>
    <ul>
    <li>Pesona Sakral Tari Seblang Olehsari oleh Penari Sanggar JEB Memukau Penonton</li>
    <li>Merawat Tradisi Osing, Sanggar Tari JEB Suguhkan Kekhidmatan Tari Seblang Olehsari</li>
    <li>Keanggunan Busana Adat dan Mahkota Bunga Penari Sanggar JEB dalam Pentas Budaya</li>
    </ul>

    <hr>

    <p><strong>BANYUWANGI —</strong> Sanggar Seni Jiwa Etnik Blambangan (Sanggar Tari JEB) kembali menampilkan dedikasinya dalam merawat warisan budaya masyarakat Osing melalui pementasan <em>Tari Seblang Olehsari</em> yang penuh kekhidmatan. Penampilan para penari muda sanggar berhasil memikat perhatian penonton lewat pembawaan gerak ritual yang anggun dan sarat makna tradisi.</p>

    <blockquote>"Pementasan ini bukan sekadar hiburan visual, melainkan wujud nyata komitmen Sanggar JEB dalam menjaga keaslian ritual dan filosofi seni tradisi Banyuwangi agar terus hidup di tengah generasi muda." — Pimpinan Sanggar Seni JEB.</blockquote>

    <p>Kekuatan visual pertunjukan semakin terpancar dari tata busana adat yang dikenakan penari sesuai pakem tradisi. Riasan wajah berpadu harmonis dengan <em>omprog</em> atau mahkota bunga segar warna-warni berhiaskan untaian janur hijau yang menjuntai, dilengkapi kemben adat serta kibasan selendang <em>sampur</em> yang mengikuti alunan gending tradisional.</p>

    <p>Berikut adalah beberapa poin utama dalam penampilan seni tersebut:</p>
    <ul>
    <li><strong>Tarian Utama:</strong> Pementasan <em>Tari Seblang Olehsari</em> dengan pola langkah khas ritual adat yang mengikuti irama gending tradisi.</li>
    <li><strong>Busana dan Atribut:</strong> Penggunaan mahkota bunga warna-warni beruntaian janur penutup wajah, busana adat Banyuwangi, serta selendang <em>sampur</em>.</li>
    <li><strong>Filosofi Budaya:</strong> Representasi ungkapan rasa syukur masyarakat Osing serta permohonan keselamatan dan kesuburan bagi lingkungan sekitar.</li>
    </ul>

    <p>Melalui pementasan ini, Sanggar Tari JEB terus meneguhkan perannya sebagai ruang pembinaan generasi muda untuk mengenal, mempelajari, dan melestarikan kekayaan seni pertunjukan asli Blambangan secara berkelanjutan.</p>
    PROMPT;

            $parts = [
                ['text' => $promptFinal],
            ];

            // 5a. Lampirkan Gambar Referensi Tari dari Knowledge Base
            foreach ($referensiVisualParts as $visualPart) {
                $parts[] = $visualPart;
            }

            if (!empty($referensiVisualParts) && $request->hasFile('foto')) {
                $parts[] = ['text' => '[FOTO KEGIATAN BARU YANG HARUS DIANALISIS DAN DIBERITAKAN]'];
            }

            // 5b. Encode Gambar Kegiatan Baru ke Multimodal Inline Data
            if ($request->hasFile('foto')) {
                foreach ($request->file('foto') as $file) {
                    if ($file->isValid()) {
                        $encodedFoto = $this->encodeImageForGemini($file->getRealPath());

                        if ($encodedFoto !== null) {
                            $parts[] = [
                                'inline_data' => [
                                    'mime_type' => $encodedFoto['mime_type'],
                                    'data'      => $encodedFoto['data'],
                                ],
                            ];
                        }
                    }
                }
            }

            // Pastikan tidak ada elemen parts yang kosong/tidak valid sebelum dikirim.
            $parts = array_values(array_filter($parts, function ($part) {
                if (! is_array($part) || empty($part)) {
                    return false;
                }

                if (array_key_exists('text', $part)) {
                    return is_string($part['text']) && trim($part['text']) !== '';
                }

                if (array_key_exists('inline_data', $part)) {
                    return ! empty($part['inline_data']['mime_type'])
                        && ! empty($part['inline_data']['data']);
                }

                return false;
            }));

            if (empty($parts)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada konten yang dapat dikirim ke AI (prompt/gambar kosong).',
                ], 422);
            }

            $payload = [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature'     => 0.7,
                    'maxOutputTokens' => 8192,
                ],
            ];

            // 6. Model Fallback Chain
            $modelList = [
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
            'gemini-2.0-flash',
            ];

            $hasilGenerasi = null;
            $errorTerakhir = null;

            foreach ($modelList as $model) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                $payloadModel = $payload;

                // thinkingConfig hanya didukung seri 2.5; model 2.0-flash akan
                // menolak parameter ini (400), jadi batasi ke 2.5.
                if (str_contains($model, '2.5')) {
                    $payloadModel['generationConfig']['thinkingConfig'] = [
                        'thinkingBudget' => 0,
                    ];
                }

                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(120)
                        ->connectTimeout(10)
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->post($url, $payloadModel);

                    if ($response->successful()) {
                        $data = $response->json();
                        $hasilGenerasi = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                        if (!empty($hasilGenerasi)) {
                            break;
                        }
                    } else {
                        $potonganError = \Illuminate\Support\Str::limit($response->body(), 300);
                        $errorTerakhir = "Model {$model} error ({$response->status()}): {$potonganError}";
                        \Illuminate\Support\Facades\Log::warning('Gemini API gagal', [
                            'model'   => $model,
                            'status'  => $response->status(),
                            'message' => $potonganError,
                        ]);
                    }
                } catch (\Throwable $e) {
                    $errorTerakhir = "Gagal terhubung ke {$model}: [".get_class($e).'] '.$e->getMessage();
                    \Illuminate\Support\Facades\Log::error('Gemini request exception', [
                        'model'     => $model,
                        'exception' => get_class($e),
                        'message'   => $e->getMessage(),
                    ]);
                }
            }

            if (empty($hasilGenerasi)) {
                $errorTerakhir = $errorTerakhir ?: 'Tidak ada respons';
                \Illuminate\Support\Facades\Log::error('Gemini gagal pada semua model. '.$errorTerakhir);

                $errorLower = strtolower($errorTerakhir);

                if (\Illuminate\Support\Str::contains($errorLower, ['429', 'resource_exhausted', 'quota'])) {
                    $pesanError = 'Kuota API Gemini sedang penuh (Rate Limit), silakan tunggu 1 menit lalu coba lagi.';
                } elseif (\Illuminate\Support\Str::contains($errorLower, ['400', 'api_key_invalid', '403'])) {
                    $pesanError = 'Konfigurasi GEMINI_API_KEY tidak valid atau ditolak oleh server Google: '.$errorTerakhir;
                } else {
                    $pesanError = 'Gagal menghasilkan draf berita ('.$errorTerakhir.'), silakan coba lagi.';
                }

                return response()->json([
                    'success' => false,
                    'message' => $pesanError,
                ], 503);
            }

            // 7. Bersihkan Sisa Wrapper Markdown Jika Masih Muncul
            $cleanText = preg_replace('/^```(?:html)?\s*|\s*```$/i', '', trim($hasilGenerasi));
            $content = trim($cleanText);

            // 8. Pisahkan rekomendasi judul dari isi artikel untuk radio button
            $titles = [];

            if (empty($judul)
                && preg_match('/<h[1-6][^>]*>\s*Rekomendasi Judul(?:\s+Berita)?\s*:?\s*<\/h[1-6]>/i', $content, $headingMatch, PREG_OFFSET_CAPTURE)
            ) {
                $headingText = $headingMatch[0][0];
                $headingPos = $headingMatch[0][1];
                $afterHeading = substr($content, $headingPos + strlen($headingText));

                if (preg_match('/<(ul|ol)[^>]*>.*?<\/\1>/is', $afterHeading, $listMatch, PREG_OFFSET_CAPTURE)) {
                    preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $listMatch[0][0], $items);

                    foreach ($items[1] as $item) {
                        $title = trim(html_entity_decode(strip_tags($item), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $title = trim(preg_replace('/^(?:Judul(?:\s+Alternatif)?\s*\d+\s*:\s*|\d+[\.\)]\s*)/i', '', $title));
                        if ($title !== '') {
                            $titles[] = $title;
                        }
                    }

                    // Buang heading + daftar judul + <hr> opsional setelahnya
                    $listEnd = $headingPos + strlen($headingText) + $listMatch[0][1] + strlen($listMatch[0][0]);
                    $before = substr($content, 0, $headingPos);
                    $after = substr($content, $listEnd);
                    $after = preg_replace('/^\s*(?:<hr\s*\/?>)?\s*/i', '', $after, 1);
                    $content = trim($before . $after);
                }
            } elseif (empty($judul)
                && preg_match('/<!--\s*Rekomendasi Judul\s*:?\s*(.*?)-->/is', $content, $commentMatch)
            ) {
                $rawTitles = preg_split('/\r\n|\r|\n|<br\s*\/?>|;|\|/i', $commentMatch[1]);

                foreach ($rawTitles as $rawTitle) {
                    $title = trim(html_entity_decode(strip_tags($rawTitle), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $title = trim(preg_replace('/^\s*(?:\d+[\.\)]|[-*])\s*/', '', $title));
                    if ($title !== '') {
                        $titles[] = $title;
                    }
                }

                $content = trim(preg_replace('/<!--\s*Rekomendasi Judul\s*:?\s*.*?-->/is', '', $content, 1));
            }

            // Maksimal 3 judul unik
            $titles = array_slice(
                array_values(array_unique(array_filter($titles, function ($title) {
                    return $title !== '';
                }))),
                0,
                3
            );

            return response()->json([
                'success' => true,
                'titles'  => $titles,
                'content' => $content,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first() ?: 'Input tidak valid',
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gemini Generate Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server, silakan coba lagi atau tulis berita secara manual',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $berita = Berita::with('galeri')->findOrFail($id);
        $judulBerita = $berita->judul;

        foreach ($berita->galeri as $foto) {
            if (Storage::disk('public')->exists($foto->path)) {
                Storage::disk('public')->delete($foto->path);
            }
            $foto->delete();
        }

        $berita->delete();

        LogAktivitas::create([
            'user_id' => auth()->id(),
            'aktivitas' => 'Menghapus berita: '.$judulBerita,
            'waktu' => now(),
        ]);

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return redirect()->route('superadmin.kelola-berita')->with('success', 'Berita beserta seluruh gambarnya berhasil dihapus.');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.kelola-berita')->with('success', 'Berita beserta seluruh gambarnya berhasil dihapus.');
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }
}
