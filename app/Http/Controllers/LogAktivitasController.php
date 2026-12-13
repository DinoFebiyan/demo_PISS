<?php

namespace App\Http\Controllers;

use App\Helpers\DatabaseHelper;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;

class LogAktivitasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $types = $request->input('tipe', []); // Array penampung filter checkbox popup ("menambahkan", "memperbarui", "menghapus")

        $query = LogAktivitas::with('user');

        // 1. Global Search (Mencari teks aktivitas dan nama user aktor log)
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('aktivitas', DatabaseHelper::likeOperator(), '%'.$search.'%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', DatabaseHelper::likeOperator(), '%'.$search.'%');
                    });
            });
        }

        // 2. Multi-Filter Jenis Operasi Data (Looping string keyword)
        if (! empty($types)) {
            $query->where(function ($q) use ($types) {
                foreach ($types as $type) {
                    $q->orWhere('aktivitas', DatabaseHelper::likeOperator(), '%'.$type.'%');
                }
            });
        }

        // Jalankan pagination
        $logs = $query->latest()->paginate(15)->withQueryString();
        $logs->withPath(route('superadmin.log-aktivitas'));
        // FIX SINKRONISASI VARIABEL: Menggunakan nama variabel persis sesuai yang diminta code view Blade Anda
        $totalaktivitas = LogAktivitas::count();
        $tambahaktivitas = LogAktivitas::where('aktivitas', DatabaseHelper::likeOperator(), '%Menambahkan%')->count();
        $editaktivitas = LogAktivitas::where('aktivitas', DatabaseHelper::likeOperator(), '%Memperbarui%')->count();
        $hapusaktivitas = LogAktivitas::where('aktivitas', DatabaseHelper::likeOperator(), '%Menghapus%')->count();

        return view('kelola.log_aktivitas.indexSuperadmin', compact(
            'logs',
            'totalaktivitas',
            'tambahaktivitas',
            'editaktivitas',
            'hapusaktivitas'
        ));
    }
}
