@extends('errors.layout')

@section('title', '500 - Kesalahan Server')

@section('content')
    <div class="mb-3">
        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis px-3 py-2 fs-6 fw-semibold">
            <i class="bi bi-hdd-network-fill me-1"></i> Error 500
        </span>
    </div>
    <h1 class="display-3 fw-bold text-secondary mb-2">500</h1>
    <h2 class="h4 fw-bold text-secondary mb-3">Terjadi Kesalahan Server</h2>
    <p class="text-muted mb-4">
        Terjadi kendala tak terduga pada sistem. Tim pengembang sedang memproses penanganan masalah ini.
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
