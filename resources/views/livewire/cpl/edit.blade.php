<div>
    <div class="mb-3">
        <a href="{{ route('cpl.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar CPL</span>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="card-title fw-bold mb-0">Formulir Perubahan CPL</h5>
        </div>
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi Error (KF-CPL-06) --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form wire:submit="save" novalidate>
                {{-- Field Kode CPL (Read-only, KF-CPL-05) --}}
                <div class="mb-4">
                    <label class="form-label fw-semibold">Kode CPL</label>
                    <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded border flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-bold fs-6">
                                {{ $kode_cpl }}
                            </span>
                            <span class="text-muted small">
                                <i class="bi bi-lock-fill me-1"></i>
                                Kode CPL bersifat permanen dan tidak dapat diubah (Read-only)
                            </span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary border">
                            Terkunci
                        </span>
                    </div>
                </div>

                {{-- Field Rumusan CPL --}}
                <div class="mb-4">
                    <label for="deskripsi_cpl" class="form-label fw-semibold">
                        Rumusan CPL <span class="text-danger">*</span>
                    </label>
                    <textarea id="deskripsi_cpl"
                              wire:model="deskripsi_cpl"
                              rows="6"
                              class="form-control @error('deskripsi_cpl') is-invalid @enderror"
                              placeholder="Tuliskan deskripsi lengkap rumusan Capaian Pembelajaran Lulusan (CPL)..."></textarea>
                    @error('deskripsi_cpl')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                    <a href="{{ route('cpl.index') }}" class="btn btn-secondary px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
