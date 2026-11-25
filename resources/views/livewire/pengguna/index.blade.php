<div>
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('pengguna.create') }}" class="btn btn-primary">
            Tambah Akun Admin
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
        <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
            {{-- Tab Filter Peran (KF-PGN-10) --}}
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <button type="button"
                            class="nav-link {{ $roleFilter === 'all' ? 'active fw-bold' : 'text-muted' }}"
                            wire:click="setRoleFilter('all')">
                        Semua ({{ $totalCount }})
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button"
                            class="nav-link {{ $roleFilter === 'admin' ? 'active fw-bold' : 'text-muted' }}"
                            wire:click="setRoleFilter('admin')">
                        Admin ({{ $adminCount }})
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button"
                            class="nav-link {{ $roleFilter === 'dosen' ? 'active fw-bold' : 'text-muted' }}"
                            wire:click="setRoleFilter('dosen')">
                        Dosen ({{ $dosenCount }})
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button"
                            class="nav-link {{ $roleFilter === 'mahasiswa' ? 'active fw-bold' : 'text-muted' }}"
                            wire:click="setRoleFilter('mahasiswa')">
                        Mahasiswa ({{ $mahasiswaCount }})
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body pt-3">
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
                               placeholder="Cari username, email...">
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
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('username')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>Username (Email)</span>
                                    @if ($sortField === 'username')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('role')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>Peran (Role)</span>
                                    @if ($sortField === 'role')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" class="text-center" style="cursor: pointer; width: 140px;" wire:click="sortBy('is_active')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>Status</span>
                                    @if ($sortField === 'is_active')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" class="text-center" style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penggunas as $p)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $p->username }}</div>
                                    @if ($p->isDosen() && $p->dosen)
                                        <small class="text-muted d-block">
                                            {{ $p->dosen->nama_dosen }} (NIP: {{ $p->dosen->nip }})
                                        </small>
                                    @elseif ($p->isMahasiswa() && $p->mahasiswa)
                                        <small class="text-muted d-block">
                                            {{ $p->mahasiswa->nama_mhs }} (NIM: {{ $p->mahasiswa->nim }})
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    @if ($p->isAdmin())
                                        <span class="badge text-bg-primary text-uppercase">Admin</span>
                                    @elseif ($p->isDosen())
                                        <span class="badge text-bg-info text-uppercase">Dosen</span>
                                    @elseif ($p->isMahasiswa())
                                        <span class="badge text-bg-secondary text-uppercase">Mahasiswa</span>
                                    @else
                                        <span class="badge text-bg-light text-uppercase">{{ $p->role }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($p->is_active)
                                        <span class="badge text-bg-success">Aktif</span>
                                    @else
                                        <span class="badge text-bg-secondary">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('pengguna.edit', $p->id_pengguna) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Edit & Reset Password">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button"
                                                wire:click="confirmStatusChange({{ $p->id_pengguna }})"
                                                class="btn btn-sm {{ $p->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                title="{{ $p->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}">
                                            <i class="bi bi-toggle-{{ $p->is_active ? 'on' : 'off' }}"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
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
                        @if ($penggunas->total() > 0)
                            Showing {{ $penggunas->firstItem() }} to {{ $penggunas->lastItem() }} of {{ $penggunas->total() }} entries
                        @else
                            Showing 0 to 0 of 0 entries
                        @endif
                    </p>
                </div>
                <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                    {{ $penggunas->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Perubahan Status Akun (KF-PGN-12) --}}
    @if ($confirmingStatusChange)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock-fill text-warning"></i>
                            <span>Konfirmasi Perubahan Status Akun</span>
                        </h5>
                        <button type="button" class="btn-close" wire:click="cancelStatusChange" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">
                            Apakah Anda yakin ingin {{ $selectedCurrentStatus ? 'menonaktifkan' : 'mengaktifkan' }} akun pengguna berikut?
                        </p>
                        <div class="card bg-light border-0 mb-3">
                            <div class="card-body p-3">
                                <div class="row mb-1">
                                    <div class="col-4 text-muted small">Username (Email)</div>
                                    <div class="col-8 fw-semibold small">{{ $selectedUsername }}</div>
                                </div>
                                @if ($selectedName)
                                    <div class="row mb-1">
                                        <div class="col-4 text-muted small">Nama Pengguna</div>
                                        <div class="col-8 fw-semibold small">{{ $selectedName }}</div>
                                    </div>
                                @endif
                                <div class="row mb-1">
                                    <div class="col-4 text-muted small">Peran (Role)</div>
                                    <div class="col-8 small text-uppercase fw-semibold">{{ $selectedRole }}</div>
                                </div>
                                <div class="row">
                                    <div class="col-4 text-muted small">Perubahan Status</div>
                                    <div class="col-8 small d-flex align-items-center gap-1">
                                        @if ($selectedCurrentStatus)
                                            <span class="badge text-bg-success">Aktif</span>
                                            <i class="bi bi-arrow-right text-muted small"></i>
                                            <span class="badge text-bg-secondary">Nonaktif</span>
                                        @else
                                            <span class="badge text-bg-secondary">Nonaktif</span>
                                            <i class="bi bi-arrow-right text-muted small"></i>
                                            <span class="badge text-bg-success">Aktif</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="alert {{ $selectedCurrentStatus ? 'alert-warning' : 'alert-info' }} mb-0 small">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            @if ($selectedCurrentStatus)
                                Akun yang dinonaktifkan tidak dapat login ke sistem hingga diaktifkan kembali oleh Administrator.
                            @else
                                Akun akan diaktifkan kembali dan pengguna dapat melakukan login ke sistem.
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-secondary" wire:click="cancelStatusChange">Batal</button>
                        @if ($selectedCurrentStatus)
                            <button type="button" class="btn btn-danger" wire:click="toggleStatus">
                                Nonaktifkan Akun
                            </button>
                        @else
                            <button type="button" class="btn btn-success" wire:click="toggleStatus">
                                Aktifkan Akun
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
