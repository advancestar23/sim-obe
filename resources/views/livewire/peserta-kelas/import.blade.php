<div>
    <div class="mb-2">
        <a href="{{ route('peserta-kelas.index', ['kelas' => $kelas->id_kelas]) }}" class="text-secondary text-decoration-none small">
            &larr; Kembali ke Daftar Peserta Kelas
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-dark mb-0">Import Peserta Kelas (Excel)</h6>
            <div class="ms-auto text-end d-flex flex-wrap justify-content-end align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    Mata Kuliah: {{ $kelas->matakuliah?->kode_mk }} - {{ $kelas->matakuliah?->nama_mk }}
                </span>
                <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                    Kelas: {{ $kelas->nama_kls }}
                </span>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="alert alert-info d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-info-circle-fill flex-shrink-0"></i>
                <div>Gunakan file dari bagian akademik, jangan mengetik ulang NIM.</div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div class="flex-grow-1">
                        @if ($errors->has('import'))
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->get('import') as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        @else
                            {{ $errors->first() }}
                        @endif
                    </div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($importPreview === null)
                <form wire:submit="previewImport">
                    <div class="mb-3">
                        <label for="excelFile" class="form-label fw-semibold text-dark">
                            File Excel Peserta (.xlsx) <span class="text-danger">*</span>
                        </label>
                        <input type="file"
                               id="excelFile"
                               wire:model="excelFile"
                               accept=".xlsx"
                               class="form-control @error('excelFile') is-invalid @enderror">
                        <div class="form-text text-muted">
                            Format <code>.xlsx</code> (maksimal 2 MB), sheet pertama, baris pertama berisi kolom header <code>NIM</code> dan <code>Nama</code>.
                        </div>
                        <div wire:loading wire:target="excelFile" class="small text-primary mt-1">
                            Mengunggah file...
                        </div>
                        @error('excelFile')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="semester_excel" class="form-label fw-semibold text-dark">
                            Semester <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="semester_excel"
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

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="{{ route('peserta-kelas.index', ['kelas' => $kelas->id_kelas]) }}" class="btn btn-light border px-4">
                            Batal
                        </a>
                        <button type="submit" class="btn btn-primary px-4" wire:loading.attr="disabled" wire:target="excelFile,previewImport">
                            Proses &amp; Pratinjau
                        </button>
                    </div>
                </form>
            @else
                <div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small text-muted">
                        Semester diterapkan: <strong class="text-dark">{{ $semester }}</strong>
                    </div>
                    <button type="button" wire:click="cancelImportPreview" class="btn btn-sm btn-outline-secondary">
                        Unggah File Lain
                    </button>
                </div>

                @if (! $importPreview['can_save'])
                    <div class="alert alert-danger mb-4" role="alert">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-x-circle-fill me-1"></i>
                            Import tidak dapat disimpan karena terdapat masalah berikut:
                        </div>
                        <ul class="mb-0 ps-3">
                            @foreach ($importPreview['blocking_errors'] as $blockingError)
                                <li>{{ $blockingError }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php $groups = $importPreview['groups']; @endphp

                {{-- Ringkasan Kelompok (KF-PESERTA-23) --}}
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge text-bg-primary">Sudah terdaftar: {{ count($groups['sudah_terdaftar']) }}</span>
                    <span class="badge text-bg-info">Akan dibuat baru: {{ count($groups['akan_dibuat_baru']) }}</span>
                    <span class="badge text-bg-warning">Akan diaktifkan kembali: {{ count($groups['akan_diaktifkan_kembali']) }}</span>
                    <span class="badge text-bg-secondary">Sudah menjadi peserta: {{ count($groups['sudah_menjadi_peserta']) }}</span>
                </div>

                {{-- Tabel Pratinjau Seragam dengan Daftar Kelola Peserta Kelas (KF-PESERTA-23, KF-PESERTA-24) --}}
                <div class="table-responsive mb-4">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 18%;">NIM</th>
                                <th style="width: 24%;">Nama di Excel</th>
                                <th style="width: 24%;">Nama di Sistem</th>
                                <th style="width: 16%;">Status</th>
                                <th style="width: 18%;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($importPreview['preview_rows'] as $idx => $item)
                                @php
                                    $badgeClass = match ($item['status_key']) {
                                        'sudah_terdaftar' => 'text-bg-primary',
                                        'akan_dibuat_baru' => 'text-bg-info',
                                        'akan_diaktifkan_kembali' => 'text-bg-warning',
                                        default => 'text-bg-secondary',
                                    };
                                @endphp
                                <tr wire:key="prev-row-{{ $idx }}">
                                    <td class="fw-medium font-monospace">{{ $item['nim'] }}</td>
                                    <td>{{ $item['nama_excel'] }}</td>
                                    <td>{{ $item['nama_sistem'] ?? '-' }}</td>
                                    <td>
                                        <span class="badge {{ $badgeClass }}">{{ $item['status_label'] }}</span>
                                    </td>
                                    <td class="small">
                                        @if ($item['status_key'] === 'sudah_menjadi_peserta')
                                            <span class="text-muted">Dilewati, bukan kesalahan</span>
                                            @if ($item['name_differs'])
                                                <div class="text-warning-emphasis mt-1">⚠️ Nama berbeda</div>
                                            @endif
                                        @elseif ($item['name_differs'])
                                            <span class="text-warning-emphasis">⚠️ Nama berbeda</span>
                                        @elseif ($item['same_name_warning'])
                                            <span class="text-warning-emphasis">⚠️ {{ $item['same_name_warning'] }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        Tidak ada data
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Informasi Peserta Aktif Tidak Ada di File (KF-PESERTA-26) --}}
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold text-dark small">
                            Peserta aktif kelas ini yang tidak ada di file (informasi saja)
                        </span>
                        <span class="badge bg-light text-dark border">{{ count($importPreview['not_in_file']) }}</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 25%;">NIM</th>
                                    <th style="width: 50%;">Nama Mahasiswa</th>
                                    <th style="width: 25%;">Semester</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($importPreview['not_in_file'] as $idx => $item)
                                    <tr wire:key="prev-notin-{{ $idx }}">
                                        <td class="fw-medium font-monospace">{{ $item['nim'] }}</td>
                                        <td>{{ $item['nama_mhs'] }}</td>
                                        <td>{{ $item['semester'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            Tidak ada data
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <button type="button" wire:click="cancelImportPreview" class="btn btn-light border px-4">
                        Batal
                    </button>
                    @if ($importPreview['can_save'])
                        <button type="button" wire:click="confirmImport" class="btn btn-primary px-4">
                            Simpan
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
