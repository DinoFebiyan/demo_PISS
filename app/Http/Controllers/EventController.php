<?php

namespace App\Http\Controllers;

use App\Helpers\DatabaseHelper;
use App\Helpers\SanitizeHelper;
use App\Helpers\UploadHelper;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\LogAktivitas;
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