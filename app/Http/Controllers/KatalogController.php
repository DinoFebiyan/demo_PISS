<?php

namespace App\Http\Controllers;

use App\Helpers\DatabaseHelper;
use App\Helpers\SanitizeHelper;
use App\Helpers\UploadHelper;
use App\Models\Galeri;
use App\Models\Katalog;
use App\Models\LogAktivitas;
use App\Models\ReferensiTari;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class KatalogController extends Controller
{
    private function simpanDenganWatermark($file)
    {
        $manager = new ImageManager(
            new Driver
        );

        $filename =
            time().'_'.
            uniqid().'.'.
            $file->getClientOriginalExtension();

        $image = $manager->read(
            $file->getRealPath()
        );

        $watermark = $manager->read(
            public_path(
                'img/watermark/logo-jeb.png'
            )
        );

        // Lebih besar untuk katalog
        $watermark->scale(
            width: 500
        );

        $image->place(
            $watermark,
            'center'
        );

        Storage::disk('public')->makeDirectory('katalog/watermark');

        $image->save(
            Storage::disk('public')->path('katalog/' . $filename)
        );

        return 'katalog/'.$filename;
    }

    /**
     * Encode gambar menjadi inline_data Gemini yang ringan.
     * Diperkecil maksimal 800px (proporsional) dan dikompres JPEG 75
     * agar payload JSON tetap kecil untuk Render Free Tier.
     */
    private function encodeImageForGemini(string $filePath): ?array
    {
        try {
            $manager = new ImageManager(new Driver());
            $image = $manager->read($filePath);
            $image->scaleDown(width: 800);

            $encoded = $image->toJpeg(75)->toString();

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
        // 1. Ambil data query pencarian & filter dari URL/Request
        $search = $request->input('search');
        $statuses = $request->input('status', []); // Array status
        $categories = $request->input('kategori', []); // Array kategori

        // 2. Buat Base Query dengan Eager Loading
        $query = Katalog::with(['galeri', 'user']);

        // 3. Tambahkan Logika Global Search (Mencari di Nama, Kategori, Deskripsi, dan Stok)
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_katalog', DatabaseHelper::likeOperator(), '%'.$search.'%')
                    ->orWhere('kategori', DatabaseHelper::likeOperator(), '%'.$search.'%')
                    ->orWhere('deskripsi', DatabaseHelper::likeOperator(), '%'.$search.'%')
                    ->orWhere(\DB::raw(DatabaseHelper::castToText('stok')), DatabaseHelper::likeOperator(), '%'.$search.'%');
            });
        }

        // 4. Tambahkan Multi-Filter Status (Checkbox)
        if (! empty($statuses)) {
            $query->whereIn('status', $statuses);
        }

        // 5. Tambahkan Multi-Filter Kategori (Checkbox)
        if (! empty($categories)) {
            $query->whereIn('kategori', $categories);
        }

        // 6. Eksekusi Pagination dengan mempertahankan Query Parameters di URL Links
        $katalogs = $query->latest()->paginate(10)->withQueryString();
        $katalogs->withPath(route('umum.katalog'));
        // 7. Hitung statistik card (Selalu ambil data total murni tanpa filter pencarian)
        $totalKatalog = Katalog::count();
        $tersedia = Katalog::where('status', 'tersedia')->count();
        $tidakTersedia = Katalog::where('status', 'tidak tersedia')->count();

        return view('kelola.katalog.indexSuperadmin', compact('katalogs', 'totalKatalog', 'tersedia', 'tidakTersedia'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('kelola.katalog.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // 1. VALIDASI MULTI-UPLOAD: Memvalidasi 'foto' sebagai tumpukan array berkas
        $request->validate([
            'nama_katalog' => 'required|string|max:255',
            'kategori' => 'required|string',
            'stok' => 'required|integer|min:0',
            'deskripsi' => 'required|string',
            'status' => 'required|in:tersedia,tidak tersedia',
            'foto' => 'required|array',
            'foto.*' => 'image|mimes:jpeg,png,jpg|max:4096',
        ]);

       $request->merge([
    'deskripsi' => SanitizeHelper::sanitize($request->deskripsi)
]);


        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if (! UploadHelper::isImageMimeValid($file)) {
                    return back()->withErrors(['foto' => 'Salah satu file bukan gambar yang valid.']);
                }
            }
        }

        // 2. Simpan informasi teks produk utama ke database
        $katalog = Katalog::create([
            'nama_katalog' => $request->nama_katalog,
            'kategori' => $request->kategori,
            'stok' => $request->stok,
            'deskripsi' => $request->deskripsi,
            'status' => $request->status,
            'user_id' => Auth::id(),
        ]);

        // 3. LOGIKA MULTI-UPLOAD: Menyimpan tumpukan foto fisik produk ke dalam folder storage
        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {

                // File biner asli disimpan ke: public/storage/katalog/
                $path = $this->simpanDenganWatermark($file);

                Galeri::create([
                    'sumber_id' => $katalog->id,
                    'path' => $path,
                    'nama_file' => uniqid().'_'.$file->getClientOriginalName(),
                    'kategori' => 'katalog',
                    'is_watermark' => true,
                ]);
            }
        }

        // 4. Catat riwayat penambahan barang ke Log Aktivitas
        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan katalog produk baru: '.$request->nama_katalog,
            'waktu' => now(),
        ]);

        return redirect()->route('superadmin.kelola-katalog')->with('success', 'Katalog berhasil ditambahkan dengan multi-foto.');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        return redirect()->route('superadmin.kelola-katalog')->with('error', 'Halaman detail tidak tersedia.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $katalog = Katalog::with('galeri')->findOrFail($id);

        return view('kelola.katalog.update', compact('katalog'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $katalog = Katalog::findOrFail($id);

        $request->validate([
            'nama_katalog' => 'required|string|max:255',
            'kategori' => 'required|string',
            'stok' => 'required|integer|min:0',
            'deskripsi' => 'required|string',
            'status' => 'required|in:tersedia,tidak tersedia',
            'foto' => 'nullable|array',
            'foto.*' => 'image|mimes:jpeg,png,jpg|max:4096',
            'hapus_foto' => 'nullable|array',
            'hapus_foto.*' => 'exists:galeri,id',
        ]);

        $request->merge(['deskripsi' => SanitizeHelper::sanitize($request->deskripsi)]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if (! UploadHelper::isImageMimeValid($file)) {
                    return back()->withErrors(['foto' => 'Salah satu file bukan gambar yang valid.']);
                }
            }
        }
        // 1. Perbarui teks data utama katalog
        $katalog->update([
            'nama_katalog' => $request->nama_katalog,
            'kategori' => $request->kategori,
            'stok' => $request->stok,
            'deskripsi' => $request->deskripsi,
            'status' => $request->status,
        ]);

        // 2. LOGIKA SELEKTIF HAPUS FOTO: Memproses pembuangan gambar lama yang ditandai pengguna
        if ($request->filled('hapus_foto')) {
            foreach ($request->hapus_foto as $fotoId) {
                $fotoLama = Galeri::where('sumber_id', $katalog->id)
                    ->where('kategori', 'katalog')
                    ->find($fotoId);

                if ($fotoLama) {
                    // Singkirkan berkas dari folder public/storage/katalog/
                    if (Storage::disk('public')->exists($fotoLama->path)) {
                        Storage::disk('public')->delete($fotoLama->path);
                    }
                    $fotoLama->delete();
                }
            }
        }

        // 3. Tambahkan beberapa foto produk baru jika ada berkas yang masuk
        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                $path = $this->simpanDenganWatermark($file);

                Galeri::create([
                    'sumber_id' => $katalog->id,
                    'path' => $path,
                    'nama_file' => uniqid().'_'.$file->getClientOriginalName(),
                    'kategori' => 'katalog',
                    'is_watermark' => true,
                ]);
            }
        }

        // 4. Catat riwayat perubahan ke tabel Log Audit Trail
        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Memperbarui data katalog produk: '.$katalog->nama_katalog,
            'waktu' => now(),
        ]);

        return redirect()->route('superadmin.kelola-katalog')->with('success', 'Katalog berhasil diperbarui.');
    }

    /**
     * Generate deskripsi barang katalog sanggar dengan bantuan AI (Gemini).
     */
    public function generateAiKatalog(Request $request)
    {
        set_time_limit(180);

        try {
            $request->validate([
                'nama_barang' => 'nullable|string|max:255',
                'nama_katalog' => 'nullable|string|max:255',
                'judul'       => 'nullable|string|max:255',
                'prompt'      => 'nullable|string|max:1000',
                'foto'        => 'required|array|min:1|max:5',
                'foto.*'      => 'image|mimes:jpeg,png,jpg,webp|max:2048',
            ], [
                'foto.required' => 'Foto barang katalog wajib diunggah',
                'foto.array'    => 'Foto barang katalog wajib diunggah',
                'foto.min'      => 'Foto barang katalog wajib diunggah',
                'foto.max'      => 'Maksimal 5 foto yang dapat dianalisis sekaligus',
                'foto.*.image'  => 'Format foto tidak sesuai',
                'foto.*.mimes'  => 'Format foto harus JPEG, PNG, JPG, atau WEBP',
                'foto.*.max'    => 'Foto katalog maksimal 2 MB per file',
            ]);

            $namaBarang = trim((string) (
                $request->input('nama_barang')
                ?: $request->input('nama_katalog')
                ?: $request->input('judul', '')
            ));
            $promptUser = trim((string) $request->input('prompt', ''));

            // 1. Ambil Referensi AI kategori busana & tari sebagai pembanding visual.
            $referensi = ReferensiTari::whereIn('kategori', ['busana', 'tari'])
                ->orderBy('nama_tari')
                ->get();

            $referensiTeks = '';
            $referensiVisualParts = [];

            if ($referensi->isNotEmpty()) {
                $referensiTeks .= "\n--- REFERENSI AI BUSANA & PROPERTI SANGGAR JEB ---\n"
                    . "Berikut kamus visual busana, mahkota, dan properti resmi milik Sanggar JEB (contoh: Mahkota Omprog, Kemben Beludru, Sampur).\n"
                    . "ATURAN PENCOCOKAN VISUAL:\n"
                    . "1. Bandingkan ciri visual pada [FOTO BARANG BARU...] (ornamen, ukiran, motif batik, warna, bahan, dan kelengkapan set) dengan setiap referensi di bawah ini.\n"
                    . "2. APABILA foto barang menunjukkan kecocokan visual, sebutkan jenis busana/properti serta istilah khasnya secara wajar.\n"
                    . "3. DILARANG menyalin deskripsi referensi secara mentah atau mengarang nama barang yang tidak sesuai foto.\n";

                foreach ($referensi as $index => $ref) {
                    $referensiTeks .= "\n=== REFERENSI " . ($index + 1) . ": {$ref->nama_tari} (Kategori: {$ref->kategori}) ===\n";

                    if (!empty($ref->nama_busana)) {
                        $referensiTeks .= "Nama Busana / Detail: {$ref->nama_busana}\n";
                    }
                    if (!empty($ref->gerakan_khas)) {
                        $referensiTeks .= "Keterangan / Penggunaan: {$ref->gerakan_khas}\n";
                    }
                    if (!empty($ref->filosofi)) {
                        $referensiTeks .= "Filosofi: {$ref->filosofi}\n";
                    }

                    if (!empty($ref->gambar_referensi) && Storage::disk('public')->exists($ref->gambar_referensi)) {
                        $encodedRef = $this->encodeImageForGemini(Storage::disk('public')->path($ref->gambar_referensi));

                        if ($encodedRef !== null) {
                            $referensiVisualParts[] = ['text' => "[GAMBAR REFERENSI VISUAL: {$ref->nama_tari}]"];
                            $referensiVisualParts[] = [
                                'inline_data' => [
                                    'mime_type' => $encodedRef['mime_type'],
                                    'data'      => $encodedRef['data'],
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

            // 3. Logika Judul / Nama Barang
            if (!empty($namaBarang)) {
                $instruksiJudul = "Gunakan nama barang berikut dan tampilkan di bagian paling atas menggunakan tag <h3>{$namaBarang}</h3> diikuti garis pemisah <hr>.";
            } else {
                $instruksiJudul = "Karena pengurus belum mengisi nama barang, buatkan 3 rekomendasi nama barang katalog yang menarik dan sesuai visual foto. Tampilkan di bagian paling atas menggunakan format:\n<h3>Rekomendasi Judul:</h3>\n<ul>\n<li>Nama barang alternatif 1</li>\n<li>Nama barang alternatif 2</li>\n<li>Nama barang alternatif 3</li>\n</ul>\n<hr>";
            }

            $instruksiTambahan = '';
            if (!empty($promptUser)) {
                $instruksiTambahan = "\nCatatan Khusus / Arahan Tambahan dari Pengurus:\n\"{$promptUser}\"\nPastikan seluruh arahan di atas terakomodasi secara akurat dalam deskripsi.\n";
            }

            // 4. Susun Prompt Final untuk Deskripsi Barang Katalog Sanggar
            $promptFinal = <<<PROMPT
    Kamu adalah penata busana dan properti Sanggar Seni Jiwa Etnik Blambangan (Sanggar Tari JEB), Banyuwangi. Analisis foto barang katalog yang dilampirkan, lalu susun deskripsi produk yang kaya tipografi HTML dan siap tayang di editor TinyMCE.

    {$instruksiJudul}
    {$instruksiTambahan}
    {$referensiTeks}

    FOKUS DESKRIPSI VISUAL:
    - Jelaskan jenis busana/properti pada foto secara detail.
    - Sebutkan ciri khas ornamen/ukiran/motif batik, perpaduan warna, dan bahan yang terlihat.
    - Gambarkan kesan estetika saat dikenakan di panggung.
    - Sebutkan kelengkapan set apabila terlihat jelas pada foto.
    - Jelaskan kecocokannya untuk pertunjukan tari tradisional/kreasi Banyuwangi.

    ATURAN LARANGAN KERAS (WAJIB DIPATUHI):
    1. DILARANG KERAS menyebutkan harga sewa/beli, nominal rupiah, atau kisaran biaya apa pun (karena informasi harga ditanyakan langsung oleh penyewa melalui WhatsApp).
    2. DILARANG KERAS menyebutkan status ketersediaan barang, jumlah stok, "ready stock", atau "tersedia" (karena kolom ketersediaan sudah disediakan terpisah di sistem).

    ATURAN TIPOGRAFI & FORMAT HTML (TINYMCE):
    1. Awali dengan blok judul sesuai instruksi di atas (tag <h3> diikuti <hr>).
    2. Paragraf pembuka WAJIB berupa <p> yang memperkenalkan barang secara menarik.
    3. Gunakan <strong>kata/frasa penting</strong> dan <em>istilah budaya/daerah</em> (misalnya <em>omprog</em>, <em>sampur</em>, <em>Gajah Oling</em>).
    4. Sajikan rincian dalam <ul><li><strong>Jenis:</strong> ...</li><li><strong>Ornamen & Motif:</strong> ...</li><li><strong>Warna:</strong> ...</li><li><strong>Kelengkapan:</strong> ...</li><li><strong>Penggunaan:</strong> ...</li></ul>.
    5. Tutup dengan paragraf <p> yang mengundang calon penyewa untuk bertanya lebih lanjut.
    6. Seluruh paragraf wajib dibungkus tag <p>. Keluarkan HANYA kode HTML murni tanpa blok markdown (```html) maupun penjelasan tambahan di luar deskripsi.
    PROMPT;

            $parts = [
                ['text' => $promptFinal],
            ];

            // 5a. Lampirkan Gambar Referensi Busana & Tari
            foreach ($referensiVisualParts as $visualPart) {
                $parts[] = $visualPart;
            }

            if (!empty($referensiVisualParts)) {
                $parts[] = ['text' => '[FOTO BARANG KATALOG BARU YANG HARUS DIANALISIS DAN DIDESKRIPSIKAN]'];
            }

            // 5b. Encode Gambar Barang Katalog Baru ke Multimodal Inline Data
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

            // 6. Daftar Model Fallback Aktif
            $modelList = [
                'gemini-3.8-flash',
                'gemini-3.6-flash',
                'gemini-3.5-flash',
                'gemini-3.5-flash-lite',
            ];

            $hasilGenerasi = null;
            $daftarError = [];

            foreach ($modelList as $model) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                $payloadModel = $payload;

                // Hindari thinkingBudget: 0 pada varian 'lite' agar tidak ditolak (400)
                if (str_contains($model, 'flash') && ! str_contains($model, 'lite')) {
                    $payloadModel['generationConfig']['thinkingConfig'] = [
                        'thinkingBudget' => 0,
                    ];
                }

                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(60)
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
                        $potonganError = \Illuminate\Support\Str::limit($response->body(), 180);
                        $daftarError[] = "{$model} ({$response->status()})";
                        \Illuminate\Support\Facades\Log::warning("Gemini {$model} gagal ({$response->status()}): {$potonganError}");
                    }
                } catch (\Throwable $e) {
                    $daftarError[] = "{$model} (Timeout)";
                    \Illuminate\Support\Facades\Log::error("Gagal terhubung ke {$model}: " . $e->getMessage());
                }
            }

            if (empty($hasilGenerasi)) {
                $ringkasanError = implode(', ', $daftarError);
                \Illuminate\Support\Facades\Log::error('Gemini gagal pada semua model: ' . $ringkasanError);

                $pesanUser = (str_contains($ringkasanError, '403') || str_contains($ringkasanError, '401'))
                    ? "Konfigurasi GEMINI_API_KEY ditolak oleh Google ({$ringkasanError})."
                    : "Server AI sedang sibuk/timeout ({$ringkasanError}), silakan klik Generate lagi.";

                return response()->json([
                    'success' => false,
                    'message' => $pesanUser,
                ], 503);
            }

            // 7. Bersihkan Sisa Wrapper Markdown Jika Masih Muncul
            $cleanText = preg_replace('/^```(?:html)?\s*|\s*```$/i', '', trim($hasilGenerasi));
            $content = trim($cleanText);

            // 8. Pisahkan rekomendasi nama barang dari isi deskripsi untuk radio button
            $titles = [];

            if (empty($namaBarang)
                && preg_match('/<h[1-6][^>]*>\s*Rekomendasi Judul(?:\s+Barang)?\s*:?\s*<\/h[1-6]>/i', $content, $headingMatch, PREG_OFFSET_CAPTURE)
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

                    $listEnd = $headingPos + strlen($headingText) + $listMatch[0][1] + strlen($listMatch[0][0]);
                    $before = substr($content, 0, $headingPos);
                    $after = substr($content, $listEnd);
                    $after = preg_replace('/^\s*(?:<hr\s*\/?>)?\s*/i', '', $after, 1);
                    $content = trim($before . $after);
                }
            }

            // Maksimal 3 nama unik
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
            \Illuminate\Support\Facades\Log::error('Gemini Generate Katalog Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server, silakan coba lagi atau tulis deskripsi secara manual',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $katalog = Katalog::with('galeri')->findOrFail($id);
        $namaKatalog = $katalog->nama_katalog;

        // 1. Sapu bersih seluruh berkas fisik gambar di folder lokal komputer sebelum baris record dihapus
        foreach ($katalog->galeri as $foto) {
            if (Storage::disk('public')->exists($foto->path)) {
                Storage::disk('public')->delete($foto->path);
            }
            $foto->delete();
        }

        // 2. Singkirkan data record dari tabel katalog utama
        $katalog->delete();

        // 3. Rekam jejak penghapusan barang ke Log Aktivitas
        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menghapus data katalog: '.$namaKatalog,
            'waktu' => now(),
        ]);

        return redirect()->route('superadmin.kelola-katalog')->with('success', 'Katalog beserta seluruh gambarnya berhasil dihapus.');
    }
}
