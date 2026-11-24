<?php

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest visiting non-existent page receives custom 404 error page', function () {
    $this->get('/halaman-yang-tidak-pernah-ada-123')
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('Halaman Tidak Ditemukan')
        ->assertSee('Kembali ke Halaman Login')
        ->assertSee(route('login'));
});

test('authenticated user visiting non-existent page receives custom 404 page with dashboard link', function () {
    $user = Pengguna::factory()->mahasiswa()->create();

    $this->actingAs($user)
        ->get('/halaman-yang-tidak-pernah-ada-456')
        ->assertNotFound()
        ->assertSee('404')
        ->assertSee('Halaman Tidak Ditemukan')
        ->assertSee('Kembali ke Dashboard')
        ->assertSee(route('dashboard'));
});

test('unauthorized user receives custom 403 forbidden error page', function () {
    $mahasiswa = Pengguna::factory()->mahasiswa()->create();

    // Mahasiswa attempting to access admin route
    $this->actingAs($mahasiswa)
        ->get(route('mahasiswa.index'))
        ->assertForbidden()
        ->assertSee('403')
        ->assertSee('Akses Ditolak')
        ->assertSee('Kembali ke Dashboard')
        ->assertSee(route('dashboard'));
});
