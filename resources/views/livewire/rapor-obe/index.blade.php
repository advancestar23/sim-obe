<div class="py-2">
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Header Identitas Mahasiswa (KF-RPR-14, KF-RPR-20) --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 w-100">
                <div>
                    <h4 class="fw-bold mb-1 text-dark">{{ $mahasiswa->nama_mhs }}</h4>
                    <div class="text-muted small">
                        NIM: <span class="fw-semibold text-dark">{{ $mahasiswa->nim }}</span>
                    </div>
                </div>
                @if ($hasNilai)
                    <div class="flex-shrink-0 ms-sm-auto text-sm-end">
                        <a href="{{ route('rapor-obe.pdf') }}" class="btn btn-primary">
                            Unduh PDF
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Kondisi Data Kosong (KF-RPR-04) --}}
    @if (! $hasNilai)
        <div class="alert alert-info d-flex align-items-center gap-2 mb-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill fs-5"></i>
            <div>Data nilai belum tersedia</div>
        </div>
    @else
        {{-- Kartu Matriks Capaian CPL per Mata Kuliah (Full Width) (KF-RPR-09) --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">Capaian CPL per Mata Kuliah</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3 py-2 text-start" style="min-width: 220px;">Mata Kuliah</th>
                                @foreach ($activeCpls as $cpl)
                                    <th class="text-center py-2 px-3 text-nowrap" style="min-width: 150px;">
                                        {{ $cpl->kode_cpl }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matrixRows as $row)
                                <tr>
                                    <td class="ps-3 py-2 fw-medium text-dark">
                                        {{ $row['nama_mk'] }}
                                    </td>
                                    @foreach ($activeCpls as $cpl)
                                        @php $cell = $row['cpls'][$cpl->kode_cpl]; @endphp
                                        <td class="text-center py-2 px-3 text-nowrap">
                                            @if ($cell['value'] === '-')
                                                <span class="text-muted">-</span>
                                            @else
                                                <span class="fw-semibold text-dark">{{ $cell['value'] }}</span>
                                                @if ($cell['is_provisional'])
                                                    <sup class="text-warning fw-bold fs-7 ms-1" title="Capaian sementara">*</sup>
                                                @endif
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach

                            <tr class="table-light">
                                <td class="ps-3 py-2 fw-semibold text-dark text-nowrap">Capaian CPL Gabungan</td>
                                @foreach ($activeCpls as $cpl)
                                    @php $gabungan = $gabunganRows[$cpl->kode_cpl]; @endphp
                                    <td class="text-center py-2 px-3 text-nowrap">
                                        @if ($gabungan['value'] === '-')
                                            <span class="text-muted">-</span>
                                        @else
                                            <span class="fw-semibold text-primary">{{ $gabungan['value'] }}</span>
                                            @if ($gabungan['is_provisional'])
                                                <sup class="text-warning fw-bold fs-7 ms-1" title="Capaian sementara">*</sup>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if ($hasProvisional)
                    <div class="text-muted small mt-2 pt-1">
                        <span class="text-warning fw-bold">*</span> Capaian sementara: masih ada asesmen yang belum dinilai
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu Grafik Capaian CPL (Di Bawah Tabel) (KF-RPR-10) --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">Grafik Capaian CPL</h5>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center p-4">
                @if ($radarData)
                    {{-- Visualisasi Radar Native SVG --}}
                    <div class="w-100 d-flex justify-content-center">
                        <svg viewBox="0 0 {{ $radarData['width'] }} {{ $radarData['height'] }}" class="w-100" style="max-width: 520px; height: auto;" xmlns="http://www.w3.org/2000/svg">
                            {{-- Garis Bantu Poligon (Level 20, 40, 60, 80, 100) --}}
                            @foreach ($radarData['levels'] as $grid)
                                <polygon points="{{ $grid['polygon'] }}" fill="none" stroke="#e2e8f0" stroke-width="1.2" stroke-dasharray="3,3" />
                                <text x="{{ $radarData['cx'] + 4 }}" y="{{ $grid['label_y'] + 10 }}" font-size="9" fill="#94a3b8" font-family="sans-serif">{{ $grid['level'] }}</text>
                            @endforeach

                            {{-- Sumbu Garis dan Label CPL --}}
                            @foreach ($radarData['axes'] as $axis)
                                <line x1="{{ $radarData['cx'] }}" y1="{{ $radarData['cy'] }}" x2="{{ $axis['x2'] }}" y2="{{ $axis['y2'] }}" stroke="#cbd5e1" stroke-width="1.2" />
                                <text x="{{ $axis['lx'] }}" y="{{ $axis['ly'] }}" text-anchor="{{ $axis['text_anchor'] }}" dominant-baseline="central" font-size="11" font-weight="600" fill="#334155" font-family="sans-serif">
                                    {{ $axis['kode_cpl'] }} ({{ $axis['formatted'] }})
                                </text>
                            @endforeach

                            {{-- Poligon Capaian CPL Gabungan --}}
                            <polygon points="{{ $radarData['polygon'] }}" fill="#0d6efd" fill-opacity="0.2" stroke="#0d6efd" stroke-width="2.5" />

                            {{-- Titik-Titik Data Capaian --}}
                            @foreach ($radarData['circles'] as $circle)
                                <circle cx="{{ $circle['cx'] }}" cy="{{ $circle['cy'] }}" r="4.5" fill="#0d6efd" stroke="#ffffff" stroke-width="1.5">
                                    <title>{{ $circle['cpl'] }}: {{ $circle['value'] }}</title>
                                </circle>
                            @endforeach
                        </svg>
                    </div>

                    {{-- Legenda di Bawah Grafik (KF-RPR-10) --}}
                    <div class="d-flex align-items-center justify-content-center gap-2 mt-3 pt-3 border-top w-100" style="max-width: 520px;">
                        <span class="d-inline-block rounded-1" style="width: 14px; height: 14px; background-color: rgba(13, 110, 253, 0.4); border: 2px solid #0d6efd;"></span>
                        <span class="text-secondary small fw-medium">Capaian CPL (%)</span>
                    </div>
                @else
                    {{-- Kondisi CPL < 3 (KF-RPR-10) --}}
                    <div class="text-center py-5 text-muted px-3">
                        <i class="bi bi-pie-chart text-secondary mb-3 d-block" style="font-size: 2.5rem;"></i>
                        <p class="mb-0 fw-medium">Grafik tampil jika minimal 3 CPL memiliki capaian</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu Capaian CPMK (Di Bawah Grafik Capaian CPL) --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                <h5 class="card-title fw-bold mb-0 text-dark">Capaian CPMK</h5>
                <div class="d-flex align-items-center gap-2">
                    <label for="filter_cpmk_cpl" class="form-label small text-muted mb-0 text-nowrap">Filter CPL:</label>
                    <select id="filter_cpmk_cpl"
                            wire:model.live="selectedCpl"
                            class="form-select form-select-sm"
                            style="min-width: 150px;">
                        <option value="">Semua CPL</option>
                        @foreach ($cpmkCplOptions as $kodeCpl)
                            <option wire:key="rapor-cpl-opt-{{ $kodeCpl }}" value="{{ $kodeCpl }}">
                                {{ $kodeCpl }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                {{-- Grafik Radar CPMK --}}
                <div class="d-flex flex-column align-items-center justify-content-center mb-4 pb-3 border-bottom">
                    @if ($cpmkRadarData)
                        <div class="w-100 d-flex justify-content-center">
                            <svg viewBox="0 0 {{ $cpmkRadarData['width'] }} {{ $cpmkRadarData['height'] }}" class="w-100" style="max-width: 520px; height: auto;" xmlns="http://www.w3.org/2000/svg">
                                @foreach ($cpmkRadarData['levels'] as $grid)
                                    <polygon points="{{ $grid['polygon'] }}" fill="none" stroke="#e2e8f0" stroke-width="1.2" stroke-dasharray="3,3" />
                                    <text x="{{ $cpmkRadarData['cx'] + 4 }}" y="{{ $grid['label_y'] + 10 }}" font-size="9" fill="#94a3b8" font-family="sans-serif">{{ $grid['level'] }}</text>
                                @endforeach

                                @foreach ($cpmkRadarData['axes'] as $axis)
                                    <line x1="{{ $cpmkRadarData['cx'] }}" y1="{{ $cpmkRadarData['cy'] }}" x2="{{ $axis['x2'] }}" y2="{{ $axis['y2'] }}" stroke="#cbd5e1" stroke-width="1.2" />
                                    <text x="{{ $axis['lx'] }}" y="{{ $axis['ly'] }}" text-anchor="{{ $axis['text_anchor'] }}" dominant-baseline="central" font-size="11" font-weight="600" fill="#334155" font-family="sans-serif">
                                        {{ $axis['kode_cpl'] }} ({{ $axis['formatted'] }})
                                    </text>
                                @endforeach

                                <polygon points="{{ $cpmkRadarData['polygon'] }}" fill="#0d6efd" fill-opacity="0.2" stroke="#0d6efd" stroke-width="2.5" />

                                @foreach ($cpmkRadarData['circles'] as $circle)
                                    <circle cx="{{ $circle['cx'] }}" cy="{{ $circle['cy'] }}" r="4.5" fill="#0d6efd" stroke="#ffffff" stroke-width="1.5">
                                        <title>{{ $circle['cpl'] }}: {{ $circle['value'] }}</title>
                                    </circle>
                                @endforeach
                            </svg>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-2 mt-3 pt-3 border-top w-100" style="max-width: 520px;">
                            <span class="d-inline-block rounded-1" style="width: 14px; height: 14px; background-color: rgba(13, 110, 253, 0.4); border: 2px solid #0d6efd;"></span>
                            <span class="text-secondary small fw-medium">Capaian CPMK (%)</span>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted px-3">
                            <i class="bi bi-pie-chart text-secondary mb-2 d-block" style="font-size: 2.25rem;"></i>
                            <p class="mb-0 fw-medium">Grafik tampil jika minimal 3 CPMK memiliki capaian</p>
                        </div>
                    @endif
                </div>

                {{-- Tabel Capaian CPMK --}}
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3 py-2 text-start" style="width: 130px;">Kode CPMK</th>
                                <th class="py-2 text-start">Rumusan CPMK</th>
                                <th class="py-2 text-center" style="width: 110px;">CPL</th>
                                <th class="py-2 text-center" style="min-width: 170px;">Capaian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($cpmkRows as $row)
                                <tr wire:key="cpmk-row-{{ $row['kode_cpmk'] }}">
                                    <td class="ps-3 py-2 fw-semibold text-dark">{{ $row['kode_cpmk'] }}</td>
                                    <td class="py-2 text-dark">{{ $row['deskripsi_cpmk'] }}</td>
                                    <td class="py-2 text-center fw-semibold text-dark">{{ $row['kode_cpl'] }}</td>
                                    <td class="py-2 text-center">
                                        <span class="fw-semibold text-dark">{{ $row['capaian_text'] }}</span>
                                        @if ($row['is_provisional'])
                                            <sup class="text-warning fw-bold fs-7 ms-1" title="Capaian sementara">*</sup>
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

                <div class="text-muted small mt-3 pt-1">
                    Cara membaca capaian: skor diperoleh / bobot asesmen yang sudah dinilai.
                </div>

                @if ($hasCpmkProvisional)
                    <div class="text-muted small mt-1">
                        <span class="text-warning fw-bold">*</span> Capaian sementara: masih ada asesmen yang belum dinilai
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
