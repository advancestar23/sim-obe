<div>
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('matakuliah.create') }}" class="btn btn-primary">
            Tambah MK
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

    {{-- Alert Penolakan Hapus (KF-MK-10) --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body">
            {{-- Toolbar: Show entries & Search (KF-MK-13) --}}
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
                               placeholder="Cari Mata Kuliah...">
                        @if ($search !== '')
                            <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tabel Mata Kuliah (KF-MK-13) --}}
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="cursor: pointer; width: 140px;" wire:click="sortBy('kode_mk')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>KODE MK</span>
                                    @if ($sortField === 'kode_mk')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('nama_mk')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>NAMA MK</span>
                                    @if ($sortField === 'nama_mk')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="cursor: pointer; width: 120px;" wire:click="sortBy('sks')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>SKS</span>
                                    @if ($sortField === 'sks')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
                            <th scope="col" style="min-width: 150px;">
                                <span>CPL TERKAIT</span>
                            </th>
                            <th scope="col" style="cursor: pointer;" wire:click="sortBy('dosen_koordinator')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>DOSEN KOORDINATOR</span>
                                    @if ($sortField === 'dosen_koordinator')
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
                        @forelse ($matakuliahs as $mk)
                            @php
                                $dosenNama = $mk->dosenKoordinator?->nama_dosen ?? '-';
                                $words = explode(' ', trim($dosenNama));
                                $initials = '';
                                if (count($words) >= 2) {
                                    $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
                                } else {
                                    $initials = strtoupper(substr($dosenNama, 0, 2));
                                }
                            @endphp
                            <tr>
                                <td>
                                    <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                        {{ $mk->kode_mk }}
                                    </span>
                                </td>
                                <td class="fw-medium">{{ $mk->nama_mk }}</td>
                                <td>{{ $mk->sks }} SKS</td>
                                <td>
                                    @if ($mk->cpls->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($mk->cpls as $cpl)
                                                <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"
                                                      title="{{ $cpl->deskripsi_cpl }}">
                                                    {{ $cpl->kode_cpl }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-muted small">Belum ada</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center me-2 flex-shrink-0"
                                             style="width: 32px; height: 32px; font-size: 11px;">
                                            {{ $initials }}
                                        </div>
                                        <span>{{ $dosenNama }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('matakuliah.edit', $mk->kode_mk) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="Ubah Mata Kuliah">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <button type="button"
                                                wire:click="confirmDelete('{{ $mk->kode_mk }}')"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Hapus Mata Kuliah">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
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
                        @if ($matakuliahs->total() > 0)
                            Showing {{ $matakuliahs->firstItem() }} to {{ $matakuliahs->lastItem() }} of {{ $matakuliahs->total() }} entries
                        @else
                            Showing 0 to 0 of 0 entries
                        @endif
                    </p>
                </div>
                <div class="col-12 col-md-6 d-flex justify-content-center justify-md-end">
                    {{ $matakuliahs->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Mata Kuliah (KF-MK-15) --}}
    @if ($confirmingDeletion)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        {{-- Ikon Tempat Sampah di Dalam Lingkaran --}}
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-trash fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus Mata Kuliah</h5>
                        <p class="text-muted small mb-3">
                            Apakah Anda yakin ingin menghapus data mata kuliah <strong>{{ $deleteKodeMk }}</strong> ({{ $deleteNamaMk }})? Tindakan ini akan menghapus entri mata kuliah secara permanen jika tidak memiliki relasi kurikulum.
                        </p>

                        {{-- Target Entitas Box --}}
                        <div class="p-3 bg-light rounded border mb-4 text-start">
                            <div class="row mb-2">
                                <div class="col-6">
                                    <div class="text-muted small" style="font-size: 11px;">KODE MK</div>
                                    <div class="fw-bold">{{ $deleteKodeMk }}</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted small" style="font-size: 11px;">BEBAN SKS</div>
                                    <div class="fw-bold">{{ $deleteSks }} SKS</div>
                                </div>
                            </div>
                            <div class="mb-2">
                                <div class="text-muted small" style="font-size: 11px;">NAMA MATA KULIAH</div>
                                <div class="fw-bold">{{ $deleteNamaMk }}</div>
                            </div>
                            <div>
                                <div class="text-muted small" style="font-size: 11px;">KOORDINATOR PENGAMPU</div>
                                <div class="fw-bold d-flex align-items-center gap-1">
                                    <i class="bi bi-person-badge text-muted"></i>
                                    <span>{{ $deleteDosenNama }}</span>
                                </div>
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
