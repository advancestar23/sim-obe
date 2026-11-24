<div>
    {{-- Tautan Kembali --}}
    <div class="mb-3">
        <a href="{{ route('nilai.index', ['kelas' => $kelas->id_kelas, 'cpmk' => $cpmk->kode_cpmk]) }}"
           class="text-decoration-none d-inline-flex align-items-center gap-1 text-secondary small">
            <i class="bi bi-arrow-left"></i> Kembali ke Halaman Input Nilai
        </a>
    </div>

    {{-- Judul dan Subjudul --}}
    <div class="mb-3">
        <h4 class="mb-1 fw-bold">Form Input Nilai</h4>
        <div class="text-muted">
            Kelas: <strong>{{ $kelas->nama_kls }}</strong> | CPMK: <strong>{{ $cpmk->kode_cpmk }}</strong>
        </div>
    </div>

    {{-- Flash Alert Notifikasi --}}
    @if ($errorMessage || session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ $errorMessage ?? session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Card Form Input Grid (KF-NILAI-16) --}}
    <div class="card shadow-sm border-0">
        <div class="card-body">
            @if ($pesertaList->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Tidak ada mahasiswa yang terdaftar pada kelas ini.
                </div>
            @else
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th style="width: 150px;">NIM</th>
                                <th>Nama Mahasiswa</th>
                                @foreach ($asesmens as $asesmen)
                                    <th class="text-center" style="min-width: 140px;">
                                        {{ strtoupper($asesmen->teknik_penilaian) }} ({{ (float) $asesmen->bobot_persentase }}%)
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesertaList as $index => $peserta)
                                <tr>
                                    <td class="text-center text-muted">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $peserta->mahasiswa?->nim }}
                                    </td>
                                    <td>
                                        {{ $peserta->mahasiswa?->nama_mhs }}
                                    </td>
                                    @foreach ($asesmens as $asesmen)
                                        @php
                                            $isCellLocked = $isLocked[$peserta->id_kuliah][$asesmen->id_asesmen] ?? false;
                                            $fieldKey = "nilaiInputs.{$peserta->id_kuliah}.{$asesmen->id_asesmen}";
                                        @endphp
                                        <td class="text-center">
                                            @if ($isCellLocked)
                                                <input type="text"
                                                       class="form-control form-control-sm text-center bg-light text-muted"
                                                       value="{{ $nilaiInputs[$peserta->id_kuliah][$asesmen->id_asesmen] ?? '' }}"
                                                       disabled
                                                       title="Nilai sudah terisi dan terkunci di jalur Input">
                                            @else
                                                <input type="text"
                                                       wire:model="nilaiInputs.{{ $peserta->id_kuliah }}.{{ $asesmen->id_asesmen }}"
                                                       class="form-control form-control-sm text-center @error($fieldKey) is-invalid @enderror"
                                                       placeholder="0-100">
                                                @error($fieldKey)
                                                    <div class="invalid-feedback d-block text-start small">
                                                        {{ $message }}
                                                    </div>
                                                @enderror
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tombol Batal & Simpan --}}
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" wire:click="cancel" class="btn btn-secondary">
                        Batal
                    </button>
                    <button type="button" wire:click="save" class="btn btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove>Simpan</span>
                        <span wire:loading>Menyimpan...</span>
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
