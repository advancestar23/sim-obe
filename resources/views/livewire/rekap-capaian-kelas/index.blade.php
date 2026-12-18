<div>
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Filter Kelas dan Semester (KF-RKPK-02) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            @if ($kelasList->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Anda belum memiliki kelas.
                </div>
            @else
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-lg-6">
                        <label for="select_kelas_rekap" class="form-label fw-semibold mb-1">Pilih Kelas</label>
                        <select id="select_kelas_rekap" wire:model.live="selectedKelasId" class="form-select">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($kelasList as $kls)
                                <option wire:key="rkpk-kls-{{ $kls->id_kelas }}" value="{{ $kls->id_kelas }}">
                                    {{ $kls->matakuliah?->kode_mk }} - {{ $kls->nama_kls }} ({{ $kls->matakuliah?->nama_mk }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-lg-4">
                        <label for="select_semester_rekap" class="form-label fw-semibold mb-1">Semester</label>
                        <select id="select_semester_rekap"
                                wire:model.live="selectedSemester"
                                class="form-select"
                                @if (! $selectedKelas || $semesters->isEmpty()) disabled @endif>
                            @if ($semesters->isEmpty())
                                <option value="">-- Tidak ada semester --</option>
                            @else
                                @foreach ($semesters as $sem)
                                    <option wire:key="rkpk-sem-{{ $sem }}" value="{{ $sem }}">{{ $sem }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    <div class="col-12 col-lg-2 d-grid">
                        <button type="button"
                                wire:click="exportExcel"
                                wire:loading.attr="disabled"
                                wire:target="exportExcel"
                                class="btn btn-success"
                                @if (! $selectedKelas || $totalPeserta === 0) disabled @endif>
                            Export Excel
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($kelasList->isNotEmpty())
        <div class="card shadow-sm border-0">
            <div class="card-body">
                @if (! $selectedKelas)
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                        Pilih kelas terlebih dahulu.
                    </div>
                @elseif ($semesters->isEmpty() || $totalPeserta === 0)
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                        Tidak ada data
                    </div>
                @else
                    {{-- Toolbar: Show entries & Search (KF-RKPK-06) --}}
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

                    {{-- Tabel Capaian CPMK per Mahasiswa (KF-RKPK-03, 04, 05, 06) --}}
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">No</th>
                                    <th style="cursor: pointer; min-width: 140px;" wire:click="sortBy('nim')">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <span>NIM</span>
                                            @if ($sortField === 'nim')
                                                <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                            @else
                                                <i class="bi bi-arrow-down-up text-muted small"></i>
                                            @endif
                                        </div>
                                    </th>
                                    <th style="cursor: pointer; min-width: 200px;" wire:click="sortBy('nama_mhs')">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <span>Nama</span>
                                            @if ($sortField === 'nama_mhs')
                                                <i class="bi bi-arrow-{{ $sortDirection === 'asc' ? 'up' : 'down' }}"></i>
                                            @else
                                                <i class="bi bi-arrow-down-up text-muted small"></i>
                                            @endif
                                        </div>
                                    </th>
                                    @foreach ($cpmkColumns as $col)
                                        <th wire:key="rkpk-col-{{ $col['id_mk_cpmk'] }}" class="text-center text-nowrap" style="min-width: 130px;">
                                            {{ $col['kode_cpmk'] }}
                                            @if (! $col['is_active'])
                                                <span class="d-block small fw-normal text-muted">(tidak aktif)</span>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pesertaRows as $row)
                                    <tr wire:key="rkpk-row-{{ $row['id_kuliah'] }}">
                                        <td class="text-center">{{ ($pesertaRows->firstItem() ?? 1) + $loop->index }}</td>
                                        <td class="font-monospace fw-medium">{{ $row['nim'] }}</td>
                                        <td>{{ $row['nama_mhs'] }}</td>
                                        @foreach ($cpmkColumns as $col)
                                            @php $cell = $row['cells'][$col['id_mk_cpmk']]; @endphp
                                            <td class="text-center text-nowrap">
                                                @if (! $cell['has_nilai'])
                                                    <span class="text-muted">-</span>
                                                @else
                                                    <span>{{ $cell['display'] }}</span>
                                                    @if ($cell['is_provisional'])
                                                        <sup class="text-warning fw-bold ms-1">*</sup>
                                                    @endif
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 3 + count($cpmkColumns) }}" class="text-center py-4 text-muted">
                                            <em>Tidak ada data</em>
                                        </td>
                                    </tr>
                                @endforelse

                                {{-- Baris Rata-Rata Kelas (KF-RKPK-04, KF-RKPK-06: selalu di bawah, tidak ikut urut/paginasi) --}}
                                <tr class="table-light fw-bold">
                                    <td colspan="3" class="text-end pe-3">Rata-rata Kelas</td>
                                    @foreach ($cpmkColumns as $col)
                                        @php $avg = $averages[$col['id_mk_cpmk']]; @endphp
                                        <td class="text-center text-nowrap">
                                            @if ($avg['has_data'])
                                                {{ $avg['display'] }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Keterangan di Bawah Tabel (KF-RKPK-03, KF-RKPK-05) --}}
                    <div class="text-muted small mt-3">
                        <div>Skor (persentase capaian)</div>
                        @if ($hasProvisional)
                            <div class="mt-1">
                                <span class="text-warning fw-bold">*</span> Capaian sementara: masih ada asesmen yang belum dinilai, tidak dihitung dalam rata-rata.
                            </div>
                        @endif
                    </div>

                    {{-- Footer: Info & Pagination (KF-RKPK-06) --}}
                    <div class="row align-items-center g-2 mt-3 pt-2 border-top">
                        <div class="col-12 col-md-6 text-center text-md-start">
                            <p class="text-muted small mb-0">
                                @if ($pesertaRows->total() > 0)
                                    Showing {{ $pesertaRows->firstItem() }} to {{ $pesertaRows->lastItem() }} of {{ $pesertaRows->total() }} entries
                                @else
                                    Showing 0 to 0 of 0 entries
                                @endif
                            </p>
                        </div>
                        <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                            {{ $pesertaRows->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
