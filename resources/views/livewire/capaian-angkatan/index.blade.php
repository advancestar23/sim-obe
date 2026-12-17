<div class="py-2">
    {{-- Kartu Filter Angkatan & Tab CPL / CPMK (KF-CPA-02, KF-CPA-03, KF-CPA-06) --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 p-md-4">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="selectedAngkatan" class="form-label fw-semibold small text-dark mb-1">
                        Pilih Angkatan
                    </label>
                    <select id="selectedAngkatan"
                            wire:model.live="selectedAngkatan"
                            class="form-select">
                        @forelse ($availableAngkatans as $angkatan)
                            <option wire:key="angkatan-{{ $angkatan['kode'] }}" value="{{ $angkatan['kode'] }}">
                                {{ $angkatan['label'] }}
                            </option>
                        @empty
                            <option value="">Belum ada data angkatan</option>
                        @endforelse
                    </select>
                </div>

                @if ($activeTab === 'cpmk')
                    <div class="col-12 col-md-4">
                        <label for="selectedCpl" class="form-label fw-semibold small text-dark mb-1">
                            Filter CPL
                        </label>
                        <select id="selectedCpl"
                                wire:model.live="selectedCpl"
                                class="form-select">
                            <option value="">Semua CPL</option>
                            @foreach ($cplOptions as $kodeCpl)
                                <option wire:key="cpl-opt-{{ $kodeCpl }}" value="{{ $kodeCpl }}">
                                    {{ $kodeCpl }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <ul class="nav nav-tabs mt-4" role="tablist">
                <li class="nav-item" role="presentation">
                    <button type="button"
                            wire:click="setTab('cpl')"
                            class="nav-link {{ $activeTab === 'cpl' ? 'active fw-semibold' : '' }}"
                            role="tab"
                            aria-selected="{{ $activeTab === 'cpl' ? 'true' : 'false' }}">
                        CPL
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button type="button"
                            wire:click="setTab('cpmk')"
                            class="nav-link {{ $activeTab === 'cpmk' ? 'active fw-semibold' : '' }}"
                            role="tab"
                            aria-selected="{{ $activeTab === 'cpmk' ? 'true' : 'false' }}">
                        CPMK
                    </button>
                </li>
            </ul>
        </div>
    </div>

    @if ($selectedAngkatan === '')
        <div class="alert alert-info d-flex align-items-center gap-2 mb-0 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill fs-5"></i>
            <div>Belum ada data mahasiswa.</div>
        </div>
    @else
        {{-- Kartu Grafik Radar Persentase Lulus (Di Atas Tabel) (KF-CPA-07, KF-CPA-08, KF-CPA-09, KF-CPA-10) --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    Grafik Persentase Lulus {{ $activeTab === 'cpmk' ? 'CPMK' : 'CPL' }}
                </h5>
            </div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center p-4">
                @if ($batasLulus !== null && $radarData)
                    <div class="w-100 d-flex justify-content-center">
                        <svg viewBox="0 0 {{ $radarData['width'] }} {{ $radarData['height'] }}" class="w-100" style="max-width: 520px; height: auto;" xmlns="http://www.w3.org/2000/svg">
                            @foreach ($radarData['levels'] as $grid)
                                <polygon points="{{ $grid['polygon'] }}" fill="none" stroke="#e2e8f0" stroke-width="1.2" stroke-dasharray="3,3" />
                                <text x="{{ $radarData['cx'] + 4 }}" y="{{ $grid['label_y'] + 10 }}" font-size="9" fill="#94a3b8" font-family="sans-serif">{{ $grid['level'] }}</text>
                            @endforeach

                            @foreach ($radarData['axes'] as $axis)
                                <line x1="{{ $radarData['cx'] }}" y1="{{ $radarData['cy'] }}" x2="{{ $axis['x2'] }}" y2="{{ $axis['y2'] }}" stroke="#cbd5e1" stroke-width="1.2" />
                                <text x="{{ $axis['lx'] }}" y="{{ $axis['ly'] }}" text-anchor="{{ $axis['text_anchor'] }}" dominant-baseline="central" font-size="11" font-weight="600" fill="#334155" font-family="sans-serif">
                                    {{ $axis['kode'] }} ({{ $axis['formatted'] }})
                                </text>
                            @endforeach

                            <polygon points="{{ $radarData['polygon'] }}" fill="#0d6efd" fill-opacity="0.2" stroke="#0d6efd" stroke-width="2.5" />

                            @foreach ($radarData['circles'] as $circle)
                                <circle cx="{{ $circle['cx'] }}" cy="{{ $circle['cy'] }}" r="4.5" fill="#0d6efd" stroke="#ffffff" stroke-width="1.5">
                                    <title>{{ $circle['kode'] }}: {{ $circle['value'] }}</title>
                                </circle>
                            @endforeach
                        </svg>
                    </div>

                    <div class="text-muted small text-center mt-3 pt-3 border-top w-100" style="max-width: 600px;">
                        @if ($activeTab === 'cpmk')
                            Setiap sudut mewakili satu CPMK. Makin jauh titik dari pusat, makin besar persentase mahasiswa angkatan ini yang lulus.
                        @else
                            Setiap sudut mewakili satu CPL. Makin jauh titik dari pusat, makin besar persentase mahasiswa angkatan ini yang lulus.
                        @endif
                    </div>
                @else
                    <div class="text-center py-5 text-muted px-3">
                        <i class="bi bi-pie-chart text-secondary mb-3 d-block" style="font-size: 2.5rem;"></i>
                        <p class="mb-0 fw-medium">Grafik tampil jika minimal 3 data memiliki persentase</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu Tabel Ringkasan Capaian Angkatan (KF-CPA-04, KF-CPA-05, Bagian 5) --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="card-title fw-bold mb-0 text-dark">
                    Ringkasan Capaian {{ $activeTab === 'cpmk' ? 'CPMK' : 'CPL' }} Angkatan 20{{ $selectedAngkatan }}
                </h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3 py-2 text-start">Kode</th>
                                <th class="py-2 text-center">Bernilai</th>
                                <th class="py-2 text-center">Sementara</th>
                                <th class="py-2 text-center">Dihitung</th>
                                <th class="py-2 text-center">Lulus</th>
                                <th class="py-2 text-center">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr wire:key="row-{{ $activeTab }}-{{ $row['kode'] }}">
                                    <td class="ps-3 py-2 fw-semibold text-dark">{{ $row['kode'] }}</td>
                                    <td class="py-2 text-center">{{ $row['bernilai'] }}</td>
                                    <td class="py-2 text-center">{{ $row['sementara'] }}</td>
                                    <td class="py-2 text-center">{{ $row['dihitung'] }}</td>
                                    <td class="py-2 text-center">{{ $row['lulus'] }}</td>
                                    <td class="py-2 text-center fw-semibold {{ $row['persentase'] === '-' ? 'text-muted' : 'text-primary' }}">
                                        {{ $row['persentase'] }}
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

                <div class="text-muted small mt-3 pt-1">
                    Berdasarkan mata kuliah yang sudah dinilai. Capaian sementara tidak dihitung.
                </div>
            </div>
        </div>
    @endif
</div>
