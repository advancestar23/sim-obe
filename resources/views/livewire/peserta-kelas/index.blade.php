<div>
    <div class="d-flex justify-content-end gap-2 mb-3">
        @if ($selectedKelas)
            <a href="{{ route('peserta-kelas.import', ['kelas' => $selectedKelas->id_kelas]) }}" class="btn btn-success">
                Import Excel
            </a>
            <a href="{{ route('peserta-kelas.create', ['kelas' => $selectedKelas->id_kelas]) }}" class="btn btn-primary">
                Tambah Peserta
            </a>
        @else
            <button class="btn btn-success" disabled>
                Import Excel
            </button>
            <button class="btn btn-primary" disabled>
                Tambah Peserta
            </button>
        @endif
    </div>

    {{-- Alert Flash Notifikasi Sukses --}}
    @if (session()->has('status') || session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('status') ?? session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Alert Error / Penolakan --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Kartu Pilih Kelas yang Diampu (KF-PESERTA-01) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div class="flex-grow-1">
                    <label for="select_kelas" class="form-label fw-semibold mb-1">Pilih Kelas yang Diampu</label>
                    <select id="select_kelas" wire:model.live="selectedKelasId" class="form-select">
                        @if ($kelasList->isEmpty())
                            <option value="">-- Tidak ada kelas yang diampu --</option>
                        @else
                            @foreach ($kelasList as $kls)
                                <option value="{{ $kls->id_kelas }}">
                                    {{ $kls->matakuliah?->kode_mk }} - {{ $kls->nama_kls }} ({{ $kls->matakuliah?->nama_mk }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
                @if ($selectedKelas)
                    <div class="flex-shrink-0 d-flex flex-wrap align-items-center justify-content-md-end gap-2 text-md-end">
                        <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                            Jadwal: {{ $selectedKelas->hari }}, {{ $selectedKelas->jam_kuliah_text }}
                        </span>
                        @if ($selectedKelas->ruangan)
                            <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                                Ruang: {{ $selectedKelas->ruangan }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Card Daftar Peserta Kelas --}}
    <div class="card shadow-sm border-0">
        <div class="card-body">
            @if ($kelasList->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Anda belum ditugaskan sebagai dosen pengampu pada kelas manapun.
                </div>
            @elseif (! $selectedKelas)
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Pilih kelas terlebih dahulu
                </div>
            @else
                {{-- Toolbar: Show entries & Search (KF-PESERTA-11) --}}
                <div class="row g-2 justify-content-between align-items-center mb-3">
                    <div class="col-12 col-sm-auto d-flex align-items-center gap-2">
                        <label class="text-muted small mb-0">Show</label>
                        <select wire:model.live="perPage" class="form-select form-select-sm" style="width: 80px;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <label class="text-muted small mb-0">entries</label>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="bi bi-search text-muted"></i>
                            </span>
                            <input type="text"
                                   wire:model.live.debounce.300ms="search"
                                   class="form-control border-start-0"
                                   placeholder="Cari NIM atau Nama...">
                            @if ($search !== '')
                                <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tabel Data Peserta (KF-PESERTA-11) --}}
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="cursor: pointer; width: 25%;" wire:click="sortBy('nim')">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span>NIM</span>
                                        @if ($sortField === 'nim')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                        @endif
                                    </div>
                                </th>
                                <th style="cursor: pointer; width: 40%;" wire:click="sortBy('nama_mhs')">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span>Nama Mahasiswa</span>
                                        @if ($sortField === 'nama_mhs')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                        @endif
                                    </div>
                                </th>
                                <th style="cursor: pointer; width: 20%;" wire:click="sortBy('semester')">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span>Semester</span>
                                        @if ($sortField === 'semester')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                        @endif
                                    </div>
                                </th>
                                <th class="text-center" style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pesertaList as $peserta)
                                <tr>
                                    <td class="fw-medium font-monospace">{{ $peserta->mahasiswa?->nim }}</td>
                                    <td>{{ $peserta->mahasiswa?->nama_mhs }}</td>
                                    <td>{{ $peserta->semester }}</td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus Peserta"
                                                wire:click="confirmDelete({{ $peserta->id_kuliah }})">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        Tidak ada data
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination (KF-PESERTA-11) --}}
                <div class="row align-items-center g-2 mt-3 pt-2 border-top">
                    <div class="col-12 col-md-6 text-center text-md-start">
                        <p class="text-muted small mb-0">
                            Showing {{ $pesertaList->firstItem() ?? 0 }} to {{ $pesertaList->lastItem() ?? 0 }} of {{ $pesertaList->total() }} entries
                        </p>
                    </div>
                    <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                        {{ $pesertaList->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Peserta (KF-PESERTA-08) --}}
    @if ($confirmingDelete)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0, 0, 0, 0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-trash fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus Peserta</h5>

                        <p class="text-muted small mb-3">
                            Yakin ingin menghapus peserta ini dari kelas?
                        </p>

                        {{-- Rincian Peserta Box --}}
                        <div class="p-3 bg-light rounded border text-start mb-4 small">
                            <div class="fw-semibold text-dark mb-2 border-bottom pb-1">Rincian Mahasiswa:</div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">NIM:</span>
                                <span class="fw-semibold text-dark font-monospace">{{ $deleteNim }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Nama:</span>
                                <span class="fw-semibold text-dark">{{ $deleteNama }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Kelas:</span>
                                <span class="fw-semibold text-dark">{{ $selectedKelas?->matakuliah?->kode_mk }} - {{ $selectedKelas?->nama_kls }}</span>
                            </div>
                        </div>

                        {{-- Tombol Aksi --}}
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border px-4" wire:click="cancelDelete">
                                Batal
                            </button>
                            <button type="button" class="btn btn-danger px-4" wire:click="delete">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
