<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\DashboardAdminController;
use App\Http\Controllers\DashboardSuperadminController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengaturanSistemController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferensiTariController;
use App\Http\Controllers\UmumController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. HALAMAN UTAMA & PUBLIK (Folder: views/umum)
// =========================================================================
Route::get('/', [UmumController::class, 'index'])->name('home');
Route::get('/event', [UmumController::class, 'event'])->name('umum.event');
Route::get('/event/{id}', [UmumController::class, 'eventDetail'])->name('umum.event-detail');
Route::get('/berita', [UmumController::class, 'berita'])->name('umum.berita');
Route::get('/berita/{id}', [UmumController::class, 'beritaDetail'])->name('umum.berita-detail');
Route::get('/katalog', [UmumController::class, 'katalog'])->name('umum.katalog');
Route::get('/katalog/{id}', [UmumController::class, 'katalogDetail'])->name('umum.katalog-detail');
Route::get('/galeri', [UmumController::class, 'galeri'])->name('umum.galeri');
Route::get('/galeri/{id}', [UmumController::class, 'galeriDetail'])->name('umum.galeri-detail');
Route::get('/profil-sanggar', [UmumController::class, 'profil'])->name('umum.profil');
Route::get('/sitemap.xml', [SitemapController::class, 'index']);

// =========================================================================
// 2. AUTH & REDIRECTION ROLE
// =========================================================================
Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->peran === 'superadmin') {
        return redirect()->route('superadmin.dashboard');
    } elseif ($user->peran === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return abort(403, 'Akses peran tidak sah.');
})->middleware(['auth'])->name('dashboard');

// =========================================================================
// LUPA PASSWORD VIA OTP
// =========================================================================

Route::middleware('guest')->group(function () {
    // Step 1 – Tampilkan form email lupa password
    Route::get('/auth/forgot-password', [OtpController::class, 'showForgotForm'])
        ->name('otp.forgot.form');

    // Step 2 – Proses kirim OTP ke email
    Route::post('/auth/forgot-password', [OtpController::class, 'sendOtp'])
        ->name('otp.send');

    // Step 3 – Tampilkan form verifikasi OTP
    Route::get('/auth/verifikasi-otp', [OtpController::class, 'showVerifyForm'])
        ->name('otp.verify.form');

    // Step 4 – Proses verifikasi kode OTP
    Route::post('/auth/verifikasi-otp', [OtpController::class, 'verifyOtp'])
        ->name('otp.verify');

    // Step 5 – Tampilkan form reset password baru
    Route::get('/auth/reset-password', [OtpController::class, 'showResetForm'])
        ->name('otp.reset.form');

    // Step 6 – Simpan password baru
    Route::post('/auth/reset-password', [OtpController::class, 'resetPassword'])
        ->name('otp.reset');

    // Bonus – Kirim ulang OTP
    Route::post('/auth/resend-otp', [OtpController::class, 'resendOtp'])
        ->name('otp.resend');
});

// =========================================================================
// 3. ROUTE UNTUK ADMIN BIASA
// =========================================================================
Route::prefix('admin')->middleware(['admin.auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardAdminController::class, 'index'])->name('admin.dashboard');

    // Kelola Event
    Route::get('/kelola-event', [EventController::class, 'index'])->name('admin.kelola-event');
    Route::get('/kelola-event/tambah-event', [EventController::class, 'create'])->name('admin.tambah-event');
    Route::post('/kelola-event/store', [EventController::class, 'store'])->name('admin.store-event');
    Route::post('/kelola-event/generate-ai', [EventController::class, 'generateAiEvent'])->name('admin.event.generate-ai');
    Route::get('/event/edit/{id}', [EventController::class, 'edit'])->name('admin.edit-event');
    Route::put('/event/update/{id}', [EventController::class, 'update'])->name('admin.update-event');
    Route::delete('/event/hapus/{id}', [EventController::class, 'destroy'])->name('admin.hapus-event');

    // Kelola Katalog (Generate AI)
    Route::post('/kelola-katalog/generate-ai', [KatalogController::class, 'generateAiKatalog'])->name('admin.katalog.generate-ai');

    // Kelola Berita
    Route::get('/kelola-berita', [BeritaController::class, 'index'])->name('admin.kelola-berita');
    Route::get('/kelola-berita/tambah-berita', [BeritaController::class, 'create'])->name('admin.tambah-berita');
    Route::post('/kelola-berita/upload-gambar', [BeritaController::class, 'uploadGambar'])->name('admin.berita.upload-gambar');
    Route::post('/kelola-berita/store', [BeritaController::class, 'store'])->name('admin.store-berita');
    Route::get('/berita/edit/{id}', [BeritaController::class, 'edit'])->name('admin.edit-berita');
    Route::put('/berita/update/{id}', [BeritaController::class, 'update'])->name('admin.update-berita');
    Route::delete('/berita/hapus/{id}', [BeritaController::class, 'destroy'])->name('admin.hapus-berita');

    // Kelola Referensi AI (Tari, Event, Busana)
    Route::get('/kelola-referensi-tari', [ReferensiTariController::class, 'index'])->name('admin.kelola-referensi-tari');
    Route::get('/kelola-referensi-tari/tambah', [ReferensiTariController::class, 'create'])->name('admin.tambah-referensi-tari');
    Route::post('/kelola-referensi-tari/store', [ReferensiTariController::class, 'store'])->name('admin.store-referensi-tari');
    Route::get('/referensi-tari/edit/{id}', [ReferensiTariController::class, 'edit'])->name('admin.edit-referensi-tari');
    Route::put('/referensi-tari/update/{id}', [ReferensiTariController::class, 'update'])->name('admin.update-referensi-tari');
    Route::delete('/referensi-tari/hapus/{id}', [ReferensiTariController::class, 'destroy'])->name('admin.hapus-referensi-tari');

    // Kelola Profil Sanggar
    Route::get('/kelola-profil', [ProfilController::class, 'index'])->name('admin.kelola-profil');
    Route::get('/kelola-profil/edit-profil', [ProfilController::class, 'edit'])->name('admin.edit-profil');
    Route::put('/kelola-profil/update-profil', [ProfilController::class, 'update'])->name('admin.update-profil');
    Route::get('/kelola-profil/tambah-pengurus', [ProfilController::class, 'tambahPengurus'])->name('admin.tambah-pengurus');
    Route::post('/kelola-profil/store-pengurus', [ProfilController::class, 'storePengurus'])->name('admin.store-pengurus');
    Route::delete('/kelola-profil/hapus-pengurus/{id}', [ProfilController::class, 'hapusPengurus'])->name('admin.hapus-pengurus');
    Route::get('/kelola-profil/edit-pengurus/{id}', [ProfilController::class, 'editPengurus'])->name('admin.edit-pengurus');
    Route::put('/kelola-profil/update-pengurus/{id}', [ProfilController::class, 'updatePengurus'])->name('admin.update-pengurus');
    Route::get('/kelola-profil/tambah-pelatih', [ProfilController::class, 'tambahPelatih'])->name('admin.tambah-pelatih');
    Route::post('/kelola-profil/store-pelatih', [ProfilController::class, 'storePelatih'])->name('admin.store-pelatih');
    Route::delete('/kelola-profil/hapus-pelatih/{id}', [ProfilController::class, 'hapusPelatih'])->name('admin.hapus-pelatih');
    Route::get('/kelola-profil/edit-pelatih/{id}', [ProfilController::class, 'editPelatih'])->name('admin.edit-pelatih');
    Route::put('/kelola-profil/update-pelatih/{id}', [ProfilController::class, 'updatePelatih'])->name('admin.update-pelatih');
    Route::get('/kelola-profil/tambah-anggota', [ProfilController::class, 'tambahAnggota'])->name('admin.tambah-anggota');
    Route::post('/kelola-profil/store-anggota', [ProfilController::class, 'storeAnggota'])->name('admin.store-anggota');
    Route::delete('/kelola-profil/hapus-anggota/{id}', [ProfilController::class, 'hapusAnggota'])->name('admin.hapus-anggota');
    Route::get('/kelola-profil/edit-anggota/{id}', [ProfilController::class, 'editAnggota'])->name('admin.edit-anggota');
    Route::put('/kelola-profil/update-anggota/{id}', [ProfilController::class, 'updateAnggota'])->name('admin.update-anggota');


    // Pengaturan
    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('admin.pengaturan');
    Route::put('/pengaturan/update-profil', [PengaturanController::class, 'updateProfil'])->name('admin.pengaturan.update-profil');
    Route::put('/pengaturan/update-password', [PengaturanController::class, 'updatePassword'])->name('admin.pengaturan.update-password');

});

// =========================================================================
// ERROR POPUP ROUTES (bisa diakses tanpa login)
// =========================================================================
Route::get('/error/akses', function () {
    return view('error.akses');
})->name('error.akses');

Route::get('/error/server', function () {
    return view('error.server');
})->name('error.server');

Route::get('/error/path', function () {
    return view('error.path');
})->name('error.path');

// =========================================================================
// 4. ROUTE UNTUK SUPER ADMIN
// =========================================================================
Route::prefix('superadmin')->middleware(['superadmin.auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardSuperadminController::class, 'index'])->name('superadmin.dashboard');

    // Kelola Admin
    Route::get('/kelola-admin', [AdminController::class, 'index'])->name('superadmin.kelola-admin');
    Route::get('/kelola-admin/tambah-admin', [AdminController::class, 'create'])->name('superadmin.tambah-admin');
    Route::post('/kelola-admin/store', [AdminController::class, 'store'])->name('superadmin.store-admin');
    Route::get('/admin/edit/{id}', [AdminController::class, 'edit'])->name('superadmin.edit-admin');
    Route::put('/admin/update/{id}', [AdminController::class, 'update'])->name('superadmin.update-admin');
    Route::delete('/admin/hapus/{id}', [AdminController::class, 'destroy'])->name('superadmin.hapus-admin');

    // Kelola Katalog
    Route::get('/kelola-katalog', [KatalogController::class, 'index'])->name('superadmin.kelola-katalog');
    Route::get('/kelola-katalog/tambah-katalog', [KatalogController::class, 'create'])->name('superadmin.tambah-katalog');
    Route::post('/kelola-katalog/store', [KatalogController::class, 'store'])->name('superadmin.store-katalog');
    Route::get('/katalog/edit/{id}', [KatalogController::class, 'edit'])->name('superadmin.edit-katalog');
    Route::put('/katalog/update/{id}', [KatalogController::class, 'update'])->name('superadmin.update-katalog');
    Route::delete('/katalog/hapus/{id}', [KatalogController::class, 'destroy'])->name('superadmin.hapus-katalog');
    Route::post('/kelola-katalog/generate-ai', [KatalogController::class, 'generateAiKatalog'])->name('superadmin.katalog.generate-ai');

    // Kelola Event
    Route::get('/kelola-event', [EventController::class, 'index'])->name('superadmin.kelola-event');
    Route::get('/kelola-event/tambah-event', [EventController::class, 'create'])->name('superadmin.tambah-event');
    Route::post('/kelola-event/store', [EventController::class, 'store'])->name('superadmin.store-event');
    Route::post('/kelola-event/generate-ai', [EventController::class, 'generateAiEvent'])->name('superadmin.event.generate-ai');
    Route::get('/event/edit/{id}', [EventController::class, 'edit'])->name('superadmin.edit-event');
    Route::put('/event/update/{id}', [EventController::class, 'update'])->name('superadmin.update-event');
    Route::delete('/event/hapus/{id}', [EventController::class, 'destroy'])->name('superadmin.hapus-event');

    // Kelola Berita
    Route::get('/kelola-berita', [BeritaController::class, 'index'])->name('superadmin.kelola-berita');
    Route::get('/kelola-berita/tambah-berita', [BeritaController::class, 'create'])->name('superadmin.tambah-berita');
    Route::post('/kelola-berita/upload-gambar', [BeritaController::class, 'uploadGambar'])->name('superadmin.berita.upload-gambar');
    Route::post('/kelola-berita/store', [BeritaController::class, 'store'])->name('superadmin.store-berita');
    Route::get('/berita/edit/{id}', [BeritaController::class, 'edit'])->name('superadmin.edit-berita');
    Route::put('/berita/update/{id}', [BeritaController::class, 'update'])->name('superadmin.update-berita');
    Route::delete('/berita/hapus/{id}', [BeritaController::class, 'destroy'])->name('superadmin.hapus-berita');

    // Kelola Referensi AI (Tari, Event, Busana)
    Route::get('/kelola-referensi-tari', [ReferensiTariController::class, 'index'])->name('superadmin.kelola-referensi-tari');
    Route::get('/kelola-referensi-tari/tambah', [ReferensiTariController::class, 'create'])->name('superadmin.tambah-referensi-tari');
    Route::post('/kelola-referensi-tari/store', [ReferensiTariController::class, 'store'])->name('superadmin.store-referensi-tari');
    Route::get('/referensi-tari/edit/{id}', [ReferensiTariController::class, 'edit'])->name('superadmin.edit-referensi-tari');
    Route::put('/referensi-tari/update/{id}', [ReferensiTariController::class, 'update'])->name('superadmin.update-referensi-tari');
    Route::delete('/referensi-tari/hapus/{id}', [ReferensiTariController::class, 'destroy'])->name('superadmin.hapus-referensi-tari');

    // Kelola Profil Sanggar
    Route::get('/kelola-profil', [ProfilController::class, 'index'])->name('superadmin.kelola-profil');
    Route::get('/kelola-profil/edit-profil', [ProfilController::class, 'edit'])->name('superadmin.edit-profil');
    Route::put('/kelola-profil/update-profil', [ProfilController::class, 'update'])->name('superadmin.update-profil');
    Route::get('/kelola-profil/tambah-pengurus', [ProfilController::class, 'tambahPengurus'])->name('superadmin.tambah-pengurus');
    Route::post('/kelola-profil/store-pengurus', [ProfilController::class, 'storePengurus'])->name('superadmin.store-pengurus');
    Route::delete('/kelola-profil/hapus-pengurus/{id}', [ProfilController::class, 'hapusPengurus'])->name('superadmin.hapus-pengurus');
    Route::get('/kelola-profil/edit-pengurus/{id}', [ProfilController::class, 'editPengurus'])->name('superadmin.edit-pengurus');
    Route::put('/kelola-profil/update-pengurus/{id}', [ProfilController::class, 'updatePengurus'])->name('superadmin.update-pengurus');
    Route::get('/kelola-profil/tambah-pelatih', [ProfilController::class, 'tambahPelatih'])->name('superadmin.tambah-pelatih');
    Route::post('/kelola-profil/store-pelatih', [ProfilController::class, 'storePelatih'])->name('superadmin.store-pelatih');
    Route::delete('/kelola-profil/hapus-pelatih/{id}', [ProfilController::class, 'hapusPelatih'])->name('superadmin.hapus-pelatih');
    Route::get('/kelola-profil/edit-pelatih/{id}', [ProfilController::class, 'editPelatih'])->name('superadmin.edit-pelatih');
    Route::put('/kelola-profil/update-pelatih/{id}', [ProfilController::class, 'updatePelatih'])->name('superadmin.update-pelatih');
    Route::get('/kelola-profil/tambah-anggota', [ProfilController::class, 'tambahAnggota'])->name('superadmin.tambah-anggota');
    Route::post('/kelola-profil/store-anggota', [ProfilController::class, 'storeAnggota'])->name('superadmin.store-anggota');
    Route::delete('/kelola-profil/hapus-anggota/{id}', [ProfilController::class, 'hapusAnggota'])->name('superadmin.hapus-anggota');
    Route::get('/kelola-profil/edit-anggota/{id}', [ProfilController::class, 'editAnggota'])->name('superadmin.edit-anggota');
    Route::put('/kelola-profil/update-anggota/{id}', [ProfilController::class, 'updateAnggota'])->name('superadmin.update-anggota');

    // Pengaturan Sistem
    Route::get('/pengaturan-sistem', [PengaturanSistemController::class, 'index'])->name('superadmin.pengaturan-sistem.index');
    Route::get('/pengaturan-sistem/edit', [PengaturanSistemController::class, 'edit'])->name('superadmin.pengaturan-sistem.edit');
    Route::put('/pengaturan-sistem/update', [PengaturanSistemController::class, 'update'])->name('superadmin.pengaturan-sistem.update');

    // Backup & Restore
    Route::post('/pengaturan-sistem/backup', [PengaturanSistemController::class, 'backupManual'])->name('superadmin.pengaturan-sistem.backup');
    Route::post('/pengaturan-sistem/restore', [PengaturanSistemController::class, 'restoreDatabase'])->name('superadmin.pengaturan-sistem.restore');
    Route::get('/pengaturan-sistem/download/{filename}', [PengaturanSistemController::class, 'downloadBackup'])->name('superadmin.pengaturan-sistem.download');
    Route::delete('/pengaturan-sistem/hapus/{filename}', [PengaturanSistemController::class, 'hapusBackup'])->name('superadmin.pengaturan-sistem.hapus');

    // Pengaturan
    Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('superadmin.pengaturan');
    Route::put('/pengaturan/update-profil', [PengaturanController::class, 'updateProfil'])->name('superadmin.pengaturan.update-profil');
    Route::put('/pengaturan/update-password', [PengaturanController::class, 'updatePassword'])->name('superadmin.pengaturan.update-password');

    // Log Aktivitas
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('superadmin.log-aktivitas');
});

// =========================================================================
// BAWAAN BREEZE (JANGAN DIHAPUS)
// =========================================================================
Route::middleware(['auth'])->group(function () {
    Route::get('/profil/edit', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil/edit', [ProfilController::class, 'update'])->name('profil.update');
    Route::delete('/profil/edit', [ProfilController::class, 'destroy'])->name('profil.destroy');

    // Profil akun pengguna (Breeze)
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile/edit', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/edit', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/upload-gambar-berita', [BeritaController::class, 'uploadGambar'])->name('berita.upload-gambar');
    Route::post('/generate-ai-berita', [BeritaController::class, 'generateAiBerita'])->name('generate.ai.berita');
    Route::get('/cek-gemini-model', function () {
        $apiKey = config('services.gemini.key');
        $response = \Illuminate\Support\Facades\Http::get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");
        return $response->json();
    });
});

require __DIR__ . '/auth.php';
