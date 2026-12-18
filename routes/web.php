<?php

use App\Http\Controllers\RaporObePdfController;
use App\Livewire\Auth\Login;
use App\Livewire\CapaianAngkatan\Index as CapaianAngkatanIndex;
use App\Livewire\Cpl\Create as CplCreate;
use App\Livewire\Cpl\Edit as CplEdit;
use App\Livewire\Cpl\Index as CplIndex;
use App\Livewire\Cpmk\Create as CpmkCreate;
use App\Livewire\Cpmk\DosenIndex as CpmkDosenIndex;
use App\Livewire\Cpmk\Edit as CpmkEdit;
use App\Livewire\Cpmk\Index as CpmkIndex;
use App\Livewire\Dashboard;
use App\Livewire\Dosen\Create as DosenCreate;
use App\Livewire\Dosen\Edit as DosenEdit;
use App\Livewire\Dosen\Index as DosenIndex;
use App\Livewire\Kelas\Create as KelasCreate;
use App\Livewire\Kelas\Edit as KelasEdit;
use App\Livewire\Kelas\Index as KelasIndex;
use App\Livewire\Mahasiswa\Create as MahasiswaCreate;
use App\Livewire\Mahasiswa\Edit as MahasiswaEdit;
use App\Livewire\Mahasiswa\Index as MahasiswaIndex;
use App\Livewire\MataKuliah\Create as MataKuliahCreate;
use App\Livewire\MataKuliah\Edit as MataKuliahEdit;
use App\Livewire\MataKuliah\Index as MataKuliahIndex;
use App\Livewire\Nilai\Edit as NilaiEdit;
use App\Livewire\Nilai\Index as NilaiIndex;
use App\Livewire\Nilai\Input as NilaiInput;
use App\Livewire\Pengguna\Create as PenggunaCreate;
use App\Livewire\Pengguna\Edit as PenggunaEdit;
use App\Livewire\Pengguna\Index as PenggunaIndex;
use App\Livewire\PesertaKelas\Create as PesertaKelasCreate;
use App\Livewire\PesertaKelas\Import as PesertaKelasImport;
use App\Livewire\PesertaKelas\Index as PesertaKelasIndex;
use App\Livewire\RaporObe\Index as RaporObeIndex;
use App\Livewire\RekapCapaianKelas\Index as RekapCapaianKelasIndex;
use App\Livewire\SubCpmk\Create as SubCpmkCreate;
use App\Livewire\SubCpmk\Edit as SubCpmkEdit;
use App\Livewire\SubCpmk\Index as SubCpmkIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::middleware('role:admin')->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::get('/', MahasiswaIndex::class)->name('index');
        Route::get('/tambah', MahasiswaCreate::class)->name('create');
        Route::get('/{id}/edit', MahasiswaEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/', DosenIndex::class)->name('index');
        Route::get('/tambah', DosenCreate::class)->name('create');
        Route::get('/{id}/edit', DosenEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('pengguna')->name('pengguna.')->group(function () {
        Route::get('/', PenggunaIndex::class)->name('index');
        Route::get('/tambah', PenggunaCreate::class)->name('create');
        Route::get('/{id}/edit', PenggunaEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('cpl')->name('cpl.')->group(function () {
        Route::get('/', CplIndex::class)->name('index');
        Route::get('/tambah', CplCreate::class)->name('create');
        Route::get('/{kode}/edit', CplEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('mata-kuliah')->name('matakuliah.')->group(function () {
        Route::get('/', MataKuliahIndex::class)->name('index');
        Route::get('/tambah', MataKuliahCreate::class)->name('create');
        Route::get('/{kode}/edit', MataKuliahEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('cpmk')->name('cpmk.')->group(function () {
        Route::get('/', CpmkIndex::class)->name('index');
        Route::get('/tambah', CpmkCreate::class)->name('create');
        Route::get('/{cpmk}/edit', CpmkEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('kelas')->name('kelas.')->group(function () {
        Route::get('/', KelasIndex::class)->name('index');
        Route::get('/tambah', KelasCreate::class)->name('create');
        Route::get('/{id}/edit', KelasEdit::class)->name('edit');
    });

    Route::middleware('role:admin')->prefix('capaian-angkatan')->name('capaian-angkatan.')->group(function () {
        Route::get('/', CapaianAngkatanIndex::class)->name('index');
    });

    Route::middleware('role:dosen')->prefix('dosen')->group(function () {
        Route::get('/cpmk', CpmkDosenIndex::class)->name('cpmk.dosen');
    });

    Route::middleware('role:dosen')->prefix('sub-cpmk')->name('subcpmk.')->group(function () {
        Route::get('/', SubCpmkIndex::class)->name('index');
        Route::get('/tambah', SubCpmkCreate::class)->name('create');
        Route::get('/{subcpmk}/edit', SubCpmkEdit::class)->name('edit');
    });

    Route::middleware('role:dosen')->prefix('peserta-kelas')->name('peserta-kelas.')->group(function () {
        Route::get('/', PesertaKelasIndex::class)->name('index');
        Route::get('/tambah', PesertaKelasCreate::class)->name('create');
        Route::get('/import', PesertaKelasImport::class)->name('import');
    });

    Route::middleware('role:dosen')->prefix('nilai')->name('nilai.')->group(function () {
        Route::get('/', NilaiIndex::class)->name('index');
        Route::get('/input/{kelas}/{cpmk}', NilaiInput::class)->name('input');
        Route::get('/edit/{kuliah}/{cpmk}', NilaiEdit::class)->name('edit');
    });

    Route::middleware('role:dosen')->prefix('rekap-capaian-kelas')->name('rekap-capaian-kelas.')->group(function () {
        Route::get('/', RekapCapaianKelasIndex::class)->name('index');
    });

    Route::middleware('role:mahasiswa')->prefix('rapor-obe')->name('rapor-obe.')->group(function () {
        Route::get('/', RaporObeIndex::class)->name('index');
        Route::get('/unduh-pdf', RaporObePdfController::class)->name('pdf');
    });

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
