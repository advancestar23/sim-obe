<div>
    {{-- Tautan Kembali --}}
    <div class="mb-3">
        <a href="{{ route('nilai.index', ['kelas' => $kuliah->id_kelas, 'cpmk' => $cpmk->kode_cpmk]) }}"
           class="text-decoration-none d-inline-flex align-items-center gap-1 text-secondary small">
            <i class="bi bi-arrow-left"></i> Kembali ke Halaman Input Nilai
        </a>
    </div>

    {{-- Judul Halaman --}}
    <div class="mb-3">
        <h4 class="mb-1 fw-bold">Edit Nilai Mahasiswa</h4>
        <div class="text-muted">
            Mata Kuliah: <strong>{{ $kuliah->kelas?->matakuliah?->nama_mk }}</strong> |
            Kelas: <strong>{{ $kuliah->kelas?->nama_kls }}</strong> |
            CPMK: <strong>{{ $cpmk->kode_cpmk }}</strong>
        </div>
    </div>

    {{-- Flash Alert Notifikasi --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Card Edit Form (KF-NILAI-17) --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            {{-- Informasi Mahasiswa (Readonly) --}}
            <div class="mb-3">
                <label class="form-label fw-semibold text-muted small mb-1">Nama Mahasiswa</label>
                <input type="text" class="form-control bg-light" value="{{ $kuliah->mahasiswa?->nama_mhs }}" readonly>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold text-muted small mb-1">NIM</label>
                <input type="text" class="form-control bg-light" value="{{ $kuliah->mahasiswa?->nim }}" readonly>
            </div>

            <hr class="my-4">

            {{-- Isian Nilai per Asesmen (KF-NILAI-17) --}}
            @foreach ($asesmens as $asesmen)
                @php
                    $fieldKey = "nilaiInputs.{$asesmen->id_asesmen}";
                    $initial = $initialValues[$asesmen->id_asesmen] ?? null;
                @endphp
                <div class="mb-3">
                    <label for="input_nilai_{{ $asesmen->id_asesmen }}" class="form-label fw-semibold mb-1">
                        Nilai {{ strtoupper($asesmen->teknik_penilaian) }} (0-100)
                        <span class="badge bg-secondary ms-1">{{ (float) $asesmen->bobot_persentase }}%</span>
                        @if ($initial !== null)
                            <span class="badge bg-light text-muted border ms-1">Sebelumnya: {{ (float) $initial }}</span>
                        @endif
                    </label>
                    <input type="text"
                           id="input_nilai_{{ $asesmen->id_asesmen }}"
                           wire:model="nilaiInputs.{{ $asesmen->id_asesmen }}"
                           class="form-control @error($fieldKey) is-invalid @enderror"
                           placeholder="0-100">
                    @error($fieldKey)
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>
            @endforeach

            {{-- Tombol Batal & Simpan --}}
            <div class="d-flex justify-content-end gap-2 mt-4">
                <button type="button" wire:click="cancel" class="btn btn-secondary">
                    Batal
                </button>
                <button type="button" wire:click="save" class="btn btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove>Simpan</span>
                    <span wire:loading>Menyimpan...</span>
                </button>
            </div>
        </div>
    </div>
</div>
