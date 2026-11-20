<div>
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('cpmk.create', ['kode_mk' => $selectedMk]) }}" class="btn btn-primary">
            Tambah CPMK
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

    {{-- Alert Error --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Kartu Pilih Mata Kuliah (KF-CPMK-17) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-6">
                    <label for="select_mk" class="form-label fw-semibold mb-1">Pilih Mata Kuliah</label>
                    <select id="select_mk" wire:model.live="selectedMk" class="form-select">
                        <option value="">-- Pilih Mata Kuliah --</option>
                        @foreach ($matakuliahList as $mk)
                            <option value="{{ $mk->kode_mk }}">
                                {{ $mk->kode_mk }} - {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)
                            </option>
                        @endforeach
                    </select>
                </div>
                @if ($selectedMkModel)
                    <div class="col-12 col-md-6 d-flex align-items-center justify-content-md-end gap-2 pt-md-3">
                        <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                            Dosen Koordinator: {{ $selectedMkModel->dosenKoordinator?->nama_dosen ?? '-' }}
                        </span>
                        <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                            Bobot: {{ $selectedMkModel->sks }} SKS
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($selectedMk !== '' && $selectedMkModel)
        {{-- Penanda "Belum Lengkap" (KF-CPMK-03, KF-CPMK-17) --}}
        @if ($isBelumLengkap)
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="alert">
                <i class="bi bi-exclamation-circle-fill flex-shrink-0 fs-5"></i>
                <div>
                    <strong>Perhatian:</strong> Total bobot asesmen mata kuliah ini belum lengkap (saat ini: <strong>{{ $totalBobotMk }}%</strong> dari 100%). Total bobot asesmen harus mencapai 100% sebelum kelas dapat dinilai.
                </div>
            </div>
        @endif

        {{-- Tabel CPMK --}}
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
                                   placeholder="Cari CPMK...">
                            @if ($search !== '')
                                <button class="btn btn-outline-secondary" type="button" wire:click="$set('search', '')">
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tabel Data CPMK --}}
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col" style="cursor: pointer; width: 150px;" wire:click="sortBy('kode_cpmk')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>KODE CPMK</span>
                                        @if ($sortField === 'kode_cpmk')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" style="cursor: pointer;" wire:click="sortBy('deskripsi_cpmk')">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span>RUMUSAN CPMK</span>
                                        @if ($sortField === 'deskripsi_cpmk')
                                            <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted small"></i>
                                        @endif
                                    </div>
                                </th>
                                <th scope="col" class="text-center" style="width: 130px;">CPL TERKAIT</th>
                                <th scope="col" class="text-center" style="width: 100px;">BOBOT</th>
                                <th scope="col" class="text-center" style="width: 120px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cpmks as $cpmk)
                                <tr>
                                    <td>
                                        <a href="{{ route('cpmk.edit', $cpmk->kode_cpmk) }}" class="text-primary fw-semibold text-decoration-none">
                                            {{ $cpmk->kode_cpmk }}
                                        </a>
                                    </td>
                                    <td>{{ $cpmk->deskripsi_cpmk }}</td>
                                    <td class="text-center">
                                        <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                            {{ $cpmk->kode_cpl }}
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold">
                                        {{ $cpmk->totalBobot() }}%
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('cpmk.edit', $cpmk->kode_cpmk) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Ubah CPMK">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button"
                                                    wire:click="confirmDelete('{{ $cpmk->kode_cpmk }}')"
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Hapus CPMK">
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
                            @if (method_exists($cpmks, 'total') && $cpmks->total() > 0)
                                Showing {{ $cpmks->firstItem() }} to {{ $cpmks->lastItem() }} of {{ $cpmks->total() }} entries
                            @else
                                Showing 0 to 0 of 0 entries
                            @endif
                        </p>
                    </div>
                    <div class="col-12 col-md-6 d-flex justify-content-center justify-md-end">
                        @if (method_exists($cpmks, 'links'))
                            {{ $cpmks->links() }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card shadow-sm border-0">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-book fs-1 d-block mb-2"></i>
                <p class="mb-0">Silakan pilih mata kuliah terlebih dahulu untuk melihat dan mengelola data CPMK.</p>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus CPMK (KF-CPMK-12, KF-CPMK-20) --}}
    @if ($confirmingDeletion)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow border-0">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-trash fs-2"></i>
                        </div>

                        <h5 class="modal-title fw-bold text-dark mb-2">Konfirmasi Hapus CPMK</h5>

                        @if ($deleteHasNilai)
                            <p class="text-muted small mb-3">
                                CPMK ini memiliki asesmen yang sudah bernilai. Menghapusnya akan menghilangkan CPMK dari capaian mahasiswa, sedangkan nilainya tetap tersimpan. Lanjutkan?
                            </p>
                        @else
                            <p class="text-muted small mb-3">
                                Apakah Anda yakin ingin menghapus data <strong>{{ $deleteKodeCpmk }}</strong>? Tindakan ini menghapus CPMK beserta Sub-CPMK dan asesmennya secara permanen dan tidak dapat dibatalkan.
                            </p>
                        @endif

                        {{-- Rincian Entri Kurikulum Box (KF-CPMK-20) --}}
                        <div class="p-3 bg-light rounded border text-start mb-4 small">
                            <div class="fw-semibold text-dark mb-2 border-bottom pb-1">Rincian Entri Kurikulum:</div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Mata Kuliah:</span>
                                <span class="fw-semibold text-dark">{{ $deleteKodeMk }} - {{ $deleteNamaMk }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Kode Entitas:</span>
                                <span class="badge bg-secondary-subtle text-dark border">{{ $deleteKodeCpmk }}</span>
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
</div>
