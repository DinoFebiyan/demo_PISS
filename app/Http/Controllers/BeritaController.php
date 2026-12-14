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
                    . "ATURAN KETAT REFERENSI:\n"
                    . "- DILARANG menyalin isi berita lama.\n"
                    . "- DILARANG mengambil nama orang, tanggal, lokasi, atau capaian dari berita lama.\n"
                    . "- Gunakan HANYA sebagai referensi gaya bahasa dan konteks budaya.\n";

                foreach ($beritaTerdahulu as$index => $b) {$isiRingkas = \Illuminate\Support\Str::limit(
                        trim(preg_replace('/\s+/', ' ', strip_tags($b->isi_berita))),
                        600
                    );

                    $referensiKonteks .= "\n=== CONTOH " . ($index + 1) . " ({$b->jenis_berita}) ===\n"
                        . "Judul: {$b->judul}\n"
                        . "Ringkasan Isi: {$isiRingkas}\n";
                }

                $referensiKonteks .= "\n--- INSTRUKSI GROUNDING VISUAL ---\n"
                    . "Setelah memahami gaya bahasa di atas, analisis foto yang baru diunggah sebagai sumber fakta utama.\n"
                    . "Prioritaskan hanya apa yang terlihat nyata pada foto dan informasi eksplisit dari pengurus. Jangan mengarang nama tokoh, lokasi, waktu, atau penghargaan yang tidak tercantum.\n";
            }

            // 1b. Knowledge Base Referensi Tari (konteks visual & budaya multimodal)
            $referensiTari = ReferensiTari::orderBy('nama_tari')->get();
            $referensiTariTeks = '';
            $referensiVisualParts = [];

            if ($referensiTari->isNotEmpty()) {
                $referensiTariTeks .= "\n--- KNOWLEDGE BASE REFERENSI TARI SANGGAR JEB ---\n"
                    . "Gunakan data berikut sebagai rujukan budaya untuk mengenali dan mendeskripsikan tarian pada foto.\n"
                    . "ATURAN: Cocokkan foto kegiatan baru dengan referensi yang paling relevan. Jangan memaksakan nama tari jika foto tidak menunjukkan ciri yang sesuai, dan jangan mengarang detail di luar referensi.\n";

                foreach ($referensiTari as $index => $ref) {
                    $referensiTariTeks .= "\n=== REFERENSI ".($index + 1).": {$ref->nama_tari} ===\n";

                    if (! empty($ref->nama_busana)) {
                        $referensiTariTeks .= "Nama Busana: {$ref->nama_busana}\n";
                    }
                    if (! empty($ref->gerakan_khas)) {
                        $referensiTariTeks .= "Gerakan Khas: {$ref->gerakan_khas}\n";
                    }
                    if (! empty($ref->filosofi)) {
                        $referensiTariTeks .= "Filosofi: {$ref->filosofi}\n";
                    }

                    if (! empty($ref->gambar_referensi) && Storage::disk('public')->exists($ref->gambar_referensi)) {
                        $fullPath = Storage::disk('public')->path($ref->gambar_referensi);
                        $mime = @mime_content_type($fullPath);

                        if (is_string($mime) && str_starts_with($mime, 'image/')) {
                            $referensiVisualParts[] = ['text' => "[GAMBAR REFERENSI VISUAL: {$ref->nama_tari}]"];
                            $referensiVisualParts[] = [
                                'inline_data' => [
                                    'mime_type' => $mime,
                                    'data' => base64_encode(file_get_contents($fullPath)),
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

            // 3. Logika Judul yang Konsisten (Selalu Visibel di Editor TinyMCE)
            if (!empty($judul)) {$instruksiJudul = "Gunakan judul utama berikut dan tampilkan di bagian paling atas menggunakan tag <h3>{$judul}</h3> diikuti garis pemisah <hr>.";
            } else {
                $instruksiJudul = "Karena pengurus belum mengisi judul, buatkan 3 rekomendasi judul berita yang menarik dan jurnalistik. Tampilkan secara visibel di bagian paling atas menggunakan format:\n<h3>Rekomendasi Judul</h3>\n<ul>\n<li>Judul alternatif 1</li>\n<li>Judul alternatif 2</li>\n<li>Judul alternatif 3</li>\n</ul>\n<hr>";
            }

            $instruksiTambahan = "";
            if (!empty($promptUser)) {$instruksiTambahan = "\nCatatan Khusus / Arahan Tambahan dari Pengurus:\n\"{$promptUser}\"\nPastikan seluruh arahan di atas terakomodasi secara akurat dalam artikel.\n";
            }

            // 4. Susun Prompt Final
            $promptFinal = <<<PROMPT
            Kamu adalah jurnalis senior untuk Sanggar Seni Jiwa Etnik Blambangan (Sanggar Tari JEB), Banyuwangi. Analisis foto kegiatan yang dilampirkan, lalu susun draf artikel berita yang informatif, natural, dan siap tayang di editor TinyMCE.

            Kategori Kegiatan: {$jenis}
            {$instruksiJudul}
            {$instruksiTambahan}
            {$referensiKonteks}
            {$referensiTariTeks}

           Panduan Penulisan sesuai Kategori:
            - Jika 'Latihan Rutin': fokus pada semangat penari, detail gerakan, dan proses latihan di sanggar.
            - Jika 'Event / Pentas' atau 'Event': fokus pada kemeriahan acara, kostum/pakaian adat, dan antusiasme penonton.
            - Jika 'Prestasi': fokus pada rasa bangga, penghargaan, dan kerja keras tim.
            - Jika 'Pengumuman': fokus pada informasi yang jelas, waktu, tempat, dan ajakan.

            ATURAN TIPOGRAFI & FORMAT HTML (TINYMCE):
            1. TAMPILKAN JUDUL REKOMENDASI SECARA VISIEL (bukan di dalam komentar HTML). Gunakan tag <h3> untuk judul utama / rekomendasi judul agar langsung terbaca di editor.
            2. Gunakan tag tipografi HTML berikut secara proporsional agar artikel terlihat estetik:
            - <strong>kata/frasa penting</strong> untuk penekanan point utama.
            - <em>frasa atau istilah asing/daerah</em> (misal nama tarian, istilah gerakan).
            - <blockquote>...</blockquote> untuk kutipan langsung dari pimpinan sanggar atau tokoh.
            - <ul><li>...</li></ul> atau <ol><li>...</li></ol> jika ada poin-poin informasi (misal detail acara, jadwal, atau daftar pengisi acara).
            - Tabel sederhana <table> jika ada data berbentuk rincian jadwal atau susunan acara.
            3. Seluruh paragraf wajib dibungkus dengan tag <p>.
            4. Buat narasi artikel secara ringkas dan padat (maksimal 300-400 kata). Pastikan seluruh kalimat dan paragraf ditulis sampai selesai hingga tag penutup </p> tanpa terpotong.

            CONTOH STRUKTUR OUTPUT YANG DIHARAPKAN:
            <h3>Rekomendasi Judul:</h3>
            <ul>
            <li><strong>Judul 1:</strong> Kemeriahan Pentas Seni Sanggar JEB...</li>
            <li><strong>Judul 2:</strong> Pesona Tari Tradisional di Acara...</li>
            </ul>

            <hr>

            <p>Paragraf pembuka berisi informasi <strong>5W+1H</strong> dan konteks budaya <em>tari tradisional</em>...</p>

            <blockquote>"Kutipan menarik dari pimpinan sanggar atau penari utama mengenai acara ini..."</blockquote>

            <p>Paragraf isi yang menjelaskan jalannya kegiatan secara detail...</p>

            <p>Berikut adalah beberapa poin penting kegiatan:</p>
            <ul>
            <li><strong>Waktu:</strong> 19.00 WIB - Selesai</li>
            <li><strong>Lokasi:</strong> Panggung Utama Sanggar JEB</li>
            </ul>

            <p>Paragraf penutup yang mengajak pembaca untuk terus mendukung pelestarian budaya...</p>
         PROMPT;

            $parts = [
                ['text' => $promptFinal],
            ];

            // 5a. Lampirkan Gambar Referensi Tari dari Knowledge Base
            foreach ($referensiVisualParts as $visualPart) {
                $parts[] = $visualPart;
            }

            if (! empty($referensiVisualParts) && $request->hasFile('foto')) {
                $parts[] = ['text' => '[FOTO KEGIATAN BARU YANG HARUS DIANALISIS DAN DIBERITANKAN]'];
            }

            // 5b. Encode Gambar Kegiatan Baru ke Multimodal Inline Data
            if ($request->hasFile('foto')) {
                foreach ($request->file('foto') as $file) {
                    if ($file->isValid()) {
                        $parts[] = [
                            'inline_data' => [
                                'mime_type' => $file->getMimeType(),
                                'data'      => base64_encode(file_get_contents($file->getRealPath())),
                            ],
                        ];
                    }
                }
            }

            $payload = [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature'     => 0.55,
                    'maxOutputTokens' => 8192,
                ],
            ];

            // 6. Model Fallback Chain
            $modelList = [
            'gemini-2.5-flash',
            'gemini-2.5-pro',
            'gemini-2.5-flash-lite',
            'gemini-3.5-flash',
            'gemini-3.5-flash-lite',
            'gemini-3.6-flash',
            ];

            $hasilGenerasi = null;
            $errorTerakhir = null;

            foreach ($modelList as $model) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(120)
                        ->connectTimeout(10)
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->post($url, $payload);

                    if ($response->successful()) {
                        $data = $response->json();
                        $hasilGenerasi = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                        if (!empty($hasilGenerasi)) {
                            break;
                        }
                    } else {
                        $errorTerakhir = "Model {$model} error ({$response->status()}): " . $response->body();
                        \Illuminate\Support\Facades\Log::warning($errorTerakhir);
                    }
                } catch (\Throwable $e) {
                    $errorTerakhir = "Gagal terhubung ke {$model}: " . $e->getMessage();
                    \Illuminate\Support\Facades\Log::error($errorTerakhir);
                }
            }

            if (empty($hasilGenerasi)) {
                \Illuminate\Support\Facades\Log::error('Gemini gagal pada semua model. ' . ($errorTerakhir ?? ''));

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghasilkan draf berita, silakan coba lagi atau tulis berita secara manual',
                ], 503);
            }

            // 7. Bersihkan Sisa Wrapper Markdown Jika Masih Muncul
            $cleanText = preg_replace('/^```(?:html)?\s*|\s*```$/i', '', trim($hasilGenerasi));
            $content = trim($cleanText);

            // 8. Pisahkan rekomendasi judul dari isi artikel tanpa mengubah prompt.
            // Prompt tetap meminta model menuliskan blok "Rekomendasi Judul" di atas
            // artikel; di sini blok tersebut diparsing menjadi array judul lalu
            // dikeluarkan dari konten agar editor hanya berisi isi berita.
            $titles = [];

            if (empty($judul)
                && preg_match('/<h[1-6][^>]*>\s*Rekomendasi Judul(?:\s+Berita)?\s*<\/h[1-6]>/i', $content, $headingMatch, PREG_OFFSET_CAPTURE)
            ) {
                $headingText = $headingMatch[0][0];
                $headingPos = $headingMatch[0][1];
                $afterHeading = substr($content, $headingPos + strlen($headingText));

                if (preg_match('/<(ul|ol)[^>]*>.*?<\/\1>/is', $afterHeading, $listMatch, PREG_OFFSET_CAPTURE)) {
                    preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $listMatch[0][0], $items);

                    foreach ($items[1] as $item) {
                        $title = trim(html_entity_decode(strip_tags($item), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        if ($title !== '') {
                            $titles[] = $title;
                        }
                    }

                    // Buang heading + daftar judul + <hr> opsional setelahnya.
                    $listEnd = $headingPos + strlen($headingText) + $listMatch[0][1] + strlen($listMatch[0][0]);
                    $before = substr($content, 0, $headingPos);
                    $after = substr($content, $listEnd);
                    $after = preg_replace('/^\s*(?:<hr\s*\/?>)?\s*/i', '', $after, 1);
                    $content = trim($before.$after);
                }
            } elseif (empty($judul)
                && preg_match('/<!--\s*Rekomendasi Judul\s*:?\s*(.*?)-->/is', $content, $commentMatch)
            ) {
                // Fallback format komentar HTML: <!-- Rekomendasi Judul: ... -->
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

            // Maksimal 3 judul unik.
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
