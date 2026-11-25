<div>
    {{-- Header & Tombol Aksi --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0 fw-bold">Input Nilai</h4>
        <div>
            @if ($selectedKelas && $selectedCpmk && ! $allFilled && $totalPeserta > 0)
                <a href="{{ route('nilai.input', ['kelas' => $selectedKelas->id_kelas, 'cpmk' => $selectedCpmk->kode_cpmk]) }}"
                   class="btn btn-primary">
                    Input Nilai
                </a>
            @endif
        </div>
    </div>

    {{-- Peringatan KN-16: Kelas yang tersembunyi karena total bobot MK < 100 --}}
    @if ($hiddenClasses->isNotEmpty())
        <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                Nilai belum dapat diinput untuk kelas berikut karena total bobot asesmen MK belum 100:
                <strong>
                    {{ $hiddenClasses->map(fn($item) => $item['kelas']->nama_kls . ' (' . ($item['kelas']->matakuliah?->nama_mk ?? $item['kelas']->kode_mk) . ')')->join(', ') }}
                </strong>.
                Hubungi Admin.
            </div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Flash Notifikasi Sukses --}}
    @if (session()->has('status') || session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('status') ?? session('success') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Flash Notifikasi Error --}}
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Kartu Pilihan: Kelas yang Diampu & CPMK (KF-NILAI-15) --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="select_kelas" class="form-label fw-semibold mb-1">Pilih Kelas yang Diampu</label>
                    <select id="select_kelas" wire:model.live="selectedKelasId" class="form-select">
                        @if ($eligibleClasses->isEmpty())
                            <option value="">-- Tidak ada kelas yang memenuhi syarat --</option>
                        @else
                            @foreach ($eligibleClasses as $kls)
                                <option value="{{ $kls->id_kelas }}">
                                    {{ $kls->kode_mk }}-{{ $kls->nama_kls }} - {{ $kls->matakuliah?->nama_mk }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label for="select_cpmk" class="form-label fw-semibold mb-1">Pilih CPMK</label>
                    <select id="select_cpmk" wire:model.live="selectedCpmkId" class="form-select" @disabled($cpmkList->isEmpty())>
                        @if ($cpmkList->isEmpty())
                            <option value="">-- Tidak ada CPMK dengan asesmen --</option>
                        @else
                            @foreach ($cpmkList as $cpmk)
                                <option value="{{ $cpmk->kode_cpmk }}">
                                    {{ $cpmk->kode_cpmk }}: {{ $cpmk->deskripsi_cpmk }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Card Grid Mahasiswa dan Nilai Asesmen --}}
    <div class="card shadow-sm border-0">
        <div class="card-body">
            @if ($eligibleClasses->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Tidak ada data kelas yang dapat diinputkan nilai saat ini.
                </div>
            @elseif (! $selectedKelas)
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Pilih kelas terlebih dahulu.
                </div>
            @elseif ($cpmkList->isEmpty())
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Mata kuliah ini belum memiliki CPMK dengan asesmen aktif.
                </div>
            @elseif (! $selectedCpmk)
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
                    Pilih CPMK terlebih dahulu.
                </div>
            @else
                {{-- Konteks di atas grid (KF-NILAI-05, KN-11) --}}
                <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div>
                            <span class="text-muted small">Kelas:</span>
                            <span class="fw-semibold">{{ $selectedKelas->nama_kls }}</span>
                        </div>
                        <div class="border-start ps-3">
                            <span class="text-muted small">Mata Kuliah:</span>
                            <span class="fw-semibold">{{ $selectedKelas->matakuliah?->nama_mk }} ({{ $selectedKelas->kode_mk }})</span>
                        </div>
                        <div class="border-start ps-3">
                            <span class="text-muted small">CPMK:</span>
                            <span class="fw-semibold">{{ $selectedCpmk->kode_cpmk }}</span>
                        </div>
                    </div>
                    <div class="text-muted small">
                       Bobot CPMK (dari asesmen): <span class="fw-semibold">{{ $asesmens->sum('bobot_persentase') }}%</span>
                    </div>
                </div>

                {{-- Toolbar Show entries --}}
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
                </div>

                {{-- Tabel Nilai --}}
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th style="width: 140px;">NIM</th>
                                <th>Nama Mahasiswa</th>
                                @foreach ($asesmens as $asesmen)
                                    <th class="text-center" style="min-width: 110px;">
                                        {{ strtoupper($asesmen->teknik_penilaian) }} ({{ (float) $asesmen->bobot_persentase }}%)
                                    </th>
                                @endforeach
                                @if ($hasAnyNilai)
                                    <th class="text-center" style="width: 120px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pesertaList as $index => $peserta)
                                <tr>
                                    <td class="text-center text-muted">
                                        {{ $pesertaList->firstItem() + $index }}
                                    </td>
                                    <td class="fw-semibold">
                                        {{ $peserta->mahasiswa?->nim }}
                                    </td>
                                    <td>
                                        {{ $peserta->mahasiswa?->nama_mhs }}
                                    </td>
                                    @foreach ($asesmens as $asesmen)
                                        @php
                                            $nilai = $peserta->nilaiAsesmens->firstWhere('id_asesmen', $asesmen->id_asesmen);
                                        @endphp
                                        <td class="text-center">
                                            @if ($nilai !== null)
                                                {{ (float) $nilai->nilai_angka }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    @if ($hasAnyNilai)
                                        <td class="text-center">
                                            <a href="{{ route('nilai.edit', ['kuliah' => $peserta->id_kuliah, 'cpmk' => $selectedCpmk->kode_cpmk]) }}"
                                               class="btn btn-sm btn-outline-primary">
                                                Edit Nilai
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ 3 + $asesmens->count() + ($hasAnyNilai ? 1 : 0) }}" class="text-center py-4 text-muted">
                                        Tidak ada data
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paging --}}
                @if ($pesertaList && $pesertaList->hasPages())
                    <div class="row align-items-center g-2 mt-3 pt-2 border-top">
                        <div class="col-12 col-md-6 text-center text-md-start">
                            <p class="text-muted small mb-0">
                                Showing {{ $pesertaList->firstItem() }} to {{ $pesertaList->lastItem() }} of {{ $pesertaList->total() }} entries
                            </p>
                        </div>
                        <div class="col-12 col-md-6 d-flex justify-content-center justify-content-md-end">
                            {{ $pesertaList->links() }}
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
