<div>
    {{-- Kartu Filter Mata Kuliah (Dosen Koordinator) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-6">
                    <label for="select_mk" class="form-label fw-semibold mb-1">Pilih Mata Kuliah</label>
                    <select id="select_mk" wire:model.live="selectedMk" class="form-select">
                        <option value="">Semua Mata Kuliah</option>
                        @foreach ($coordinatedMks as $mk)
                            <option value="{{ $mk->kode_mk }}">
                                {{ $mk->kode_mk }} - {{ $mk->nama_mk }} ({{ $mk->sks }} SKS)
                            </option>
                        @endforeach
                    </select>
                </div>
                @if ($selectedMkModel)
                    <div class="col-12 col-md-6 d-flex align-items-center justify-content-md-end gap-2 pt-md-3">
                        <span class="badge bg-light text-dark border px-3 py-2 fw-normal">
                            Bobot: {{ $selectedMkModel->sks }} SKS
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            {{-- Toolbar: Show entries & Search (KF-CPMK-21) --}}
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

            {{-- Tabel Hanya-Baca Dosen Koordinator (KF-CPMK-21) --}}
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" style="cursor: pointer; width: 220px;" wire:click="sortBy('kode_mk')">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span>MATA KULIAH</span>
                                    @if ($sortField === 'kode_mk')
                                        <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-muted small"></i>
                                    @endif
                                </div>
                            </th>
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
                            <th scope="col">RUMUSAN CPMK</th>
                            <th scope="col" style="width: 250px;">ASESMEN DAN BOBOT</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cpmks as $cpmk)
                            <tr>
                                <td class="fw-semibold">
                                    {{ $cpmk->matakuliah?->kode_mk }} - {{ $cpmk->matakuliah?->nama_mk }}
                                </td>
                                <td>
                                    <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                        {{ $cpmk->kode_cpmk }}
                                    </span>
                                </td>
                                <td>{{ $cpmk->deskripsi_cpmk }}</td>
                                <td>
                                    @php
                                        $asesmenStrings = $cpmk->asesmens->map(function ($a) {
                                            $teknik = match($a->teknik_penilaian) {
                                                'tugas' => 'Tugas',
                                                'quiz' => 'Quiz',
                                                'uts' => 'UTS',
                                                'uas' => 'UAS',
                                                default => ucfirst($a->teknik_penilaian),
                                            };
                                            return $teknik . ' ' . (float) $a->bobot_persentase . '%';
                                        });
                                    @endphp
                                    @if ($asesmenStrings->isEmpty())
                                        <span class="text-muted fst-italic">Belum ada asesmen</span>
                                    @else
                                        <span class="fw-semibold text-dark">{{ $asesmenStrings->implode(', ') }}</span>
                                    @endif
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
                        @if ($cpmks->total() > 0)
                            Showing {{ $cpmks->firstItem() }} to {{ $cpmks->lastItem() }} of {{ $cpmks->total() }} entries
                        @else
                            Showing 0 to 0 of 0 entries
                        @endif
                    </p>
                </div>
                <div class="col-12 col-md-6 d-flex justify-content-center justify-md-end">
                    {{ $cpmks->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
