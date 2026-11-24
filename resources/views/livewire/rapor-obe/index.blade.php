<div class="py-2">
    {{-- Header Identitas Mahasiswa (KF-RPR-14) --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h4 class="fw-bold mb-1 text-dark">{{ $mahasiswa->nama_mhs }}</h4>
                <div class="text-muted small">
                    NIM: <span class="fw-semibold text-dark">{{ $mahasiswa->nim }}</span>
                </div>
            </div>
            <div class="d-none d-md-block text-end">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-7 fw-semibold rounded-pill">
                    Role Mahasiswa
                </span>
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
        <div class="row g-4">
            {{-- Kartu Matriks Capaian CPL per Mata Kuliah (KF-RPR-09) --}}
            <div class="col-12 col-xl-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title fw-bold mb-0 text-dark">Capaian CPL per Mata Kuliah</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-2 text-start" style="min-width: 180px;">Mata Kuliah</th>
                                        @foreach ($activeCpls as $cpl)
                                            <th class="text-center py-2" style="min-width: 90px;" title="{{ $cpl->deskripsi_cpl }}">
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
                                                <td class="text-center py-2">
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
                                </tbody>
                                <tfoot>
                                    <tr class="table-light border-top border-2">
                                        <td class="ps-3 py-2 fw-bold text-dark">Capaian CPL Gabungan</td>
                                        @foreach ($activeCpls as $cpl)
                                            @php $gabungan = $gabunganRows[$cpl->kode_cpl]; @endphp
                                            <td class="text-center py-2">
                                                @if ($gabungan['value'] === '-')
                                                    <span class="text-muted">-</span>
                                                @else
                                                    <span class="fw-bold text-primary">{{ $gabungan['value'] }}</span>
                                                    @if ($gabungan['is_provisional'])
                                                        <sup class="text-warning fw-bold fs-7 ms-1" title="Capaian sementara">*</sup>
                                                    @endif
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    @if ($hasProvisional)
                        <div class="card-footer bg-white border-top text-muted small py-2 px-3">
                            <span class="text-warning fw-bold">*</span> Capaian sementara: masih ada asesmen yang belum dinilai
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kartu Grafik Capaian CPL (KF-RPR-10) --}}
            <div class="col-12 col-xl-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="card-title fw-bold mb-0 text-dark">Grafik Capaian CPL</h5>
                    </div>
                    <div class="card-body d-flex flex-column align-items-center justify-content-center p-3">
                        @if ($radarData)
                            {{-- Visualisasi Radar Native SVG --}}
                            <div class="w-100 d-flex justify-content-center">
                                <svg viewBox="0 0 {{ $radarData['width'] }} {{ $radarData['height'] }}" class="w-100" style="max-width: 480px; height: auto;" xmlns="http://www.w3.org/2000/svg">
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
                            <div class="d-flex align-items-center justify-content-center gap-2 mt-3 pt-2 border-top w-100">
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
            </div>
        </div>
    @endif
</div>
