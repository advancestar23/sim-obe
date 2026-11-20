<div>
    {{-- Tautan Kembali (KF-SUB-14) --}}
    <div class="mb-2">
        <a href="{{ route('subcpmk.index', ['kode_mk' => $subcpmk->cpmk?->kode_mk, 'kode_cpmk' => $subcpmk->kode_cpmk]) }}" class="text-secondary text-decoration-none small">
            &larr; Kembali ke Daftar Sub-CPMK
        </a>
    </div>

    <div class="mb-3">
        <h4 class="fw-bold text-dark mb-0">Edit Indikator Sub-CPMK</h4>
    </div>

    {{-- Alert Error --}}
    @if ($errors->has('indikator') && !in_array($errors->first('indikator'), ['Data tidak boleh kosong']))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ $errors->first('indikator') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Card Formulir Pemutakhiran Indikator (KF-SUB-14) --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-dark mb-0">Formulir Pemutakhiran Indikator</h6>
            <div class="ms-auto text-end d-flex flex-wrap justify-content-end align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    Mata Kuliah: {{ $subcpmk->cpmk?->matakuliah?->kode_mk }} - {{ $subcpmk->cpmk?->matakuliah?->nama_mk }}
                </span>
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    CPMK: {{ $subcpmk->kode_cpmk }}
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <form wire:submit="save">
                {{-- Kode Sub-CPMK (Read-only, KF-SUB-14) --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold text-dark">
                        Kode Sub-CPMK
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0">
                            <i class="bi bi-lock-fill"></i>
                        </span>
                        <input type="text"
                               class="form-control bg-light border-start-0 text-muted"
                               value="{{ $kode_sub_cpmk }}"
                               readonly>
                    </div>
                    <div class="form-text text-muted">
                        Terkunci (Kode Sub-CPMK tidak dapat diubah).
                    </div>
                </div>

                {{-- Rumusan Indikator --}}
                <div class="mb-4">
                    <label for="indikator" class="form-label fw-semibold text-dark">
                        Rumusan Indikator <span class="text-danger">*</span>
                    </label>
                    <textarea id="indikator"
                              wire:model="indikator"
                              rows="5"
                              class="form-control @error('indikator') is-invalid @enderror"
                              placeholder="Tuliskan rumusan indikator kemampuan akhir mahasiswa yang terukur dan spesifik..."></textarea>
                    @error('indikator')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('subcpmk.index', ['kode_mk' => $subcpmk->cpmk?->kode_mk, 'kode_cpmk' => $subcpmk->kode_cpmk]) }}"
                       class="btn btn-light border px-4">
                        Batal
                    </a>
                    <button type="submit" class="btn btn-primary px-4">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
