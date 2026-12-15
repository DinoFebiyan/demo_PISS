<?php

namespace App\Http\Controllers;

use App\Helpers\DatabaseHelper;
use App\Helpers\UploadHelper;
use App\Models\LogAktivitas;
use App\Models\ReferensiTari;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ReferensiTariController extends Controller
{
    private function routePrefix(): string
    {
        return Auth::check() && Auth::user()->peran === 'superadmin' ? 'superadmin' : 'admin';
    }

    private function simpanGambar($file): string
    {
        $filename = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();

        Storage::disk('public')->putFileAs('referensi-tari', $file, $filename);

        return 'referensi-tari/'.$filename;
    }

    private function hapusGambar(?string $path): void
    {
        if (! empty($path) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = ReferensiTari::query();

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $like = DatabaseHelper::likeOperator();
                $q->where('nama_tari', $like, '%'.$search.'%')
                    ->orWhere('kategori', $like, '%'.$search.'%')
                    ->orWhere('nama_busana', $like, '%'.$search.'%')
                    ->orWhere('gerakan_khas', $like, '%'.$search.'%')
                    ->orWhere('filosofi', $like, '%'.$search.'%');
            });
        }

        $referensi = $query->orderBy('nama_tari')->paginate(10)->withQueryString();
        $routePrefix = $this->routePrefix();
        $layout = $routePrefix === 'superadmin' ? 'layouts.superadmin' : 'layouts.admin';

        return view('kelola.referensi_tari.index', compact('referensi', 'routePrefix', 'layout'));
    }

    public function create()
    {
        $routePrefix = $this->routePrefix();

        return view('kelola.referensi_tari.create', compact('routePrefix'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_tari' => 'required|string|max:255',
            'kategori' => 'nullable|in:tari,event,busana',
            'gambar_referensi' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'nama_busana' => 'nullable|string',
            'gerakan_khas' => 'nullable|string',
            'filosofi' => 'nullable|string',
        ]);

        $data['kategori'] = $data['kategori'] ?? 'tari';

        if ($request->hasFile('gambar_referensi')) {
            $file = $request->file('gambar_referensi');

            if (! UploadHelper::isImageMimeValid($file, ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'])) {
                return back()->withErrors(['gambar_referensi' => 'Berkas gambar tidak valid.'])->withInput();
            }

            $data['gambar_referensi'] = $this->simpanGambar($file);
        }

        $referensi = ReferensiTari::create($data);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan referensi AI: '.$referensi->nama_tari,
            'waktu' => now(),
        ]);

        return redirect()->route($this->routePrefix().'.kelola-referensi-tari')
            ->with('success', 'Referensi AI berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $referensi = ReferensiTari::findOrFail($id);
        $routePrefix = $this->routePrefix();

        return view('kelola.referensi_tari.update', compact('referensi', 'routePrefix'));
    }

    public function update(Request $request, $id)
    {
        $referensi = ReferensiTari::findOrFail($id);

        $data = $request->validate([
            'nama_tari' => 'required|string|max:255',
            'kategori' => 'nullable|in:tari,event,busana',
            'gambar_referensi' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'nama_busana' => 'nullable|string',
            'gerakan_khas' => 'nullable|string',
            'filosofi' => 'nullable|string',
        ]);

        $data['kategori'] = $data['kategori'] ?? $referensi->kategori ?? 'tari';

        if ($request->hasFile('gambar_referensi')) {
            $file = $request->file('gambar_referensi');

            if (! UploadHelper::isImageMimeValid($file, ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'])) {
                return back()->withErrors(['gambar_referensi' => 'Berkas gambar tidak valid.'])->withInput();
            }

            $this->hapusGambar($referensi->gambar_referensi);
            $data['gambar_referensi'] = $this->simpanGambar($file);
        } elseif ($request->boolean('hapus_gambar')) {
            $this->hapusGambar($referensi->gambar_referensi);
            $data['gambar_referensi'] = null;
        }

        $referensi->update($data);

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Memperbarui referensi AI: '.$referensi->nama_tari,
            'waktu' => now(),
        ]);

        return redirect()->route($this->routePrefix().'.kelola-referensi-tari')
            ->with('success', 'Referensi AI berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $referensi = ReferensiTari::findOrFail($id);
        $namaTari = $referensi->nama_tari;

        $this->hapusGambar($referensi->gambar_referensi);
        $referensi->delete();

        LogAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menghapus referensi AI: '.$namaTari,
            'waktu' => now(),
        ]);

        return redirect()->route($this->routePrefix().'.kelola-referensi-tari')
            ->with('success', 'Referensi AI berhasil dihapus.');
    }
}
