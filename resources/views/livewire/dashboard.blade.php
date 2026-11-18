<div>
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-2">Selamat Datang di Sistem Informasi Manajemen OBE</h4>
                    <p class="text-muted mb-4">Sistem evaluasi capaian pembelajaran berbasis Outcome-Based Education (OBE) Program Studi Sistem Informasi UTM.</p>

                    <div class="p-3 bg-light rounded-3 border">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <span class="text-muted d-block small">Akun Login</span>
                                <span class="fw-semibold">{{ auth()->user()->username }}</span>
                            </div>
                            <div class="col-md-4">
                                <span class="text-muted d-block small">Peran (Role)</span>
                                <span class="badge bg-primary text-uppercase">{{ auth()->user()->role }}</span>
                            </div>
                            <div class="col-md-4">
                                <span class="text-muted d-block small">Status Akun</span>
                                <span class="badge bg-success">Aktif</span>
                            </div>
                        </div>
                    </div>

                    @if (auth()->user()->isDosen() && ! auth()->user()->isDosenKoordinator() && ! auth()->user()->isDosenPengampu())
                        <div class="alert alert-info mt-4 mb-0" role="alert">
                            <i class="bi bi-info-circle-fill me-2"></i>
                            Anda saat ini terdaftar sebagai Dosen tanpa penugasan koordinator MK atau pengampu kelas. Menu fitur akan aktif setelah Anda ditugaskan pada mata kuliah atau kelas terkait.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
