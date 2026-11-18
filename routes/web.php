<?php

use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Mahasiswa\Create as MahasiswaCreate;
use App\Livewire\Mahasiswa\Edit as MahasiswaEdit;
use App\Livewire\Mahasiswa\Index as MahasiswaIndex;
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

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
