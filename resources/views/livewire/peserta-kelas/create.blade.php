<div>
    {{-- Tautan Kembali (KF-PESERTA-16 / Pola Fitur 10) --}}
    <div class="mb-2">
        <a href="{{ route('peserta-kelas.index', ['kelas' => $kelas->id_kelas]) }}" class="text-secondary text-decoration-none small">
            &larr; Kembali ke Daftar Peserta Kelas
        </a>
    </div>

    {{-- Card Formulir Tambah Peserta Baru (KF-PESERTA-02, KF-PESERTA-03) --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-dark mb-0">Formulir Tambah Peserta Kelas</h6>
            <div class="ms-auto text-end d-flex flex-wrap justify-content-end align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    Mata Kuliah: {{ $kelas->matakuliah?->kode_mk }} - {{ $kelas->matakuliah?->nama_mk }}
                </span>
                <span class="badge bg-secondary-subtle text-dark border px-3 py-2 fw-normal">
                    Kelas: {{ $kelas->nama_kls }}
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            {{-- Alert Ringkasan Kesalahan --}}
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>{{ $errors->first() }}</div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit="save">
                {{-- Textbox Daftar NIM (KF-PESERTA-02, KF-PESERTA-05) --}}
                <div class="mb-3">
                    <label for="nim_list" class="form-label fw-semibold text-dark">
                        Daftar NIM Mahasiswa <span class="text-danger">*</span>
                    </label>
                    <textarea id="nim_list"
                              wire:model="nim_list"
                              rows="8"
                              class="form-control font-monospace @error('nim_list') is-invalid @enderror"
                              placeholder="Ketik atau tempel daftar NIM di sini, contoh:&#10;200411100001&#10;200411100002&#10;200411100003, 200411100004"></textarea>
                    <div class="form-text text-muted">
                        Ketik satu atau beberapa NIM. NIM dapat dipisahkan dengan baris baru (Enter) atau tanda koma (,). Spasi di sekitar NIM diabaikan. Tidak ada batasan jumlah NIM.
                    </div>
                    @error('nim_list')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Isian Semester (KF-PESERTA-03) --}}
                <div class="mb-4">
                    <label for="semester" class="form-label fw-semibold text-dark">
                        Semester <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="semester"
                           wire:model="semester"
                           maxlength="20"
                           class="form-control @error('semester') is-invalid @enderror"
                           placeholder="Contoh: 2026/2027 Ganjil atau 2026/2027 Genap">
                    <div class="form-text text-muted">
                        Format baku: <code>TTTT/TTTT Ganjil</code> atau <code>TTTT/TTTT Genap</code> (misal: <code>2026/2027 Ganjil</code>). Tahun awal harus dalam rentang tahun berjalan &plusmn; 1.
                    </div>
                    @error('semester')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Tombol Aksi --}}
                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ route('peserta-kelas.index', ['kelas' => $kelas->id_kelas]) }}" class="btn btn-light border px-4">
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
