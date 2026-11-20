<div>
    <div class="mb-3">
        <a href="{{ route('cpl.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 text-muted small">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar CPL</span>
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <h5 class="card-title fw-bold mb-0">Formulir Tambah CPL</h5>
        </div>
        <div class="card-body p-4">
            {{-- Alert Pesan Validasi Error (KF-CPL-03) --}}
            @if ($errors->any())
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form wire:submit="save" novalidate>
                <div class="mb-4">
                    <label for="deskripsi_cpl" class="form-label fw-semibold">
                        Rumusan CPL <span class="text-danger">*</span>
                    </label>
                    <textarea id="deskripsi_cpl"
                              wire:model="deskripsi_cpl"
                              rows="6"
                              class="form-control @error('deskripsi_cpl') is-invalid @enderror"
                              placeholder="Tuliskan deskripsi lengkap rumusan Capaian Pembelajaran Lulusan (CPL), contoh: Mampu merancang, menganalisis, dan menguji solusi komputasi cerdas berbasis algoritma mutakhir dengan mengedepankan etika profesi..."></textarea>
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
