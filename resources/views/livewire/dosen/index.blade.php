<div>
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('dosen.create') }}" class="btn btn-primary">
            Tambah Dosen
        </a>
    </div>

    @if (session()->has('status'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('status') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body">
            {{-- Toolbar: Show entries & Search --}}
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
                               placeholder="Cari NIP atau Nama Dosen...">
                        @if ($search !== '')
                            <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Table --}}
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('nip')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>NIP</span>
                                    @if ($sortField === 'nip')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('nama_dosen')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>Nama Dosen</span>
                                    @if ($sortField === 'nama_dosen')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('username')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>Email Kampus</span>
                                    @if ($sortField === 'username')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" class="text-center" style="width: 140px;">Status Akun</th>
                            <th scope="col" class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dosens as $dsn)
                            <tr>
                                <td class="fw-semibold">{{ $dsn->nip }}</td>
                                <td>{{ $dsn->nama_dosen }}</td>
                                <td>{{ $dsn->pengguna?->username ?? '-' }}</td>
                                <td class="text-center">
                                    @if ($dsn->pengguna && $dsn->pengguna->is_active)
                                        <span class="badge text-bg-success">Aktif</span>
                                    @else
                                        <span class="badge text-bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('dosen.edit', $dsn->id_dosen) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Ubah Dosen">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button"
                                                wire:click="confirmDelete({{ $dsn->id_dosen }})"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus Dosen">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <em>Tidak ada data</em>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer: Info & Pagination --}}
            <div class="row align-items-center g-2 mt-3 pt-2 border-top">
                <div class="col-12 col-md-6 text-center text-md-start">
                    <p class="text-muted small mb-0">
                        @if ($dosens->total() > 0)
                            Showing {{ $dosens->firstItem() }} to {{ $dosens->lastItem() }} of {{ $dosens->total() }} entries
                        @else
                            Showing 0 to 0 of 0 entries
                        @endif
                    </p>
                </div>
                <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                    {{ $dosens->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Dosen (KF-DSN-16) --}}
    @if ($confirmingDeletion)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold text-danger d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span>Konfirmasi Hapus Dosen</span>
                        </h5>
                        <button type="button" class="btn-close" wire:click="cancelDelete" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Apakah Anda yakin ingin menghapus data dosen berikut?</p>
                        <div class="card bg-light border-0 mb-3">
                            <div class="card-body p-3">
                                <div class="row mb-1">
                                    <div class="col-4 text-muted small">NIP</div>
                                    <div class="col-8 fw-semibold small">{{ $deleteNip }}</div>
                                </div>
                                <div class="row mb-1">
                                    <div class="col-4 text-muted small">Nama Dosen</div>
                                    <div class="col-8 fw-semibold small">{{ $deleteNama }}</div>
                                </div>
                                <div class="row">
                                    <div class="col-4 text-muted small">Status Riwayat</div>
                                    <div class="col-8 small">
                                        @if ($deleteHasRiwayat)
                                            <span class="badge text-bg-warning">{{ $deleteRiwayatText }}</span>
                                        @else
                                            <span class="text-muted">Tidak ada riwayat</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert {{ $deleteHasRiwayat ? 'alert-warning' : 'alert-danger' }} mb-0 small">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            @if ($deleteHasRiwayat)
                                Data tidak bisa dihapus karena memiliki riwayat tugas. Akun pengguna akan <strong>dinonaktifkan</strong> (soft delete).
                            @else
                                Data dosen beserta akun login akan <strong>dihapus permanen</strong> dari sistem karena tidak memiliki riwayat data terkait.
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-secondary" wire:click="cancelDelete">Batal</button>
                        <button type="button" class="btn btn-danger" wire:click="delete">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
