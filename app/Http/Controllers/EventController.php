<?php

namespace App\Http\Controllers;

use App\Helpers\DatabaseHelper;
use App\Helpers\SanitizeHelper;
use App\Helpers\UploadHelper;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\LogAktivitas;
use App\Models\ReferensiTari;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class EventController extends Controller
{
    /**
     * Method privat untuk memproses gambar dan menambahkan watermark.
     */
    private function simpanDenganWatermark($file)
    {
        $manager = new ImageManager(new Driver());

        $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();


        //  Baca gambar untuk diberi watermark
        $image = $manager->read($file->getRealPath());
        $watermark = $manager->read(public_path('img/watermark/logo-jeb.png'));

        // Skala ukuran watermark
        $watermark->scale(width: 500);

        // Tempatkan watermark di tengah
        $image->place($watermark, 'center');

        // Pastikan direktori event/watermark sudah dibuat secara manual atau via script
        // agar proses save() dari Intervention tidak gagal (Permission/Not Found).
        $image->save(Storage::disk('public')->path('event/' . $filename));  

        return 'event/' . $filename;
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
        $search = $request->input('search');
        $statuses = $request->input('status', []); // Array status checkbox

        $query = Event::with(['user', 'galeri']);

        // 1. Logika Global Search Multi Kolom
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', DatabaseHelper::likeOperator(), '%' . $search . '%')
                    ->orWhere('lokasi', DatabaseHelper::likeOperator(), '%' . $search . '%')
                    ->orWhere('kategori', DatabaseHelper::likeOperator(), '%' . $search . '%')
                    ->orWhere('deskripsi', DatabaseHelper::likeOperator(), '%' . $search . '%');
            });
        }

        // 2. Logika Multi-Filter Checkbox Status
        if (! empty($statuses)) {
            $query->where(function ($q) use ($statuses) {
                if (in_array('selesai', $statuses)) {
                    $q->orWhere('status', 'selesai');
                }
                if (in_array('belum selesai', $statuses)) {
                    $q->orWhere(function ($sub) {
                        $sub->where('status', 'belum selesai')
                            ->where('tanggal', '>=', now()->toDateString());
                    });
                }
                if (in_array('terlambat', $statuses)) {
                    $q->orWhere(function ($sub) {
                        $sub->where('status', 'belum selesai')
                            ->where('tanggal', '<', now()->toDateString());
                    });
                }
            });
        }

        $events = $query->latest()->paginate(10)->withQueryString();
        $events->withPath(route('umum.event'));
        // Menghitung data statistik real data tanpa filter
        $totalEvent = Event::count();
        $selesai = Event::where('status', 'selesai')->count();
        
        // Belum Selesai (yang belum lewat tanggal)
        $belumSelesai = Event::where('status', 'belum selesai')
            ->where('tanggal', '>=', now()->toDateString())
            ->count();

        // Terlambat (belum selesai & tanggal sudah lewat)
        $terlambat = Event::where('status', 'belum selesai')
            ->where('tanggal', '<', now()->toDateString())
            ->count();

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return view('kelola.event.indexSuperadmin', compact('events', 'totalEvent', 'selesai', 'belumSelesai', 'terlambat'));
        } elseif ($role === 'admin') {
            return view('kelola.event.indexAdmin', compact('events', 'totalEvent', 'selesai', 'belumSelesai', 'terlambat'));
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('kelola.event.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'jam' => 'required',
            'lokasi' => 'required|string',
            'kategori' => 'required|in:Latihan,Pertunjukan,Pelatihan,Lainnya',
            'status' => 'required|in:selesai,belum selesai',
            'foto' => 'nullable|array',
            'foto.*' => 'image|mimes:jpeg,png,jpg|max:4096',
        ]);

        $request->merge(['deskripsi' => SanitizeHelper::sanitize($request->deskripsi)]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                if (! UploadHelper::isImageMimeValid($file)) {
                    return back()->withErrors(['foto' => 'Salah satu file bukan gambar yang valid.']);
                }
            }
        }

        $event = Event::create([
            'nama' => $request->nama,
            'deskripsi' => $request->deskripsi ?? '-',
            'tanggal' => $request->tanggal,
            'jam' => $request->jam,
            'lokasi' => $request->lokasi,
            'kategori' => $request->kategori,
            'status' => $request->status,
            'user_id' => Auth::id(),
        ]);

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                $path = $this->simpanDenganWatermark($file);

                Galeri::create([
                    'sumber_id' => $event->id,
                    'path' => $path,
                    'nama_file' => uniqid() . '_' . $file->getClientOriginalName(),
                    'kategori' => 'event',
                    'is_watermark' => true,
                ]);
            }
        }

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan event baru: ' . $request->nama,
            'waktu' => now(),
        ]);

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return redirect()->route('superadmin.kelola-event')->with('success', 'Event berhasil ditambahkan dengan multi-foto.');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.kelola-event')->with('success', 'Event berhasil ditambahkan dengan multi-foto.');
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        return redirect()->route('superadmin.kelola-event')->with('error', 'Halaman detail tidak tersedia.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $event = Event::with('galeri')->findOrFail($id);

        return view('kelola.event.update', compact('event'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'jam' => 'required',
            'lokasi' => 'required|string',
            'kategori' => 'required|in:Latihan,Pertunjukan,Pelatihan,Lainnya',
            'status' => 'required|in:selesai,belum selesai',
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

        $event->update([
            'nama' => $request->nama,
            'deskripsi' => $request->deskripsi ?? $event->deskripsi,
            'tanggal' => $request->tanggal,
            'jam' => $request->jam,
            'lokasi' => $request->lokasi,
            'kategori' => $request->kategori,
            'status' => $request->status,
        ]);

        if ($request->filled('hapus_foto')) {
            foreach ($request->hapus_foto as $fotoId) {
                $fotoLama = Galeri::where('sumber_id', $event->id)
                    ->where('kategori', 'event')
                    ->find($fotoId);

                if ($fotoLama) {
                    if (Storage::disk('public')->exists($fotoLama->path)) {
                        Storage::disk('public')->delete($fotoLama->path);
                    }
                    
                    // Opsional: Hapus juga file aslinya jika ingin menghemat ruang server
                    // $pathAsli = str_replace('watermark', 'asli', $fotoLama->path);
                    // if (Storage::disk('public')->exists($pathAsli)) {
                    //     Storage::disk('public')->delete($pathAsli);
                    // }

                    $fotoLama->delete();
                }
            }
        }

        if ($request->hasFile('foto')) {
            foreach ($request->file('foto') as $file) {
                // Menggunakan fungsi pembuat watermark
                $path = $this->simpanDenganWatermark($file);

                Galeri::create([
                    'sumber_id' => $event->id,
                    'path' => $path,
                    'nama_file' => uniqid() . '_' . $file->getClientOriginalName(),
                    'kategori' => 'event',
                    'is_watermark' => true,
                ]);
            }
        }

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Memperbarui data event: ' . $event->nama,
            'waktu' => now(),
        ]);

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return redirect()->route('superadmin.kelola-event')->with('success', 'Event berhasil diperbarui.');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.kelola-event')->with('success', 'Event berhasil diperbarui.');
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }

    /**
     * Generate draf pamflet/pengumuman event sanggar dengan bantuan AI (Gemini).
     */
    public function generateAiEvent(Request $request)
    {
        set_time_limit(180);

        try {
            $request->validate([
                'nama_event' => 'nullable|string|max:255',
                'judul'      => 'nullable|string|max:255',
                'prompt'     => 'nullable|string|max:1000',
                'foto'       => 'required|array|min:1|max:5',
                'foto.*'     => 'image|mimes:jpeg,png,jpg,webp|max:2048',
            ], [
                'foto.required' => 'Foto pamflet event wajib diunggah',
                'foto.array'    => 'Foto pamflet event wajib diunggah',
                'foto.min'      => 'Foto pamflet event wajib diunggah',
                'foto.max'      => 'Maksimal 5 foto yang dapat dianalisis sekaligus',
                'foto.*.image'  => 'Format foto tidak sesuai',
                'foto.*.mimes'  => 'Format foto harus JPEG, PNG, JPG, atau WEBP',
                'foto.*.max'    => 'Foto event maksimal 2 MB per file',
            ]);

            $namaEvent  = trim((string) ($request->input('nama_event') ?: $request->input('judul', '')));
            $promptUser = trim((string) $request->input('prompt', ''));

            // 1. Ambil Referensi AI kategori event & tari sebagai konteks tambahan.
            $referensi = ReferensiTari::whereIn('kategori', ['event', 'tari'])
                ->orderBy('nama_tari')
                ->get();

            $referensiTeks = '';
            $referensiVisualParts = [];

            if ($referensi->isNotEmpty()) {
                $referensiTeks .= "\n--- REFERENSI AI SANGGAR JEB (EVENT & TARI) ---\n"
                    . "Gunakan referensi ini sebagai sumber istilah budaya, nama tarian, busana, dan gaya promosi budaya Sanggar JEB.\n"
                    . "ATURAN REFERENSI:\n"
                    . "- DILARANG menyalin isi referensi secara mentah.\n"
                    . "- DILARANG mengarang fakta yang tidak tertulis pada pamflet maupun catatan pengurus.\n"
                    . "- Gunakan hanya untuk memperkaya diksi dan konteks budaya.\n";

                foreach ($referensi as $index => $ref) {
                    $referensiTeks .= "\n=== REFERENSI " . ($index + 1) . ": {$ref->nama_tari} (Kategori: {$ref->kategori}) ===\n";

                    if (!empty($ref->nama_busana)) {
                        $referensiTeks .= "Nama Busana / Detail: {$ref->nama_busana}\n";
                    }
                    if (!empty($ref->gerakan_khas)) {
                        $referensiTeks .= "Keterangan / Gerakan: {$ref->gerakan_khas}\n";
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

            // 3. Logika Judul yang Konsisten
            if (!empty($namaEvent)) {
                $instruksiJudul = "Gunakan nama/judul event berikut dan tampilkan di bagian paling atas menggunakan tag <h3>{$namaEvent}</h3> diikuti garis pemisah <hr>.";
            } else {
                $instruksiJudul = "Karena pengurus belum mengisi nama/judul event, buatkan 3 rekomendasi judul event yang menarik, promosi budaya, dan memuat nama acara/festival jika terbaca pada pamflet. Tampilkan di bagian paling atas menggunakan format:\n<h3>Rekomendasi Judul:</h3>\n<ul>\n<li>Judul alternatif 1</li>\n<li>Judul alternatif 2</li>\n<li>Judul alternatif 3</li>\n</ul>\n<hr>";
            }

            $instruksiTambahan = '';
            if (!empty($promptUser)) {
                $instruksiTambahan = "\nCatatan Khusus / Arahan Tambahan dari Pengurus:\n\"{$promptUser}\"\nPastikan seluruh arahan di atas terakomodasi secara akurat dalam pengumuman.\n";
            }

            // 4. Susun Prompt Final untuk Pamflet / Pengumuman Event Sanggar
            $promptFinal = <<<PROMPT
    Kamu adalah penulis konten promosi budaya untuk Sanggar Seni Jiwa Etnik Blambangan (Sanggar Tari JEB), Banyuwangi. Analisis gambar pamflet/pengumuman event sanggar yang dilampirkan, lalu susun narasi pengumuman event yang kaya tipografi HTML dan siap tayang di editor TinyMCE.

    {$instruksiJudul}
    {$instruksiTambahan}
    {$referensiTeks}

    TUGAS UTAMA — BACA & EKSTRAK PAMFLET:
    1. BACA dan EKSTRAK seluruh teks penting dari gambar pamflet yang diunggah: nama acara/festival, tanggal pelaksanaan, lokasi/tempat, kategori lomba/peserta, biaya pendaftaran (jika tertulis di pamflet), batas pendaftaran, benefit/hadiah, tautan pendaftaran, dan nomor narahubung/CP.
    2. Tuliskan hanya informasi yang benar-benar terbaca pada pamflet atau tertulis pada catatan pengurus. ABSTRAKSI/PENGARANGAN tanggal, harga, atau kontak DILARANG KERAS.
    3. Gunakan gaya bahasa promosi budaya yang antusias, rapi, informatif, dan ramah pembaca.

    ATURAN TIPOGRAFI & FORMAT HTML (TINYMCE):
    1. Awali dengan blok judul sesuai instruksi di atas (tag <h3> diikuti <hr>).
    2. Paragraf pembuka WAJIB berupa <p> yang merangkum acara secara antusias (nama acara, penyelenggara, dan ajakan).
    3. Gunakan <strong>kata/frasa penting</strong> dan <em>istilah budaya/daerah</em> (misalnya <em>Gandrung</em>, <em>seblang</em>, <em>sampur</em>).
    4. Sajikan rincian pelaksanaan dalam daftar poin: <ul><li><strong>Nama Acara:</strong> ...</li><li><strong>Tanggal Pelaksanaan:</strong> ...</li><li><strong>Tempat:</strong> ...</li><li><strong>Batas Pendaftaran:</strong> ...</li><li><strong>Kategori Lomba/Peserta:</strong> ...</li><li><strong>Biaya Pendaftaran:</strong> ...</li><li><strong>Benefit/Hadiah:</strong> ...</li><li><strong>Link Pendaftaran:</strong> ...</li><li><strong>Narahubung (CP):</strong> ...</li></ul>
    5. Hanya tampilkan poin yang memang tersedia datanya. Jika sebuah informasi tidak tertulis/terbaca, JANGAN mengarang baris tersebut.
    6. Tutup dengan paragraf ajakan <p> yang hangat kepada calon peserta/penonton.
    7. Seluruh paragraf wajib dibungkus tag <p>. Keluarkan HANYA kode HTML murni tanpa blok markdown (```html) maupun penjelasan tambahan di luar pengumuman.
    PROMPT;

            $parts = [
                ['text' => $promptFinal],
            ];

            // 5a. Lampirkan Gambar Referensi Visual (event & tari)
            foreach ($referensiVisualParts as $visualPart) {
                $parts[] = $visualPart;
            }

            if (!empty($referensiVisualParts)) {
                $parts[] = ['text' => '[GAMBAR PAMFLET / PENGUMUMAN EVENT BARU YANG HARUS DIANALISIS]'];
            }

            // 5b. Encode Gambar Pamflet Event Baru ke Multimodal Inline Data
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

            // 8. Pisahkan rekomendasi judul dari isi pengumuman untuk radio button
            $titles = [];

            if (empty($namaEvent)
                && preg_match('/<h[1-6][^>]*>\s*Rekomendasi Judul(?:\s+Event)?\s*:?\s*<\/h[1-6]>/i', $content, $headingMatch, PREG_OFFSET_CAPTURE)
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
            \Illuminate\Support\Facades\Log::error('Gemini Generate Event Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server, silakan coba lagi atau tulis event secara manual',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $event = Event::with('galeri')->findOrFail($id);
        $namaEvent = $event->nama;

        foreach ($event->galeri as $foto) {
            if (Storage::disk('public')->exists($foto->path)) {
                Storage::disk('public')->delete($foto->path);
            }
            
            // Opsional: Hapus file asli saat event dihapus
            // $pathAsli = str_replace('watermark', 'asli', $foto->path);
            // if (Storage::disk('public')->exists($pathAsli)) {
            //     Storage::disk('public')->delete($pathAsli);
            // }

            $foto->delete();
        }

        $event->delete();

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menghapus event: ' . $namaEvent,
            'waktu' => now(),
        ]);

        $role = auth()->user()->peran;

        if ($role === 'superadmin') {
            return redirect()->route('superadmin.kelola-event')->with('success', 'Event beserta seluruh gambarnya berhasil dihapus.');
        } elseif ($role === 'admin') {
            return redirect()->route('admin.kelola-event')->with('success', 'Event beserta seluruh gambarnya berhasil dihapus.');
        } else {
            abort(403, 'Anda tidak memiliki akses.');
        }
    }
}