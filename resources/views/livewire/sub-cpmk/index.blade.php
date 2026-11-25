<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold text-dark mb-0">Kelola Indikator Sub-CPMK</h4>
        @if ($selectedCpmk)
            <a href="{{ route('subcpmk.create', ['cpmk' => $selectedCpmk]) }}" class="btn btn-primary">
                Tambah Sub-CPMK
            </a>
        @endif
    </div>

    {{-- Alert Flash Notifikasi Sukses --}}
    @if (session()->has('status'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('status') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Alert Error --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Kartu Pilih Mata Kuliah & CPMK (KF-SUB-02, KF-SUB-12) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="select_mk" class="form-label fw-semibold mb-1">Pilih Mata Kuliah</label>
                    <select id="select_mk" wire:model.live="selectedMk" class="form-select">
                        @forelse ($coordinatedMks as $mk)
                            <option value="{{ $mk->kode_mk }}">
                                {{ $mk->kode_mk }} - {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)
                            </option>
                        @empty
                            <option value="">Tidak ada mata kuliah yang dikoordinir</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="select_cpmk" class="form-label fw-semibold mb-1">Pilih CPMK</label>
                    <select id="select_cpmk" wire:model.live="selectedCpmk" class="form-select" {{ $activeCpmks->isEmpty() ? 'disabled' : '' }}>
                        @forelse ($activeCpmks as $c)
                            <option value="{{ $c->kode_cpmk }}">
                                {{ $c->kode_cpmk }}: {{ $c->deskripsi_cpmk }}
                            </option>
                        @empty
                            <option value="">Mata kuliah ini belum memiliki CPMK</option>
                        @endforelse
                    </select>
                </div>
            </div>
        </div>
    </div>

    @if ($selectedCpmk && $subCpmks)
        {{-- Tab Aktif | Terhapus (KF-TRH-05) --}}
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <button type="button" class="nav-link {{ $tab === 'aktif' ? 'active fw-bold' : '' }}" wire:click="setTab('aktif')">
                    Aktif
                </button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link {{ $tab === 'terhapus' ? 'active fw-bold' : '' }}" wire:click="setTab('terhapus')">
                    Terhapus
                </button>
            </li>
        </ul>

        {{-- Tabel Sub-CPMK (KF-SUB-12) --}}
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
                                   placeholder="Cari Sub-CPMK...">
                            @if ($search !== '')
                                <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($tab === 'aktif')
                    {{-- Tabel Data Sub-CPMK Aktif --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase fs-7 text-muted">
                                <tr>
                                    <th style="width: 220px;" wire:click="sortBy('kode_sub_cpmk')" role="button" class="user-select-none">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span>Kode Sub-CPMK</span>
                                            @if ($sortField === 'kode_sub_cpmk')
                                                <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                            @else
                                                <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                            @endif
                                        </div>
                                    </th>
                                    <th wire:click="sortBy('indikator')" role="button" class="user-select-none">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span>Rumusan Indikator Sub-CPMK</span>
                                            @if ($sortField === 'indikator')
                                                <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                            @else
                                                <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                            @endif
                                        </div>
                                    </th>
                                    <th style="width: 120px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subCpmks as $item)
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1 rounded fw-semibold">
                                                {{ $item->kode_sub_cpmk }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-dark">{{ $item->indikator }}</div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <a href="{{ route('subcpmk.edit', $item->kode_sub_cpmk) }}"
                                                   class="btn btn-sm btn-outline-primary"
                                                   title="Ubah Sub-CPMK">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger"
                                                        wire:click="confirmDelete('{{ $item->kode_sub_cpmk }}')"
                                                        title="Hapus Sub-CPMK">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">
                                            @if ($search !== '')
                                                Tidak ditemukan indikator Sub-CPMK yang cocok dengan kata kunci pencarian.
                                            @else
                                                Belum ada data indikator Sub-CPMK untuk CPMK ini.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    {{-- Tabel Data Sub-CPMK Terhapus (KF-TRH-05) --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase fs-7 text-muted">
                                <tr>
                                    <th style="width: 220px;" wire:click="sortBy('kode_sub_cpmk')" role="button" class="user-select-none">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span>Kode Sub-CPMK</span>
                                            @if ($sortField === 'kode_sub_cpmk')
                                                <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                            @else
                                                <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                            @endif
                                        </div>
                                    </th>
                                    <th wire:click="sortBy('indikator')" role="button" class="user-select-none">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span>Rumusan Indikator Sub-CPMK</span>
                                            @if ($sortField === 'indikator')
                                                <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                            @else
                                                <i class="bi bi-arrow-down-up text-muted opacity-50"></i>
                                            @endif
                                        </div>
                                    </th>
                                    <th style="width: 160px;" class="text-center">Waktu Dihapus</th>
                                    <th style="width: 220px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subCpmks as $item)
                                    <tr>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-dark border px-2 py-1 rounded fw-semibold">
                                                {{ $item->kode_sub_cpmk }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="text-dark">{{ $item->indikator }}</div>
                                        </td>
                                        <td class="text-center text-muted small">
                                            {{ $item->deleted_at ? $item->deleted_at->format('d/m/Y H:i') : '-' }}
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <button type="button"
                                                        wire:click="restore('{{ $item->kode_sub_cpmk }}')"
                                                        class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1"
                                                        title="Pulihkan Sub-CPMK">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Pulihkan
                                                </button>
                                                <button type="button"
                                                        wire:click="confirmForceDelete('{{ $item->kode_sub_cpmk }}')"
                                                        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                                        title="Hapus Permanen Sub-CPMK">
                                                    <i class="bi bi-trash-fill"></i> Hapus Permanen
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            Tidak ada data terhapus.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- Footer Tabel: n Indikator (KF-SUB-12) & Pagination --}}
                <div class="row align-items-center g-2 mt-3 pt-2 border-top">
                    <div class="col-12 col-md-6 text-center text-md-start">
                        <p class="text-muted small mb-0">
                            <strong>{{ $subCpmks->total() }} Indikator</strong>
                        </p>
                    </div>
                    <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                        @if (method_exists($subCpmks, 'links'))
                            {{ $subCpmks->links() }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @elseif (!$selectedMk || $coordinatedMks->isEmpty())
        <div class="card shadow-sm border-0">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-journal-x fs-1 d-block mb-2"></i>
                <p class="mb-0">Anda tidak memiliki mata kuliah yang dikoordinir saat ini.</p>
            </div>
        </div>
    @else
        <div class="card shadow-sm border-0">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-card-checklist fs-1 d-block mb-2"></i>
                <p class="mb-0">Mata kuliah ini belum memiliki CPMK aktif. Silakan tambahkan CPMK terlebih dahulu melalui menu CPMK.</p>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus Sub-CPMK (KF-SUB-08, KF-SUB-15) --}}
    @if ($confirmingDeletion)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-exclamation-triangle-fill fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus Sub-CPMK</h5>

                        @if ($deleteHasNilai)
                            <p class="text-muted small mb-3">
                                Apakah Anda yakin ingin menghapus data <strong>{{ $deleteKodeSubCpmk }}</strong>? Sub-CPMK tidak akan ditampilkan lagi, dan disimpan sebagai riwayat karena CPMK induknya sudah memiliki nilai.
                            </p>
                        @else
                            <p class="text-muted small mb-3">
                                Apakah Anda yakin ingin menghapus data <strong>{{ $deleteKodeSubCpmk }}</strong>? Tindakan ini menghapus Sub-CPMK secara permanen dan tidak dapat dibatalkan.
                            </p>
                        @endif

                        {{-- Rincian Entri Sub-CPMK Box (KF-SUB-15) --}}
                        <div class="p-3 bg-light rounded border text-start mb-4 small">
                            <div class="fw-semibold text-dark mb-2 border-bottom pb-1">Rincian Entri Sub-CPMK:</div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Mata Kuliah:</span>
                                <span class="fw-semibold text-dark">{{ $deleteKodeMk }} - {{ $deleteNamaMk }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Kode Entitas:</span>
                                <span class="badge bg-secondary-subtle text-dark border">{{ $deleteKodeSubCpmk }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">CPL Terkait:</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $deleteKodeCpl }}</span>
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

    {{-- Modal Konfirmasi Hapus Permanen Sub-CPMK (KF-TRH-07) --}}
    @if ($confirmingForceDeletion)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-exclamation-triangle-fill fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus Permanen Sub-CPMK</h5>

                        <p class="text-muted small mb-4">
                            Hapus permanen Sub-CPMK {{ $forceDeleteKodeSubCpmk }}? Data tidak dapat dipulihkan.
                        </p>

                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border px-4" wire:click="cancelForceDelete">
                                Batal
                            </button>
                            <button type="button" class="btn btn-danger px-4" wire:click="forceDelete">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
