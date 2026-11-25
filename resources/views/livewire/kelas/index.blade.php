<div>
    <div class="d-flex justify-content-end mb-3">
        @if ($selectedMk !== '' && $matakuliahAktif)
            <a href="{{ route('kelas.create', ['mk' => $selectedMk]) }}" class="btn btn-primary">
                Tambah Kelas
            </a>
        @else
            <button class="btn btn-primary" disabled>
                Tambah Kelas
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

    {{-- Alert Penolakan Hapus (KF-KLS-09) / Error --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Kartu Pilih Mata Kuliah (KF-KLS-01, KF-KLS-12) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
                <div class="flex-grow-1">
                    <label for="select_mk" class="form-label fw-semibold mb-1">Pilih Mata Kuliah</label>
                    <select id="select_mk" wire:model.live="selectedMk" class="form-select">
                        <option value="">-- Pilih Mata Kuliah --</option>
                        @foreach ($allMatakuliah as $mk)
                            <option value="{{ $mk->kode_mk }}">
                                {{ $mk->kode_mk }} - {{ $mk->nama_mk }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if ($matakuliahAktif)
                    <div class="flex-shrink-0 text-md-end">
                        <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                            Dosen Koordinator MK: {{ $matakuliahAktif->dosenKoordinator?->nama_dosen ?? '-' }}
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Card Daftar Kelas --}}
    <div class="card shadow-sm border-0">
        <div class="card-body">
            @if ($selectedMk === '' || ! $matakuliahAktif)
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Pilih mata kuliah terlebih dahulu
                </div>
            @else
                {{-- Toolbar: Show entries & Search (KF-KLS-12) --}}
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
                                   placeholder="Cari Kelas, Dosen, atau Ruang...">
                            @if ($search !== '')
                                <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tabel Data Kelas (KF-KLS-12) --}}
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" style="cursor: pointer;" wire:click="sortBy('nama_kls')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>NAMA KELAS</span>
                                        @if ($sortField === 'nama_kls')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" style="cursor: pointer;" wire:click="sortBy('dosen')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>DOSEN PENGAMPU</span>
                                        @if ($sortField === 'dosen')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" style="cursor: pointer; width: 140px;" wire:click="sortBy('ruangan')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>RUANGAN</span>
                                        @if ($sortField === 'ruangan')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" style="cursor: pointer; width: 120px;" wire:click="sortBy('hari')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>HARI</span>
                                        @if ($sortField === 'hari')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" style="cursor: pointer; min-width: 170px;" wire:click="sortBy('jam_kuliah')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>JAM KULIAH</span>
                                        @if ($sortField === 'jam_kuliah')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" class="text-center" style="width: 100px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($kelasList as $item)
                                <tr>
                                    <td class="fw-semibold">{{ $item->nama_kls }}</td>
                                    <td>{{ $item->dosenPengampu?->nama_dosen ?? '-' }}</td>
                                    <td>{{ $item->ruangan ?: '-' }}</td>
                                    <td>{{ $item->hari }}</td>
                                    <td>{{ $item->jam_kuliah_text }}</td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center align-items-center gap-1">
                                            <a href="{{ route('kelas.edit', $item->id_kelas) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Ubah Kelas">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button"
                                                    wire:click="confirmDelete({{ $item->id_kelas }})"
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Hapus Kelas">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        Tidak ada data
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination (KF-KLS-12) --}}
                <div class="row align-items-center g-2 mt-3 pt-2 border-top">
                    <div class="col-12 col-md-6 text-center text-md-start">
                        <p class="text-muted small mb-0">
                            Showing {{ $kelasList->firstItem() ?? 0 }} to {{ $kelasList->lastItem() ?? 0 }} of {{ $kelasList->total() }} entries
                        </p>
                    </div>
                    <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                        {{ $kelasList->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Kelas (KF-KLS-14) --}}
    @if ($confirmingDelete && $kelasToDelete)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0, 0, 0, 0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-trash fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus Kelas</h5>

                        <p class="text-muted small mb-3">
                            Apakah Anda yakin ingin menghapus data kelas <strong>{{ $kelasToDelete->nama_kls }}</strong> (Mata Kuliah: {{ $kelasToDelete->kode_mk }} - {{ $kelasToDelete->matakuliah?->nama_mk }})? Tindakan ini akan menghapus entri jadwal dan alokasi kelas secara permanen jika tidak memiliki relasi KRS.
                        </p>

                        {{-- Rincian Entri Box (KF-KLS-14) --}}
                        <div class="p-3 bg-light rounded border text-start mb-4 small">
                            <div class="fw-semibold text-dark mb-2 border-bottom pb-1">Rincian Informasi Kelas:</div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Kode MK & Nama:</span>
                                <span class="fw-semibold text-dark">{{ $kelasToDelete->kode_mk }} - {{ $kelasToDelete->matakuliah?->nama_mk }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Nama Kelas:</span>
                                <span class="badge bg-secondary-subtle text-dark border">{{ $kelasToDelete->nama_kls }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Dosen Pengampu:</span>
                                <span class="fw-semibold text-dark">{{ $kelasToDelete->dosenPengampu?->nama_dosen ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">Jadwal:</span>
                                <span class="fw-semibold text-dark">{{ $kelasToDelete->jadwal_lengkap }}</span>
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
