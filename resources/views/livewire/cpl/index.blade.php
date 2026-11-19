<div>
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('cpl.create') }}" class="btn btn-primary">
            Tambah CPL
        </a>
    </div>

    {{-- Alert Flash Notifikasi Sukses --}}
    @if (session()->has('status'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('status') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Alert Penolakan Hapus (KF-CPL-09) --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body">
            {{-- Toolbar: Show entries & Search (KF-CPL-12) --}}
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
                               placeholder="Cari CPL...">
                        @if ($search !== '')
                            <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tabel CPL (KF-CPL-12) --}}
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="cursor: pointer; width: 160px;" wire:click="sortBy('kode_cpl')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>KODE CPL</span>
                                    @if ($sortField === 'kode_cpl')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('deskripsi_cpl')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>RUMUSAN CPL</span>
                                    @if ($sortField === 'deskripsi_cpl')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" class="text-center" style="width: 120px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cpls as $cpl)
                            <tr>
                                <td>
                                    <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fs-7">
                                        {{ $cpl->kode_cpl }}
                                    </span>
                                </td>
                                <td>{{ $cpl->deskripsi_cpl }}</td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('cpl.edit', $cpl->kode_cpl) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Ubah CPL">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button"
                                                wire:click="confirmDelete('{{ $cpl->kode_cpl }}')"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus CPL">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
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
                        @if ($cpls->total() > 0)
                            Showing {{ $cpls->firstItem() }} to {{ $cpls->lastItem() }} of {{ $cpls->total() }} entries
                        @else
                            Showing 0 to 0 of 0 entries
                        @endif
                    </p>
                </div>
                <div class="col-12 col-md-6 d-flex justify-content-center justify-md-end">
                    {{ $cpls->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus CPL (KF-CPL-14) --}}
    @if ($confirmingDeletion)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        {{-- Ikon Tempat Sampah di Dalam Lingkaran --}}
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-trash fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus CPL</h5>
                        <p class="text-muted small mb-3">
                            Apakah Anda yakin ingin menghapus data <strong>{{ $deleteKodeCpl }}</strong>? Tindakan ini tidak dapat dibatalkan.
                        </p>

                        {{-- Target Entitas Box --}}
                        <div class="d-flex align-items-center justify-content-between p-2 px-3 bg-light rounded border mb-4">
                            <div class="d-flex align-items-center text-muted small">
                                <i class="bi bi-info-circle me-2"></i>
                                <span>Target Entitas:</span>
                            </div>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold">
                                Kode: {{ $deleteKodeCpl }}
                            </span>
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
