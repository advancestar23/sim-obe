@extends('errors.layout')

@section('title', '404 - Halaman Tidak Ditemukan')

@section('content')
    <div class="mb-3">
        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis px-3 py-2 fs-6 fw-semibold">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 404
        </span>
    </div>
    <h1 class="display-3 fw-bold text-dark mb-2">404</h1>
    <h2 class="h4 fw-bold text-secondary mb-3">Halaman Tidak Ditemukan</h2>
    <p class="text-muted mb-4">
        Maaf, halaman yang Anda tuju tidak ditemukan atau URL yang Anda masukkan mungkin salah.
    </p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary px-4 d-inline-flex align-items-center gap-2">
                <i class="bi bi-speedometer2"></i>
                <span>Kembali ke Dashboard</span>
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary px-4 d-inline-flex align-items-center gap-2">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Kembali ke Halaman Login</span>
            </a>
        @endauth
        <a href="javascript:history.back()" class="btn btn-outline-secondary px-3 d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>
@endsection
